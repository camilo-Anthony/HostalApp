<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type')->default('single'); // single|double|suite|dormitory
            $table->decimal('price_per_night', 10, 2);
            $table->string('status')->default('available'); // available|occupied|cleaning|maintenance
            $table->string('floor')->default('1');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('room_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_maintenances');
        Schema::dropIfExists('rooms');
    }
};
