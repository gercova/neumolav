<?php

namespace Tests\Feature\Characterization;

use App\Models\Appointment;
use App\Models\DiagnosticAppointment;
use App\Models\DiagnosticExam;
use App\Models\Drug;
use App\Models\Exam;
use App\Models\MedicationAppointment;
use App\Models\MedicationExam;
use Database\Factories\DiagnosticFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

/**
 * Characterization of the A4/A5 prescription PDFs (DomPDF + stored procedures):
 *   GET /admin/exams/print/{ex}/{format}         ExamsController@printPrescription
 *   GET /admin/appointments/print/{ap}/{format}  AppointmentsController@printPrescription
 * Unknown formats fall back to A5. Requires empresa id=1 (EnterpriseSeeder).
 */
class PrescriptionPrintCharacterizationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function formats(): array
    {
        return [
            'a4' => ['a4', 'A4'],
            'a5' => ['a5', 'A5'],
            'formato desconocido cae a A5' => ['carta', 'A5'],
        ];
    }

    /**
     * @dataProvider formats
     */
    public function test_exam_prescription_renders_inline_pdf(string $format, string $expectedSuffix): void
    {
        $exam = $this->examWithPrescription();

        $response = $this->actingAs($this->clinicianWith(['examenes']))
            ->get("/admin/exams/print/{$exam->id}/{$format}");

        $this->assertInlinePdf($response, "receta-medica-examen-{$exam->id}-{$expectedSuffix}.pdf");
    }

    /**
     * @dataProvider formats
     */
    public function test_appointment_prescription_renders_inline_pdf(string $format, string $expectedSuffix): void
    {
        $appointment = $this->appointmentWithPrescription();

        $response = $this->actingAs($this->clinicianWith(['controles']))
            ->get("/admin/appointments/print/{$appointment->id}/{$format}");

        $this->assertInlinePdf($response, "receta-medica-control-{$appointment->id}-{$expectedSuffix}.pdf");
    }

    public function test_letterhead_shows_the_professional_and_never_fixed_credentials(): void
    {
        $doctor = $this->clinicianWith(['examenes', 'controles']);
        $doctor->update(['cmp' => '71234', 'rne' => '51234']);
        $otherDoctor = $this->clinicianWith(['examenes', 'controles']);
        $otherDoctor->update(['cmp' => '72345', 'rne' => null]);
        $assistant = $this->clinicianWith(['examenes', 'controles']);

        $cases = [
            'autor, aunque imprima otro médico' => [$doctor, $otherDoctor, $doctor, 'CMP: 71234 | RNE: 51234'],
            'quien imprime, si el autor no tiene CMP' => [$assistant, $otherDoctor, $otherDoctor, 'CMP: 72345 | RNE: __________'],
            'en blanco, si ninguno tiene CMP' => [$assistant, $assistant, null, 'CMP: __________ | RNE: __________'],
        ];

        foreach ($cases as $case => [$author, $printer, $expected, $credentials]) {
            $this->actingAs($author);
            $records = ['exams' => $this->examWithPrescription(), 'appointments' => $this->appointmentWithPrescription()];
            $this->actingAs($printer);

            foreach ($records as $module => $record) {
                foreach (['a4', 'a5'] as $format) {
                    $printed = null;
                    View::composer("hcl.{$module}.pdf-{$format}", function ($view) use (&$printed): void {
                        $printed = $view;
                    });
                    $this->get("/admin/{$module}/print/{$record->id}/{$format}")->assertOk();
                    $html = $printed->render();

                    $this->assertStringContainsString($credentials, $html, "{$case} ({$module} {$format})");
                    $this->assertStringContainsString($expected ? e($expected->name) : 'Médico: ____', $html, $case);
                    $this->assertStringNotContainsString('60432', $html);
                    $this->assertStringNotContainsString('39261', $html);
                }
            }
        }
    }

    public function test_a4_and_a5_have_different_page_sizes(): void
    {
        $exam = $this->examWithPrescription();
        $user = $this->clinicianWith(['examenes']);

        $a4 = (string) $this->actingAs($user)->get("/admin/exams/print/{$exam->id}/a4")->getContent();
        $a5 = (string) $this->actingAs($user)->get("/admin/exams/print/{$exam->id}/a5")->getContent();

        $this->assertMatchesRegularExpression('#/MediaBox \[0\.0+ 0\.0+ 595\.28#', $a4);
        $this->assertMatchesRegularExpression('#/MediaBox \[0\.0+ 0\.0+ 419\.53#', $a5);
    }

    public function test_unknown_records_return_404(): void
    {
        $this->actingAs($this->clinicianWith(['examenes', 'controles']));

        $this->get('/admin/exams/print/999999999/a4')->assertNotFound();
        $this->get('/admin/appointments/print/999999999/a5')->assertNotFound();
    }

    public function test_print_requires_module_permission(): void
    {
        $exam = $this->examWithPrescription();

        $this->actingAs($this->clinicianWith(['controles']))
            ->get("/admin/exams/print/{$exam->id}/a4")
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/exams/print/1/a4')->assertRedirect('/login');
        $this->get('/admin/appointments/print/1/a5')->assertRedirect('/login');
    }

    private function assertInlinePdf(TestResponse $response, string $fileName): void
    {
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('inline; filename='.$fileName, $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());
    }

    private function examWithPrescription(): Exam
    {
        $patient = $this->syntheticPatient();
        $owner = ['id_historia' => $patient->id, 'dni' => $patient->dni];
        $exam = Exam::factory()->create($owner);
        DiagnosticExam::query()->create($owner + ['id_examen' => $exam->id, 'id_diagnostico' => DiagnosticFactory::new()->create()->id]);
        MedicationExam::query()->create($owner + ['id_examen' => $exam->id, 'id_droga' => Drug::query()->value('id'), 'descripcion' => '2 puff c/12h']);

        return $exam;
    }

    private function appointmentWithPrescription(): Appointment
    {
        $patient = $this->syntheticPatient();
        $owner = ['id_historia' => $patient->id, 'dni' => $patient->dni];
        $appointment = Appointment::factory()->create($owner);
        DiagnosticAppointment::query()->create($owner + ['id_control' => $appointment->id, 'id_diagnostico' => DiagnosticFactory::new()->create()->id]);
        MedicationAppointment::query()->create($owner + ['id_control' => $appointment->id, 'id_droga' => Drug::query()->value('id'), 'descripcion' => '1 tab c/24h']);

        return $appointment;
    }
}
