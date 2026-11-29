@php
  $footerInline = $footerInline ?? false;
  $book = $book ?? null;
  $page = $page ?? null;
  $record = $record ?? null;
  foreach (['book', 'page', 'record'] as $__k) {
      $__v = ${$__k};
      if ($__v !== null && ! is_scalar($__v)) {
          ${$__k} = null;
      }
  }
@endphp
<div @class(['ar-official-footer' => ! $footerInline]) style="border-top: 1px dashed #cbd5e1; padding-top: 10px; font-size: 10px; color: #374151; background: #fff; @if($footerInline) position: relative; margin-top: 22px; clear: both; @endif">
  <table style="width:100%; border-collapse: collapse; margin:0;">
    <tr>
      <td style="vertical-align: top; padding: 0; border: 0;">
        <div><strong>Emissão</strong>: {{ $issuedAt }}</div>
    @if(!empty($issuerName) || !empty($issuerRole))
          <div><strong>Emissor</strong>: {{ trim(($issuerName ?? '') . (!empty($issuerRole) ? (' (' . $issuerRole . ')') : '')) }}</div>
    @endif
    @if(!empty($matriculaInternaAluno))
          <div><strong>Matrícula interna (i-Educar)</strong>: {{ $matriculaInternaAluno }}</div>
    @endif
    @if(!empty($cityUf))
          <div><strong>Cidade/UF</strong>: {{ $cityUf }}</div>
    @endif
    @if(!empty($book) || !empty($page) || !empty($record))
          <div><strong>Livro/Folha/Registro</strong>: {{ $book ?: '-' }} / {{ $page ?: '-' }} / {{ $record ?: '-' }}</div>
    @endif
        <div><strong>Código</strong>: {{ $validationCode }}</div>
        <div><strong>Validação</strong>: {{ $validationUrl }}</div>
        @php
          $lsAtivo = class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)
            && (bool) config('advanced-reports.assinatura_digital.habilitado', true);
        @endphp
        @if($lsAtivo && !empty($validationCode) && $validationCode !== 'PREVIA')
          <div style="margin-top:4px;color:#0f4c5c;"><strong>Assinatura digital</strong>: confira o código acima (LibreSign) — cada assinatura no documento pode ter código próprio.</div>
        @endif
      </td>

      <td style="vertical-align: top; padding: 0; border: 0; width: 96px; text-align: right;">
        @if(!empty($qrDataUri))
          <img src="{{ $qrDataUri }}" alt="QR Code validação" style="width: 78px; height: 78px; border: 1px solid #e5e7eb; padding: 4px; background: #fff;">
        @endif
      </td>
    </tr>
  </table>
</div>

