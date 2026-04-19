<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\ReservationGroup;
use App\Models\Room;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ReservationController extends Controller
{
    /**
     * Store a newly created reservation in storage via API.
     */
    public function store(Request $request)
    {
        // Simple Token Authentication
        $token = $request->bearerToken();
        $expectedToken = Setting::getValue('api.global_token');

        if (!$token || !hash_equals($expectedToken ?? '', $token)) {
            return response()->json(['error' => 'Unauthorized. Invalid API Token.'], 401);
        }

        $validated = $request->validate([
            'client_name' => 'required|string|max:255',
            'client_dni' => 'nullable|string|max:20',
            'client_phone' => 'nullable|string|max:20',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'room_id' => 'required|exists:rooms,id',
            'source' => 'nullable|string',
        ]);

        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);

        // Check availability under a strict Transaction with Pessimistic Locking
        return \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $checkIn, $checkOut) {
            $room = Room::where('id', $validated['room_id'])->lockForUpdate()->firstOrFail();

            $hasConflict = Reservation::where('room_id', $room->id)
                ->whereIn('status', ['pending', 'confirmed', 'completed'])
                ->where(function ($q) use ($checkIn, $checkOut) {
                    $q->where('check_in_date', '<', $checkOut)
                      ->where('check_out_date', '>', $checkIn);
                })->exists();

            if ($hasConflict || $room->status === 'maintenance') {
                return response()->json(['error' => 'No hay disponibilidad para la habitación en las fechas indicadas.'], 422);
            }

            $nights = max(1, $checkIn->diffInDays($checkOut));
            $total = $room->price_per_night * $nights;

            $group = ReservationGroup::create([
                'code' => 'API-' . strtoupper(Str::random(6)),
            ]);

            $reservation = Reservation::create([
                'room_id' => $room->id,
                'reservation_group_id' => $group->id,
                'client_name' => $validated['client_name'],
                'client_dni' => $validated['client_dni'] ?? null,
                'client_phone' => $validated['client_phone'] ?? null,
                'room_number_snapshot' => $room->number,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'price_per_night' => $room->price_per_night,
                'total' => $total,
                'status' => 'pending',
            ]);

            return response()->json([
                'message' => 'Reserva creada exitosamente',
                'reservation' => [
                    'id' => $reservation->id,
                    'room' => $room->number,
                    'client' => $reservation->client_name,
                    'check_in' => $reservation->check_in_date->toDateString(),
                    'check_out' => $reservation->check_out_date->toDateString(),
                    'nights' => $nights,
                    'total' => $total,
                    'status' => $reservation->status,
                ]
            ], 201);
        });
    }
}
