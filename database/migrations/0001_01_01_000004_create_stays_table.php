<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stay_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        Schema::create('stays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('stay_group_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_dni');
            $table->string('guest_name');
            $table->string('guest_phone')->nullable();
            $table->string('room_number_snapshot');
            $table->decimal('price_per_night', 10, 2);
            $table->dateTime('check_in_at');
            $table->dateTime('estimated_checkout_at');
            $table->dateTime('actual_checkout_at')->nullable();
            $table->string('status')->default('active'); // active|finished|overdue
            $table->text('observations')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stay_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stay_id')->constrained()->cascadeOnDelete();
            $table->dateTime('previous_checkout_at');
            $table->dateTime('new_checkout_at');
            $table->text('reason')->nullable();
            $table->foreignId('extended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stay_extensions');
        Schema::dropIfExists('stays');
        Schema::dropIfExists('stay_groups');
    }
};
