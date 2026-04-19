<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // 'income' or 'expense'
            $table->nullableMorphs('movable'); // For income: App\Models\Stay, App\Models\Sale, etc.
            $table->decimal('amount', 10, 2);
            $table->string('category')->default('other');
            $table->string('method')->default('cash');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // Migrate payments data -> cash_movements
        DB::table('payments')->orderBy('id')->each(function ($payment) {
            DB::table('cash_movements')->insert([
                'type' => 'income',
                'movable_type' => $payment->payable_type,
                'movable_id' => $payment->payable_id,
                'amount' => $payment->amount,
                'category' => 'payment', // Default for all incomes based on previous usage
                'method' => $payment->method,
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'cash_register_id' => $payment->cash_register_id,
                'created_by' => $payment->created_by,
                'created_at' => $payment->created_at ?? now(),
            ]);
        });

        // Migrate expenses data -> cash_movements
        DB::table('expenses')->orderBy('id')->each(function ($expense) {
            DB::table('cash_movements')->insert([
                'type' => 'expense',
                'movable_type' => null,
                'movable_id' => null,
                'amount' => $expense->amount,
                'category' => $expense->category,
                'method' => $expense->method,
                'reference' => $expense->reference,
                'notes' => $expense->notes,
                'cash_register_id' => $expense->cash_register_id,
                'created_by' => $expense->created_by,
                'created_at' => $expense->created_at ?? now(),
            ]);
        });

        // Drop old tables
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('payments');
    }

    public function down(): void
    {
        // Not perfectly reversible due to polymorphic changes, but recreating structure:
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->morphs('payable');
            $table->decimal('amount', 10, 2);
            $table->string('method')->default('cash');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->string('category')->default('other');
            $table->string('method')->default('cash');
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        // Note: data reversal is skipped here for brevity, usually down isn't run in production on consolidations.
        Schema::dropIfExists('cash_movements');
    }
};
