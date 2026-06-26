<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stays', function (Blueprint $table) {
            $table->index('status');
            $table->index('estimated_checkout_at');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->index('status');
            $table->index('check_in_date');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->index('status');
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->index('status');
            $table->index('issued_at');
        });
        
        Schema::table('cash_movements', function (Blueprint $table) {
            $table->index('created_at');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stays', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['estimated_checkout_at']);
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['check_in_date']);
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['issued_at']);
        });

        Schema::table('cash_movements', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['type']);
        });
    }
};
