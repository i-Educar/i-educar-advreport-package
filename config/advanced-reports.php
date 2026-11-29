<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Relatórios Avançados
    |--------------------------------------------------------------------------
    */

    'enabled' => true,

    /*
    | Formatos nativos do pacote vs. formatos típicos de edital.
    | PDF/XLSX são gerados aqui; os demais podem ser complementados pela
    | exportação unificada (buriti/i-educar-exportacao-unificada-package).
    */
    'formatos_nativos' => ['PDF', 'XLSX', 'HTML'],

    'formatos_edital_referencia' => [
        'PDF', 'ODT', 'DOCX', 'ODS', 'XLSX', 'HTML', 'XML', 'CSV', 'TXT', 'JPEG',
    ],

    'validacao_publica' => [
        'rota' => '/documentos/validar/{code}',
        'qr' => true,
    ],

    /*
    | Botão na tela de login para validação pública de documentos (QR/código).
    | A URL aponta para a rota com placeholder — o usuário informa o código.
    */
    'public' => [
        'aparecer_na_home' => (bool) env('ADVANCED_REPORTS_APARECER_NA_HOME', true),
        'titulo' => env('ADVANCED_REPORTS_HOME_TITULO', 'Validar documento'),
        'descricao' => env(
            'ADVANCED_REPORTS_HOME_DESCRICAO',
            'Confira se um documento emitido pela SME é autêntico — use o QR Code ou digite o código impresso no rodapé.'
        ),
        'url' => env('ADVANCED_REPORTS_HOME_URL', '/documentos/validar'),
        'ordem' => (int) env('ADVANCED_REPORTS_HOME_ORDEM', 1),
    ],

    /*
    |--------------------------------------------------------------------------
    | Assinatura digital (LibreSign) nos documentos assináveis
    |--------------------------------------------------------------------------
    | Só entra em vigor com o pacote assinatura-digital instalado e o módulo
    | ativo (`assinatura.ativo` + LibreSign configurado). Usa a mesma
    | construção de quem assina (secretário, diretor, emissor).
    */
    'assinatura_digital' => [
        'habilitado' => (bool) env('ADVANCED_REPORTS_LIBRESIGN', true),
        'falhar_silencioso' => (bool) env('ADVANCED_REPORTS_LIBRESIGN_SOFT', true),
    ],
];
