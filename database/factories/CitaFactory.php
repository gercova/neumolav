<?php

namespace Database\Factories;

use App\Models\Cita;
use App\Models\History;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Synthetic appointment (citas).
 *
 * @extends Factory<Cita>
 */
class CitaFactory extends Factory
{
    protected $model = Cita::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_historia'       => History::factory(),
            'id_tipo_atencion'  => fake()->numberBetween(1, 3),
            'fecha_cita'        => fake()->dateTimeBetween('-1 year', '+1 month')->format('Y-m-d'),
            'hora_cita'         => null,
            'numero_turno'      => fake()->numberBetween(1, 40),
            'motivo'            => 'Consulta general',
            'id_estado'         => fake()->randomElement([1, 2, 6, 6, 6, 7]),
        ];
    }
}
