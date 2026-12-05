<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Imagen;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithRadiology;
use Tests\TestCase;

class ExamEditImagesTest extends TestCase
{
    use DatabaseTransactions, InteractsWithRadiology;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function createExamForHistory(int $historyId, string $dni): Exam
    {
        $template = Exam::query()->firstOrFail();
        $exam = $template->replicate(['id', 'created_at', 'updated_at', 'deleted_at']);
        $exam->id_historia = $historyId;
        $exam->dni = $dni;
        $exam->save();

        return $exam;
    }

    public function test_edit_view_marks_existing_and_missing_images_properly(): void
    {
        $history = $this->existingHistory();
        $user = $this->userWithPermissions(['examenes', 'examen_crear']);
        $exam = $this->createExamForHistory($history->id, $history->dni);

        $presentPath = "img/pacientes/{$history->dni}/present_rx.jpg";
        Storage::disk('public')->put($presentPath, $this->pngBytes());

        $presentImg = Imagen::create([
            'id_examen' => $exam->id,
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'fecha_examen' => '2025-12-28',
            'imagen' => $presentPath,
        ]);

        $missingImg = Imagen::create([
            'id_examen' => $exam->id,
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'fecha_examen' => '2025-12-29',
            'imagen' => "img/pacientes/{$history->dni}/missing_rx.jpg",
        ]);

        $response = $this->actingAs($user)->get("/admin/exams/edit/{$exam->id}");

        $response->assertOk();

        $content = $response->getContent();
        $this->assertNotFalse($content);

        preg_match('/window\.__EXAM_FORM_STATE__\s*=\s*(.+?);/s', $content, $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $state = json_decode($matches[1], true);
        $this->assertIsArray($state);
        $this->assertCount(2, $state['images']);

        $byId = collect($state['images'])->keyBy('id');

        $this->assertTrue($byId[$presentImg->id]['exists']);
        $this->assertStringContainsString("storage/{$presentPath}", (string) $byId[$presentImg->id]['preview']);
        $this->assertSame('present_rx.jpg', $byId[$presentImg->id]['fileName']);

        $this->assertFalse($byId[$missingImg->id]['exists']);
        $this->assertNull($byId[$missingImg->id]['preview']);
        $this->assertSame('missing_rx.jpg', $byId[$missingImg->id]['fileName']);
    }

    public function test_view_exam_image_endpoint_returns_modal_details_and_existence_flag(): void
    {
        $history = $this->existingHistory();
        $user = $this->userWithPermissions(['examenes']);
        $exam = $this->createExamForHistory($history->id, $history->dni);

        $presentPath = "img/pacientes/{$history->dni}/modal_rx.png";
        Storage::disk('public')->put($presentPath, $this->pngBytes());

        $presentImg = Imagen::create([
            'id_examen' => $exam->id,
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'fecha_examen' => '2025-12-28',
            'imagen' => $presentPath,
        ]);

        $missingImg = Imagen::create([
            'id_examen' => $exam->id,
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'fecha_examen' => '2025-12-29',
            'imagen' => "img/pacientes/{$history->dni}/absent_rx.png",
        ]);

        $this->actingAs($user)
            ->getJson("/admin/exams/viewImg/{$presentImg->id}")
            ->assertOk()
            ->assertJson([
                'id' => $presentImg->id,
                'id_examen' => $exam->id,
                'dni' => $history->dni,
                'fecha_examen' => '2025-12-28',
                'file_name' => 'modal_rx.png',
                'exists' => true,
            ]);

        $this->actingAs($user)
            ->getJson("/admin/exams/viewImg/{$missingImg->id}")
            ->assertOk()
            ->assertJson([
                'id' => $missingImg->id,
                'imagen' => null,
                'file_name' => 'absent_rx.png',
                'exists' => false,
            ]);
    }

    public function test_store_creates_directory_and_saves_uploaded_image_on_public_disk(): void
    {
        config(['radiology.enabled' => false]);

        $history = $this->existingHistory();
        $user = $this->userWithPermissions(['examenes', 'examen_crear']);
        $file = UploadedFile::fake()->image('torax.png', 300, 300);

        $response = $this->actingAs($user)->postJson('/admin/exams/store', [
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'id_tipo' => 1,
            'peso' => '70',
            'talla' => '1.70',
            'imc' => '24.22',
            'img' => [$file],
            'dateImg' => ['2025-12-28'],
        ]);

        $response->assertOk()->assertJson(['status' => true]);

        $saved = Imagen::query()->where('id_historia', $history->id)->latest('id')->first();
        $this->assertNotNull($saved);
        Storage::disk('public')->assertExists($saved->imagen);
    }
}
