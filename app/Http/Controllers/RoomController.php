<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomMaintenance;
use App\Services\AuditService;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    public function index()
    {
        $rooms = Room::with('activeStay')
            ->withCount(['stays' => fn($q) => $q->whereIn('status', ['active', 'overdue'])])
            ->orderBy('number')
            ->get();

        return view('rooms.index', compact('rooms'));
    }

    public function availability(Request $request, \App\Services\AvailabilityService $availabilityService)
    {
        $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after:from'
        ]);

        $rooms = $availabilityService->getAvailableRooms($request->from, $request->to);
        return response()->json($rooms);
    }

    public function create()
    {
        $roomTypes = \App\Models\Setting::getRoomTypes();
        return view('rooms.create', compact('roomTypes'));
    }

    public function store(Request $request)
    {
        $validTypes = implode(',', array_keys(\App\Models\Setting::getRoomTypes()));
        $data = $request->validate([
            'number' => 'required|string|unique:rooms,number',
            'type' => "required|in:{$validTypes}",
            'price_per_night' => 'required|numeric|min:0',
            'floor' => 'required|string|max:50',
            'description' => 'nullable|string|max:500',
        ]);

        $room = Room::create($data);
        $this->audit->log('created', 'rooms', $room);

        return redirect()->route('rooms.index')->with('success', "Habitación {$room->number} creada.");
    }

    public function edit(Room $room)
    {
        $roomTypes = \App\Models\Setting::getRoomTypes();
        $maintenances = $room->maintenances()->orderBy('start_date', 'desc')->get();
        return view('rooms.edit', compact('room', 'maintenances', 'roomTypes'));
    }

    public function update(Request $request, Room $room)
    {
        $validTypes = implode(',', array_keys(\App\Models\Setting::getRoomTypes()));
        $data = $request->validate([
            'number' => "required|string|unique:rooms,number,{$room->id}",
            'type' => "required|in:{$validTypes}",
            'price_per_night' => 'required|numeric|min:0',
            'floor' => 'required|string|max:50',
            'description' => 'nullable|string|max:500',
        ]);

        $old = $room->only(['number', 'type', 'price_per_night', 'floor']);
        $room->update($data);
        $this->audit->log('updated', 'rooms', $room, $old, $data);

        return redirect()->route('rooms.index')->with('success', "Habitación {$room->number} actualizada.");
    }

    public function destroy(Room $room)
    {
        if ($room->hasActiveOperations()) {
            return back()->with('error', 'No se puede eliminar: tiene operaciones activas.');
        }

        $this->audit->log('deleted', 'rooms', $room);
        $room->delete();

        return redirect()->route('rooms.index')->with('success', 'Habitación eliminada.');
    }

    /**
     * Cambiar estado manualmente (ej: limpieza → disponible).
     */
    public function updateStatus(Request $request, Room $room)
    {
        $data = $request->validate([
            'status' => 'required|in:available,cleaning,maintenance',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $room, $data) {
            $lockedRoom = Room::lockForUpdate()->find($room->id);
            $old = $lockedRoom->status;

            if ($old === 'occupied') {
                return back()->with('error', 'No puede alterar el estado de una habitación Ocupada manualmente. Realice el Checkout del huésped primero.');
            }

            $lockedRoom->update(['status' => $data['status']]);
            $this->audit->log('status_changed', 'rooms', $lockedRoom, ['status' => $old], $data);

            // Si se finaliza mantenimiento, cerrar los registros activos
            if ($old === 'maintenance' && $data['status'] === 'available') {
                $lockedRoom->maintenances()
                    ->where('start_date', '<=', now())
                    ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>', now()))
                    ->update(['end_date' => now()->toDateString()]);
            }

            $labels = ['available' => 'disponible', 'cleaning' => 'limpieza', 'maintenance' => 'mantenimiento'];
            return back()->with('success', "Habitación {$lockedRoom->number} marcada como {$labels[$data['status']]}.");
        });
    }

    /**
     * Programar mantenimiento con fechas.
     */
    public function storeMaintenance(Request $request, Room $room, \App\Services\AvailabilityService $availability)
    {
        $data = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'reason' => 'nullable|string|max:500',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $room, $data, $availability) {
            $lockedRoom = Room::lockForUpdate()->find($room->id);

            // Evitar mantenimiento que pise temporalmente Estadias y Reservas (Matar el Bug en Flujo Corto)
            $checkOutFallback = $data['end_date'] ?? \Carbon\Carbon::parse($data['start_date'])->addYears(10)->toDateString();
            if (!$availability->isAvailable($lockedRoom->id, $data['start_date'], $checkOutFallback)) {
                return back()->with('error', "No se puede bloquear la habitación {$lockedRoom->number}. Existen Reservas confirmadas o Huéspedes alojados que colisionan con estas fechas. Por favor, libere/mueva logísticamente estos compromisos a otra habitación antes de programar el mantenimiento.");
            }

            $maintenance = $lockedRoom->maintenances()->create($data + ['created_by' => auth()->id()]);
            $this->audit->log('maintenance_scheduled', 'rooms', $lockedRoom, null, $data);

            // Si el mantenimiento inicia hoy o ya pasó, cambiar estado inmediatamente
            if (\Carbon\Carbon::parse($data['start_date'])->lte(now())) {
                $lockedRoom->update(['status' => 'maintenance']);
            }

            $msg = $data['end_date']
                ? 'Mantenimiento preventivo asegurado hasta el ' . \Carbon\Carbon::parse($data['end_date'])->format('d/m/Y') . '.'
                : 'Mantenimiento indefinido de urgencia activado (Cero Colisiones).';

            return back()->with('success', $msg);
        });
    }

    public function destroyMaintenance(Room $room, RoomMaintenance $maintenance)
    {
        $maintenance->delete();

        // Si no quedan mantenimientos activos y la habitación sigue en maintenance, restaurar
        if ($room->status === 'maintenance') {
            $hasActiveMaintenance = $room->maintenances()
                ->where('start_date', '<=', now())
                ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>', now()))
                ->exists();

            if (!$hasActiveMaintenance) {
                $room->update(['status' => 'available']);
            }
        }

        return back()->with('success', 'Mantenimiento eliminado.');
    }
}
