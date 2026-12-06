<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\History;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Synthetic physical exam (examenes). Vital signs are strings, as in the real
 * schema (ta "120/80", so2 "96", talla "1.65"). funcionpulmonar mimics free
 * spirometry text; formats are assumptions until profiled (docs/schema-clinico.md).
 *
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $faker = fake();
        $weight = $faker->randomFloat(1, 12, 110);
        $height = $faker->randomFloat(2, 0.9, 1.85);
        $fev1Percent = $faker->numberBetween(35, 110);
        $fvcPercent = $faker->numberBetween(55, 115);
        $ratio = $faker->randomFloat(2, 0.45, 0.88);

        return [
            'id_historia' => History::factory(),
            'dni' => fn (array $attributes): string => History::query()->findOrFail($attributes['id_historia'])->dni,
            'id_tipo' => $faker->randomElement([1, 1, 1, 2]),
            'ta' => $faker->numberBetween(95, 160).'/'.$faker->numberBetween(55, 100),
            'fc' => (string) $faker->numberBetween(55, 115),
            'rf' => (string) $faker->numberBetween(12, 28),
            'so2' => (string) $faker->numberBetween(86, 99),
            'peso' => (string) $weight,
            'talla' => (string) $height,
            'imc' => round($weight / ($height * $height), 2),
            'pym' => 'Piel tibia, hidratada, elástica',
            'typ' => $faker->randomElement([
                'MV pasa bien en ambos campos pulmonares, no ruidos agregados',
                'Sibilancias espiratorias difusas',
                'Crépitos bibasales',
                'MV disminuido en base derecha',
            ]),
            'cv' => 'RCR, buena intensidad, no soplos',
            'abdomen' => 'Blando, depresible, no doloroso',
            'hemolinfopoyetico' => 'No adenopatías',
            'tcs' => 'No edemas',
            'neurologico' => 'LOTEP, sin focalización',
            'hemograma' => '',
            'bioquimico' => '',
            'perfilhepatico' => '',
            'perfilcoagulacion' => '',
            'perfilreumatologico' => '',
            'orina' => '',
            'sangre' => '',
            'esputo' => $faker->randomElement(['', '', 'BK en esputo: negativo']),
            'heces' => '',
            'lcr' => '',
            'citoquimico' => '',
            'adalp' => '',
            'paplp' => '',
            'bclp' => '',
            'cgchlp' => '',
            'cbklp' => '',
            'bkdab' => '',
            'bkcab' => '',
            'cgchab' => '',
            'papab' => '',
            'bcab' => '',
            'pulmon' => $faker->randomElement(['', 'Rx tórax: sin alteraciones', 'Rx tórax: infiltrado intersticial bibasal']),
            'pleurabpp' => '',
            'funcionpulmonar' => $faker->randomElement([
                '',
                "Espirometría: FEV1 {$fev1Percent}%, FVC {$fvcPercent}%, FEV1/FVC {$ratio}",
                "FEV1/FVC {$ratio} post BD, FEV1 {$fev1Percent}% del predicho",
            ]),
            'medicinanuclear' => null,
            'plandiag' => null,
            'plan' => $faker->randomElement(['Control en 1 mes', 'Espirometría post broncodilatador', null]),
            'otros' => null,
            'estado' => true,
        ];
    }
}
