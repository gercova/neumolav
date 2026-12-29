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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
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
     * "signers" solo se entrega al administrador, que elige qué especialista firma; "signer" es el propuesto.
     *
     * @return array{url: string, phone: string, configured: bool, signer: array{id: int, name: string, cmp: string, rne: string}|null, signers: array<int, array{id: int, name: string, cmp: string, rne: string}>|null}|null
     */
    protected function whatsAppOptions(string $url, Model $record): ?array
    {
        if (! Auth::user()?->can('whatsapp_enviar')) {
            return null;
        }

        $signer = $this->documentSigner($record);
        $details = fn (User $user): array => ['id' => $user->id, 'name' => $user->name, 'cmp' => $user->cmp, 'rne' => $user->rne];

        return [
            'url' => $url,
            'phone' => trim((string) History::withTrashed()->find($record->id_historia)?->telefono, ' _-'),
            'configured' => ! empty(Enterprise::find(1)?->whatsapp),
            'signer' => $signer ? $details($signer) : null,
            'signers' => $this->senderIsAdmin() ? $this->selectableSigners($record)->map($details)->all() : null,
        ];
    }

    /**
     * Profesional que firma si no se elige otro: quien registró el documento o, si no puede firmar,
     * quien lo envía. El administrador nunca firma: sin un autor que pueda hacerlo, debe elegir especialista.
     */
    private function documentSigner(Model $record): ?User
    {
        if ($this->senderIsAdmin()) {
            return $this->selectableSigners($record)->firstWhere('id', $this->authorId($record));
        }

        return $this->responsibleUsers($record)->first(fn (User $user): bool => $user->canSignDocuments());
    }

    private function senderIsAdmin(): bool
    {
        return (bool) Auth::user()?->hasRole('administrador');
    }

    /**
     * Especialistas con nombre, CMP, RNE y firma, más quien registró el documento si también los tiene.
     *
     * @return Collection<int, User>
     */
    private function selectableSigners(Model $record): Collection
    {
        return User::query()
            ->where(fn (Builder $query) => $query
                ->whereHas('roles', fn (Builder $role) => $role->where('name', 'especialista'))
                ->orWhere('id', $this->authorId($record)))
            ->whereDoesntHave('roles', fn (Builder $role) => $role->where('name', 'administrador'))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $user->canSignDocuments())
            ->values();
    }

    /**
     * Profesional del membrete de una receta impresa: el primero con CMP entre quien la registró
     * y quien la imprime. Si es null, el membrete queda en blanco para sellarlo a mano.
     */
    protected function prescriber(Model $record): ?User
    {
        return $this->responsibleUsers($record)->first(fn (User $user): bool => trim((string) $user->cmp) !== '');
    }

    /**
     * @return Collection<int, User> quien registró el documento y el usuario actual, en ese orden
     */
    private function responsibleUsers(Model $record): Collection
    {
        $authorId = $this->authorId($record);

        return collect([$authorId ? User::find($authorId) : null, Auth::user()])->filter()->values();
    }

    private function authorId(Model $record): ?int
    {
        return AuditLog::query()
            ->where(['action' => 'create', 'module' => class_basename($record), 'record_id' => $record->id])
            ->oldest('id')
            ->value('user_id');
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
        $signerId = $request->validated('firmante_id');
        abort_if($signerId && ! $this->senderIsAdmin(), 403, 'Solo el administrador puede elegir quién firma.');

        $signer = $signerId
            ? $this->selectableSigners($record)->firstWhere('id', (int) $signerId)
            : $this->documentSigner($record);
        if (! $signer && $this->senderIsAdmin()) {
            return response()->json([
                'status' => false,
                'code' => 'signer_required',
                'messages' => 'No se envió: seleccione un especialista que tenga CMP, RNE y firma digital.',
            ], 422);
        }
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
