<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. radiografia_modelos — catalog table, no soft deletes
        Schema::create('radiografia_modelos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100)->unique();
            $table->string('version', 20);
            $table->enum('tipo_estudio', ['rx_torax', 'tc', 'ecografia', 'otro']);
            $table->text('descripcion')->nullable();
            $table->tinyInteger('activo')->default(1);
            $table->timestamps();
        });

        // 2. radiografia_lotes_ingesta
        Schema::create('radiografia_lotes_ingesta', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('usuario_id');
            $table->string('descripcion', 255)->nullable();
            $table->unsignedInteger('total_imagenes')->default(0);
            $table->enum('estado', ['abierto', 'cerrado', 'procesando'])->default('abierto');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('usuario_id')->references('id')->on('users');
            $table->index('usuario_id');
            $table->index('estado');
        });

        // 3. radiografias
        Schema::create('radiografias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_examen')->nullable();
            $table->unsignedBigInteger('id_historia');
            $table->string('dni', 11);
            $table->string('ruta_archivo', 255);
            $table->string('disco', 50)->default('radiology');
            $table->string('mime_type', 100)->default('image/jpeg');
            $table->unsignedInteger('tamanio_bytes')->nullable();
            $table->char('hash_sha256', 64)->nullable();
            $table->enum('tipo_estudio', ['rx_torax', 'tc', 'ecografia', 'otro']);
            $table->date('fecha_estudio');
            $table->enum('estado_ia', ['pendiente', 'procesando', 'completado', 'fallido', 'deshabilitado'])->default('pendiente');
            $table->unsignedTinyInteger('intentos_ia')->default(0);
            $table->text('error_ia')->nullable();
            $table->string('ruta_heatmap', 255)->nullable();
            $table->unsignedBigInteger('id_lote')->nullable();
            $table->tinyInteger('estado')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_examen')->references('id')->on('examenes')->onDelete('set null');
            $table->foreign('id_historia')->references('id')->on('historias');
            $table->foreign('id_lote')->references('id')->on('radiografia_lotes_ingesta')->onDelete('set null');

            $table->index('id_examen');
            $table->index('id_historia');
            $table->index('dni');
            $table->index('estado_ia');
            $table->index('id_lote');
        });

        // 4. radiografia_analisis
        Schema::create('radiografia_analisis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_radiografia')->unique();
            $table->unsignedBigInteger('id_modelo');
            $table->json('resultado_raw')->nullable();
            $table->json('hallazgos')->nullable();
            $table->decimal('confianza_global', 5, 4)->nullable();
            $table->unsignedInteger('tiempo_inferencia_ms')->nullable();
            $table->enum('estado_validacion', ['pendiente', 'aprobado', 'rechazado', 'corregido'])->default('pendiente');
            $table->text('diagnostico_especialista')->nullable();
            $table->unsignedBigInteger('validador_id')->nullable();
            $table->timestamp('fecha_validacion')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_radiografia')->references('id')->on('radiografias')->onDelete('cascade');
            $table->foreign('id_modelo')->references('id')->on('radiografia_modelos');
            $table->foreign('validador_id')->references('id')->on('users')->onDelete('set null');

            $table->index('id_radiografia');
            $table->index('id_modelo');
            $table->index('estado_validacion');
        });

        // 5. radiografia_revisiones
        Schema::create('radiografia_revisiones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_analisis');
            $table->unsignedBigInteger('usuario_id');
            $table->enum('accion', ['vista', 'aprobada', 'rechazada', 'corregida', 'reenviada_ia']);
            $table->text('comentario')->nullable();
            $table->json('datos_anteriores')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_analisis')->references('id')->on('radiografia_analisis')->onDelete('cascade');
            $table->foreign('usuario_id')->references('id')->on('users');

            $table->index('id_analisis');
            $table->index('usuario_id');
        });

        // 6. radiografia_dataset_items
        Schema::create('radiografia_dataset_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_radiografia');
            $table->unsignedBigInteger('id_analisis')->nullable();
            $table->json('etiqueta_correcta')->nullable();
            $table->enum('fuente', ['validacion_especialista', 'ingesta_manual']);
            $table->tinyInteger('incluido_en_entrenamiento')->default(0);
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_radiografia')->references('id')->on('radiografias')->onDelete('cascade');
            $table->foreign('id_analisis')->references('id')->on('radiografia_analisis')->onDelete('set null');

            $table->index('id_radiografia');
            $table->index('id_analisis');
            $table->index('incluido_en_entrenamiento');
        });

        // Seed catalog: radiografia_modelos
        DB::table('radiografia_modelos')->insert([
            [
                'nombre' => 'Mock Driver',
                'version' => '1.0.0',
                'tipo_estudio' => 'rx_torax',
                'descripcion' => 'Driver de simulación para desarrollo y pruebas',
                'activo' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre' => 'CheXNet v1.2 (pendiente)',
                'version' => '1.2.0',
                'tipo_estudio' => 'rx_torax',
                'descripcion' => 'DenseNet-121 entrenado en ChestX-Ray14. Activar cuando el modelo esté disponible.',
                'activo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('radiografia_dataset_items');
        Schema::dropIfExists('radiografia_revisiones');
        Schema::dropIfExists('radiografia_analisis');
        Schema::dropIfExists('radiografias');
        Schema::dropIfExists('radiografia_lotes_ingesta');
        Schema::dropIfExists('radiografia_modelos');
    }
};
