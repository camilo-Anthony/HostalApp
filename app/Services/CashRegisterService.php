<?php

namespace App\Services;

use App\Models\CashRegister;
use App\Models\CashMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Exceptions\BusinessException;

class CashRegisterService
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /**
     * Registrar un ingreso (pago) asociado a una entidad (Stay, Reservation, Sale).
     */
    public function registerIncome(
        Model $movable,
        float $amount,
        string $method = 'cash',
        ?string $reference = null,
        ?string $notes = null,
    ): CashMovement {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($movable, $amount, $method, $reference, $notes) {
            $activeCashRegister = CashRegister::open()->lockForUpdate()->first();

            if (!$activeCashRegister) {
                throw new BusinessException('No se puede registrar el pago: no hay una caja abierta. Abra una caja antes de realizar operaciones financieras.');
            }

            $movement = $movable->cashMovements()->create([
                'type' => 'income',
                'amount' => $amount,
                'category' => 'payment',
                'method' => $method,
                'reference' => $reference,
                'notes' => $notes,
                'cash_register_id' => $activeCashRegister->id,
                'created_by' => Auth::id(),
            ]);

            // Sincronizar estado de reserva si aplica
            if ($movable instanceof \App\Models\Reservation) {
                $movable->syncStatus();
            }

            $this->audit->log('payment_registered', 'cash_movements', $movement, null, [
                'amount' => $amount,
                'method' => $method,
                'payable' => class_basename($movable) . '#' . $movable->id,
            ]);

            return $movement;
        });
    }

    /**
     * Registrar una devolución (refund) asociada a una entidad (Stay, Reservation).
     */
    public function registerRefund(
        Model $movable,
        float $amount,
        string $method = 'cash',
        ?string $reference = null,
        ?string $notes = null,
    ): CashMovement {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($movable, $amount, $method, $reference, $notes) {
            $activeCashRegister = CashRegister::open()->lockForUpdate()->first();

            if (!$activeCashRegister) {
                throw new BusinessException('No se puede registrar la devolución: no hay una caja abierta. Abra una caja antes de realizar operaciones financieras.');
            }

            $movement = $movable->cashMovements()->create([
                'type' => 'expense', // Es un retiro físico de la caja
                'amount' => $amount, // Valor positivo, pero descontado por CashRegister y Stay lógicamente
                'category' => 'refund',
                'method' => $method,
                'reference' => $reference,
                'notes' => $notes,
                'cash_register_id' => $activeCashRegister->id,
                'created_by' => Auth::id(),
            ]);

            // Sincronizar estado de reserva si aplica
            if ($movable instanceof \App\Models\Reservation) {
                $movable->syncStatus();
            }

            $this->audit->log('refund_registered', 'cash_movements', $movement, null, [
                'amount' => $amount,
                'method' => $method,
                'payable' => class_basename($movable) . '#' . $movable->id,
            ]);

            return $movement;
        });
    }

    /**
     * Registrar un egreso.
     */
    public function registerExpense(
        float $amount,
        string $description,
        string $category,
        string $method = 'cash',
        ?string $reference = null,
        ?string $notes = null,
    ): CashMovement {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($amount, $description, $category, $method, $reference, $notes) {
            $activeCashRegister = CashRegister::open()->lockForUpdate()->first();

            if (!$activeCashRegister) {
                throw new BusinessException('No se puede registrar el egreso: no hay una caja abierta. Abra una caja primero.');
            }

            $movement = CashMovement::create([
                'type' => 'expense',
                'movable_type' => null,
                'movable_id' => null,
                'amount' => $amount,
                'category' => $category,
                'method' => $method,
                'reference' => $reference,
                'notes' => $description . ($notes ? ' | ' . $notes : ''),
                'cash_register_id' => $activeCashRegister->id,
                'created_by' => Auth::id(),
            ]);

            $this->audit->log('expense_registered', 'cash_movements', $movement, null, [
                'amount' => $amount,
                'category' => $category,
                'description' => $description,
            ]);

            return $movement;
        });
    }

    /**
     * Distribuye inteligentemente un pago global entre una colección de entidades (Reservations o Stays).
     *
     * @param \Illuminate\Support\Collection $payables Colección de Reservation o Stay
     * @param float $amount Monto total a distribuir
     * @param string $method Método de pago
     * @param string|null $reference Referencia de pago
     * @param string|null $notes Notas adicionales
     */
    public function distributeIncome(
        \Illuminate\Support\Collection $payables,
        float $amount,
        string $method = 'cash',
        ?string $reference = null,
        ?string $notes = null
    ): void {
        \Illuminate\Support\Facades\DB::transaction(function () use ($payables, $amount, $method, $reference, $notes) {
            $remainingPayment = $amount;
            
            foreach ($payables as $payable) {
                if ($remainingPayment <= 0) break;
                
                $totalCost = 0;
                if ($payable instanceof \App\Models\Reservation) {
                    $totalCost = $payable->total;
                } elseif ($payable instanceof \App\Models\Stay) {
                    $totalCost = $payable->totalAmount() + $payable->totalConsumptions();
                }

                $balance = $totalCost - $payable->totalPaid();
                
                if ($balance <= 0) continue;

                $amountToApply = min($remainingPayment, $balance);

                // Si es la última entidad y aún sobra dinero, lo asignamos todo a ella (overpayment)
                if ($payable->id === $payables->last()->id && $remainingPayment > 0) {
                    $amountToApply = $remainingPayment;
                }

                $this->registerIncome(
                    $payable,
                    $amountToApply,
                    $method,
                    $reference,
                    $notes
                );

                $remainingPayment -= $amountToApply;
            }

            // Si todas estaban pagadas y aún sobra dinero, forzar excedente a la primera
            if ($remainingPayment > 0 && $payables->isNotEmpty()) {
                $this->registerIncome(
                    $payables->first(),
                    $remainingPayment,
                    $method,
                    $reference,
                    $notes . ' (Excedente)'
                );
            }
        });
    }
}
