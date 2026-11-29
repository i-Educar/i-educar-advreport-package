<?php

namespace iEducar\Packages\AdvancedReports\Services;

use Throwable;

/**
 * Encaminha PDFs assináveis do Relatórios Avançados ao LibreSign
 * (via AssinaturaOrquestrador), quando o módulo de assinatura digital está ativo.
 */
final class DigitalSignatureIntegration
{
    public function ativo(): bool
    {
        if (! (bool) config('advanced-reports.assinatura_digital.habilitado', true)) {
            return false;
        }

        if (! class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)) {
            return false;
        }

        try {
            return app(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)->disponivel();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Extrai signatários institucionais já usados nas views (authorities + emissor).
     * Não inclui responsável legal / pais (não são contas LibreSign).
     *
     * @param  array<string,mixed>  $data
     * @return list<array{nome:string,cargo:string}>
     */
    public function extrairAssinaturas(array $data): array
    {
        if (! empty($data['digitalSigners']) && is_array($data['digitalSigners'])) {
            $out = [];
            foreach ($data['digitalSigners'] as $s) {
                if (! is_array($s)) {
                    continue;
                }
                $nome = trim((string) ($s['nome'] ?? $s['name'] ?? $s['displayName'] ?? ''));
                $cargo = trim((string) ($s['cargo'] ?? $s['role'] ?? 'Signatário'));
                if ($nome === '' && $cargo === '') {
                    continue;
                }
                $out[] = array_filter([
                    'nome' => $nome,
                    'cargo' => $cargo !== '' ? $cargo : 'Signatário',
                    'codigo_validacao' => trim((string) ($s['codigo_validacao'] ?? '')) ?: null,
                    'url_validacao' => trim((string) ($s['url_validacao'] ?? '')) ?: null,
                    'user_id' => (($uid = (int) ($s['user_id'] ?? 0)) > 0) ? $uid : null,
                    'login' => trim((string) ($s['login'] ?? '')) ?: null,
                ], static fn ($v) => $v !== null && $v !== '');
            }

            return $out;
        }

        $out = [];
        $authorities = is_array($data['authorities'] ?? null) ? $data['authorities'] : [];

        $sec = is_array($authorities['secretary'] ?? null) ? $authorities['secretary'] : [];
        $secName = trim((string) ($sec['name'] ?? $sec['nome'] ?? ''));
        if ($secName === '') {
            $secName = trim((string) ($data['secretaryName'] ?? ''));
        }
        if ($secName !== '') {
            $secUid = (int) ($sec['user_id'] ?? $sec['idpes'] ?? 0);
            $out[] = array_filter([
                'nome' => $secName,
                'cargo' => 'Secretário(a) Escolar',
                'user_id' => $secUid > 0 ? $secUid : null,
                'codigo_validacao' => trim((string) ($sec['codigo_validacao'] ?? '')) ?: null,
                'url_validacao' => trim((string) ($sec['url_validacao'] ?? '')) ?: null,
            ], static fn ($v) => $v !== null && $v !== '');
        }

        $dir = is_array($authorities['director'] ?? null) ? $authorities['director'] : [];
        $dirName = trim((string) ($dir['name'] ?? $dir['nome'] ?? ''));
        if ($dirName === '') {
            $dirName = trim((string) ($data['directorName'] ?? ''));
        }
        if ($dirName !== '') {
            $dirUid = (int) ($dir['user_id'] ?? $dir['idpes'] ?? 0);
            $out[] = array_filter([
                'nome' => $dirName,
                'cargo' => 'Diretor(a)',
                'user_id' => $dirUid > 0 ? $dirUid : null,
                'codigo_validacao' => trim((string) ($dir['codigo_validacao'] ?? '')) ?: null,
                'url_validacao' => trim((string) ($dir['url_validacao'] ?? '')) ?: null,
            ], static fn ($v) => $v !== null && $v !== '');
        }

        $issuer = trim((string) ($data['issuerName'] ?? ''));
        $issuerRole = trim((string) ($data['issuerRole'] ?? ''));
        if ($issuer !== '') {
            $dup = false;
            foreach ($out as $a) {
                if (mb_strtolower($a['nome']) === mb_strtolower($issuer)) {
                    $dup = true;
                    break;
                }
            }
            if (! $dup) {
                $auth = \Illuminate\Support\Facades\Auth::user();
                $out[] = array_filter([
                    'nome' => $issuer,
                    'cargo' => $issuerRole !== '' ? $issuerRole : 'Emissor',
                    'user_id' => $auth?->getAuthIdentifier() ? (int) $auth->getAuthIdentifier() : null,
                    'login' => $auth?->login ?? null,
                    'codigo_validacao' => trim((string) ($data['issuerCodigoValidacao'] ?? '')) ?: null,
                    'url_validacao' => trim((string) ($data['issuerUrlValidacao'] ?? '')) ?: null,
                ], static fn ($v) => $v !== null && $v !== '');
            }
        }

        return $out;
    }

    /**
     * Antes do PDF: gera código individual (≠ validationCode do documento) para cada autoridade/emissor.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    public function prepararCodigosIndividuais(array $data): array
    {
        if (! $this->ativo()) {
            return $data;
        }
        if (! class_exists(\iEducar\Packages\BuritiExportacaoUnificada\Services\ValidadorDocumentoBridge::class)) {
            return $data;
        }

        try {
            $bridge = app(\iEducar\Packages\BuritiExportacaoUnificada\Services\ValidadorDocumentoBridge::class);
            $titulo = trim((string) ($data['title'] ?? $data['titulo'] ?? 'Documento'));
            $docCode = trim((string) ($data['validationCode'] ?? ''));

            $authorities = is_array($data['authorities'] ?? null) ? $data['authorities'] : [];
            foreach (['secretary' => 'Secretário(a) Escolar', 'director' => 'Diretor(a)'] as $chave => $cargoPadrao) {
                $slot = is_array($authorities[$chave] ?? null) ? $authorities[$chave] : [];
                $nome = trim((string) ($slot['name'] ?? $slot['nome'] ?? ''));
                if ($nome === '' || trim((string) ($slot['codigo_validacao'] ?? '')) !== '') {
                    continue;
                }
                $reg = $bridge->registrar('assinatura_digital_signatario', [
                    'titulo' => $titulo.' — '.$cargoPadrao,
                    'modulo' => 'advanced-reports',
                    'cargo' => $cargoPadrao,
                    'nome' => $nome,
                    'documento_codigo' => $docCode,
                ]);
                if (($reg['codigo'] ?? '') !== '') {
                    $slot['codigo_validacao'] = (string) $reg['codigo'];
                    $authorities[$chave] = $slot;
                }
            }
            $data['authorities'] = $authorities;

            $issuer = trim((string) ($data['issuerName'] ?? ''));
            if ($issuer !== '' && trim((string) ($data['issuerCodigoValidacao'] ?? '')) === '') {
                $reg = $bridge->registrar('assinatura_digital_signatario', [
                    'titulo' => $titulo.' — Emissor',
                    'modulo' => 'advanced-reports',
                    'cargo' => (string) ($data['issuerRole'] ?? 'Emissor'),
                    'nome' => $issuer,
                    'documento_codigo' => $docCode,
                ]);
                if (($reg['codigo'] ?? '') !== '') {
                    $data['issuerCodigoValidacao'] = (string) $reg['codigo'];
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $data;
    }

    /**
     * Após LibreSign: aplica URL do validador sob cada assinatura.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    public function aplicarUrlLibreSign(array $data, string $urlLibreSign): array
    {
        $urlLibreSign = trim($urlLibreSign);
        if ($urlLibreSign === '') {
            return $data;
        }

        $authorities = is_array($data['authorities'] ?? null) ? $data['authorities'] : [];
        foreach (['secretary', 'director'] as $chave) {
            if (! is_array($authorities[$chave] ?? null)) {
                $authorities[$chave] = [];
            }
            // Sempre sob a assinatura da ficha (mesmo se o nome ainda estiver vazio).
            $authorities[$chave]['url_validacao'] = $urlLibreSign;
        }
        $data['authorities'] = $authorities;

        if (trim((string) ($data['issuerName'] ?? '')) !== '') {
            $data['issuerUrlValidacao'] = $urlLibreSign;
        }

        if (! empty($data['digitalSigners']) && is_array($data['digitalSigners'])) {
            foreach ($data['digitalSigners'] as $i => $s) {
                if (! is_array($s)) {
                    continue;
                }
                $data['digitalSigners'][$i]['url_validacao'] = $urlLibreSign;
            }
        }

        return $data;
    }

    /**
     * Monta authorities (secretário/diretor) a partir do cadastro da escola.
     *
     * @return array{secretary: array<string,mixed>, director: array<string,mixed>}
     */
    public function authoritiesDaEscola(?int $escolaId): array
    {
        $vazio = [
            'secretary' => ['idpes' => null, 'name' => null, 'inep' => null, 'matricula_interna' => null],
            'director' => ['idpes' => null, 'name' => null, 'inep' => null, 'matricula_interna' => null],
        ];
        if ($escolaId === null || $escolaId <= 0) {
            return $vazio;
        }

        try {
            $authRow = \Illuminate\Support\Facades\DB::table('pmieducar.escola as e')
                ->leftJoin('cadastro.pessoa as ps', 'ps.idpes', '=', 'e.ref_idpes_secretario_escolar')
                ->leftJoin('cadastro.pessoa as pg', 'pg.idpes', '=', 'e.ref_idpes_gestor')
                ->where('e.cod_escola', $escolaId)
                ->selectRaw('e.ref_idpes_secretario_escolar as secretary_idpes')
                ->selectRaw('ps.nome as secretary_name')
                ->selectRaw('e.ref_idpes_gestor as director_idpes')
                ->selectRaw('pg.nome as director_name')
                ->first();

            if (! $authRow) {
                return $vazio;
            }

            $sigSvc = app(IssuerSignatureDetails::class);
            $out = $vazio;

            $sid = (int) ($authRow->secretary_idpes ?? 0);
            if ($sid > 0) {
                $d = $sigSvc->forPersonId($sid);
                $out['secretary'] = [
                    'idpes' => $sid,
                    'name' => (string) ($authRow->secretary_name ?? ''),
                    'inep' => $d['issuerPersonInep'] ?? null,
                    'matricula_interna' => $d['issuerMatriculaFuncional'] ?? null,
                ];
            }

            $did = (int) ($authRow->director_idpes ?? 0);
            if ($did > 0) {
                $d = $sigSvc->forPersonId($did);
                $out['director'] = [
                    'idpes' => $did,
                    'name' => (string) ($authRow->director_name ?? ''),
                    'inep' => $d['issuerPersonInep'] ?? null,
                    'matricula_interna' => $d['issuerMatriculaFuncional'] ?? null,
                ];
            }

            return $out;
        } catch (Throwable) {
            return $vazio;
        }
    }

    /**
     * Após gerar o PDF: cria pedido LibreSign (1..N) sem interromper o download.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>|null
     */
    public function aposEmitirPdf(
        string $titulo,
        string $pdfBinary,
        array $data,
        string $fileName = 'documento.pdf',
    ): ?array {
        if (! $this->ativo()) {
            return null;
        }

        $assinaturas = $this->extrairAssinaturas($data);
        if ($assinaturas === [] || $pdfBinary === '' || ! str_starts_with($pdfBinary, '%PDF')) {
            return null;
        }

        try {
            $orch = app(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class);

            return $orch->tentarSolicitarDeDocumento(
                $titulo !== '' ? $titulo : 'Documento — Relatórios avançados',
                $pdfBinary,
                $assinaturas,
                [
                    'modulo_origem' => 'advanced-reports',
                    'origem' => 'advanced_reports',
                    'documento' => (string) ($data['document'] ?? $data['type'] ?? ''),
                    'codigo_validacao_exportacao' => trim((string) ($data['validationCode'] ?? '')),
                    'url_validacao_exportacao' => trim((string) ($data['validationUrl'] ?? '')),
                ],
                $fileName,
            );
        } catch (Throwable $e) {
            if (! (bool) config('advanced-reports.assinatura_digital.falhar_silencioso', true)) {
                throw $e;
            }
            report($e);

            return null;
        }
    }
}
