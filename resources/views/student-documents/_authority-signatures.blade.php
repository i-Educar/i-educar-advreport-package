{{-- Assinaturas institucionais (Secretário e Diretor), usadas em fichas, transferências e pacotes. --}}
@php
  $authorities = $authorities ?? [];
  $sec = $authorities['secretary'] ?? [];
  $dir = $authorities['director'] ?? [];
  $lsAtivo = (bool) config('advanced-reports.assinatura_digital.habilitado', true)
    && class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\AssinaturaOrquestrador::class)
    && (bool) config('assinatura.ativo', true);
  $statusSec = trim((string) ($sec['status'] ?? ''));
  $statusDir = trim((string) ($dir['status'] ?? ''));
  if ($statusSec === '' && $lsAtivo) {
      $statusSec = 'Aguardando';
  }
  if ($statusDir === '' && $lsAtivo) {
      $statusDir = 'Aguardando';
  }
@endphp
<div style="margin-top: 1.1cm; margin-bottom: 6px;">
  <table style="width: 100%; border-collapse: collapse;">
    <tr>
      <td style="width: 48%; text-align: center; vertical-align: top; border: 0; padding: 0 10px;">
        <div style="border-top: 1px solid #111827; padding-top: 8px;">
          <strong>Secretário(a) Escolar</strong>
          @if(!empty($sec['name']))
            <div style="margin-top: 2px; font-size: 11px; color: #111827;">{{ $sec['name'] }}</div>
          @endif
          @if(!empty($sec['inep']) || !empty($sec['matricula_interna']))
            <div class="muted" style="margin-top: 2px; font-size: 9px;">
              @if(!empty($sec['inep']))INEP: {{ $sec['inep'] }}@endif
              @if(!empty($sec['inep']) && !empty($sec['matricula_interna'])) • @endif
              @if(!empty($sec['matricula_interna']))Matrícula interna: {{ $sec['matricula_interna'] }}@endif
            </div>
          @endif
          @if($lsAtivo)
            <div class="muted" style="margin-top: 2px; font-size: 7px; color: #94a3b8;">{{ $statusSec }}</div>
            @include('advanced-reports::pdf._conferir-autenticidade', [
              'codigoValidacao' => $sec['codigo_validacao'] ?? null,
              'urlValidacao' => $sec['url_validacao'] ?? null,
            ])
          @endif
        </div>
      </td>
      <td style="width: 48%; text-align: center; vertical-align: top; border: 0; padding: 0 10px;">
        <div style="border-top: 1px solid #111827; padding-top: 8px;">
          <strong>Diretor(a)</strong>
          @if(!empty($dir['name']))
            <div style="margin-top: 2px; font-size: 11px; color: #111827;">{{ $dir['name'] }}</div>
          @endif
          @if(!empty($dir['inep']) || !empty($dir['matricula_interna']))
            <div class="muted" style="margin-top: 2px; font-size: 9px;">
              @if(!empty($dir['inep']))INEP: {{ $dir['inep'] }}@endif
              @if(!empty($dir['inep']) && !empty($dir['matricula_interna'])) • @endif
              @if(!empty($dir['matricula_interna']))Matrícula interna: {{ $dir['matricula_interna'] }}@endif
            </div>
          @endif
          @if($lsAtivo)
            <div class="muted" style="margin-top: 2px; font-size: 7px; color: #94a3b8;">{{ $statusDir }}</div>
            @include('advanced-reports::pdf._conferir-autenticidade', [
              'codigoValidacao' => $dir['codigo_validacao'] ?? null,
              'urlValidacao' => $dir['url_validacao'] ?? null,
            ])
          @endif
        </div>
      </td>
    </tr>
  </table>
</div>
