<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Número de WhatsApp vinculado en Apachiy desde el que se envían los documentos
     * (código de país + número, solo dígitos).
     */
    public function up(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->string('whatsapp', 15)->nullable()->after('telefono');
        });
    }

    public function down(): void
    {
        Schema::table('empresa', function (Blueprint $table) {
            $table->dropColumn('whatsapp');
        });
    }
};
