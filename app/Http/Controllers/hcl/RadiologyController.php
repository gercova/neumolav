<?php

namespace App\Http\Controllers\hcl;

use App\Http\Controllers\Controller;
use App\Http\Requests\RadiografiaUploadValidate;
use App\Http\Requests\RadiografiaValidarValidate;
use App\Http\Resources\RadiografiaAnalisisResource;
use App\Http\Resources\RadiografiaResource;
use App\Jobs\AnalyzeRadiographJob;
use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\RadiografiaDatasetItem;
use App\Models\RadiografiaLoteIngesta;
use App\Models\RadiografiaRevision;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RadiologyController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'prevent.back']);
        $this->middleware('permission:radiografias')->only(['index', 'ingesta']);
        $this->middleware('permission:radiografia_ver')->only(['show', 'analisis', 'stream', 'heatmap']);
        $this->middleware('permission:radiografia_analizar')->only(['reanalizar']);
        $this->middleware('permission:radiografia_validar')->only(['validar']);
        $this->middleware('permission:radiografia_ingesta')->only(['upload', 'vincular', 'crearLote', 'cerrarLote']);
    }

    /**
     * Paginated list grouped by patient.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));

        $records = DB::table('radiografias as r')
            ->join('historias as h', 'r.id_historia', '=', 'h.id')
            ->whereNull('r.deleted_at')
            ->select([
                'h.id as historia_id',
                'h.dni',
                'h.nombres',
                DB::raw('COUNT(r.id) as total_radiografias'),
                DB::raw("SUM(CASE WHEN r.estado_ia = 'completado' THEN 1 ELSE 0 END) as completadas"),
                DB::raw("SUM(CASE WHEN r.estado_ia = 'pendiente' THEN 1 ELSE 0 END) as pendientes"),
                DB::raw("SUM(CASE WHEN r.estado_ia = 'fallido' THEN 1 ELSE 0 END) as fallidas"),
                DB::raw('MAX(r.created_at) as ultima_fecha'),
            ])
            ->groupBy('h.id', 'h.dni', 'h.nombres')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('h.dni', 'like', "%{$search}%")
                        ->orWhere('h.nombres', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('ultima_fecha')
            ->paginate($perPage);

        return response()->json([
            'data' => $records->items(),
            'meta' => [
                'current_page' => $records->currentPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
                'last_page' => $records->lastPage(),
            ],
        ]);
    }

    /**
     * Radiographs for a specific patient (historia).
     */
    public function show(int $historiaId, Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->input('per_page', 10)));

        $paginator = Radiografia::with(['analisis.modelo', 'analisis.revisiones.usuario'])
            ->where('id_historia', $historiaId)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json([
            'data' => RadiografiaResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Upload a radiology image to the private disk.
     */
    public function upload(RadiografiaUploadValidate $request): JsonResponse
    {
        $historia = DB::table('historias')->where('id', $request->id_historia)->first();
        $dni = $historia ? (string) $historia->dni : 'sin_dni';

        $file = $request->file('archivo');
        $uuid = (string) Str::uuid();
        $ext = $file->getClientOriginalExtension();
        $subDir = "pacientes/{$dni}";
        $nombre = "{$uuid}.{$ext}";

        $file->storeAs($subDir, $nombre, 'radiology');

        $ruta = "{$subDir}/{$nombre}";
        $sha256 = hash_file('sha256', $file->getRealPath());
        $mimeType = $file->getMimeType() ?? $file->getClientMimeType();

        $radiografia = Radiografia::create([
            'id_historia' => $request->id_historia,
            'id_examen' => $request->id_examen,
            'dni' => $dni,
            'ruta_archivo' => $ruta,
            'disco' => 'radiology',
            'mime_type' => $mimeType,
            'tamanio_bytes' => $file->getSize(),
            'hash_sha256' => $sha256,
            'tipo_estudio' => $request->tipo_estudio,
            'fecha_estudio' => $request->fecha_estudio,
            'estado_ia' => 'pendiente',
            'intentos_ia' => 0,
            'id_lote' => $request->id_lote,
            'estado' => true,
        ]);

        return response()->json(RadiografiaResource::make($radiografia), 201);
    }

    /**
     * Authenticated streaming of a radiology image.
     */
    public function stream(Radiografia $radiografia): StreamedResponse
    {
        if (! Storage::disk($radiografia->disco)->exists($radiografia->ruta_archivo)) {
            abort(404, 'Archivo no encontrado.');
        }

        return response()->stream(
            function () use ($radiografia): void {
                $stream = Storage::disk($radiografia->disco)->readStream($radiografia->ruta_archivo);
                fpassthru($stream);
                fclose($stream);
            },
            200,
            [
                'Content-Type' => $radiografia->mime_type,
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'inline',
            ]
        );
    }

    /**
     * Authenticated streaming of an AI-generated heatmap.
     */
    public function heatmap(Radiografia $radiografia): StreamedResponse
    {
        if (! $radiografia->ruta_heatmap) {
            abort(404, 'Heatmap no disponible para esta radiografía.');
        }

        if (! Storage::disk($radiografia->disco)->exists($radiografia->ruta_heatmap)) {
            abort(404, 'Archivo de heatmap no encontrado.');
        }

        return response()->stream(
            function () use ($radiografia): void {
                $stream = Storage::disk($radiografia->disco)->readStream($radiografia->ruta_heatmap);
                fpassthru($stream);
                fclose($stream);
            },
            200,
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Disposition' => 'inline',
            ]
        );
    }

    /**
     * Return the AI analysis for a radiograph.
     */
    public function analisis(Radiografia $radiografia): JsonResponse
    {
        $radiografia->load(['analisis.modelo', 'analisis.revisiones.usuario']);

        if (! $radiografia->analisis) {
            return response()->json(['message' => 'Análisis no disponible para esta radiografía.'], 404);
        }

        return response()->json(RadiografiaAnalisisResource::make($radiografia->analisis));
    }

    /**
     * Specialist validates (approves / rejects / corrects) an AI analysis.
     */
    public function validar(RadiografiaValidarValidate $request, RadiografiaAnalisis $analisis): JsonResponse
    {
        $datosAnteriores = $analisis->toArray();

        $analisis->update([
            'estado_validacion' => $request->accion,
            'diagnostico_especialista' => $request->diagnostico_especialista,
            'validador_id' => Auth::id(),
            'fecha_validacion' => now(),
        ]);

        RadiografiaRevision::create([
            'id_analisis' => $analisis->id,
            'accion' => $request->accion,
            'comentario' => $request->comentario,
            'usuario_id' => Auth::id(),
            'datos_snap' => $datosAnteriores,
        ]);

        if ($request->boolean('marcar_dataset') && $request->has('etiqueta_dataset')) {
            RadiografiaDatasetItem::create([
                'id_radiografia' => $analisis->id_radiografia,
                'id_lote' => null,
                'etiqueta' => $request->etiqueta_dataset,
                'incluido_en_entrenamiento' => false,
            ]);
        }

        Log::info('Radiografía validada', [
            'analisis_id' => $analisis->id,
            'accion' => $request->accion,
            'usuario_id' => Auth::id(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Validación registrada correctamente.',
        ]);
    }

    /**
     * Re-queue a radiograph for AI analysis.
     */
    public function reanalizar(Radiografia $radiografia): JsonResponse
    {
        if (! config('radiology.enabled')) {
            return response()->json(['message' => 'El módulo de IA de radiología está deshabilitado.'], 503);
        }

        if ($radiografia->estado_ia === 'procesando') {
            return response()->json(['message' => 'El análisis ya está en curso.'], 409);
        }

        $radiografia->update([
            'estado_ia' => 'pendiente',
            'error_ia' => null,
        ]);

        AnalyzeRadiographJob::dispatch($radiografia->id);

        return response()->json([
            'status' => true,
            'message' => 'Análisis re-encolado correctamente.',
        ]);
    }

    /**
     * Link pre-uploaded radiographs to an exam.
     */
    public function vincular(Request $request): JsonResponse
    {
        $request->validate([
            'radiografias_ids' => 'required',
            'id_examen' => 'required|integer|exists:examenes,id',
        ]);

        $ids = array_values(array_filter(
            array_map('intval', (array) $request->input('radiografias_ids')),
            fn (int $v): bool => $v > 0
        ));
        $examId = (int) $request->id_examen;

        $updated = Radiografia::query()
            ->whereIn('id', $ids)
            ->whereNull('id_examen')
            ->update(['id_examen' => $examId]);

        return response()->json([
            'status' => true,
            'vinculadas' => $updated,
            'message' => "{$updated} radiografía(s) vinculada(s) al examen.",
        ]);
    }

    /**
     * Render the ingesta (batch upload) view.
     */
    public function ingesta(): View
    {
        return view('hcl.radiology.ingesta');
    }

    /**
     * Create an open ingestion batch.
     */
    public function crearLote(Request $request): JsonResponse
    {
        $request->validate([
            'descripcion' => 'nullable|string|max:255',
        ]);

        $lote = RadiografiaLoteIngesta::create([
            'descripcion' => $request->input('descripcion'),
            'usuario_id' => Auth::id(),
            'estado' => 'abierto',
        ]);

        return response()->json([
            'status' => true,
            'lote' => $lote->only(['id', 'descripcion', 'estado', 'created_at']),
        ], 201);
    }

    /**
     * Close a batch and dispatch analysis jobs for all pending rx_torax radiographs in it.
     */
    public function cerrarLote(RadiografiaLoteIngesta $lote): JsonResponse
    {
        if ($lote->estado !== 'abierto') {
            return response()->json(['message' => 'El lote ya está cerrado.'], 409);
        }

        $lote->update(['estado' => 'cerrado']);

        $aiStudyTypes = config('radiology.ai_enabled_study_types', []);

        $dispatched = 0;

        if (config('radiology.enabled') && ! empty($aiStudyTypes)) {
            Radiografia::query()
                ->where('id_lote', $lote->id)
                ->whereIn('tipo_estudio', $aiStudyTypes)
                ->where('estado_ia', 'pendiente')
                ->pluck('id')
                ->each(function (int $radId) use (&$dispatched): void {
                    AnalyzeRadiographJob::dispatch($radId);
                    $dispatched++;
                });
        }

        return response()->json([
            'status' => true,
            'message' => 'Lote cerrado. Análisis encolados: '.$dispatched,
            'dispatched' => $dispatched,
        ]);
    }
}
