
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dashboards Power BI
    |--------------------------------------------------------------------------
    |
    | Aqui você cadastra todos os dashboards que terá por módulo.
    | Cada dashboard tem:
    | - label     => nome que aparece na tela/menu
    | - subtitle  => descrição curtinha
    | - env       => nome da variável de ambiente que guarda a URL pública
    |
    */

    'comercial' => [

        // Dashboard atual (o que você já tem)
        'vendas-geral' => [
            'label'    => 'Dashboard Geral',
            'subtitle' => 'Visão geral dos indicadores comerciais.',
            'env'      => 'POWERBI_COM_VENDAS_GERAL_URL',
        ],

        // Exemplos futuros (só pra deixar pronto)
        'funil-vendas' => [
            'label'    => 'Funil de Vendas',
            'subtitle' => 'Conversão por etapa do funil.',
            'env'      => 'POWERBI_COM_FUNIL_VENDAS_URL',
        ],

        'clientes' => [
            'label'    => 'Clientes & Carteira',
            'subtitle' => 'Análise de carteira, churn e retenção.',
            'env'      => 'POWERBI_COM_CLIENTES_URL',
        ],
    ],

];
