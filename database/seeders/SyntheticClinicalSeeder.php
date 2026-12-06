<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Cita;
use App\Models\Diagnostic;
use App\Models\DiagnosticAppointment;
use App\Models\DiagnosticExam;
use App\Models\Drug;
use App\Models\Exam;
use App\Models\History;
use App\Models\MedicationAppointment;
use App\Models\MedicationExam;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fills the LOCAL database (neumotar_local) with synthetic clinical data only.
 * Never reads from production. Refuses to run on any other database or when
 * APP_ENV=production.
 *
 * Prerequisite: migrations + DatabaseSeeder (catalogs). See scripts/setup-local-db.sh.
 *
 * php artisan db:seed --class=SyntheticClinicalSeeder
 */
class SyntheticClinicalSeeder extends Seeder
{
    use WithoutModelEvents;

    public const HISTORIES = 500;

    public const TODAY_APPOINTMENTS = 40;

    public const FAKER_SEED = 20261206;

    public const ADMIN_EMAIL = 'sintetico.admin@neumotar.test';

    /**
     * Respiratory ICD-10 (CIE-10) codes, max 50 chars (diagnosticos.descripcion).
     *
     * @var array<int, string>
     */
    public const CIE10_RESPIRATORY = [
        'J00 Rinofaringitis aguda',
        'J02.9 Faringitis aguda, no especificada',
        'J06.9 Infección aguda de vías respiratorias sup.',
        'J18.9 Neumonía, no especificada',
        'J20.9 Bronquitis aguda, no especificada',
        'J30.4 Rinitis alérgica, no especificada',
        'J32.9 Sinusitis crónica, no especificada',
        'J40 Bronquitis no especificada aguda o crónica',
        'J43.9 Enfisema, no especificado',
        'J44.0 EPOC con infección respiratoria aguda',
        'J44.1 EPOC con exacerbación aguda',
        'J44.9 EPOC, no especificada',
        'J45.0 Asma predominantemente alérgica',
        'J45.9 Asma, no especificada',
        'J46 Estado asmático',
        'J47 Bronquiectasia',
        'J67.9 Neumonitis por hipersensibilidad',
        'J84.1 Enf. pulmonar intersticial con fibrosis',
        'J90 Derrame pleural',
        'J93.9 Neumotórax, no especificado',
        'J96.0 Insuficiencia respiratoria aguda',
        'J96.1 Insuficiencia respiratoria crónica',
        'A15.0 Tuberculosis pulmonar confirmada',
        'A16.2 Tuberculosis pulmonar sin confirmación',
        'C34.9 Tumor maligno de bronquio o pulmón',
        'G47.3 Apnea del sueño',
        'R05 Tos',
        'R06.0 Disnea',
        'U07.1 COVID-19, virus identificado',
    ];

    /**
     * 20 respiratory drugs: [descripcion, detalle, id_presentacion, id_categoria].
     *
     * @var array<int, array{0: string, 1: string, 2: int, 3: int}>
     */
    public const RESPIRATORY_DRUGS = [
        ['Salbutamol 100 mcg', 'Broncodilatador SABA, inhalador 200 dosis', 4, 3],
        ['Budesonida/Formoterol 160/4.5 mcg', 'ICS/LABA, inhalador 120 dosis', 4, 3],
        ['Fluticasona/Salmeterol 250/50 mcg', 'ICS/LABA, inhalador polvo seco', 4, 3],
        ['Tiotropio 18 mcg', 'LAMA, cápsula para inhalación', 2, 3],
        ['Bromuro de ipratropio 20 mcg', 'SAMA, inhalador', 4, 2],
        ['Beclometasona 250 mcg', 'Corticoide inhalado', 4, 3],
        ['Montelukast 10 mg', 'Antileucotrieno', 1, 2],
        ['Prednisona 20 mg', 'Corticoide sistémico', 1, 3],
        ['Amoxicilina/Ác. clavulánico 875/125 mg', 'Antibiótico betalactámico', 1, 2],
        ['Azitromicina 500 mg', 'Macrólido', 1, 2],
        ['Levofloxacino 750 mg', 'Fluoroquinolona', 1, 3],
        ['Claritromicina 500 mg', 'Macrólido', 1, 3],
        ['N-acetilcisteína 600 mg', 'Mucolítico', 6, 2],
        ['Ambroxol 30 mg', 'Mucolítico', 1, 3],
        ['Loratadina 10 mg', 'Antihistamínico', 1, 2],
        ['Mometasona nasal 50 mcg', 'Corticoide intranasal', 7, 3],
        ['Isoniazida 300 mg', 'Antituberculoso', 1, 3],
        ['Rifampicina 300 mg', 'Antituberculoso', 2, 3],
        ['Teofilina 200 mg', 'Metilxantina de liberación prolongada', 1, 3],
        ['Pirfenidona 267 mg', 'Antifibrótico', 2, 4],
    ];

    /** @var array<int, string> */
    private const POSOLOGIES = [
        '2 puff c/12h por 30 días',
        '1 puff c/8h a demanda',
        '1 tab c/24h por 5 días',
        '1 tab c/12h por 7 días',
        '1 cap c/24h por 30 días',
        '1 sobre c/24h por 10 días',
        '2 aplicaciones por fosa nasal c/24h',
    ];

    public function run(): void
    {
        $this->assertSafeTarget();

        if (History::query()->withTrashed()->exists()) {
            $this->command?->warn('neumotar_local ya contiene historias: SyntheticClinicalSeeder no se vuelve a ejecutar. Usa scripts/setup-local-db.sh para recrear la BD.');

            return;
        }

        fake()->seed(self::FAKER_SEED);
        fake('es_PE')->seed(self::FAKER_SEED);

        $diagnosticIds = $this->seedDiagnostics();
        $drugIds = $this->seedDrugs();
        $histories = $this->seedHistories();

        $this->command?->getOutput()->progressStart($histories->count());
        foreach ($histories->chunk(50) as $chunk) {
            DB::transaction(function () use ($chunk, $diagnosticIds, $drugIds): void {
                foreach ($chunk as $history) {
                    $this->seedClinicalRecordsFor($history, $diagnosticIds, $drugIds);
                    $this->command?->getOutput()->progressAdvance();
                }
            });
        }
        $this->command?->getOutput()->progressFinish();

        $this->seedTodayAppointments($histories);
        $this->seedSyntheticAdmin();
        $this->printSummary();
    }

    /**
     * @throws RuntimeException when the target is not the synthetic database
     */
    public function assertSafeTarget(): void
    {
        $expected = (string) config('expert_system.synthetic_database');
        $current = DB::connection()->getDatabaseName();

        if (app()->environment('production')) {
            throw new RuntimeException('SyntheticClinicalSeeder no puede ejecutarse con APP_ENV=production.');
        }

        if ($current !== $expected) {
            throw new RuntimeException("SyntheticClinicalSeeder solo puede ejecutarse sobre la BD '{$expected}' (actual: '{$current}').");
        }
    }

    /**
     * @return Collection<int, int>
     */
    private function seedDiagnostics(): Collection
    {
        return collect(self::CIE10_RESPIRATORY)
            ->map(fn (string $description): int => Diagnostic::query()->firstOrCreate(['descripcion' => $description])->id);
    }

    /**
     * @return Collection<int, int>
     */
    private function seedDrugs(): Collection
    {
        return collect(self::RESPIRATORY_DRUGS)
            ->map(fn (array $drug): int => Drug::query()->firstOrCreate(
                ['descripcion' => $drug[0], 'id_presentacion' => $drug[2]],
                ['detalle' => $drug[1], 'id_categoria' => $drug[3], 'estado' => true],
            )->id);
    }

    /**
     * @return Collection<int, History>
     */
    private function seedHistories(): Collection
    {
        return collect(range(1, self::HISTORIES))->map(function (): History {
            $createdAt = CarbonImmutable::instance(fake()->dateTimeBetween('-3 years', '-1 week'));

            return History::factory()->create([
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        });
    }

    /**
     * ~3 controles (1-5) and ~2 exámenes (0-4) per history, each with 1-2
     * diagnoses and 1-3 drugs, plus one past cita.
     *
     * @param  Collection<int, int>  $diagnosticIds
     * @param  Collection<int, int>  $drugIds
     */
    private function seedClinicalRecordsFor(History $history, Collection $diagnosticIds, Collection $drugIds): void
    {
        $owner = ['id_historia' => $history->id, 'dni' => $history->dni];
        $start = CarbonImmutable::parse($history->created_at);

        foreach (range(1, fake()->numberBetween(1, 5)) as $ignored) {
            $date = $this->dateAfter($start);
            $appointment = Appointment::factory()->create($owner + ['created_at' => $date, 'updated_at' => $date]);

            foreach ($diagnosticIds->random(fake()->numberBetween(1, 2)) as $diagnosticId) {
                DiagnosticAppointment::query()->create($owner + ['id_control' => $appointment->id, 'id_diagnostico' => $diagnosticId]);
            }
            foreach ($drugIds->random(fake()->numberBetween(1, 3)) as $drugId) {
                MedicationAppointment::query()->create($owner + ['id_control' => $appointment->id, 'id_droga' => $drugId, 'descripcion' => fake()->randomElement(self::POSOLOGIES)]);
            }
        }

        $examCount = fake()->numberBetween(0, 4);
        for ($i = 0; $i < $examCount; $i++) {
            $date = $this->dateAfter($start);
            $exam = Exam::factory()->create($owner + ['created_at' => $date, 'updated_at' => $date]);

            foreach ($diagnosticIds->random(fake()->numberBetween(1, 2)) as $diagnosticId) {
                DiagnosticExam::query()->create($owner + ['id_examen' => $exam->id, 'id_diagnostico' => $diagnosticId]);
            }
            foreach ($drugIds->random(fake()->numberBetween(1, 3)) as $drugId) {
                MedicationExam::query()->create($owner + ['id_examen' => $exam->id, 'id_droga' => $drugId, 'descripcion' => fake()->randomElement(self::POSOLOGIES)]);
            }
        }

        $citaDate = $this->dateAfter($start);
        Cita::factory()->create([
            'id_historia' => $history->id,
            'fecha_cita' => $citaDate->toDateString(),
            'id_estado' => 6,
            'created_at' => $citaDate,
            'updated_at' => $citaDate,
        ]);
    }

    /**
     * @param  Collection<int, History>  $histories
     */
    private function seedTodayAppointments(Collection $histories): void
    {
        $today = CarbonImmutable::today();

        $histories->random(self::TODAY_APPOINTMENTS)->values()->each(function (History $history, int $index) use ($today): void {
            Cita::factory()->create([
                'id_historia' => $history->id,
                'fecha_cita' => $today->toDateString(),
                'numero_turno' => $index + 1,
                'id_estado' => fake()->randomElement([1, 2, 6, 7]),
            ]);
        });
    }

    /**
     * Synthetic administrator for local logins and scripts/baseline.sh.
     * A new random password is generated on every run and printed once.
     */
    private function seedSyntheticAdmin(): void
    {
        $password = Str::password(20, symbols: false);

        $user = User::query()->updateOrCreate(['email' => self::ADMIN_EMAIL], [
            'name' => 'Administrador Sintético',
            'username' => 'sintetico_admin',
            'specialty' => 1,
            'password' => Hash::make($password),
        ]);
        $user->syncRoles(['administrador']);

        $this->command?->warn('Usuario local sintético: '.self::ADMIN_EMAIL.'  contraseña: '.$password);
        $this->command?->warn('Guárdala ahora: no se vuelve a mostrar (BASELINE_EMAIL / BASELINE_PASSWORD para scripts/baseline.sh).');
    }

    private function dateAfter(CarbonImmutable $start): CarbonImmutable
    {
        return CarbonImmutable::instance(fake()->dateTimeBetween($start, 'now'));
    }

    private function printSummary(): void
    {
        $this->command?->table(['tabla', 'filas'], collect([
            'historias' => History::query()->count(),
            'controles' => Appointment::query()->count(),
            'control_diagnostico' => DiagnosticAppointment::query()->count(),
            'control_medicacion' => MedicationAppointment::query()->count(),
            'examenes' => Exam::query()->count(),
            'examen_diagnostico' => DiagnosticExam::query()->count(),
            'examen_medicacion' => MedicationExam::query()->count(),
            'citas' => Cita::query()->count(),
        ])->map(fn (int $rows, string $table): array => [$table, $rows])->values()->all());
    }
}
