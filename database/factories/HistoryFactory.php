<?php

namespace Database\Factories;

use App\Models\History;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Synthetic patient (historias). Every value is generated; DNIs start with "99"
 * so a synthetic record can never be mistaken for a real one.
 *
 * Requires the catalog seeders (DatabaseSeeder): tipo_documento, sexo,
 * grupo_sanguineo, grado_instruccion, ocupaciones, ubigeo_distrito, tabaquismo,
 * tipos_atencion.
 *
 * @extends Factory<History>
 */
class HistoryFactory extends Factory
{
    protected $model = History::class;

    /** @var array<int, string> */
    private const UBIGEOS_SAN_MARTIN = ['220901', '220902', '220903', '220904', '220905', '220906', '220907', '220908', '220909', '220910'];

    /**
     * History::__construct() takes no arguments and drops the attributes the
     * base factory passes to `new $model($attributes)`, so fill them here.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function newModel(array $attributes = []): History
    {
        $history = new History;
        $history->fill($attributes);

        return $history;
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake('es_PE');
        $sex = $faker->randomElement(['M', 'F']);
        $isSmoker = $faker->boolean(25);
        $cigarettesPerDay = $isSmoker ? $faker->numberBetween(1, 30) : null;
        $smokingYears = $isSmoker ? $faker->numberBetween(1, 40) : null;

        return [
            'id_td' => 1,
            'dni' => '99'.$faker->unique()->numerify('######'),
            'nombres' => mb_strtoupper($faker->lastName().' '.$faker->lastName().' '.trim($faker->firstName($sex === 'M' ? 'male' : 'female'))),
            'fecha_nacimiento' => $faker->dateTimeBetween('-90 years', '-2 years')->format('Y-m-d'),
            'id_sexo' => $sex,
            'telefono' => '9'.$faker->numerify('########'),
            'email' => $faker->boolean(40) ? $faker->unique()->safeEmail() : null,
            'id_gs' => $faker->numberBetween(1, 9),
            'lugar_nacimiento' => '--',
            'lugar_residencia' => '--',
            'ubigeo_nacimiento' => $faker->randomElement(self::UBIGEOS_SAN_MARTIN),
            'ubigeo_residencia' => $faker->randomElement(self::UBIGEOS_SAN_MARTIN),
            'id_gi' => $faker->numberBetween(1, 9),
            'ocupacion' => 'TRABAJADOR INDEPENDIENTE',
            'id_ocupacion' => 2,
            'id_estado' => $faker->numberBetween(1, 5),
            'cirugias' => $faker->randomElement(['NIEGA', 'Apendicectomía', 'Colecistectomía', 'Cesárea']),
            'transfusiones' => 'NIEGA',
            'traumatismos' => 'NIEGA',
            'hospitalizaciones' => $faker->randomElement(['NIEGA', 'Neumonía hace 2 años', 'Crisis asmática']),
            'drogas' => 'NIEGA',
            'antecedentes' => $faker->randomElement(['NIEGA', 'HTA', 'DM2', 'HTA, DM2', 'Rinitis alérgica']),
            'estadobasal' => $faker->randomElement(['Independiente', 'Disnea mMRC 1', 'Disnea mMRC 2']),
            'medicacion' => $faker->randomElement(['NIEGA', 'Losartán 50 mg', 'Metformina 850 mg', 'Salbutamol a demanda']),
            'animales' => $faker->randomElement(['NIEGA', 'Perro', 'Gato', 'Aves de corral']),
            'consumoagua' => $faker->randomElement(['Potable', 'Hervida', 'Pozo']),
            'alimentacion' => 'Variada',
            'otros' => null,
            'asmabronquial' => $faker->randomElement(['NO', 'NO', 'SI']),
            'epoc' => $faker->randomElement(['NO', 'NO', 'NO', 'SI']),
            'epid' => 'NO',
            'tuberculosis' => $faker->randomElement(['NO', 'NO', 'NO', 'SI, tratada']),
            'cancerpulmon' => 'NO',
            'efusionpleural' => 'NO',
            'neumonias' => $faker->randomElement(['NO', 'NO', 'SI']),
            'tabaquismo' => $isSmoker ? 'SI' : 'NO',
            'id_ct' => $isSmoker ? 1 : 4,
            'cig' => $cigarettesPerDay,
            'aniosfum' => $smokingYears,
            'result' => $isSmoker ? round($cigarettesPerDay * $smokingYears / 20, 2) : null,
            'contactotbc' => $faker->randomElement(['NO', 'NO', 'SI']),
            'exposicionbiomasa' => $faker->randomElement(['NO', 'NO', 'SI, cocina a leña']),
            'motivoconsulta' => $faker->randomElement(['Tos persistente', 'Disnea de esfuerzo', 'Sibilancias', 'Control de asma', 'Chequeo pulmonar']),
            'sintomascardinales' => $faker->randomElement(['Tos, expectoración', 'Disnea, sibilancias', 'Tos seca', 'Dolor torácico']),
            'te' => $faker->numberBetween(1, 30).' días',
            'fi' => 'Insidioso',
            'c' => 'Progresivo',
            'relatocronologico' => 'Paciente sintético refiere cuadro de '.$faker->numberBetween(1, 30).' días de evolución.',
            'id_tipo_atencion' => 1,
            'estado' => true,
        ];
    }
}
