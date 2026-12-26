<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\History;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Synthetic follow-up visit (controles).
 *
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_historia' => History::factory(),
            'dni' => fn (array $attributes): string => History::query()->findOrFail($attributes['id_historia'])->dni,
            'sintomas' => fake()->randomElement([
                'Tos seca nocturna, sin fiebre',
                'Disnea de medianos esfuerzos, sibilancias ocasionales',
                'Asintomático respiratorio',
                'Tos productiva con expectoración blanquecina',
                'Rinorrea y congestión nasal',
                'Despertares nocturnos por tos, 2 por semana',
            ]),
            'diagnostico' => 'NO',
            'plan' => fake()->randomElement(['Continuar tratamiento', 'Espirometría de control', 'Rx de tórax', 'Control en 1 mes']),
            'tratamiento' => 'NO',
            'recomendaciones' => fake()->randomElement([null, 'Evitar humo de leña', 'Vacunación antiinfluenza', 'Técnica inhalatoria revisada']),
            'estado' => true,
        ];
    }
}
