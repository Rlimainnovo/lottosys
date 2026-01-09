<?php

return [

    [
        'title' => 'Visão geral',
        'items' => [
            [
                'key'   => 'com-dashboard',
                'label' => 'Dashboard',
                'fa'    => 'fa-solid fa-chart-line',
                'route' => 'comercial.dashboard', // define essa rota no web.php
            ],
        ],
    ],

    [
        'title' => 'Vendas',
        'items' => [
            [
                'key'   => 'com-pedidos',
                'label' => 'Pedidos',
                'fa'    => 'fa-solid fa-file-invoice',
                'route' => 'comercial.pedidos.index',
            ],
            [
                'key'   => 'com-orcamentos',
                'label' => 'Orçamentos',
                'fa'    => 'fa-solid fa-calculator',
                'route' => 'comercial.orcamentos.index',
            ],
        ],
    ],

    [
        'title' => 'Cadastros',
        'items' => [
            [
                'key'   => 'com-clientes',
                'label' => 'Clientes',
                'fa'    => 'fa-solid fa-users',
                'route' => 'comercial.clientes.index',
            ],
            [
                'key'   => 'com-tabelas',
                'label' => 'Tabelas de Preço',
                'fa'    => 'fa-solid fa-tags',
                'route' => 'comercial.tabelas.index',
            ],
        ],
    ],

    [
        'title' => 'Relatórios',
        'items' => [
            [
                'key'   => 'com-relatorios',
                'label' => 'Relatórios de Vendas',
                'fa'    => 'fa-solid fa-chart-pie',
                'route' => 'comercial.relatorios.index',
            ],
        ],
    ],

];
