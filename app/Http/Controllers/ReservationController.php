<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Room;
use App\Services\ReservationService;
use App\Services\CashRegisterService;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private ReservationService $reservationService,
        private CashRegisterService $cashService,
        private AvailabilityService $availability,
    ) {
    }

    public function index(Request $request)
    {
        $query = Reservation::with(['room', 'creator'])
            ->whereNotIn('status', ['cancelled', 'converted']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reservations = $query->orderBy('check_in_date')->paginate(30);

        return view('reservations.index', compact('reservations'));
    }

    public function create(Request $request)
    {
        $from = $request->input('from', now()->format('Y-m-d'));
        $to = $request->input('to', now()->addDay()->format('Y-m-d'));

        $availableRooms = $this->availability->getAvailableRooms($from, $to);
        $selectedRoom = $request->filled('room_id') ? Room::find($request->room_id) : null;

        $roomTypes = \App\Models\Setting::getRoomTypes();
        return view('reservations.create', compact('availableRooms', 'selectedRoom', 'from', 'to', 'roomTypes'));
    }

    public function store(Request $request)
    {
        $rules = [
            'client_name' => 'required|string|max:200',
            'client_dni' => 'nullable|string|max:20',
            'client_phone' => 'nullable|string|max:20',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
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

        $clientData = [
            'name' => $data['client_name'],
            'dni' => $data['client_dni'],
            'phone' => $data['client_phone'],
        ];

        $rooms = $request->has('rooms') ? $data['rooms'] : [
            [
                'id' => $data['room_id'],
                'price_per_night' => $data['price_per_night'],
            ]
        ];

        $resData = [];
        foreach ($rooms as $roomData) {
            $resData[] = [
                'room_id' => $roomData['id'],
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'price_per_night' => $roomData['price_per_night'],
            ];
        }

        $paymentData = null;
        if (!empty($data['payment_amount']) && $data['payment_amount'] > 0) {
            // Validar que el pago no supere la deuda inicial
            $checkInDate = \Carbon\Carbon::parse($data['check_in_date'])->startOfDay();
            $checkOutDate = \Carbon\Carbon::parse($data['check_out_date'])->startOfDay();
            $nights = max(1, $checkInDate->diffInDays($checkOutDate));

            $totalExpectedCost = 0;
            foreach ($rooms as $r) {
                $totalExpectedCost += ($r['price_per_night'] * $nights);
            }

            if ($data['payment_amount'] > $totalExpectedCost) {
                return back()->withInput()->with('error', 'El abono (S/ ' . number_format($data['payment_amount'], 2) . ') no puede superar el costo total de la reserva (S/ ' . number_format($totalExpectedCost, 2) . '). Ingrese solo el monto real a cobrar.');
            }

            $paymentData = [
                'amount' => $data['payment_amount'],
                'method' => $data['payment_method'] ?? 'transfer',
                'reference' => $data['payment_reference'] ?? null,
            ];
        }

        $group = $this->reservationService->createReservations($clientData, $resData, $paymentData);

        if (count($resData) > 1) {
            return redirect()->route('reservations.group-show', $group)
                ->with('success', 'Reserva grupal registrada (' . count($resData) . ' habitaciones).');
        }

        return redirect()->route('reservations.show', $group->reservations->first())
            ->with('success', 'Reserva registrada.');
    }

    public function show(Reservation $reservation)
    {
        $reservation->load(['room', 'cashMovements.creator', 'creator']);
        return view('reservations.show', compact('reservation'));
    }

    public function update(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
        ]);

        $this->reservationService->updateReservation($reservation, $data);

        return back()->with('success', 'Reserva actualizada correctamente.');
    }

    public function cancel(Reservation $reservation)
    {
        $this->reservationService->cancelReservation($reservation);
        return redirect()->route('reservations.index')->with('success', 'Reserva cancelada.');
    }

    public function addPayment(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string',
            'reference' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if (in_array($reservation->status, ['cancelled', 'converted'])) {
            return back()->with('error', 'No se pueden añadir pagos a una reserva cancelada o que ya fue convertida a estadía.');
        }

        $this->cashService->registerIncome(
            $reservation,
            $data['amount'],
            $data['method'],
            $data['reference'] ?? null,
            $data['notes'] ?? null,
        );
        
        if ($reservation->reservation_group_id) {
            foreach ($reservation->group->reservations as $r) {
                $r->syncStatus();
            }
        } else {
            $reservation->syncStatus();
        }

        return back()->with('success', 'Adelanto de reserva registrado.');
    }

    public function convertToStay(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'check_in_at' => 'nullable|date',
            'estimated_checkout_at' => 'nullable|date|after_or_equal:check_in_at',
        ]);

        $stay = $this->reservationService->convertToStay($reservation, $data);
        return redirect()->route('stays.show', $stay)->with('success', 'Check-in realizado desde la reserva.');
    }

    public function calendar(Request $request)
    {
        $month = $request->filled('month') ? \Carbon\Carbon::parse($request->month . '-01') : now()->startOfMonth();
        $startDate = $month->copy()->startOfMonth();
        $endDate = $month->copy()->endOfMonth();
        
        $rooms = Room::orderBy('number')->get();

        return view('reservations.calendar', compact('rooms', 'startDate', 'endDate', 'month'));
    }

    /**
     * API: Dado un check-in de reserva, sugiere check-out (+1 día).
     * Para reservas se usan fechas puras (YYYY-MM-DD), sin umbral de madrugada.
     */
    public function apiSuggestCheckout(Request $request)
    {
        $data = $request->validate([
            'check_in' => 'required|date',
        ]);

        $checkIn = \Carbon\Carbon::parse($data['check_in']);
        $suggestedCheckout = $checkIn->copy()->addDay();

        return response()->json([
            'suggested_checkout' => $suggestedCheckout->format('Y-m-d'),
        ]);
    }

    // =====================================================
    // GESTIÓN GRUPAL
    // =====================================================

    /**
     * Vista consolidada de un grupo de reservas.
     */
    public function showGroup(\App\Models\ReservationGroup $group)
    {
        $group->load(['reservations.room', 'reservations.cashMovements']);

        $reservations = $group->reservations->sortBy('room_number_snapshot');
        $activeReservations = $reservations->whereNotIn('status', ['cancelled', 'converted']);
        $titular = $reservations->first();

        // KPIs
        $totalRooms = $activeReservations->count();
        $avgNights = $totalRooms > 0 ? round($activeReservations->avg(fn($r) => $r->nights()), 1) : 0;
        $groupTotal = $activeReservations->sum('total');
        $groupPaid = $activeReservations->sum(fn($r) => $r->totalPaid());
        $groupBalance = $groupTotal - $groupPaid;

        // Counts
        $activeCount = $activeReservations->whereIn('status', ['pending', 'confirmed', 'completed'])->count();
        $cancelledCount = $reservations->where('status', 'cancelled')->count();
        $convertedCount = $reservations->where('status', 'converted')->count();

        // Can convert? All active reservations must have check_in_date <= today
        $canConvert = $activeCount > 0 && $activeReservations
            ->whereIn('status', ['pending', 'confirmed', 'completed'])
            ->every(fn($r) => now()->startOfDay()->gte($r->check_in_date));

        // Check room availability for conversion
        $blockedRooms = [];
        if ($canConvert) {
            foreach ($activeReservations->whereIn('status', ['pending', 'confirmed', 'completed']) as $r) {
                if ($r->room && $r->room->status === 'maintenance') {
                    $blockedRooms[] = $r->room_number_snapshot;
                }
            }
        }

        // Consolidated payment history
        $groupPayments = \App\Models\CashMovement::where(function($q) use ($activeReservations) {
            $q->where('movable_type', \App\Models\Reservation::class)
              ->whereIn('movable_id', $activeReservations->pluck('id'));
        })->with('creator')->latest()->get();

        $allRooms = \App\Models\Room::orderBy('number')->get();

        return view('reservations.group', compact(
            'group', 'reservations', 'activeReservations', 'titular',
            'totalRooms', 'avgNights', 'groupTotal', 'groupPaid', 'groupBalance',
            'activeCount', 'cancelledCount', 'convertedCount',
            'canConvert', 'blockedRooms', 'groupPayments', 'allRooms'
        ));
    }

    /**
     * Registrar pago distribuido al grupo de reservas.
     */
    public function groupPayment(Request $request, \App\Models\ReservationGroup $group)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'method' => 'required|string',
            'notes'  => 'nullable|string',
        ]);

        $activeReservations = $group->reservations()
            ->whereNotIn('status', ['cancelled', 'converted'])
            ->get();

        if ($activeReservations->isEmpty()) {
            return back()->with('error', 'No hay reservas activas en este grupo.');
        }

        // Distribute payment using CashRegisterService
        $this->cashService->distributeIncome(
            $activeReservations,
            $data['amount'],
            $data['method'],
            null,
            $data['notes'] ?? 'Pago grupal'
        );

        return back()->with('success', 'Pago de S/ ' . number_format($data['amount'], 2) . ' registrado al grupo.');
    }

    /**
     * Convertir todo el grupo de reservas a estadías (Check-in grupal).
     */
    public function groupConvert(Request $request, \App\Models\ReservationGroup $group)
    {
        $stayGroup = $this->reservationService->convertGroupToStays($group);

        return redirect()->route('stays.group-show', $stayGroup)
            ->with('success', 'Check-in grupal realizado. Todas las reservas han sido convertidas a estadías.');
    }

    public function groupShiftDates(Request $request, \App\Models\ReservationGroup $group)
    {
        $data = $request->validate([
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
        ]);

        try {
            $this->reservationService->updateGroupDates($group, $data);
            return back()->with('success', 'Fechas del grupo actualizadas correctamente.');
        } catch (\App\Exceptions\BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function groupAddRoom(Request $request, \App\Models\ReservationGroup $group)
    {
        $data = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'price_per_night' => 'required|numeric|min:0',
        ]);

        try {
            $this->reservationService->addRoomToGroup($group, $data);
            return back()->with('success', 'Habitación añadida al grupo exitosamente.');
        } catch (\App\Exceptions\BusinessException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancelar todas las reservas activas del grupo.
     */
    public function groupCancel(Request $request, \App\Models\ReservationGroup $group)
    {
        $activeReservations = $group->reservations()
            ->whereNotIn('status', ['cancelled', 'converted'])
            ->get();

        $hasPaidReservations = $activeReservations->contains(fn($r) => $r->totalPaid() > 0);
        if ($hasPaidReservations) {
            return back()->with('error', 'No se puede cancelar el grupo. Algunas reservas tienen pagos registrados. Gestione las devoluciones individualmente primero.');
        }

        foreach ($activeReservations as $res) {
            $this->reservationService->cancelReservation($res);
        }

        return redirect()->route('reservations.index')
            ->with('success', 'Todas las reservas del grupo han sido canceladas.');
    }
}
