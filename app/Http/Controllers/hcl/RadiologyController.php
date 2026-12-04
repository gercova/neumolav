<?php

namespace App\Http\Controllers\hcl;

use App\Http\Controllers\Controller;
use App\Http\Requests\RadiografiaValidarValidate;
use App\Http\Requests\RadiologyIndexValidate;
use App\Http\Resources\RadiografiaAnalisisResource;
use App\Http\Resources\RadiografiaResource;
use App\Http\Resources\RadiologyPatientResource;
use App\Jobs\AnalyzeRadiographJob;
use App\Models\History;
use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\RadiografiaDatasetItem;
use App\Models\RadiografiaRevision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RadiologyController extends Controller
{
    /** @var array<string, string> */
    private const PRIVATE_FILE_HEADERS = [
        'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        'Pragma' => 'no-cache',
        'X-Content-Type-Options' => 'nosniff',
    ];

    /**
     * Patients with radiographs, server-side paginated, counters via withCount (no N+1).
     */
    public function index(RadiologyIndexValidate $request): JsonResponse
    {
        $search = (string) $request->validated('search', '');

        $patients = History::query()
            ->select(['id', 'dni', 'nombres'])
            ->whereHas('radiografias')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('dni', 'like', "%{$search}%")
                        ->orWhere('nombres', 'like', "%{$search}%");
                });
            })
            ->withCount([
                'radiografias',
                'radiografias as pendientes_count' => fn (Builder $q) => $q->whereIn('estado_ia', [Radiografia::ESTADO_PENDIENTE, Radiografia::ESTADO_PROCESANDO]),
                'radiografias as completadas_count' => fn (Builder $q) => $q->where('estado_ia', Radiografia::ESTADO_COMPLETADO),
                'radiografias as fallidas_count' => fn (Builder $q) => $q->where('estado_ia', Radiografia::ESTADO_FALLIDO),
                'radiografias as omitidas_count' => fn (Builder $q) => $q->where('estado_ia', Radiografia::ESTADO_OMITIDO),
                'radiografias as por_revisar_count' => fn (Builder $q) => $q->whereHas(
                    'analisis',
                    fn (Builder $a) => $a->where('estado_validacion', 'pendiente')
                ),
            ])
            ->withMax('radiografias', 'created_at')
            ->orderByDesc('radiografias_max_created_at')
            ->orderByDesc('id')
            ->paginate((int) $request->validated('per_page', 15))
            ->withQueryString();

        return RadiologyPatientResource::collection($patients)->response();
    }

    /**
     * Radiographs of one patient. AI output is eager loaded only for users allowed to see it.
     */
    public function show(Request $request, History $history): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->query('per_page', 10)));
        $canSeeAiOutput = (bool) $request->user()?->can('radiografia_analizar');

        $radiografias = Radiografia::query()
            ->where('id_historia', $history->id)
            ->when($canSeeAiOutput, fn (Builder $q) => $q->with([
                'analisis.modelo',
                'analisis.validador',
                'analisis.revisiones.usuario',
                'analisis.revisiones.diagnostico',
            ]))
            ->orderByDesc('fecha_estudio')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return RadiografiaResource::collection($radiografias)
            ->additional(['paciente' => [
                'historia_id' => $history->id,
                'dni' => $history->dni,
                'nombres' => $history->nombres,
            ]])
            ->response();
    }

    public function analisis(Radiografia $radiografia): JsonResponse
    {
        $analisis = $radiografia->analisis()
            ->with(['modelo', 'validador', 'revisiones.usuario', 'revisiones.diagnostico'])
            ->first();

        if (! $analisis) {
            return response()->json([
                'status' => false,
                'type' => 'info',
                'message' => 'El análisis aún no está disponible.',
                'estado_ia' => $radiografia->estado_ia,
            ], 404);
        }

        return RadiografiaAnalisisResource::make($analisis)->response();
    }

    /**
     * Re-queue the analysis. The previous AI output is kept as a "reenviada_ia" review snapshot.
     */
    public function reanalizar(Radiografia $radiografia): JsonResponse
    {
        if ($radiografia->estado_ia === Radiografia::ESTADO_PROCESANDO) {
            return response()->json([
                'status' => false,
                'type' => 'warning',
                'message' => 'El análisis ya está en curso.',
            ], 409);
        }

        DB::transaction(function () use ($radiografia): void {
            $analisis = $radiografia->analisis;

            if ($analisis) {
                RadiografiaRevision::create([
                    'id_analisis' => $analisis->id,
                    'usuario_id' => Auth::id(),
                    'accion' => 'reenviada_ia',
                    'datos_anteriores' => $analisis->only([
                        'id_modelo', 'hallazgos', 'calidad', 'confianza_global', 'estado_validacion',
                        'diagnostico_especialista', 'validador_id', 'fecha_validacion',
                    ]),
                ]);
            }

            $radiografia->update([
                'estado_ia' => Radiografia::ESTADO_PENDIENTE,
                'error_ia' => null,
            ]);

            AnalyzeRadiographJob::dispatch($radiografia->id);
        });

        return response()->json([
            'status' => true,
            'type' => 'success',
            'message' => 'Análisis reenviado a la cola.',
            'data' => RadiografiaResource::make($radiografia->fresh()),
        ], 202);
    }

    /**
     * Specialist review of an AI analysis (approve / reject / correct).
     */
    public function revisar(RadiografiaValidarValidate $request, RadiografiaAnalisis $analisis): JsonResponse
    {
        if (! $analisis->radiografia()->exists()) {
            abort(404);
        }

        $validated = $request->validated();

        DB::transaction(function () use ($analisis, $validated, $request): void {
            $snapshot = $analisis->only([
                'estado_validacion', 'diagnostico_especialista', 'validador_id', 'fecha_validacion',
            ]);

            $analisis->update([
                'estado_validacion' => RadiografiaAnalisis::ESTADO_POR_ACCION[$validated['accion']],
                'diagnostico_especialista' => $validated['diagnostico_especialista'] ?? $analisis->diagnostico_especialista,
                'validador_id' => Auth::id(),
                'fecha_validacion' => now(),
            ]);

            RadiografiaRevision::create([
                'id_analisis' => $analisis->id,
                'usuario_id' => Auth::id(),
                'id_diagnostico' => $validated['id_diagnostico'] ?? null,
                'accion' => $validated['accion'],
                'comentario' => $validated['comentario'] ?? null,
                'datos_anteriores' => $snapshot,
            ]);

            if ($request->boolean('marcar_dataset')) {
                RadiografiaDatasetItem::create([
                    'id_radiografia' => $analisis->id_radiografia,
                    'id_analisis' => $analisis->id,
                    'etiqueta_correcta' => $validated['etiqueta_correcta'] ?? null,
                    'fuente' => 'validacion_especialista',
                    'incluido_en_entrenamiento' => false,
                    'notas' => $validated['comentario'] ?? null,
                ]);
            }
        });

        $analisis->load(['modelo', 'validador', 'revisiones.usuario', 'revisiones.diagnostico']);

        return response()->json([
            'status' => true,
            'type' => 'success',
            'message' => 'Revisión registrada correctamente.',
            'data' => RadiografiaAnalisisResource::make($analisis),
        ], 201);
    }

    public function stream(Radiografia $radiografia): StreamedResponse
    {
        return $this->privateFileResponse(
            $radiografia,
            $radiografia->disco,
            $radiografia->ruta_archivo,
            'radiografia'
        );
    }

    public function heatmap(Radiografia $radiografia): StreamedResponse
    {
        if ($radiografia->ruta_heatmap === null) {
            abort(404, 'Mapa de calor no disponible.');
        }

        return $this->privateFileResponse(
            $radiografia,
            (string) config('radiology.disk'),
            $radiografia->ruta_heatmap,
            'mapa-calor'
        );
    }

    private function privateFileResponse(Radiografia $radiografia, string $diskName, string $path, string $prefix): StreamedResponse
    {
        $disk = Storage::disk($diskName);

        if (! $disk->exists($path)) {
            abort(404, 'Archivo no encontrado.');
        }

        Radiografia::logModuleAccess(class_basename(Radiografia::class).':'.$prefix, $radiografia->id);

        $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'img';

        return $disk->response($path, "{$prefix}-{$radiografia->id}.{$extension}", self::PRIVATE_FILE_HEADERS);
    }
}
