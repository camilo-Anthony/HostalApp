<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Stay;
use App\Services\AlertService;

class CheckLateCheckouts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stays:check-late-checkout';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Checks for active stays that have passed their expected checkout time and generates alerts.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $stays = Stay::where('status', 'active')
            ->where('estimated_checkout_at', '<', now())
            ->get();

        $count = 0;
        foreach ($stays as $stay) {
            // Check if an active alert already exists for this stay so we don't spam
            // Marcar como overdue si aún está active (doc: 10)
            if ($stay->status === 'active') {
                $stay->update(['status' => 'overdue']);
            }

            $existingAlert = $stay->alerts()->where('status', 'active')->where('title', 'Salida Vencida')->first();

            if (!$existingAlert) {
                \App\Models\Alert::create([
                    'title' => 'Salida Vencida',
                    'message' => "La estadía de {$stay->guest_name} en la habitación {$stay->room_number_snapshot} debía finalizar el {$stay->estimated_checkout_at->format('d/m/Y H:i')}. Por favor procese la salida o extienda la estadía.",
                    'severity' => 'critical',
                    'module' => 'stays',
                    'alertable_type' => Stay::class,
                    'alertable_id' => $stay->id,
                ]);
                
                $this->info("Created late checkout alert for Stay #{$stay->id}");
                $count++;
            }
        }

        $this->info("Successfully processed {$count} late checkouts.");
    }
}
