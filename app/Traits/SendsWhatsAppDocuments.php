<?php

namespace App\Traits;

use App\Exceptions\ApachiyException;
use App\Http\Requests\WhatsAppNumberValidate;
use App\Models\AuditLog;
use App\Models\Enterprise;
use App\Models\History;
use App\Services\ApachiyService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Envío por WhatsApp de los PDF de exámenes, controles, informes y riesgos.
 * El registro debe tener "id" e "id_historia".
 */
trait SendsWhatsAppDocuments
{
    /**
     * Datos que necesitan la alerta de guardado y el modal de detalle para ofrecer el envío.
     *
     * @return array{url: string, phone: string, configured: bool, can_sign: bool}
     */
    protected function whatsAppOptions(string $url, Model $record): array
    {
        return [
            'url' => $url,
            'phone' => trim((string) History::withTrashed()->find($record->id_historia)?->telefono, ' _-'),
            'configured' => ! empty(Enterprise::find(1)?->whatsapp),
            'can_sign' => ! empty(Auth::user()?->firma_digital),
        ];
    }

    protected function sendWhatsAppDocument(
        WhatsAppNumberValidate $request,
        Model $record,
        Response $pdf,
        string $filename,
        string $documentName
    ): JsonResponse {
        $enterprise = Enterprise::findOrFail(1);
        $patient = History::withTrashed()->find($record->id_historia);
        $phone = $request->phone();
        $caption = trim('Hola'.($patient ? ' '.$patient->nombres : '')).", le enviamos su {$documentName}. {$enterprise->nombre_comercial}";

        try {
            $messageId = app(ApachiyService::class)
                ->sendDocument((string) $enterprise->whatsapp, $phone, (string) $pdf->getContent(), $filename, $caption);
        } catch (ApachiyException $e) {
            if ($e->errorCode === ApachiyService::UNCONFIRMED) {
                $this->auditWhatsApp($request, $record, $phone, $filename, 'sin confirmar');
            }

            return response()->json(['status' => false, 'code' => $e->errorCode, 'messages' => $e->getMessage()], $e->status);
        }

        $this->auditWhatsApp($request, $record, $phone, $filename, 'enviado', $messageId);

        return response()->json(['status' => true, 'messages' => "Documento enviado al +{$phone}"]);
    }

    /**
     * Deja constancia de quién envió qué documento clínico y a qué número.
     */
    private function auditWhatsApp(
        WhatsAppNumberValidate $request,
        Model $record,
        string $phone,
        string $filename,
        string $result,
        ?string $messageId = null
    ): void {
        AuditLog::create([
            'action' => 'whatsapp',
            'module' => class_basename($record),
            'record_id' => $record->id,
            'new_data' => json_encode([
                'numero' => $phone,
                'archivo' => $filename,
                'resultado' => $result,
                'mensaje_id' => $messageId,
            ], JSON_UNESCAPED_UNICODE),
            'user_id' => Auth::id(),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
