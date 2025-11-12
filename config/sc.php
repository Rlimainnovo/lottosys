
<?php

return [

    // IDs de usuários que podem atuar como TÉCNICO (ver, iniciar, mudar status, lançar itens)
    'tecnicos' => [
       1, 5, 7, 12, // <<< troque pelos IDs reais
    ],

    // (opcional) flags rápidas para o módulo de chamados
    'chamados' => [
        // quem NÃO é técnico vê só os próprios chamados
        'limit_to_owner_for_non_tech' => true,
    ],
];
