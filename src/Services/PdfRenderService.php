<?php

namespace iEducar\Packages\AdvancedReports\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Symfony\Component\HttpFoundation\Response;

class PdfRenderService
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly DigitalSignatureIntegration $assinaturaDigital = new DigitalSignatureIntegration(),
    ) {
    }

    /**
     * Renderiza uma view Blade em PDF e devolve resposta "download".
     *
     * @param array<string,mixed> $data
     */
    public function download(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'portrait',
        string $disposition = 'inline'
    ): Response
    {
        $pdf = $this->renderComAssinaturaDigital($view, $data, $paper, $orientation, $filename);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
        ]);
    }

    /**
     * Renderiza PDF em memória (ex.: montagem de ZIP com vários documentos).
     *
     * @param  array<string,mixed>  $data
     */
    public function renderToString(
        string $view,
        array $data,
        string $paper = 'a4',
        string $orientation = 'portrait',
        bool $encaminharAssinatura = true,
    ): string {
        if (! $encaminharAssinatura) {
            return $this->renderBinary($view, $data, $paper, $orientation);
        }

        return $this->renderComAssinaturaDigital($view, $data, $paper, $orientation, 'documento.pdf');
    }

    /**
     * Códigos individuais → PDF → LibreSign → regenera com URL do validador LibreSign.
     *
     * @param  array<string,mixed>  $data
     */
    private function renderComAssinaturaDigital(
        string $view,
        array $data,
        string $paper,
        string $orientation,
        string $filename,
    ): string {
        $data = $this->assinaturaDigital->prepararCodigosIndividuais($data);
        $pdf = $this->renderBinary($view, $data, $paper, $orientation);
        $res = $this->encaminharAssinaturaDigital($pdf, $data, $filename);
        if ($res === null) {
            return $pdf;
        }

        $pedido = is_array($res['pedido'] ?? null) ? $res['pedido'] : [];
        $uuid = trim((string) ($pedido['libresign_uuid'] ?? ''));
        $urlLs = '';
        if ($uuid !== '' && class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\LibreSign\LibreSignClient::class)) {
            try {
                $urlLs = app(\iEducar\Packages\BuritiAssinaturaDigital\Services\LibreSign\LibreSignClient::class)
                    ->urlValidacao($uuid);
            } catch (\Throwable) {
                $urlLs = '';
            }
        }
        if ($urlLs === '') {
            return $pdf;
        }

        $data = $this->assinaturaDigital->aplicarUrlLibreSign($data, $urlLs);
        // Propaga códigos/URLs gerados no pedido para authorities (quando o orquestrador criou).
        foreach ((array) ($res['assinaturas_visuais'] ?? []) as $visual) {
            if (! is_array($visual)) {
                continue;
            }
            $cargo = mb_strtolower(trim((string) ($visual['cargo'] ?? '')));
            $codigo = trim((string) ($visual['codigo_validacao'] ?? ''));
            $url = trim((string) ($visual['url_validacao'] ?? $urlLs));
            if ($codigo === '' && $url === '') {
                continue;
            }
            if (str_contains($cargo, 'secret')) {
                $data['authorities']['secretary']['codigo_validacao'] = $codigo !== ''
                    ? $codigo
                    : ($data['authorities']['secretary']['codigo_validacao'] ?? null);
                $data['authorities']['secretary']['url_validacao'] = $url;
            } elseif (str_contains($cargo, 'diretor') || str_contains($cargo, 'diretora')) {
                $data['authorities']['director']['codigo_validacao'] = $codigo !== ''
                    ? $codigo
                    : ($data['authorities']['director']['codigo_validacao'] ?? null);
                $data['authorities']['director']['url_validacao'] = $url;
            } elseif (str_contains($cargo, 'emissor') || str_contains($cargo, 'emit')) {
                if ($codigo !== '') {
                    $data['issuerCodigoValidacao'] = $codigo;
                }
                $data['issuerUrlValidacao'] = $url;
            }
        }

        $pdfFinal = $this->renderBinary($view, $data, $paper, $orientation);
        if ($uuid !== '' && class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\LibreSign\LibreSignClient::class)) {
            try {
                app(\iEducar\Packages\BuritiAssinaturaDigital\Services\LibreSign\LibreSignClient::class)
                    ->substituirPdf($uuid, $pdfFinal, $filename);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $pdfFinal;
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function renderBinary(
        string $view,
        array $data,
        string $paper,
        string $orientation,
    ): string {
        $html = $this->embutirImagensLocais($this->views->make($view, $data)->render());

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->setChroot(public_path());

        $dompdf = new Dompdf($options);
        $dompdf->setPaper($paper, $orientation);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>|null
     */
    private function encaminharAssinaturaDigital(string $pdf, array $data, string $filename): ?array
    {
        $titulo = trim((string) ($data['title'] ?? $data['titulo'] ?? ''));
        if ($titulo === '') {
            $titulo = 'Documento — Relatórios avançados';
        }

        return $this->assinaturaDigital->aposEmitirPdf($titulo, $pdf, $data, $filename);
    }

    /**
     * Converte <img src> do próprio app em data-URI para o Dompdf não
     * fazer HTTP no mesmo processo (deadlock no `php artisan serve`).
     */
    private function embutirImagensLocais(string $html): string
    {
        $bases = array_values(array_unique(array_filter([
            rtrim((string) config('app.url'), '/'),
            rtrim((string) url('/'), '/'),
        ])));

        return (string) preg_replace_callback(
            '/(<img\b[^>]*\bsrc=["\'])([^"\']+)(["\'])/i',
            static function (array $m) use ($bases): string {
                $src = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (str_starts_with($src, 'data:')) {
                    return $m[0];
                }

                $abs = null;
                foreach ($bases as $base) {
                    if ($base !== '' && str_starts_with($src, $base.'/')) {
                        $rel = ltrim(substr($src, strlen($base)), '/');
                        $candidate = public_path($rel);
                        if (is_file($candidate)) {
                            $abs = $candidate;
                            break;
                        }
                    }
                }

                if ($abs === null && ! str_starts_with($src, 'http://') && ! str_starts_with($src, 'https://')) {
                    $rel = ltrim(parse_url($src, PHP_URL_PATH) ?: $src, '/');
                    $candidate = public_path($rel);
                    if (is_file($candidate)) {
                        $abs = $candidate;
                    }
                }

                if ($abs === null || ! is_readable($abs)) {
                    return $m[0];
                }

                $mime = @mime_content_type($abs) ?: 'image/png';
                $bin = @file_get_contents($abs);
                if ($bin === false || $bin === '') {
                    return $m[0];
                }

                return $m[1].'data:'.$mime.';base64,'.base64_encode($bin).$m[3];
            },
            $html
        );
    }
}

