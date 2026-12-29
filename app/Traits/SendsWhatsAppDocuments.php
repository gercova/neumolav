<?php

namespace App\Traits;

use App\Exceptions\ApachiyException;
use App\Http\Requests\WhatsAppNumberValidate;
use App\Models\AuditLog;
use App\Models\Enterprise;
use App\Models\History;
use App\Models\User;
use App\Services\ApachiyService;
use Closure;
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
     * Es null si el usuario no tiene permiso para enviar por WhatsApp.
     *
     * @return array{url: string, phone: string, configured: bool, signer: array{name: string, cmp: string, rne: string}|null}|null
     */
    protected function whatsAppOptions(string $url, Model $record): ?array
    {
        if (! Auth::user()?->can('whatsapp_enviar')) {
            return null;
        }

        $signer = $this->documentSigner($record);

        return [
            'url' => $url,
            'phone' => trim((string) History::withTrashed()->find($record->id_historia)?->telefono, ' _-'),
            'configured' => ! empty(Enterprise::find(1)?->whatsapp),
            'signer' => $signer ? ['name' => $signer->name, 'cmp' => $signer->cmp, 'rne' => $signer->rne] : null,
        ];
    }

    /**
     * Profesional que firma: quien registró el documento o, si no puede firmar, quien lo envía.
     * Nunca se completa con credenciales de un tercero.
     */
    private function documentSigner(Model $record): ?User
    {
        $authorId = AuditLog::query()
            ->where(['action' => 'create', 'module' => class_basename($record), 'record_id' => $record->id])
            ->oldest('id')
            ->value('user_id');
        $author = $authorId ? User::find($authorId) : null;
        $sender = Auth::user();

        return match (true) {
            (bool) $author?->canSignDocuments() => $author,
            (bool) $sender?->canSignDocuments() => $sender,
            default => null,
        };
    }

    /**
     * @param  Closure(User): Response  $pdf  genera el PDF firmado por el profesional indicado
     */
    protected function sendWhatsAppDocument(
        WhatsAppNumberValidate $request,
        Model $record,
        Closure $pdf,
        string $filename,
        string $documentName
    ): JsonResponse {
        $signer = $this->documentSigner($record);
        if (! $signer) {
            return response()->json([
                'status' => false,
                'code' => 'signature_missing',
                'messages' => 'No se envió: el documento debe llevar firma y sello. Complete el CMP, el RNE y la firma digital del especialista en Seguridad → Usuarios.',
            ], 422);
        }

        $enterprise = Enterprise::findOrFail(1);
        $patient = History::withTrashed()->find($record->id_historia);
        $phone = $request->phone();
        $caption = trim('Hola'.($patient ? ' '.$patient->nombres : '')).", le enviamos su {$documentName}. {$enterprise->nombre_comercial}";

        try {
            $messageId = app(ApachiyService::class)
                ->sendDocument((string) $enterprise->whatsapp, $phone, (string) $pdf($signer)->getContent(), $filename, $caption);
        } catch (ApachiyException $e) {
            if ($e->errorCode === ApachiyService::UNCONFIRMED) {
                $this->auditWhatsApp($request, $record, $phone, $filename, $signer, 'sin confirmar');
            }

            return response()->json(['status' => false, 'code' => $e->errorCode, 'messages' => $e->getMessage()], $e->status);
        }

        $this->auditWhatsApp($request, $record, $phone, $filename, $signer, 'enviado', $messageId);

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
        User $signer,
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
                'firmante_id' => $signer->id,
                'resultado' => $result,
                'mensaje_id' => $messageId,
            ], JSON_UNESCAPED_UNICODE),
            'user_id' => Auth::id(),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }
}
