<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stay_id')->nullable();
            
            $table->string('type')->default('boleta'); // boleta, factura
            $table->string('series', 10);
            $table->integer('number');
            
            $table->string('client_name');
            $table->string('client_document')->nullable(); // DNI or RUC
            $table->string('client_address')->nullable();
            
            $table->decimal('total_amount', 10, 2);
            $table->string('status')->default('issued'); // issued, annulled
            
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('issued_at')->nullable();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
