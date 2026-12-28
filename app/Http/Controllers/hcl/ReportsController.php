<?php

namespace App\Http\Controllers\hcl;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportValidate;
use App\Http\Requests\WhatsAppNumberValidate;
use App\Models\DiagnosticReport;
use App\Models\Enterprise;
use App\Models\History;
use App\Models\Report;
use App\Models\User;
use App\Traits\SendsWhatsAppDocuments;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReportsController extends Controller
{
    use SendsWhatsAppDocuments;

    public function __construct()
    {
        $this->middleware(['auth', 'prevent.back']);
        $this->middleware('permission:informe_acceder')->only('index', 'listHistories');
        $this->middleware('permission:informe_ver')->only('see', 'listReports', 'listOfDiagnosticsByReport', 'viewReportDetail', 'listReportsByDNI');
        $this->middleware('permission:informe_crear')->only('add', 'store');
        $this->middleware('permission:informe_actualizar')->only('edit', 'store');
        $this->middleware('permission:informe_ver|informe_crear|informe_actualizar')->only('sendWhatsApp');
        $this->middleware('permission:informe_borrar')->only('destroy', 'destroyDiagnosticReport');
    }

    public function index(): View
    {
        return view('hcl.reports.index');
    }

    public function listHistories(Request $request): JsonResponse
    {
        $startIndex = $request->input('jtStartIndex', 0);
        $pageSize = $request->input('jtPageSize', 10);
        $search = $request->input('search');
        $query = DB::table('view_active_histories')
            ->when(! empty($search), function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('dni', 'LIKE', "%{$search}%")
                        ->orWhere('nombres', 'LIKE', "%{$search}%");
                });
            });

        $count = (clone $query)->count();
        $records = $query->offset($startIndex)->limit($pageSize)->get();
        $user = auth()->user();
        $permissions = [
            'view_report' => $user->can('informe_ver'),
            'add_report' => $user->can('informe_crear'),
            'view_informe' => $user->can('informe_ver'),
            'add_informe' => $user->can('informe_crear'),
        ];

        $records = $records->map(function ($row) use ($permissions) {
            $row->Permissions = $permissions;
            $row->see_url = route('hcl.reports.see', ['hc' => $row->id]);
            $row->add_url = route('hcl.reports.add', ['hc' => $row->id]);

            return $row;
        });

        return response()->json([
            'Result' => 'OK',
            'Records' => $records,
            'TotalRecordCount' => $count,
        ]);
    }

    public function add(History $hc): View
    {
        return view('hcl.reports.add', compact('hc'));
    }

    public function edit(Report $rp): View
    {
        $hc = History::where('id', $rp->id_historia)->first();

        return view('hcl.reports.edit', compact('hc', 'rp'));
    }

    public function see(History $hc): View
    {
        return view('hcl.reports.see', compact('hc'));
    }

    public function viewReportDetail(Report $rp): JsonResponse
    {
        $hc = History::where('id', $rp->id_historia)->first();
        $dx = DB::select('CALL PA_getDiagnosticByReport(?)', [$rp->id]);

        $whatsapp = $this->whatsAppOptions(route('hcl.reports.whatsapp', $rp->id), $rp);

        return response()->json(compact('rp', 'hc', 'dx', 'whatsapp'), 200);
    }

    public function store(ReportValidate $request): JsonResponse
    {
        $validated = $request->validated();
        $id = $request->input('reportId');
        $diagnostics = $request->input('diagnostic_id');
        // Si no se proporciona un ID, crear nuevo registro
        DB::beginTransaction();
        try {
            $report = Report::updateOrCreate(['id' => $id], $validated);
            $id = $report->id;
            $historia = $report->id_historia;
            $dni = $report->dni;
            // Guardar diagnóstico, medicación y subir imagen si existen
            if ($diagnostics) {
                $this->saveDiagnosis($id, $historia, $dni, $diagnostics);
            }

            DB::commit();

            return response()->json([
                'status' => true,
                'type' => 'success',
                'messages' => $report->wasRecentlyCreated ? 'Se ha añadido un nuevo reporte' : 'Actualizado exitosamente',
                'route' => route('hcl.reports.see', $historia),
                'route_print' => route('hcl.reports.print', $report->id),
                'whatsapp' => $this->whatsAppOptions(route('hcl.reports.whatsapp', $id), $report),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'type' => 'error',
                'messages' => $e->getMessage(),
            ], 500);
        }
    }

    private function saveDiagnosis($id, $historia, $dni, $diagnosticId)
    {
        $data = collect($diagnosticId)->map(function ($diagnosticId) use ($id, $historia, $dni) {
            return [
                'id_informe' => $id,
                'id_historia' => $historia,
                'dni' => $dni,
                'id_diagnostico' => $diagnosticId,
                'created_at' => now(),
            ];
        })->toArray();

        DiagnosticReport::insert($data);

    }

    public function listReports(History $hc): JsonResponse
    {
        $results = DB::select('CALL PA_getReportsByMedicalHistory(?)', [$hc->id]);
        $data = collect($results)->map(function ($item, $index) {
            $user = auth()->user();
            $buttons = '';
            if ($user->can('informe_ver')) {
                $buttons .= sprintf(
                    '<button type="button" class="btn btn-info view-report btn-xs" value="%s"><i class="bi bi-eye"></i> Ver reporte</button>&nbsp;',
                    htmlspecialchars($item->id, ENT_QUOTES, 'UTF-8')
                );
            }
            if ($user->can('informe_actualizar')) {
                $buttons .= sprintf(
                    '<a class="btn btn-warning btn-xs" href="%s"><i class="bi bi-pencil-square"></i> Editar</a>&nbsp;',
                    route('hcl.reports.edit', ['rp' => $item->id]),
                );
            }
            if ($user->can('informe_borrar')) {
                $buttons .= sprintf(
                    '<button type="button" class="btn btn-danger delete-report btn-xs" value="%s"><i class="bi bi-trash"></i> Eliminar</button>&nbsp;',
                    htmlspecialchars($item->id, ENT_QUOTES, 'UTF-8')
                );
            }

            return [
                $index + 1,
                $item->created_at,
                $item->dni,
                $buttons ?: '<span class="text-muted">No autorizado</span>',
            ];
        });

        return response()->json([
            'sEcho' => 1,
            'iTotalRecords' => $data->count(),
            'iTotalDisplayRecords' => $data->count(),
            'aaData' => $data ?? [],
        ], 200);
    }

    public function listReportsByDNI(History $hc): JsonResponse
    {
        $results = DB::select('CALL PA_getReportsByDNI(?)', [$hc->id]);
        $data = collect($results)->map(function ($item, $index) {
            return [
                $index + 1,
                $item->created_at,
                sprintf(
                    '<button type="button" class="btn btn-info view-report btn-xs" value="%s"><i class="bi bi-eye"></i> Ver reporte</button>',
                    $item->id,
                ),
            ];
        });
        $results = [
            'sEcho' => 1,
            'iTotalRecords' => $data->count(),
            'iTotalDisplayRecords' => $data->count(),
            'aaData' => $data ?? [],
        ];

        return response()->json($results, 200);
    }

    public function listOfDiagnosticsByReport(Report $rp): JsonResponse
    {
        $results = DB::select('CALL PA_getDiagnosticByReport(?)', [$rp->id]);
        $data = collect($results)->map(function ($item, $index) {
            return [
                $index + 1,
                $item->diagnostic,
                sprintf(
                    '<button type="button" class="btn btn-danger delete-diagnostic btn-xs" value="%s"><i class="bi bi-trash"></i> Eliminar</button>',
                    $item->id,
                ),
            ];
        });

        $results = [
            'sEcho' => 1,
            'iTotalRecords' => $data->count(),
            'iTotalDisplayRecords' => $data->count(),
            'aaData' => $data ?? [],
        ];

        return response()->json($results, 200);
    }

    public function destroy(Report $rp): JsonResponse
    {
        $rp->delete();

        return response()->json([
            'status' => (bool) $rp,
            'type' => $rp ? 'success' : 'error',
            'messages' => $rp ? 'Se ha eliminado el informe' : 'Algo salió mal, recargue la página he intente de nuevo',
            'route' => route('hcl.reports.see', $rp->id_historia),
        ], 200);
    }

    public function destroyDiagnosticReport(DiagnosticReport $dx): JsonResponse
    {
        $dx->delete();

        return response()->json([
            'status' => (bool) $dx,
            'type' => $dx ? 'success' : 'error',
            'messages' => $dx ? 'El diagnóstico fue eliminado' : 'Recargue la página, algo salió mal',
        ], 200);
    }

    public function printReport(Request $request, Report $rp)
    {
        $hc = DB::select('CALL PA_getMedicalHistoryByReport(?)', [$rp->id]);
        $dx = DB::select('CALL PA_getDiagnosticByReport(?)', [$rp->id]);
        $us = Auth::user() ?? (! empty($rp->id_user) ? User::find($rp->id_user) : null);
        $en = Enterprise::findOrFail(1);
        $withSignature = $request->boolean('signature', false);
        $signatureBase64 = null;
        if ($withSignature && $us && $us->firma_digital && Storage::disk('public')->exists($us->firma_digital)) {
            $mime = Storage::disk('public')->mimeType($us->firma_digital) ?: 'image/png';
            $data = Storage::disk('public')->get($us->firma_digital);
            $signatureBase64 = 'data:'.$mime.';base64,'.base64_encode($data);
        }

        $pdf = PDF::loadView('hcl.reports.pdf', compact('hc', 'dx', 'rp', 'us', 'en', 'withSignature', 'signatureBase64'))
            ->setPaper('a4')
            ->setOptions([
                'margin-top' => 0.5,
                'margin-bottom' => 0.5,
                'margin-left' => 0.5,
                'margin-right' => 0.5,
                'fontDefault' => 'sans-serif',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'chroot' => realpath(base_path()),
            ]);

        return $pdf->stream("informe-neumológico-{$rp->id}.pdf");
    }

    public function sendWhatsApp(WhatsAppNumberValidate $request, Report $rp): JsonResponse
    {
        $request->merge(['signature' => $request->boolean('firma')]);

        return $this->sendWhatsAppDocument($request, $rp, $this->printReport($request, $rp), "informe-neumologico-{$rp->id}.pdf", 'informe neumológico');
    }
}
