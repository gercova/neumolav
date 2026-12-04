<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiografias', function (Blueprint $table) {
            $table->unsignedBigInteger('id_imagen')->nullable()->after('id_examen');
            $table->unique('id_imagen');
            $table->foreign('id_imagen')->references('id')->on('imagenes')->nullOnDelete();
        });

        DB::statement("ALTER TABLE radiografias MODIFY estado_ia ENUM('pendiente','procesando','completado','fallido','omitido','deshabilitado') NOT NULL DEFAULT 'pendiente'");

        Schema::table('radiografia_analisis', function (Blueprint $table) {
            $table->json('calidad')->nullable()->after('hallazgos');
            $table->string('id_solicitud_ia', 64)->nullable()->after('tiempo_inferencia_ms');
        });

        Schema::table('radiografia_revisiones', function (Blueprint $table) {
            $table->unsignedBigInteger('id_diagnostico')->nullable()->after('usuario_id');
            $table->foreign('id_diagnostico')->references('id')->on('diagnosticos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('radiografia_revisiones', function (Blueprint $table) {
            $table->dropForeign(['id_diagnostico']);
            $table->dropColumn('id_diagnostico');
        });

        Schema::table('radiografia_analisis', function (Blueprint $table) {
            $table->dropColumn(['calidad', 'id_solicitud_ia']);
        });

        DB::table('radiografias')->where('estado_ia', 'omitido')->update(['estado_ia' => 'fallido']);
        DB::statement("ALTER TABLE radiografias MODIFY estado_ia ENUM('pendiente','procesando','completado','fallido','deshabilitado') NOT NULL DEFAULT 'pendiente'");

        Schema::table('radiografias', function (Blueprint $table) {
            $table->dropForeign(['id_imagen']);
            $table->dropUnique(['id_imagen']);
            $table->dropColumn('id_imagen');
        });
    }
};
