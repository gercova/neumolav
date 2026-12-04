<?php

namespace Tests\Feature;

use App\Contracts\RadiologyAiClientInterface;
use App\Jobs\AnalyzeRadiographJob;
use App\Models\Exam;
use App\Models\Imagen;
use App\Models\Radiografia;
use App\Models\User;
use App\Services\Radiology\GuzzleRadiologyAiClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithRadiology;
use Tests\TestCase;

class ExamStoreRadiologyTest extends TestCase
{
    use DatabaseTransactions, InteractsWithRadiology;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        Storage::fake('radiology');
    }

    public function test_store_with_flag_off_behaves_as_before_and_queues_nothing(): void
    {
        config(['radiology.enabled' => false]);
        Queue::fake();

        $response = $this->storeExam([UploadedFile::fake()->image('rx.png', 600, 600)]);

        $response->assertOk()->assertJson(['status' => true, 'type' => 'success']);
        $exam = $this->latestExamFor($response);
        $this->assertSame(1, Imagen::query()->where('id_examen', $exam->id)->count());
        $this->assertSame(0, Radiografia::query()->where('id_examen', $exam->id)->count());
        Queue::assertNothingPushed();
    }

    public function test_store_with_flag_on_registers_image_and_queues_analysis_on_radiology_queue(): void
    {
        $this->enableRadiology();
        Queue::fake();

        $response = $this->storeExam([UploadedFile::fake()->image('rx.png', 600, 600)]);

        $response->assertOk()->assertJson(['status' => true]);
        $exam = $this->latestExamFor($response);
        $radiografia = Radiografia::query()->where('id_examen', $exam->id)->sole();
        $this->assertSame(Radiografia::ESTADO_PENDIENTE, $radiografia->estado_ia);
        $this->assertNotNull($radiografia->id_imagen);
        $this->assertSame('public', $radiografia->disco);

        Queue::assertPushedOn('radiology', AnalyzeRadiographJob::class, function (AnalyzeRadiographJob $job) use ($radiografia): bool {
            return $job->radiografiaId === $radiografia->id && $job->connection === 'radiology' && $job->afterCommit === true;
        });
    }

    public function test_store_with_flag_on_marks_non_image_files_as_omitted_without_queueing(): void
    {
        $this->enableRadiology();
        Queue::fake();

        $response = $this->storeExam([UploadedFile::fake()->create('informe.pdf', 10, 'application/pdf')]);

        $response->assertOk()->assertJson(['status' => true]);
        $exam = $this->latestExamFor($response);
        $this->assertSame(Radiografia::ESTADO_OMITIDO, Radiografia::query()->where('id_examen', $exam->id)->sole()->estado_ia);
        Queue::assertNothingPushed();
    }

    public function test_store_succeeds_when_ai_service_is_down(): void
    {
        $this->enableRadiology();
        config(['radiology.queue_connection' => 'sync']);
        $this->app->instance(RadiologyAiClientInterface::class, new GuzzleRadiologyAiClient(
            new Client(['handler' => HandlerStack::create(new MockHandler([
                new ConnectException('Connection refused', new PsrRequest('POST', '/analyze')),
            ]))]),
            'secret'
        ));

        $response = $this->storeExam([UploadedFile::fake()->image('rx.png', 600, 600)]);

        $response->assertOk()->assertJson([
            'status' => true,
            'type' => 'success',
            'message' => 'Se ha añadido un nuevo examen',
        ]);
        $exam = $this->latestExamFor($response);
        $radiografia = Radiografia::query()->where('id_examen', $exam->id)->sole();
        $this->assertSame(Radiografia::ESTADO_FALLIDO, $radiografia->estado_ia);
        $this->assertNotNull($radiografia->error_ia);
    }

    public function test_store_succeeds_when_radiology_registration_throws(): void
    {
        $this->enableRadiology();
        config(['radiology.accepted_mimes' => null]);
        Queue::fake();

        $response = $this->storeExam([UploadedFile::fake()->image('rx.png', 600, 600)]);

        $response->assertOk()->assertJson(['status' => true]);
        Queue::assertNothingPushed();
    }

    public function test_store_without_images_does_not_touch_radiology(): void
    {
        $this->enableRadiology();
        Queue::fake();

        $response = $this->storeExam([]);

        $response->assertOk()->assertJson(['status' => true]);
        $this->assertSame(0, Radiografia::query()->where('id_examen', $this->latestExamFor($response)->id)->count());
        Queue::assertNothingPushed();
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeExam(array $images): TestResponse
    {
        $history = $this->existingHistory();
        $payload = [
            'id_historia' => $history->id,
            'dni' => $history->dni,
            'id_tipo' => 1,
            'peso' => '70',
            'talla' => '1.70',
        ];

        if ($images !== []) {
            $payload['img'] = $images;
            $payload['dateImg'] = array_fill(0, count($images), now()->toDateString());
        }

        return $this->actingAs($this->examCreator())->post('/admin/exams/store', $payload);
    }

    private function examCreator(): User
    {
        return $this->userWithPermissions(['examenes', 'examen_crear']);
    }

    private function latestExamFor(TestResponse $response): Exam
    {
        preg_match('#/print/(\d+)/a4#', (string) $response->json('print_a4'), $m);

        return Exam::findOrFail((int) ($m[1] ?? 0));
    }
}
