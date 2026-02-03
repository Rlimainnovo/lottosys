<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Usuários TÉCNICOS
    |--------------------------------------------------------------------------
    |
    | IDs de usuários que podem atuar como TÉCNICO:
    | - ver todos os chamados (sem filtro de solicitante)
    | - iniciar / mudar status
    | - lançar materiais / lançar estoque
    |
    | Ajuste esta lista conforme os IDs reais da tabela "users".
    |
    */

    'tecnicos' => [
        13, 7, 1, // <<< troque / acrescente os IDs reais
    ],

    /*
    |--------------------------------------------------------------------------
    | Configurações do módulo de CHAMADOS
    |--------------------------------------------------------------------------
    |
    | - limit_to_owner_for_non_tech:
    |     true  -> quem NÃO é técnico só vê os chamados onde é solicitante
    |     false -> qualquer usuário vê todos os chamados
    |
    | Você já está usando isso na controller (applyOwnerFilterIfNeeded).
    |
    */

    'chamados' => [
        'limit_to_owner_for_non_tech' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Manutenção / Materiais (Chamados com consumo de estoque)
    |--------------------------------------------------------------------------
    |
    | Aqui centralizamos os "padrões" usados pelo módulo de manutenção
    | quando há consumo de materiais / lançamentos no estoque.
    |
    | IMPORTANTE:
    | - Em DESENVOLVIMENTO você quer usar DEPÓSITO 4
    | - Em PRODUÇÃO você quer usar DEPÓSITO 1
    |
    | Então basta configurar no .env:
    |
    |   # DEV
    |   SC_MANUT_DEFAULT_DEP=4
    |
    |   # PRODUÇÃO
    |   SC_MANUT_DEFAULT_DEP=1
    |
    | Se não tiver nada definido no .env, o default é 1.
    |
    | O galpão padrão também fica aqui, caso queira usar via config.
    |
    */

    // Depósito padrão para lançamentos de materiais em chamado
    'manutencao_default_deposito' => env('SC_MANUT_DEFAULT_DEP', 1),

    // Galpão padrão (por exemplo, o galpão "108" que hoje você está usando como ID 1)
    'manutencao_default_galpao'   => env('SC_MANUT_DEFAULT_GALPAO', 1),

];
