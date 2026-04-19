<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Services\ReservationService;

class CancelUnpaidReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:cancel-unpaid';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancels pending reservations that have not received any payment after a certain period of time.';

    /**
     * Execute the console command.
     */
    public function handle(ReservationService $reservationService)
    {
        $hours = \App\Models\Setting::getValue('reservation.expiration_hours', 24);
        $targetDate = now()->subHours($hours);

        $reservations = Reservation::where('status', 'pending')
            ->where('created_at', '<', $targetDate)
            ->get();

        $count = 0;
        foreach ($reservations as $reservation) {
            try {
                // Ensure no payments exist just to be safe
                if ($reservation->totalPaid() <= 0) {
                    $reservationService->cancelReservation($reservation);
                    $this->info("Cancelled Reservation #{$reservation->id}");
                    $count++;
                }
            } catch (\Exception $e) {
                $this->error("Failed to cancel Reservation #{$reservation->id}: " . $e->getMessage());
            }
        }

        $this->info("Successfully cancelled {$count} unpaid reservations.");
    }
}
