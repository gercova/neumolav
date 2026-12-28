<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historias', function (Blueprint $table) {
            $table->boolean('pre_registro')->default(false)->after('estado')->index();
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('id_historia')->nullable()->after('id')->constrained('historias')->nullOnDelete();
        });

        $this->createActiveHistoriesView(true);
    }

    public function down(): void
    {
        $this->createActiveHistoriesView(false);

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_historia');
        });

        Schema::table('historias', function (Blueprint $table) {
            $table->dropColumn('pre_registro');
        });
    }

    private function createActiveHistoriesView(bool $withPreRegistration): void
    {
        $column = $withPreRegistration ? ', h.pre_registro AS pre_registro' : '';

        DB::statement("
            CREATE OR REPLACE VIEW view_active_histories AS
            SELECT
                CAST(h.created_at AS DATE) AS fecha,
                h.dni AS dni,
                UCASE(h.nombres) AS nombres,
                h.fecha_nacimiento AS fecha_nacimiento,
                YEAR(CURDATE()) - YEAR(h.fecha_nacimiento) -
                (RIGHT(CURDATE(), 5) < RIGHT(h.fecha_nacimiento, 5)) AS edad,
                s.descripcion AS sexo,
                h.id AS id
                {$column}
            FROM historias h
            JOIN sexo s ON h.id_sexo = s.id
            WHERE h.deleted_at IS NULL
              AND h.estado = '1'
            ORDER BY h.id DESC
        ");
    }
};
