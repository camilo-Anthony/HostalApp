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
        Schema::table('receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('stay_group_id')->nullable()->after('stay_id');
            $table->foreign('stay_group_id')->references('id')->on('stay_groups')->nullOnDelete();
            
            // Hacer stay_id nullable para permitir recibos solo de grupo
            // Aseguramos de que SQLite no falle usando doctrine/dbal (Laravel 11 lo maneja nativo en SQLite si está configurado, o ignoramos el drop foreign key si no existe).
            // Lo más seguro es sólo hacerlo nullable.
            $table->unsignedBigInteger('stay_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropForeign(['stay_group_id']);
            $table->dropColumn('stay_group_id');
            // Revertir a no nulo (puede fallar si hay nulos, pero es down method)
            $table->unsignedBigInteger('stay_id')->nullable(false)->change();
        });
    }
};
