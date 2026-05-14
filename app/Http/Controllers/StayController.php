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

        return view('stays.group', compact(
            'group', 'groupStays', 'activeGroupStays', 'activeForActions',
            'finishedCount', 'totalRooms', 'activeCount', 'allFinished',
            'hasIndividualReceipts', 'activeGroupReceipt',
            'groupTotalAmount', 'groupTotalPaid', 'groupBalance',
            'currentGroupCheckout', 'groupPayments', 'overdueCount', 'avgNights'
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
                            $fail("El monto ingresado para {$attribute} (S/ {$value}) supera la deuda pendiente actual (S/ " . number_format($balance, 2) . ").");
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

            // Auto-resolver alertas si el balance llegó a 0
            if (round($stay->fresh()->balance(), 2) === 0.00) {
                \App\Models\Alert::autoResolve(\App\Models\Stay::class, $stay->id);
            }

            return back()->with('success', 'Abono registrado correctamente.');
            
        } elseif ($balance < 0) {
            // Escenario Devolución: El Hotel le debe al Huésped (Checkout Anticipado)
            $excedente = abs($balance);
            $data = $request->validate([
                'amount' => [
                    'required', 'numeric', 'min:0.01',
                    function ($attribute, $value, $fail) use ($excedente) {
                        if ($value > $excedente) {
                            $fail("La devolución en {$attribute} (S/ {$value}) supera el excedente a favor del cliente (S/ " . number_format($excedente, 2) . ").");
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

            // Auto-resolver alertas si el balance llegó a 0
            if (round($stay->fresh()->balance(), 2) === 0.00) {
                \App\Models\Alert::autoResolve(\App\Models\Stay::class, $stay->id);
            }

            return back()->with('success', 'Devolución de efectivo registrada correctamente.');
            
        } else {
            // Escenario Saldo a Favor / Vuelto Pendiente: La cuenta está en S/ 0.00 pero el cajero recibió dinero que no puede devolver.
            // Se ingresa el dinero físico a la caja y se genera un balance negativo a la cuenta.
            $data = $request->validate([
                'amount' => 'required|numeric|min:0.01',
                'method' => 'required|string',
                'notes' => 'required|string', // Obligamos a poner nota
            ]);
            
            $this->cashService->registerIncome(
                $stay,
                $data['amount'],
                $data['method'],
                null,
                "VUELTO PENDIENTE / SALDO A FAVOR: " . $data['notes']
            );
            return back()->with('success', 'Saldo a favor registrado. La caja ha ingresado S/ ' . number_format($data['amount'], 2) . ' y la cuenta del cliente tiene saldo a favor.');
        }
    }

    /**
     * Check-out.
     */
    public function checkout(Stay $stay)
    {
        try {
            $this->stayService->checkOut($stay);
            
            $balance = $stay->fresh()->balance();
            if (round($balance, 2) !== 0.00) {
                return redirect()->route('stays.show', $stay)
                    ->with('warning', 'Check-out realizado, PERO existe un saldo pendiente de S/ ' . number_format(abs($balance), 2) . ' que debe ser liquidado.');
            }

            // Auto-resolver alertas previas (ej: 'Salida Vencida') solo si la cuenta quedó saldada
            \App\Models\Alert::autoResolve(\App\Models\Stay::class, $stay->id);

            return redirect()->route('stays.show', $stay)->with('success', 'Check-out realizado correctamente.');
        } catch (\App\Exceptions\BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Pago grupal — distribuye el abono proporcionalmente entre las habitaciones activas,
     * o registra una devolución si el grupo tiene excedente.
     */
    public function groupPayment(Request $request, StayGroup $group)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string|in:cash,transfer,card',
            'notes' => 'nullable|string|max:500',
        ]);

        // Obtener estadías del grupo (activas o finalizadas con saldo pendiente)
        $activeStays = Stay::where('stay_group_id', $group->id)
            ->whereIn('status', ['active', 'overdue'])
            ->with('cashMovements', 'sales')
            ->get();

        // Si no hay activas, buscar finalizadas para liquidar saldos pendientes
        if ($activeStays->isEmpty()) {
            $finishedStays = Stay::where('stay_group_id', $group->id)
                ->where('status', 'finished')
                ->with('cashMovements', 'sales')
                ->get();

            $finishedBalance = $finishedStays->sum(fn($s) => ($s->totalAmount() + $s->totalConsumptions()) - $s->totalPaid());

            if ($finishedStays->isEmpty() || round($finishedBalance, 2) == 0) {
                return back()->with('error', 'No hay estadías con saldo pendiente en este grupo.');
            }

            // Usar las finalizadas para procesar el saldo
            $activeStays = $finishedStays;
        }

        // Calcular balance real del grupo
        $groupBalance = $activeStays->sum(fn($s) => ($s->totalAmount() + $s->totalConsumptions()) - $s->totalPaid());

        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($data, $activeStays, $group, $groupBalance) {
                if (round($groupBalance, 2) > 0) {
                    // Escenario: El grupo debe dinero → Abono
                    if ($data['amount'] > $groupBalance) {
                        return back()->withInput()->with('error', 'El monto ingresado (S/ ' . number_format($data['amount'], 2) . ') supera la deuda grupal pendiente (S/ ' . number_format($groupBalance, 2) . ').');
                    }

                    $this->cashService->distributeIncome(
                        $activeStays,
                        $data['amount'],
                        $data['method'],
                        $data['notes'] ?? null,
                        "Pago grupal ({$group->code})"
                    );

                    // Auto-resolver alertas de estadías cuyo balance llegó a 0
                    foreach ($activeStays as $s) {
                        if (round($s->fresh()->balance(), 2) === 0.00) {
                            \App\Models\Alert::autoResolve(\App\Models\Stay::class, $s->id);
                        }
                    }

                    return redirect()->route('stays.group-show', $group)
                        ->with('success', "Pago de S/ " . number_format($data['amount'], 2) . " distribuido entre {$activeStays->count()} habitaciones.");

                } elseif (round($groupBalance, 2) < 0) {
                    // Escenario: El hotel le debe al huésped → Devolución
                    $excedente = abs($groupBalance);
                    if ($data['amount'] > $excedente) {
                        return back()->withInput()->with('error', 'La devolución (S/ ' . number_format($data['amount'], 2) . ') supera el excedente a favor del cliente (S/ ' . number_format($excedente, 2) . ').');
                    }

                    $this->cashService->registerRefund(
                        $activeStays->first(),
                        $data['amount'],
                        $data['method'],
                        $data['notes'] ?? null,
                        "Devolución grupal ({$group->code})"
                    );

                    // Auto-resolver alertas si el balance del beneficiario llegó a 0
                    $refundTarget = $activeStays->first();
                    if (round($refundTarget->fresh()->balance(), 2) === 0.00) {
                        \App\Models\Alert::autoResolve(\App\Models\Stay::class, $refundTarget->id);
                    }

                    return redirect()->route('stays.group-show', $group)
                        ->with('success', "Devolución de S/ " . number_format($data['amount'], 2) . " registrada correctamente.");

                } else {
                    return back()->with('error', 'El grupo tiene la cuenta saldada. No hay deuda ni excedente pendiente.');
                }
            });
        } catch (\Exception $e) {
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
