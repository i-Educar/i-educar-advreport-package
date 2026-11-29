<?php

namespace iEducar\Packages\AdvancedReports\Services;

use iEducar\Packages\AdvancedReports\Models\AdvancedReportsDocument;
use Illuminate\Http\Request;

/**
 * Emite metadados de autenticidade (código + URL + QR + HMAC) no padrão AR
 * para qualquer PDF do pacote — inclusive relatórios gerenciais.
 */
final class DocumentEmissionSupport
{
    /**
     * @param  array<string,mixed>  $payload
     * @return array{
     *   issuedAt:string,
     *   validationCode:string,
     *   validationUrl:string,
     *   qrDataUri:?string,
     *   issuerName:?string,
     *   issuerRole:?string
     * }
     */
    public function emitir(string $type, array $payload, ?Request $request = null): array
    {
        $signing = app(DocumentSigningService::class);
        $issuedAt = now();
        $issuedAtIso = DocumentSigningService::issuedAtForMac($issuedAt);
        $code = $signing->generateCode(8);
        $url = $signing->validationUrl($code);
        $qr = null;
        if (class_exists(QrCodeService::class)) {
            try {
                $qr = app(QrCodeService::class)->pngDataUri($url, 4);
            } catch (\Throwable) {
                $qr = null;
            }
        }

        $payloadToStore = array_merge($payload, ['validation_url' => $url]);
        $mac = $signing->mac($code, $type, $issuedAtIso, $payloadToStore);

        AdvancedReportsDocument::query()->create([
            'code' => $code,
            'type' => $type,
            'issued_at' => $issuedAt,
            'issued_by_user_id' => auth()->id(),
            'issued_ip' => $request?->ip(),
            'issued_user_agent' => substr((string) ($request?->userAgent() ?? ''), 0, 255),
            'version' => DocumentSigningService::VERSION,
            'mac' => $mac,
            'payload' => $payloadToStore,
        ]);

        $issuer = auth()->user();

        return [
            'issuedAt' => $issuedAt->format('d/m/Y H:i'),
            'validationCode' => $code,
            'validationUrl' => $url,
            'qrDataUri' => $qr,
            'issuerName' => $issuer ? (string) ($issuer->name ?? $issuer->nome ?? '') : null,
            'issuerRole' => null,
        ];
    }
}
