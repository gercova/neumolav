<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Cita;
use App\Models\Exam;
use App\Models\History;
use Database\Seeders\SyntheticClinicalSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RuntimeException;
use Tests\TestCase;

class SyntheticClinicalSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tests_run_against_the_synthetic_database(): void
    {
        $this->assertSame('neumotar_local', config('database.connections.mysql.database'));
        $this->assertSame(config('expert_system.synthetic_database'), config('database.connections.mysql.database'));
    }

    public function test_refuses_any_database_other_than_the_synthetic_one(): void
    {
        config(['expert_system.synthetic_database' => 'neumo_lav_produccion']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("solo puede ejecutarse sobre la BD 'neumo_lav_produccion'");

        (new SyntheticClinicalSeeder)->assertSafeTarget();
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV=production');

        (new SyntheticClinicalSeeder)->assertSafeTarget();
    }

    public function test_does_not_reseed_when_histories_already_exist(): void
    {
        History::factory()->create();
        $histories = History::query()->withTrashed()->count();
        $exams = Exam::query()->withTrashed()->count();

        (new SyntheticClinicalSeeder)->run();

        $this->assertSame($histories, History::query()->withTrashed()->count());
        $this->assertSame($exams, Exam::query()->withTrashed()->count());
    }

    public function test_respiratory_catalog_sizes_and_lengths(): void
    {
        $this->assertCount(20, SyntheticClinicalSeeder::RESPIRATORY_DRUGS);

        foreach (SyntheticClinicalSeeder::CIE10_RESPIRATORY as $diagnostic) {
            $this->assertLessThanOrEqual(50, mb_strlen($diagnostic), $diagnostic);
            $this->assertMatchesRegularExpression('/^[A-Z]\d{2}(\.\d)? /', $diagnostic);
        }

        foreach (SyntheticClinicalSeeder::RESPIRATORY_DRUGS as [$description, $detail]) {
            $this->assertLessThanOrEqual(50, mb_strlen($description), $description);
            $this->assertLessThanOrEqual(100, mb_strlen($detail), $detail);
        }
    }

    public function test_factories_build_consistent_synthetic_records(): void
    {
        $history = History::factory()->create();
        $appointment = Appointment::factory()->create(['id_historia' => $history->id]);
        $exam = Exam::factory()->create(['id_historia' => $history->id]);
        $cita = Cita::factory()->create(['id_historia' => $history->id]);

        $this->assertMatchesRegularExpression('/^99\d{6}$/', $history->dni);
        $this->assertSame($history->dni, $appointment->dni);
        $this->assertSame($history->dni, $exam->dni);
        $this->assertSame($history->id, (int) $cita->id_historia);
        $this->assertMatchesRegularExpression('#^\d{2,3}/\d{2,3}$#', $exam->ta);
        $this->assertEqualsWithDelta((float) $exam->peso / ((float) $exam->talla ** 2), (float) $exam->imc, 0.01);
    }
}
