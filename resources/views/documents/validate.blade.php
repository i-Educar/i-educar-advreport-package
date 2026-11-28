<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex,nofollow">
  <title>Validação de documento</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,700">
  <link rel="stylesheet" href="{{ url('/intranet/styles/font-awesome.css') }}">
  <link rel="stylesheet" href="{{ url('/intranet/styles/login.css') }}">
  <style>
    :root {
      --cor:#0f4c5c; --destaque:#1a7a8c;
      --ok:#17663f; --ok-fundo:#e5f6ec; --erro:#9b2c2c; --erro-fundo:#fdeceb;
      --warn:#b86e00; --warn-fundo:#fff4e0; --linha:#cfd8df; --suave:#5b6b76; --tinta:#1a242b;
    }
    * { box-sizing: border-box; }
    body.login-scene {
      margin: 0; min-height: 100vh;
      font-family: "Open Sans", "Segoe UI", sans-serif; font-size: 14px; color: var(--tinta);
    }
    .login-scene-veil { pointer-events: none; }
    #main.auth-public-main {
      width: min(720px, calc(100% - 24px)) !important;
      max-width: 720px;
      margin: 0 auto;
      padding: 12px 0 calc(28px + env(safe-area-inset-bottom, 0px));
      text-align: left;
    }
    .auth-nav { display: flex; justify-content: flex-end; margin: 0 0 10px; }
    .auth-nav a {
      display: inline-flex; align-items: center; gap: 7px;
      padding: 8px 12px; border-radius: 999px;
      border: 1px solid color-mix(in srgb, var(--cor) 25%, #fff);
      background: rgba(255,255,255,.92); color: var(--cor);
      text-decoration: none; font-weight: 700; font-size: .84rem;
      box-shadow: 0 6px 16px rgba(15,30,40,.08);
    }
    .auth-shell {
      background: #fff; border: 1px solid var(--linha); border-radius: 16px;
      box-shadow: 0 18px 40px rgba(15,30,40,.12); overflow: hidden;
    }
    .auth-head {
      padding: 16px; color: #fff;
      background: linear-gradient(125deg, color-mix(in srgb, var(--cor) 92%, #000), var(--destaque));
    }
    .auth-head h1 { margin: 0; font-size: clamp(1.05rem, 3.6vw, 1.3rem); font-weight: 800; }
    .auth-head p { margin: 6px 0 0; opacity: .92; font-size: .84rem; line-height: 1.4; }
    .auth-body { padding: 14px 16px 18px; }
    .muted { color: var(--suave); }
    h2 { margin-top: 18px; font-size: 1.05rem; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid var(--linha); padding: 8px; vertical-align: top; text-align: left; font-size: .88rem; }
    th { background: #f9fafb; }
    .veredicto { display:flex; gap:14px; align-items:flex-start; border-radius:14px; padding:16px; margin:0 0 12px; }
    .veredicto .ico { width:56px; height:56px; border-radius:16px; display:grid; place-items:center; color:#fff; font-size:1.6rem; flex:none; }
    .veredicto h2 { margin:0 0 4px; font-size:1.2rem; }
    .veredicto p { margin:0; }
    .veredicto.ok { background:var(--ok-fundo); color:var(--ok); }
    .veredicto.ok .ico { background:var(--ok); }
    .veredicto.erro { background:var(--erro-fundo); color:var(--erro); }
    .veredicto.erro .ico { background:var(--erro); }
    .code { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .acoes { display:flex; flex-wrap:wrap; gap:8px; margin-top:14px; }
    .botao {
      display:inline-flex; align-items:center; justify-content:center; gap:7px;
      min-height:44px; padding:10px 14px; border-radius:10px; font:inherit; font-weight:700;
      text-decoration:none; background:var(--cor); color:#fff; border:0;
    }
    .botao.ghost {
      background:#fff; color:var(--cor);
      border:1px solid color-mix(in srgb, var(--cor) 30%, var(--linha));
    }
    .rodape { margin-top: 14px; text-align: center; color: var(--suave); font-size: .76rem; }
    .rodape a { color: var(--cor); font-weight: 700; text-decoration: none; }
    @media (max-width: 560px) {
      body.login-scene { background-attachment: scroll; }
      #main.auth-public-main { width: min(100% - 16px, 720px) !important; }
      .auth-body { padding: 12px; }
      .veredicto { flex-direction: column; gap: 10px; }
      .acoes .botao { width: 100%; }
      .login-brand-logo { max-height: 56px !important; }
      .login-brand-name { font-size: 1.05rem !important; }
    }
  </style>
</head>
<body class="login-scene">
@php
  $ok = !empty($isValid);
  $nivel = !$doc ? 'erro' : ($ok ? 'ok' : 'erro');
  $titulo = !$doc ? 'Código não encontrado' : ($ok ? 'Documento válido' : 'Documento suspeito');
  $resumo = !$doc
    ? 'Não encontramos este código. Confira se digitou certo ou se o documento é deste sistema.'
    : ($ok
      ? 'Este documento foi emitido neste sistema e o conteúdo confere. Você pode confiar nele.'
      : 'O código existe, mas o conteúdo não confere com o original. Não use este papel como prova — peça uma nova emissão.');
  $entidade = config('legacy.config.ieducar_entity_name')
      ?? config('legacy.app.entity.name')
      ?? 'Secretaria Municipal de Educação';
  $logo = config('legacy.config.ieducar_image') ?? url('intranet/imagens/brasao-republica.png');
@endphp
<div class="login-scene-veil" aria-hidden="true"></div>
<div id="main" class="auth-public-main">
  <nav class="auth-nav">
    <a href="{{ url('/login') }}" title="Voltar à tela de login">
      <i class="fa fa-home" aria-hidden="true"></i> Início / Login
    </a>
  </nav>

  <header class="login-brand">
    <img class="login-brand-logo" alt="Logo" src="{{ $logo }}">
    <h1 class="login-brand-name">{{ $entidade }}</h1>
    <p class="login-brand-tag">Validação de autenticidade</p>
  </header>

  <div class="auth-shell">
    <header class="auth-head">
      <h1>Este documento é verdadeiro?</h1>
      <p>Resultado em cores: verde = válido, vermelho = inválido.</p>
    </header>
    <div class="auth-body">
      <div class="veredicto {{ $nivel }}">
        <div class="ico"><i class="fa {{ $ok ? 'fa-check-circle' : 'fa-times-circle' }}"></i></div>
        <div>
          <h2>{{ $titulo }}</h2>
          <p>{{ $resumo }}</p>
        </div>
      </div>

      @if($doc)
        <p><strong>Código</strong>: <span class="code">{{ $doc->code }}</span>
          · <strong>Tipo</strong>: {{ (string) (($summary['Tipo'] ?? '') ?: $doc->type) }}
          · <strong>Emitido em</strong>: {{ optional($doc->issued_at)->format('d/m/Y H:i') }}</p>

        @if(!empty($summary))
          <h2>Resumo</h2>
          <table>
            <thead><tr><th>Campo</th><th>Valor</th></tr></thead>
            <tbody>
            @foreach($summary as $k => $v)
              <tr>
                <td>{{ (string) $k }}</td>
                <td>{{ is_bool($v) ? ($v ? 'Sim' : 'Não') : (string) $v }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        @endif
      @else
        <p>Código informado: <strong class="code">{{ $code }}</strong></p>
      @endif

      <div class="acoes">
        <a class="botao ghost" href="{{ route('advanced-reports.documents.validate.form') }}">
          <i class="fa fa-search"></i> Nova consulta
        </a>
        @if(class_exists(\iEducar\Packages\BuritiAssinaturaDigital\Services\ValidacaoPublicaService::class))
          <a class="botao" href="{{ url('/assinatura-digital/verificar/'.urlencode((string)$code)) }}">
            <i class="fa fa-shield"></i> Validador público
          </a>
        @endif
      </div>

      <p class="muted" style="margin-top:14px;font-size:.82rem;line-height:1.4">
        Privacidade (LGPD): esta página confirma só a autenticidade. Dados pessoais sensíveis não são exibidos.
      </p>
    </div>
  </div>

  <p class="rodape">
    <a href="{{ url('/login') }}"><i class="fa fa-home"></i> Voltar ao login</a>
  </p>
</div>
</body>
</html>
