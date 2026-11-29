@php
  $logoPath = config('legacy.config.ieducar_image') ?? config('legacy.app.template.pdf.logo');

  $logoToDataUri = static function (?string $path): ?string {
      if ($path === null || $path === '') {
          return null;
      }
      if (str_starts_with($path, 'data:')) {
          return $path;
      }

      $abs = null;
      if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
          $appUrl = rtrim((string) config('app.url'), '/');
          $publicUrl = rtrim((string) (url('/')), '/');
          foreach (array_unique(array_filter([$appUrl, $publicUrl])) as $base) {
              if ($base !== '' && str_starts_with($path, $base.'/')) {
                  $rel = ltrim(substr($path, strlen($base)), '/');
                  $candidate = public_path($rel);
                  if (is_file($candidate)) {
                      $abs = $candidate;
                      break;
                  }
              }
          }
      } elseif (is_file($path)) {
          $abs = $path;
      } else {
          $rel = ltrim($path, '/');
          foreach ([
              public_path($rel),
              base_path('ieducar/'.$rel),
              base_path($rel),
          ] as $candidate) {
              if (is_file($candidate)) {
                  $abs = $candidate;
                  break;
              }
          }
      }

      if ($abs === null || ! is_readable($abs)) {
          return null;
      }

      $mime = @mime_content_type($abs) ?: 'image/png';
      $bin = @file_get_contents($abs);
      if ($bin === false || $bin === '') {
          return null;
      }

      return 'data:'.$mime.';base64,'.base64_encode($bin);
  };

  $logoSrc = $logoToDataUri(is_string($logoPath) ? $logoPath : null)
      ?? $logoToDataUri('intranet/imagens/brasao-republica.png')
      ?? (is_string($logoPath) && str_starts_with($logoPath, 'http') ? $logoPath : null)
      ?? '';

  $entityRaw = trim((string) (config('legacy.config.ieducar_entity_name') ?? ''));
  if ($entityRaw === '') {
    $entityRaw = trim((string) (config('legacy.app.entity.name') ?? ''));
  }
  // SME no cabeçalho formal: ignora produto i-Educar e nomes de Prefeitura
  // (a Prefeitura já vem em $municipality).
  $entityName = (
    $entityRaw !== ''
    && ! preg_match('/^i-educar/i', $entityRaw)
    && ! preg_match('/^prefeitura\b/ui', $entityRaw)
  ) ? mb_strtoupper($entityRaw, 'UTF-8') : '';
@endphp

<div class="ar-header">
  <table style="width: 100%; border-collapse: collapse;">
    <tr>
      <td style="width: 70px; text-align: center; border-right: 1px solid #ddd; padding: 6px;">
        @if($logoSrc !== '')
          <img src="{{ $logoSrc }}" alt="Logo" style="max-width: 60px; max-height: 55px;">
        @endif
      </td>
      <td style="padding: 6px 10px; font-size: 9px;">
        @if(!empty($formalHeader))
          {{-- 1) Prefeitura (dados do município / instituição) --}}
          @if(!empty($municipality))
            <div style="font-weight: 700; font-size: 10px;">{{ mb_strtoupper((string) $municipality, 'UTF-8') }}</div>
          @endif
          {{-- 2) Secretaria / entidade SME (uma vez) --}}
          @php
            $secLine = '';
            if (!empty($schoolName)
              && ! preg_match('/^prefeitura\b/ui', (string) $schoolName)
              && ! preg_match('/^secretaria municipal de educa/ui', (string) $municipality)) {
              $secLine = (string) $schoolName;
            } elseif ($entityRaw !== ''
              && ! preg_match('/^prefeitura\b/ui', (string) $entityRaw)) {
              $secLine = $entityRaw;
            }
            $munUp = !empty($municipality) ? mb_strtoupper((string) $municipality, 'UTF-8') : '';
            $secUp = $secLine !== '' ? mb_strtoupper((string) $secLine, 'UTF-8') : '';
            if ($secUp !== '' && $munUp !== '' && $secUp === $munUp) {
              $secLine = '';
            }
          @endphp
          @if($secLine !== '')
            <div style="margin-top:1px;font-weight:700;">{{ $secLine }}</div>
          @endif
          {{-- Unidade escolar só se distinta da SME/Prefeitura (SME já foi para $secLine) --}}
          @php $schoolUp = !empty($schoolName) ? mb_strtoupper((string) $schoolName, 'UTF-8') : ''; @endphp
          @if($schoolUp !== ''
            && $schoolUp !== $secLine
            && $schoolUp !== $munUp
            && ! preg_match('/^prefeitura\b/ui', (string) $schoolName)
            && ! preg_match('/secretaria municipal de educa/ui', (string) $schoolName))
            <div><strong>{{ $schoolName }}</strong></div>
          @endif
          {{-- Endereço / contato cadastrados --}}
          @if(!empty($contact))
            <div style="margin-top:3px;font-size:8px;color:#374151;line-height:1.35;">{{ $contact }}</div>
          @endif
          @if(!empty($headerModule))
            <div style="margin-top:3px;display:inline-block;padding:2px 9px;border-radius:999px;background:#e6f4f6;border:1px solid #7eb8c2;color:#0a7a8a;font-size:8px;font-weight:700;letter-spacing:.04em;">
              {{ $headerModule }}
            </div>
          @endif
        @else
          <div style="font-weight: 700;">{{ $entityName !== '' ? $entityName : 'i-Educar' }}</div>
          @php($footerHtml = config('legacy.config.ieducar_internal_footer'))
          @if(!empty($footerHtml))
            <div>{!! $footerHtml !!}</div>
          @endif
        @endif
        {{-- subtítulo longo fica fora do cabeçalho (evita texto cinza sob o título) --}}
      </td>
      <td style="width: 200px; padding: 6px 10px; font-size: 8px; text-align: right; color: #374151; vertical-align: top;">
        @if(empty($headerEtapas))
          <div style="font-weight: 700; font-size: 9px; color: #111;">{{ $title ?? '' }}</div>
        @endif
        @if(!empty($year))
          <div>Ano: {{ $year }}</div>
        @endif
        <div>Emitido em: {{ !empty($issuedAt) ? $issuedAt : date('d/m/Y H:i') }}</div>
        @if(!empty($headerEtapas) && is_array($headerEtapas))
          <div style="margin-top:5px;text-align:right;line-height:1.4;">
            @foreach($headerEtapas as $et)
              <div>
                <span style="color:#0a7a8a;font-weight:700;">{{ $et['rotulo'] ?? $et['cargo'] ?? 'Etapa' }}</span>
                <span style="color:#5b6b76;"> · {{ !empty($et['quando']) ? $et['quando'] : '—' }}</span>
              </div>
            @endforeach
          </div>
        @endif
        @if(!empty($validationCode))
          <div style="margin-top: 4px; font-size: 7.5px;">Código: <strong>{{ $validationCode }}</strong></div>
        @endif
      </td>
    </tr>
  </table>
</div>

<script type="text/php">
  if (isset($pdf)) {
    $size = 7;
    $font = $fontMetrics->get_font("DejaVu Sans", "normal");
    $y = $pdf->get_height() - 28;
    $text = "Pág. {PAGE_NUM}/{PAGE_COUNT}";
    $width = $fontMetrics->get_text_width($text, $font, $size);
    $x = $pdf->get_width() - $width - 36;
    $pdf->page_text($x, $y, $text, $font, $size, [0.25, 0.25, 0.25]);
    $cod = {!! json_encode(!empty($validationCode) ? ('Cód. '.$validationCode) : '') !!};
    if ($cod !== '') {
      $pdf->page_text(36, $y, $cod, $font, $size, [0.25, 0.25, 0.25]);
    }
  }
</script>
