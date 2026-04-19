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
            $table->string('sunat_estado')->default('pendiente')->after('status')->comment('pendiente, aceptado, rechazado, anulado');
            $table->string('sunat_hash')->nullable()->after('sunat_estado');
            $table->string('sunat_pdf_url')->nullable()->after('sunat_hash');
            $table->string('sunat_xml_url')->nullable()->after('sunat_pdf_url');
            $table->string('sunat_cdr_url')->nullable()->after('sunat_xml_url');
            $table->text('sunat_errors')->nullable()->after('sunat_cdr_url');
            $table->string('pse_id')->nullable()->after('sunat_errors')->comment('ID interno del proveedor PSE');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropColumn([
                'sunat_estado',
                'sunat_hash',
                'sunat_pdf_url',
                'sunat_xml_url',
                'sunat_cdr_url',
                'sunat_errors',
                'pse_id'
            ]);
        });
    }
};
