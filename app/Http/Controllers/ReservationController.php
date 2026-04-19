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

                // Validar que el pago no supere la deuda inicial (No se maneja caja con vuelto nativamente)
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

            return redirect()->route('reservations.show', $group->reservations->first())
                ->with('success', count($resData) > 1 ? 'Reserva de grupo registrada (mostrando habitación principal).' : 'Reserva registrada.');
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
            'check_in_date' => 'required|date',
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
            $reservation->syncStatus();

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
}
