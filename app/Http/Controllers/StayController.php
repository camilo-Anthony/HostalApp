<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Stay;
use App\Models\StayGroup;
use App\Services\StayService;
use App\Services\CashRegisterService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class StayController extends Controller
{
    public function __construct(
        private StayService $stayService,
        private CashRegisterService $cashService,
        private AvailabilityService $availability,
    ) {}

    /**
     * Lista de estadías activas y recientes.
     */
    public function index(Request $request)
    {
        $query = Stay::with(['room', 'creator', 'cashMovements', 'sales']);

        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function($q) use ($search) {
                $q->whereRaw('LOWER(guest_name) LIKE ?', ["%{$search}%"])
                  ->orWhere('guest_dni', 'like', "%{$search}%")
                  ->orWhere('room_number_snapshot', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'overdue'])) {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['active', 'overdue']);
        }

        $stays = $query->latest('check_in_at')->paginate(25)->withQueryString();
        return view('stays.index', compact('stays'));
    }

    /**
     * Formulario de Check-in.
     */
    public function create(Request $request)
    {
        $checkoutTime = \App\Models\Setting::getValue('checkout.time', '12:00');
        $checkinThreshold = \App\Models\Setting::getValue('checkin.threshold', '06:00');
        
        $now = now();
        $checkIn = $now->format('Y-m-d\TH:i');
        
        // Lógica de Vencimiento Inicial
        $thresholdTime = $now->copy()->setTimeFromTimeString($checkinThreshold);
        
        // Si entra antes del umbral (ej. 4 AM), vence HOY a las 12 PM.
        // Si entra después (ej. 8 AM), vence MAÑANA a las 12 PM.
        $checkoutDate = $now->lessThan($thresholdTime) ? $now : $now->copy()->addDay();
        $checkOut = $checkoutDate->setTimeFromTimeString($checkoutTime)->format('Y-m-d\TH:i');

        $availableRooms = $this->availability->getAvailableRooms($checkIn, $checkOut);

        // Si viene de una habitación específica
        $selectedRoom = $request->filled('room_id') ? Room::find($request->room_id) : null;

        $roomTypes = \App\Models\Setting::getRoomTypes();
        return view('stays.create', compact('availableRooms', 'selectedRoom', 'checkIn', 'checkOut', 'roomTypes'));
    }

    /**
     * Registrar Check-in.
     */
    public function store(Request $request)
    {
        $rules = [
            'guest_name' => 'required|string|max:200',
            'guest_dni' => 'required|string|max:20',
            'guest_phone' => 'nullable|string|max:20',
            'check_in_at' => 'required|date|after_or_equal:-12 hours',
            'estimated_checkout_at' => 'required|date|after:check_in_at',
            'observations' => 'nullable|string|max:500',
            'payment_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'required_with:payment_amount|nullable|string',
            'payment_reference' => 'nullable|string',
            'mode' => 'required|in:individual,group',
        ];

        if ($request->input('mode') === 'group') {
            $rules['rooms'] = 'required|array|min:1';
            $rules['rooms.*.id'] = 'required|exists:rooms,id';
            $rules['rooms.*.price_per_night'] = 'required|numeric|min:0';
        } else {
            $rules['room_id'] = 'required|exists:rooms,id';
            $rules['price_per_night'] = 'required|numeric|min:0';
        }

        $data = $request->validate($rules);

        $guestData = [
            'guest_name' => $data['guest_name'],
            'guest_dni' => $data['guest_dni'],
            'guest_phone' => $data['guest_phone'],
            'check_in_at' => $data['check_in_at'],
            'estimated_checkout_at' => $data['estimated_checkout_at'],
            'observations' => $data['observations'] ?? null,
        ];

        // Normalize single room to array format
        $rooms = $request->has('rooms') ? $data['rooms'] : [
            [
                'id' => $data['room_id'],
                'price_per_night' => $data['price_per_night'],
            ]
        ];

        // Validar que el pago no supere la deuda inicial
        if (!empty($data['payment_amount']) && $data['payment_amount'] > 0) {
            $nights = \App\Models\Stay::calculateOperativeNights($data['check_in_at'], $data['estimated_checkout_at']);
            
            $totalExpectedCost = 0;
            foreach ($rooms as $r) {
                $totalExpectedCost += ($r['price_per_night'] * $nights);
            }

            if ($data['payment_amount'] > $totalExpectedCost) {
                return back()->withInput()->with('error', 'El monto a pagar no puede superar la deuda total inicial (S/ ' . number_format($totalExpectedCost, 2) . ').');
            }
        }

        $paymentData = null;
        if (!empty($data['payment_amount']) && $data['payment_amount'] > 0) {
            $paymentData = [
                'amount' => $data['payment_amount'],
                'method' => $data['payment_method'] ?? 'cash',
                'reference' => $data['payment_reference'] ?? null,
            ];
        }

        if (count($rooms) === 1) {
            // Single stay
            $checkInData = array_merge($guestData, [
                'room_id' => $rooms[0]['id'],
                'price_per_night' => $rooms[0]['price_per_night'],
                'payment_amount' => $data['payment_amount'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'payment_reference' => $data['payment_reference'] ?? null,
            ]);
            $stay = $this->stayService->checkIn($checkInData);
            return redirect()->route('stays.show', $stay)->with('success', 'Check-in registrado correctamente.');
        } else {
            // Group stay
            $group = $this->stayService->checkInGroup($guestData, $rooms, $paymentData);
            return redirect()->route('stays.group-show', $group)->with('success', 'Check-in grupal registrado correctamente.');
        }
    }

    /**
     * Detalle de estadía.
     */
    public function show(\App\Models\Stay $stay)
    {
        $stay->load(['room', 'group.receipts', 'group.stays.cashMovements', 'extensions.extendedByUser', 'cashMovements.creator', 'sales.items', 'receipts.creator', 'creator']);
        return view('stays.show', compact('stay'));
    }

    /**
     * Vista dedicada de gestión grupal.
     */
    public function showGroup(StayGroup $group)
    {
        $group->load(['receipts.creator', 'stays.receipts', 'stays.room', 'stays.cashMovements', 'stays.sales', 'stays.extensions']);
        
        $groupStays = $group->stays->sortBy('room_number_snapshot');
        $activeGroupStays = $groupStays->where('status', '!=', 'cancelled');
        $activeForActions = $activeGroupStays->whereIn('status', ['active', 'overdue']);
        
        $finishedCount = $activeGroupStays->where('status', 'finished')->count();
        $totalRooms = $activeGroupStays->count();
        $activeCount = $activeForActions->count();
        $allFinished = $activeGroupStays->every(fn($s) => $s->status === 'finished');

        $hasIndividualReceipts = $groupStays->contains(fn($s) => $s->receipts && $s->receipts->where('status', 'issued')->count() > 0);
        $groupReceipts = $group->receipts ?? collect();
        $activeGroupReceipt = $groupReceipts->where('status', 'issued')->first();

        // Cálculos Financieros
        $groupTotalAmount = $activeGroupStays->sum(fn($s) => $s->totalAmount() + $s->totalConsumptions());
        $groupTotalPaid = $activeGroupStays->sum(fn($s) => $s->totalPaid());
        $groupBalance = $groupTotalAmount - $groupTotalPaid;
        $currentGroupCheckout = $activeForActions->first()?->estimated_checkout_at;

        // KPIs adicionales
        $overdueCount = $activeForActions->where('status', 'overdue')->count();
        $avgNights = $activeGroupStays->count() > 0
            ? round($activeGroupStays->avg(fn($s) => $s->totalNights()), 1)
            : 0;

        // Historial de pagos consolidado
        $groupPayments = $activeGroupStays
            ->flatMap(fn($s) => $s->cashMovements->map(fn($m) => $m->setAttribute('_room', $s->room_number_snapshot)))
            ->sortByDesc('created_at')
            ->values();

        // Group Checkout Message
        $groupCheckoutMsg = '';
        if ($activeCount > 0) {
            $groupCheckoutMsg = "Se realizará el check-out de {$activeCount} habitaciones.\n\n";
            $hasEarly = $activeForActions->contains(fn($s) => $s->isEarlyCheckout());

            if ($hasEarly) {
                $groupCheckoutMsg .= "ATENCIÓN: Existen habitaciones con SALIDA ANTICIPADA en este grupo.\n\n";
            }

            if ($groupBalance > 0) {
                $groupCheckoutMsg .= "Cargos Totales: S/ " . number_format($groupTotalAmount, 2) . " | Abonado: S/ " . number_format($groupTotalPaid, 2) . "\\nDEUDA PENDIENTE: S/ " . number_format($groupBalance, 2) . ".\n";
            } elseif ($groupBalance < 0) {
                $groupCheckoutMsg .= "Cargos Totales: S/ " . number_format($groupTotalAmount, 2) . " | Abonado: S/ " . number_format($groupTotalPaid, 2) . "\\nSALDO A REEMBOLSAR: S/ " . number_format(abs($groupBalance), 2) . ".\n";
            } else {
                $groupCheckoutMsg .= "El grupo no registra deudas (S/ 0.00).\n";
            }
            $groupCheckoutMsg .= "\n¿Proceder con el check-out?";
        }

        $groupExtendMsg = __('alerts.checkout.group_extend_message', ['count' => $activeCount]);

        return view('stays.group', compact(
            'group', 'groupStays', 'activeGroupStays', 'activeForActions',
            'finishedCount', 'totalRooms', 'activeCount', 'allFinished',
            'hasIndividualReceipts', 'activeGroupReceipt',
            'groupTotalAmount', 'groupTotalPaid', 'groupBalance',
            'currentGroupCheckout', 'groupCheckoutMsg', 'groupExtendMsg',
            'groupPayments', 'overdueCount', 'avgNights'
        ));
    }

    /**
     * Extender estadía.
     */
    public function extend(Request $request, \App\Models\Stay $stay)
    {
        if (!$stay->isActive()) {
            return back()->with('error', 'Acción denegada: Solo se pueden extender estadías activas o vencidas.');
        }

        $minDate = $stay->estimated_checkout_at;
        
        $data = $request->validate([
            'new_checkout_at' => 'required|date|after_or_equal:' . $minDate->toDateTimeString(),
            'reason' => 'nullable|string|max:500',
            'payment_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'payment_reference' => 'nullable|string',
        ]);

        // Check if payment amount exceeds new debt
        if (!empty($data['payment_amount']) && $data['payment_amount'] > 0) {
            $newTotalNights = \App\Models\Stay::calculateOperativeNights($stay->check_in_at, $data['new_checkout_at']);
            $newTotalCost = ($newTotalNights * $stay->price_per_night) + $stay->totalConsumptions();
            $newMaxAllowed = $newTotalCost - $stay->totalPaid();

            if ($data['payment_amount'] > $newMaxAllowed) {
               return back()->withInput()->with('error', 'El abono no puede superar la nueva deuda pendiente total (S/ ' . number_format($newMaxAllowed, 2) . ').');
            }
        }

        $paymentData = null;
        if (!empty($data['payment_amount'])) {
            $paymentData = [
                'amount' => $data['payment_amount'],
                'method' => $data['payment_method'] ?? 'cash',
                'reference' => $data['payment_reference'] ?? null,
            ];
        }

        $this->stayService->extendStay($stay, $data['new_checkout_at'], $data['reason'], $paymentData);
        return redirect()->route('stays.show', $stay)->with('success', 'Estadía extendida correctamente.');
    }

    /**
     * Registrar pago adicional a estadía activa.
     */
    public function addPayment(Request $request, \App\Models\Stay $stay)
    {
        // Permitir si es activa/vencida, O si es finalizada con saldo pendiente
        $canProcess = $stay->isActive() || ($stay->status === 'finished' && round($stay->balance(), 2) !== 0.00);

        if (!$canProcess) {
            $msg = $stay->status === 'finished' 
                ? 'Acción denegada: La estadía ya fue saldada y cerrada.' 
                : 'Acción denegada: Estado de estadía no válido.';
            return back()->with('error', $msg);
        }

        $balance = $stay->balance();

        if ($balance > 0) {
            // Escenario Normal: El Huésped debe dinero
            $data = $request->validate([
                'amount' => [
                    'required', 'numeric', 'min:0.01',
                    function ($attribute, $value, $fail) use ($balance) {
                        if ($value > $balance) {
                            $fail("El monto ingresado (S/ {$value}) supera la deuda pendiente actual (S/ " . number_format($balance, 2) . ").");
                        }
                    }
                ],
                'method' => 'required|string',
                'reference' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);
            
            $this->cashService->registerIncome(
                $stay,
                $data['amount'],
                $data['method'],
                $data['reference'] ?? null,
                $data['notes'] ?? null
            );
            return back()->with('success', 'Abono registrado correctamente.');
            
        } elseif ($balance < 0) {
            // Escenario Devolución: El Hotel le debe al Huésped (Checkout Anticipado)
            $excedente = abs($balance);
            $data = $request->validate([
                'amount' => [
                    'required', 'numeric', 'min:0.01',
                    function ($attribute, $value, $fail) use ($excedente) {
                        if ($value > $excedente) {
                            $fail("La devolución (S/ {$value}) supera el excedente a favor del cliente (S/ " . number_format($excedente, 2) . ").");
                        }
                    }
                ],
                'method' => 'required|string',
                'reference' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);
            
            $this->cashService->registerRefund(
                $stay,
                $data['amount'], // Positive amount, registerRefund handles it as expense
                $data['method'],
                $data['reference'] ?? null,
                "Devolución de Efectivo: " . ($data['notes'] ?? "")
            );
            return back()->with('success', 'Devolución de efectivo registrada correctamente.');
            
        } else {
            return back()->with('error', 'El balance ya se encuentra en S/ 0.00, no hay cobros ni devoluciones pendientes.');
        }
    }

    /**
     * Check-out.
     */
    public function checkout(Stay $stay)
    {
        $this->stayService->checkOut($stay);
        
        $balance = $stay->fresh()->balance();
        if (round($balance, 2) !== 0.00) {
            return redirect()->route('stays.show', $stay)
                ->with('warning', 'Check-out realizado, PERO existe un saldo pendiente de S/ ' . number_format(abs($balance), 2) . ' que debe ser liquidado.');
        }

        return redirect()->route('stays.show', $stay)->with('success', 'Check-out realizado correctamente.');
    }

    /**
     * Pago grupal independiente — registra un abono al grupo sin necesidad de extender.
     */
    public function groupPayment(Request $request, StayGroup $group)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string|in:cash,transfer,card',
            'notes' => 'nullable|string|max:500',
        ]);

        $firstActive = Stay::where('stay_group_id', $group->id)
            ->whereIn('status', ['active', 'overdue'])
            ->first();

        if (!$firstActive) {
            return back()->with('error', 'No hay estadías activas en este grupo.');
        }

        try {
            $this->cashService->registerIncome(
                $firstActive,
                $data['amount'],
                $data['method'],
                $data['notes'],
                "Pago grupal ({$group->code})"
            );

            return redirect()->route('stays.group-show', $group)
                ->with('success', "Pago de S/ " . number_format($data['amount'], 2) . " registrado al grupo.");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Extensión grupal — extiende todas las estadías activas del grupo a la misma fecha.
     */
    public function groupExtend(Request $request, StayGroup $group)
    {
        $data = $request->validate([
            'new_checkout_at' => 'required|date|after:now',
            'reason' => 'nullable|string|max:500',
            'payment_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'payment_reference' => 'nullable|string',
        ]);

        try {
            $paymentData = null;
            if (!empty($data['payment_amount']) && $data['payment_amount'] > 0) {
                $paymentData = [
                    'amount' => $data['payment_amount'],
                    'method' => $data['payment_method'] ?? 'cash',
                    'reference' => $data['payment_reference'] ?? null,
                ];
            }

            $rooms = $this->stayService->extendGroup($group, $data['new_checkout_at'], $data['reason'], $paymentData);
            $roomList = implode(', ', $rooms);

            return redirect()->route('stays.group-show', $group)
                ->with('success', "Extensión grupal aplicada. Habitaciones extendidas: {$roomList}.");
        } catch (\App\Exceptions\BusinessException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Check-out grupal — cierra todas las estadías activas del grupo.
     */
    public function groupCheckout(StayGroup $group)
    {
        try {
            $rooms = $this->stayService->checkOutGroup($group);
            $roomList = implode(', ', $rooms);
            
            // Verificar si hay deuda pendiente en las habitaciones cerradas
            $closedStays = $group->stays()->whereIn('room_number_snapshot', $rooms)->get();
            $totalBalance = $closedStays->sum(fn($s) => $s->balance());

            if (round($totalBalance, 2) !== 0.00) {
                return redirect()->route('stays.group-show', $group)
                    ->with('warning', "Checkout grupal completado ({$roomList}), PERO existen saldos pendientes por S/ " . number_format(abs($totalBalance), 2) . ". Revise el balance.");
            }

            return redirect()->route('stays.group-show', $group)
                ->with('success', "Checkout grupal completado. Habitaciones cerradas: {$roomList}.");
        } catch (\App\Exceptions\BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Historial de estadías finalizadas.
     */
    public function history(Request $request)
    {
        $query = Stay::with(['room', 'creator', 'cashMovements', 'sales'])
            ->where('status', 'finished');

        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function($q) use ($search) {
                $q->whereRaw('LOWER(guest_name) LIKE ?', ["%{$search}%"])
                  ->orWhere('guest_dni', 'like', "%{$search}%")
                  ->orWhere('room_number_snapshot', 'like', "%{$search}%");
            });
        }

        $stays = $query->latest('actual_checkout_at')->paginate(25)->withQueryString();

        return view('stays.history', compact('stays'));
    }

    // ========================================================================
    //  API Endpoints — Lógica de Día Operativo (SSOT)
    //  El frontend NO calcula nada. Solo consume estos endpoints.
    // ========================================================================

    /**
     * API: Calcula las noches operativas entre dos fechas.
     * Fuente única de verdad: Stay::calculateOperativeNights()
     */
    public function apiCalculateNights(Request $request)
    {
        $data = $request->validate([
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
        ]);

        $nights = Stay::calculateOperativeNights($data['check_in'], $data['check_out']);

        return response()->json([
            'nights' => $nights,
        ]);
    }

    /**
     * API: Dado un check-in, sugiere la fecha de checkout (1 noche).
     * Usa la misma lógica del método create() pero expuesta como JSON.
     */
    public function apiSuggestCheckout(Request $request)
    {
        $data = $request->validate([
            'check_in' => 'required|date',
        ]);

        $checkIn = \Carbon\Carbon::parse($data['check_in']);
        $checkoutTime = \App\Models\Setting::getValue('checkout.time', '12:00');
        $checkinThreshold = \App\Models\Setting::getValue('checkin.threshold', '06:00');

        $thresholdTime = $checkIn->copy()->setTimeFromTimeString($checkinThreshold);

        // Si entra ANTES del umbral → vence HOY. Si entra DESPUÉS → vence MAÑANA.
        $checkoutDate = $checkIn->lessThan($thresholdTime) ? $checkIn->copy() : $checkIn->copy()->addDay();
        $suggestedCheckout = $checkoutDate->setTimeFromTimeString($checkoutTime);

        return response()->json([
            'suggested_checkout' => $suggestedCheckout->format('Y-m-d\TH:i'),
        ]);
    }
}
