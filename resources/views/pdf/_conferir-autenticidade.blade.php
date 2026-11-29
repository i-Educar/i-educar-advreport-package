{{-- Validador LibreSign sob a assinatura: uma linha mínima, sem competir com o texto. --}}
@php
  // Preferir código/URL do signatário; nunca reutilizar o código do documento no rodapé.
  $codigo = trim((string) ($codigoValidacao ?? $assinanteCodigo ?? ''));
  $url = trim((string) ($urlValidacao ?? $assinanteUrl ?? ''));
  $lsAtivo = (bool) config('advanced-reports.assinatura_digital.habilitado', true)
    && class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)
    && (bool) config('assinatura.ativo', true);
  $ehLibreSign = $url !== '' && (
    str_contains($url, '/apps/libresign/')
    || str_contains($url, 'libresign')
  );
@endphp
@if($lsAtivo && ($url !== '' || $codigo !== ''))
  @php
    // Rótulo curto: não quebra a coluna da assinatura.
    if ($ehLibreSign) {
        $label = 'LibreSign';
        if ($codigo !== '') {
            $label .= ' · '.mb_substr($codigo, 0, 12);
        }
    } elseif ($codigo !== '') {
        $label = 'Validar · '.mb_substr($codigo, 0, 12);
    } else {
        $label = 'Validar assinatura';
    }
  @endphp
  <div style="margin-top: 3px; line-height: 1.15; max-width: 100%; overflow: hidden;">
    @if($url !== '')
      <a href="{{ $url }}" style="font-size: 6.5px; color: #94a3b8; text-decoration: none; letter-spacing: .02em; white-space: nowrap;">{{ $label }}</a>
    @else
      <span style="font-size: 6.5px; color: #94a3b8; letter-spacing: .02em; white-space: nowrap;">{{ $label }}</span>
    @endif
  </div>
@endif
