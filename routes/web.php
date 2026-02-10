<?php

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Route;
use App\Providers\RouteServiceProvider;
use App\Http\Controllers\MovSelectsController;
use App\Http\Controllers\Estoque\EstoqueController;


use App\Http\Controllers\vendas\NuvemFiscalController;
use App\Http\Controllers\Comercial\ComercialController;
use App\Http\Controllers\Supplychain\ProdutosController;
use App\Http\Controllers\Supplychain\SupplychainController;
use App\Http\Controllers\Supplychain\ChamadosNovoController;
use App\Http\Controllers\Supplychain\FornecedoresController;
use App\Http\Controllers\Supplychain\PedidoCompraController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Supplychain\EstoqueUniqueController;
use App\Http\Controllers\Supplychain\PedidoSaidaQBController;
use App\Http\Controllers\Supplychain\TransferenciasController;


use App\Http\Controllers\Comercial\ComercialDashboardController;
use App\Http\Controllers\Supplychain\EntradaMercadoriaController;
use App\Http\Controllers\Supplychain\RelatoriosEstoqueController;
use App\Http\Controllers\Supplychain\AgrupamentoProdutosController;
use App\Http\Controllers\Supplychain\LocaisArmazenamentoController;
use App\Http\Controllers\SupplychainNovo\SupplyChainNovoController;
use App\Http\Controllers\Supplychain\MovimentacaoMercadoriasController;
use App\Http\Controllers\Supplychain\OrdensController   as ManutOrdensController;
use App\Http\Controllers\Supplychain\ChamadosController as ManutChamadosController;



Route::get('/debug/session-row', function () {
    $id = session()->getId();
    $row = DB::table('sessions')->where('id', $id)->first();
    return [
        'id'          => $id,
        'exists'      => (bool) $row,
        'last_activity' => $row ? $row->last_activity : null,
        'payload_len' => $row ? strlen($row->payload) : null,
        'has_login'   => $row ? str_contains(base64_decode($row->payload), 'login_web') : null,
    ];
})->middleware('web');

Route::get('/debug/session-info', fn() => [
    'driver' => config('session.driver'),
    'cookie' => config('session.cookie'),
    'domain' => config('session.domain'),
    'secure' => config('session.secure'),
    'same_site' => config('session.same_site'),
    'id' => session()->getId(),
])->middleware('web');

// cuidado com maiúsculas/minúsculas

Route::get('/debug/proxy', function (Request $r) {
    return [
        'config_app_url' => config('app.url'),
        'url_to_root'    => url('/'),
        'scheme'         => $r->getScheme(),
        'host'           => $r->getHost(),
        'is_secure'      => $r->isSecure(),
        'x-forwarded-proto' => $r->header('x-forwarded-proto'),
        'x-forwarded-host'  => $r->header('x-forwarded-host'),
    ];
});

Route::get('/debug/s1', function () {
    session()->put('k', Str::random(6));
    session()->save();
    return ['id' => session()->getId(), 'k' => session('k')];
});

Route::get('/debug/s2', function () {
    return ['id' => session()->getId(), 'k' => session('k'), 'auth' => Auth::check()];
});


/*
|--------------------------------------------------------------------------
| Público (antes do auth)
|--------------------------------------------------------------------------
*/

// Raiz: se logado vai para o dashboard; senão, login.
// (evita / -> /login -> / -> /login...)
// Raiz: se logado manda para o HOME (/supplychain/index); senão, para /login.
Route::get('/', function () {
    return Auth::check()
        ? redirect()->intended(RouteServiceProvider::HOME)  // 👈 usa HOME
        : redirect()->route('login');
});

// Login (guest) / Logout (auth)
Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// (se ainda precisa dessa rota específica)
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('admin.logout');

/*
|--------------------------------------------------------------------------
| Nuvem Fiscal (público – mova para auth se preferir)
|--------------------------------------------------------------------------
*/
Route::prefix('nuvemfiscal')->controller(NuvemFiscalController::class)->group(function () {
    Route::get('cep/{cep}', 'consultarCep')->name('nuvemfiscal.cep');
    Route::get('cnpj/{cnpj}', 'consultarCnpj')->name('nuvemfiscal.cnpj');

    Route::post('nfe', 'emitirNfe')->name('nuvemfiscal.nfe.emitir');
    Route::get('nfe/{id}', 'consultarNfe')->name('nuvemfiscal.nfe.consultar');
    Route::get('nfe/{id}/xml', 'baixarXmlNfe')->name('nuvemfiscal.nfe.xml');
    Route::get('nfe/{id}/pdf', 'baixarPdfNfe')->name('nuvemfiscal.nfe.pdf');
});

/*
|--------------------------------------------------------------------------
| Select2 (público – mova para auth se quiser proteger)
|--------------------------------------------------------------------------
*/
Route::get('/ajax/fornecedores/select2', function (Request $r) {
    $q = trim($r->get('q', ''));
    $rows = DB::table('fornecedor')
        ->when($q, fn($qq) => $qq->where('nome', 'like', "%{$q}%"))
        ->orderBy('nome')
        ->limit(20)
        ->get(['id', 'nome']);
    return $rows->map(fn($x) => ['id' => $x->id, 'text' => $x->nome]);
})->name('fornecedores.select2');


Route::get('/ajax/produtos/select2', function (Request $r) {
    $q       = trim($r->get('q', ''));
    $page    = max(1, (int) $r->get('page', 1));
    $perPage = 20;

    $base = DB::table('produtos')
        ->where('id_status', 1) // << apenas produtos ativos
        ->when($q !== '', function ($query) use ($q) {
            $query->where(function ($w) use ($q) {
                $w->where('sku', 'like', "%{$q}%")
                    ->orWhere('nome_descricao', 'like', "%{$q}%")
                    ->orWhere('apelido', 'like', "%{$q}%");
            });
        });

    $total = (clone $base)->count();

    $rows = $base
        ->orderBy('nome_descricao')
        ->offset(($page - 1) * $perPage)
        ->limit($perPage)
        ->get(['id', 'sku', 'nome_descricao', 'apelido']);

    $results = $rows->map(function ($x) {
        $parts = array_filter([
            $x->sku ?? '',
            $x->nome_descricao ?? '',
            $x->apelido ?? '',
        ], fn($v) => $v !== null && $v !== '');
        return ['id' => $x->id, 'text' => implode(' - ', $parts)];
    });

    return response()->json([
        'results'    => $results,
        'pagination' => ['more' => ($page * $perPage) < $total],
    ]);
})->name('produtos.select2');

// ROTA ESPECÍFICA PARA ENTRADA (SEM NOTEIRO)
Route::get('/ajax/produtos/select2-sem-noteiro', function (Illuminate\Http\Request $r) {
    //dd('teste');
    $term    = trim((string) $r->get('q', ''));
    $page    = max((int) $r->get('page', 1), 1);
    $perPage = 30;

    $base = DB::table('produtos as p')
        ->where('p.id_status', 1)
        ->where(function ($w) {
            // aqui bloqueia os produtos com controle de noteiro
            $w->whereNull('p.controle_noteiro')
                ->orWhere('p.controle_noteiro', 0);
        });

    if ($term !== '') {
        $like = "%{$term}%";
        $base->where(function ($q) use ($like) {
            $q->where('p.sku', 'like', $like)
                ->orWhere('p.nome_descricao', 'like', $like)
                ->orWhere('p.apelido', 'like', $like);
        });
    }

    $total = $base->count();

    $rows = $base
        ->orderBy('p.sku')
        ->forPage($page, $perPage)
        ->get([
            'p.id',
            'p.sku',
            'p.nome_descricao',
            'p.apelido',
        ]);

    $results = $rows->map(function ($p) {
        $nome = $p->apelido ?: $p->nome_descricao;
        return [
            'id'     => $p->id,
            'text'   => trim($p->sku . ' - ' . $nome),
            'codigo' => $p->sku,
            'nome'   => $nome,
        ];
    });

    return response()->json([
        'results'    => $results,
        'pagination' => [
            'more' => ($page * $perPage) < $total,
        ],
    ]);
})->name('produtos.select2.semNoteiro');

Route::get('/ajax/produtos/saldo', function (Request $r) {
    $produtoId = (int) $r->get('produto_id');

    if (!$produtoId) {
        return response()->json([
            'ok'           => false,
            'message'      => 'produto_id é obrigatório',
            'saldo_total'  => 0,
            'saldo_endereco' => 0,
        ], 422);
    }

    // Base: produto + somente lançamentos AUTORIZADOS e tipos E/S
    $base = DB::table('lancamento_estoque_nv')
        ->where('produto_id', $produtoId)
        ->where('autoriza', 1)
        ->whereIn('tipo', ['E', 'S']);

    // -------- Saldo total (Entradas - Saídas) --------
    $saldoTotal = (float) (clone $base)
        ->selectRaw("
            COALESCE(SUM(CASE
                WHEN tipo = 'E' THEN qtd
                WHEN tipo = 'S' THEN -qtd
                ELSE 0 END), 0
            ) AS saldo
        ")
        ->value('saldo');

    // -------- Filtros opcionais de endereço --------
    $depId   = $r->filled('deposito_id') ? (int)$r->get('deposito_id') : null;
    $galpId  = $r->filled('galpao_id')   ? (int)$r->get('galpao_id')   : null;
    $localId = $r->filled('local_id')    ? (int)$r->get('local_id')    : null;

    // -------- Saldo no endereço (Entradas - Saídas) --------
    $qEndereco = (clone $base)
        ->when($depId,   fn($q) => $q->where('deposito_id', $depId))
        ->when($galpId,  fn($q) => $q->where('galpao_id',  $galpId))
        ->when($localId, fn($q) => $q->where('local_id',   $localId));

    $saldoEndereco = (float) $qEndereco
        ->selectRaw("
            COALESCE(SUM(CASE
                WHEN tipo = 'E' THEN qtd
                WHEN tipo = 'S' THEN -qtd
                ELSE 0 END), 0
            ) AS saldo
        ")
        ->value('saldo');

    // (Opcional) breakdown por endereço: ?breakdown=1
    $resp = [
        'ok'             => true,
        'produto_id'     => $produtoId,
        'saldo_total'    => $saldoTotal,
        'saldo_endereco' => $saldoEndereco,
    ];

    if ($r->boolean('breakdown')) {
        $resp['enderecos'] = (clone $base)
            ->selectRaw("
                COALESCE(deposito_id,0) AS deposito_id,
                COALESCE(galpao_id,0)   AS galpao_id,
                COALESCE(local_id,0)    AS local_id,
                COALESCE(SUM(CASE
                    WHEN tipo='E' THEN qtd
                    WHEN tipo='S' THEN -qtd
                    ELSE 0 END),0) AS saldo
            ")
            ->groupBy('deposito_id', 'galpao_id', 'local_id')
            ->orderBy('deposito_id')->orderBy('galpao_id')->orderBy('local_id')
            ->get();
    }

    return response()->json($resp);
})->name('produtos.saldo');

/*
|--------------------------------------------------------------------------
| Área autenticada
|--------------------------------------------------------------------------
*/
Route::middleware(['web', 'auth:web'])->group(function () {

    Route::prefix('sc/mov/selects')->name('sc.mov.selects.')->group(function () {
        Route::get('/depositos',                [MovSelectsController::class, 'depositos'])->name('depositos');
        Route::get('/galpoes/{id}',             [MovSelectsController::class, 'galpoesPorDeposito'])->whereNumber('id')->name('galpoes_por_deposito');
        Route::get('/locais/{id}',              [MovSelectsController::class, 'locaisPorGalpao'])->whereNumber('id')->name('locais_por_galpao');
        Route::get('/resolve/galpao/{id}',      [MovSelectsController::class, 'resolveGalpao'])->whereNumber('id')->name('resolve_galpao');
        Route::get('/resolve/local/{id}',       [MovSelectsController::class, 'resolveLocal'])->whereNumber('id')->name('resolve_local');

        // NOVAS (listar todos):
        Route::get('/galpoes', [MovSelectsController::class, 'galpoesAll'])->name('galpoes');
        Route::get('/locais',  [MovSelectsController::class, 'locaisAll'])->name('locais');
    });

    /*
    |---------------- Admin ----------------
    */
    Route::group(['as' => 'admin.', 'prefix' => 'admin'], function () {
        Route::get('dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

        // Users
        Route::put('user/status/{id}', [App\Http\Controllers\Admin\UserController::class, 'status'])->name('user.status');
        Route::resource('user', App\Http\Controllers\Admin\UserController::class);
        Route::get('user/remove-image/{id}', [App\Http\Controllers\Admin\UserController::class, 'removeImage'])->name('user.removeImage');

        // Roles
        Route::resource('role', App\Http\Controllers\Admin\RoleController::class);

        // Pages
        Route::put('page/status/{id}', [App\Http\Controllers\Admin\PageController::class, 'status'])->name('page.status');
        Route::resource('page', App\Http\Controllers\Admin\PageController::class);

        // Tags
        Route::put('tag/status/{id}', [App\Http\Controllers\Admin\TagController::class, 'status'])->name('tag.status');
        Route::resource('tag', App\Http\Controllers\Admin\TagController::class);

        // Blog
        Route::put('blog/status/{id}', [App\Http\Controllers\Admin\BlogController::class, 'status'])->name('blog.status');
        Route::resource('blog', App\Http\Controllers\Admin\BlogController::class);
        Route::get('blog/remove-image/{id}', [App\Http\Controllers\Admin\BlogController::class, 'removeImage'])->name('blog.removeImage');

        // Dashboards/views rápidas
        Route::view('default-dashboard', 'dashboards.index')->name('default_dashboard');
        Route::view('ecommerce-dashboard', 'dashboards.ecommerce_dashboard')->name('ecommerce_dashboard');
        Route::view('online-course-dashboard', 'dashboards.online_course')->name('online_course_dashboard');
        Route::view('crypto-dashboard', 'dashboards.crypto_dashboard')->name('crypto_dashboard');
        Route::view('social-dashboard', 'dashboards.social_dashboard')->name('social_dashboard');
        Route::view('nft-dashboard', 'dashboards.nft_dashboard')->name('nft_dashboard');
        Route::view('school-management-dashboard', 'dashboards.school_management')->name('school_management_dashboard');
        Route::view('pos-dashboard', 'dashboards.pos_dashboard')->name('pos_dashboard');
        Route::view('crm-dashboard', 'dashboards.crm_dashboard')->name('crm_dashboard');
        Route::view('analytics-dashboard', 'dashboards.analytics_dashboard')->name('analytics_dashboard');
        Route::view('hr-dashboard', 'dashboards.hr_dashboard')->name('hr_dashboard');
        Route::view('projects-dashboard', 'dashboards.projects_dashboard')->name('projects_dashboard');

        Route::view('faq', 'faq')->name('faq');
        Route::view('subscribed-user', 'subscribed_user')->name('subscribed_user');
        Route::view('gallery', 'gallery.gallery')->name('gallery');
        Route::view('blogs', 'blog.blog')->name('blogs');
        Route::view('job-cards-view', 'jobs.job_cards_view')->name('job_cards_view');
        Route::view('course-list', 'courses.course_list')->name('course_list');
        Route::view('map-js', 'maps.map_js')->name('map_js');
        Route::view('quill-editor', 'editors.quill_editor')->name('quill_editor');
        Route::view('knowledgebase', 'knowledgebase')->name('knowledgebase');
        Route::view('support-ticket', 'support_ticket')->name('support_ticket');
    });

    Route::prefix('comercial')->name('comercial.')->group(function () {

        // Tela principal (menu Comercial)
        Route::get('/', [ComercialController::class, 'menu'])
            ->name('menu');

        // Dashboard
        Route::get('/dashboard', [ComercialController::class, 'dashboard'])
            ->name('dashboard');

        // Pedidos
        Route::get('/pedidos', [ComercialController::class, 'pedidosIndex'])
            ->name('pedidos.index');

        // Orçamentos
        Route::get('/orcamentos', [ComercialController::class, 'orcamentosIndex'])
            ->name('orcamentos.index');

        // Clientes
        Route::get('/clientes', [ComercialController::class, 'clientesIndex'])
            ->name('clientes.index');

        // Tabelas de preço
        Route::get('/tabelas', [ComercialController::class, 'tabelasIndex'])
            ->name('tabelas.index');

        // Relatórios
        Route::get('/relatorios', [ComercialController::class, 'relatoriosIndex'])
            ->name('relatorios.index');


        // Dashboards Power BI do Comercial
        Route::prefix('dashboards')->name('dashboards.')->group(function () {
            // rota padrão: se acessar só /comercial/dashboards, cai no "vendas-geral"
            Route::get('/', [ComercialDashboardController::class, 'show'])->name('index');

            // rota com slug dinâmico: /comercial/dashboards/{slug}
            Route::get('{slug}', [ComercialDashboardController::class, 'show'])->name('show');
        });
    });

    Route::prefix('estoque')->name('estoque.')->group(function () {

        // Tela principal do módulo Estoque
        Route::get('/', [EstoqueController::class, 'menu'])
            ->name('menu');

        Route::prefix('relatorios')->name('relatorios.')->group(function () {

            Route::get('/buscar-produtos', [RelatoriosEstoqueController::class, 'buscarProdutosRelatorio'])->name('buscar_produtos_rel');

            Route::get('/estoque-por-produto', [RelatoriosEstoqueController::class, 'estoquePorProduto'])
                ->name('estoque_produto');

            // 2) Estoque por Posição (Depósito / Galpão / Local)
            Route::get('/estoque-por-posicao', [RelatoriosEstoqueController::class, 'estoquePorPosicao'])
                ->name('estoque_posicao');

            // 3) Movimentos por Produto (Detalhado)
            Route::get('/movimentos-produto', [RelatoriosEstoqueController::class, 'movimentosPorProduto'])
                ->name('mov_produto');

            Route::get('/estoque-noteiros', [RelatoriosEstoqueController::class, 'relatorioNoteiros'])
                ->name('noteiros');
        });

        // ========== Entrada de Mercadorias ==========
        Route::prefix('entrada_mercadorias')->name('entrada.')->group(function () {
            Route::get('/',                 [EntradaMercadoriaController::class, 'index'])->name('index');
            Route::get('/create',           [EntradaMercadoriaController::class, 'create'])->name('create');
            Route::post('/store',           [EntradaMercadoriaController::class, 'store'])->name('store');
            Route::get('/{id}/edit',        [EntradaMercadoriaController::class, 'edit'])->name('edit');
            Route::post('/{id}/update',     [EntradaMercadoriaController::class, 'update'])->name('update');
            Route::delete('/{id}',          [EntradaMercadoriaController::class, 'destroy'])->name('destroy');

            // ações
            Route::post('/{id}/aprovar',    [EntradaMercadoriaController::class, 'aprovar'])->name('aprovar');
            Route::post('/import-xml',      [EntradaMercadoriaController::class, 'importXml'])->name('importXml');

            // ajax
            Route::get('/pedido/{id}/itens', [EntradaMercadoriaController::class, 'pedidoItens'])->name('pedido.itens');
            Route::get('/{id}/itens',       [EntradaMercadoriaController::class, 'itensEntrada'])->name('itensEntrada');

            Route::post('/locais/quick-store', [EntradaMercadoriaController::class, 'storeLocalQuick'])->name('locais.quickStore');

            // Ajax cascata/apoio gerais (sem duplicar prefixo)
            Route::get('galpoes/por-deposito/{deposito}', [EntradaMercadoriaController::class, 'galpoesPorDepositoEntrada'])->name('galpoesPorDeposito');
            Route::get('locais/por-galpao/{galpao}',      [EntradaMercadoriaController::class, 'locaisPorGalpaoEntrada'])->name('locaisPorGalpao');
            Route::get('depositos/json',                  [EntradaMercadoriaController::class, 'depositosJson'])->name('depositos.json');
        });

        // === Pedidos de Saída ===
        Route::prefix('pedidos-saida')->name('saida.')->group(function () {


            // =========================
            // CRUD / LISTAGEM
            // =========================
            Route::get('/',               [PedidoSaidaQBController::class, 'index'])->name('index');
            Route::get('/list',           [PedidoSaidaQBController::class, 'list'])->name('list'); // JSON DataTable
            Route::get('/detalhes',       [PedidoSaidaQBController::class, 'detalhes'])->name('detalhes_pedidosaida');

            Route::get('/create',         [PedidoSaidaQBController::class, 'create'])->name('create');
            Route::post('/',              [PedidoSaidaQBController::class, 'store'])->name('store');

            Route::get('/{id}/edit',      [PedidoSaidaQBController::class, 'edit'])->name('edit');
            Route::put('/{id}',           [PedidoSaidaQBController::class, 'update'])->name('update');
            Route::delete('/{id}',        [PedidoSaidaQBController::class, 'destroy'])->name('destroy');

            Route::get('/detalhes-produtos', [PedidoSaidaQBController::class, 'detalhes_produtos'])->name('detalhes_produtos');


            // =========================
            // FLUXO DO PEDIDO
            // =========================

            // Aprovação simples (reserva componentes)
            Route::post('/{id}/aprovar', [PedidoSaidaQBController::class, 'aprovar'])->whereNumber('id')->name('aprovar');

            // Cancelamento
            Route::post('/{id}/cancelar',  [PedidoSaidaQBController::class, 'cancelar'])->whereNumber('id')->name('cancelar');

            // Aprovação clássica (mantida para compatibilidade)
            Route::post('/{pedidoId}/aprovar-pedido', [PedidoSaidaQBController::class, 'aprovarPedido'])->whereNumber('pedidoId')->name('aprovar_pedido');


            // =========================
            // ESTOQUE / PRODUÇÃO
            // =========================

            // Verificação de componentes (produção)
            Route::get('/{pedidoId}/verificar-estoque', [PedidoSaidaQBController::class, 'verificarEstoque'])->whereNumber('pedidoId')->name('verificar_estoque_pedido');

            // Checklist de produção
            Route::get('/{pedidoId}/checklist-producao', [PedidoSaidaQBController::class, 'checklistProducao'])->whereNumber('pedidoId')->name('checklist_producao');

            Route::post('/salvar-checklist', [PedidoSaidaQBController::class, 'salvarChecklist'])->name('salvar_checklist');


            // =========================
            // 🔥 VLT PRONTO / CARRINHO
            // =========================

            // Lista VLTs disponíveis por JOGO (carrinho)
            Route::get('/{pedidoId}/vlt-carrinho', [PedidoSaidaQBController::class, 'verificarVltCarrinho'])->whereNumber('pedidoId')->name('vlt_carrinho');

            // Reservar VLTs selecionados (POST carrinho)
            Route::post(
                '/{pedidoId}/vlt-reservar',
                [PedidoSaidaQBController::class, 'reservarVltCarrinho']
            )->whereNumber('pedidoId')->name('vlt_reservar');

            // Remover reserva de um VLT
            Route::post(
                '/{pedidoId}/vlt-remover',
                [PedidoSaidaQBController::class, 'removerReservaVlt']
            )->whereNumber('pedidoId')->name('vlt_remover');

            // Resumo VLT do pedido (quanto falta / se pode finalizar)
            Route::get(
                '/{pedidoId}/vlt-resumo',
                [PedidoSaidaQBController::class, 'resumoVltPedido']
            )->whereNumber('pedidoId')->name('vlt_resumo');


            // =========================
            // 🚀 APROVAÇÃO INTELIGENTE
            // =========================
            // - reserva componentes
            // - devolve resumo VLT
            // - indica ação sugerida (finalizar ou produção)
            Route::post(
                '/{pedidoId}/aprovar-decisao',
                [PedidoSaidaQBController::class, 'aprovarComDecisao']
            )->whereNumber('pedidoId')->name('aprovar_decisao');

            Route::get('/pdvs-json', [PedidoSaidaQBController::class, 'pdvsJson'])
                ->name('pdvsJson');

            Route::get('/{pedidoId}/vlt-pronto', [PedidoSaidaQBController::class, 'verificarVltPronto'])
                ->whereNumber('pedidoId')->name('vlt_pronto_check');

            Route::post('/{pedidoId}/vlt-pronto-reservar', [PedidoSaidaQBController::class, 'reservarVltPronto'])
                ->whereNumber('pedidoId')->name('vlt_pronto_reservar');

            Route::post('/estoque/pedidos-saida/{id}/vlt-carrinho/reservar', [PedidoSaidaQBController::class, 'reservarVltCarrinho']);

            // novo (Step 2 - Reservar VLTs)
            Route::post('/estoque/pedidos-saida/{id}/vlts/reservar', [PedidoSaidaQBController::class, 'reservarVltsSelecionados'])
                ->name('saida.reservarVltsSelecionados');
        });

        // ===============================
        // 🔁 TRANSFERÊNCIAS DE PRODUTOS
        // ===============================
        Route::prefix('transferencias')->name('transferencias.')->group(function () {

            // tela principal
            Route::get('/', [TransferenciasController::class, 'index'])
                ->name('index');

            // ajax / buscas
            Route::get('/buscar-produtos', [TransferenciasController::class, 'buscarProdutos'])
                ->name('buscar_produtos');

            Route::get('/resumo-produto', [TransferenciasController::class, 'resumoProduto'])
                ->name('resumo_produto');

            Route::get('/depositos', [TransferenciasController::class, 'listarDepositos'])
                ->name('depositos');

            Route::get('/enderecos/{depositoId}', [TransferenciasController::class, 'enderecosPorDeposito'])
                ->whereNumber('depositoId')
                ->name('enderecos_por_deposito');

            Route::get('/galpoes/{depositoId}', [TransferenciasController::class, 'galpoesPorDeposito'])
                ->whereNumber('depositoId')
                ->name('galpoes_por_deposito');

            Route::get('/locais/{galpaoId}', [TransferenciasController::class, 'locaisPorGalpao'])
                ->whereNumber('galpaoId')
                ->name('locais_por_galpao');

            // histórico
            Route::get('/historico', [TransferenciasController::class, 'historicoProduto'])
                ->name('historico_produto');

            // select2 noteiros
            Route::get('/ajax/noteiros', [TransferenciasController::class, 'noteirosSelect2'])
                ->name('noteiros');

            Route::get('/noteiros-por-endereco', [TransferenciasController::class, 'noteirosPorEndereco'])
                ->name('noteiros_por_endereco');

            // salvar transferência
            Route::post('/', [TransferenciasController::class, 'store'])
                ->name('store');
        });

        // ===============================
        // 📦 LOCAIS DE ARMAZENAMENTO (Depósitos / Galpões / Locais)
        // ===============================
        Route::prefix('locais-armazenamento')->name('armazenamento.')->group(function () {

            // ✅ rota que seu menu está chamando
            Route::get('/', [LocaisArmazenamentoController::class, 'index'])->name('index');

            // resource sem index (porque o index agora é "/locais-armazenamento")
            Route::resource('locais', LocaisArmazenamentoController::class)
                ->except(['index'])
                ->names('locais');

            // Listagens / vínculos
            Route::get('depositos/{deposito}/locais',   [LocaisArmazenamentoController::class, 'porDeposito'])
                ->whereNumber('deposito')
                ->name('locais.por_deposito');

            Route::get('depositos/{deposito}/galpoes',  [LocaisArmazenamentoController::class, 'galpoesPorDeposito'])
                ->whereNumber('deposito')
                ->name('galpoes.por_deposito');

            Route::post('depositos/{deposito}/galpoes', [LocaisArmazenamentoController::class, 'storeGalpao'])
                ->whereNumber('deposito')
                ->name('galpoes.store');

            Route::get('galpoes/{galpao}/locais',       [LocaisArmazenamentoController::class, 'locaisPorGalpao'])
                ->whereNumber('galpao')
                ->name('locais.por_galpao');

            Route::post('galpoes/{galpao}/locais',      [LocaisArmazenamentoController::class, 'storeLocal'])
                ->whereNumber('galpao')
                ->name('locais.store_vinculado');

            // Depósitos
            Route::post('depositos', [LocaisArmazenamentoController::class, 'storeDeposito'])
                ->name('depositos.store');

            Route::get('depositos/{id}/json', [LocaisArmazenamentoController::class, 'showDeposito'])
                ->whereNumber('id')
                ->name('depositos.json');

            Route::put('depositos/{id}', [LocaisArmazenamentoController::class, 'updateDeposito'])
                ->whereNumber('id')
                ->name('depositos.update');

            // Galpões
            Route::get('galpoes/{id}/json', [LocaisArmazenamentoController::class, 'showGalpao'])
                ->whereNumber('id')
                ->name('galpoes.json');

            Route::put('galpoes/{id}', [LocaisArmazenamentoController::class, 'updateGalpao'])
                ->whereNumber('id')
                ->name('galpoes.update');

            // Locais (helpers json/update)
            Route::get('locais/{id}/json', [LocaisArmazenamentoController::class, 'showLocal'])
                ->whereNumber('id')
                ->name('locais.json');

            Route::put('locais/{id}', [LocaisArmazenamentoController::class, 'updateLocal'])
                ->whereNumber('id')
                ->name('locais.update');

            // Toggle status
            Route::patch('locais/{id}/toggle-status', [LocaisArmazenamentoController::class, 'toggleStatus'])
                ->whereNumber('id')
                ->name('locais.toggle_status');
        });

        Route::prefix('id-unico')->name('id_unico.')->group(function () {

            // Tela principal
            Route::get('/', [EstoqueUniqueController::class, 'create'])
                ->name('index');

            // Lançar (POST)
            Route::post('/lancar', [EstoqueUniqueController::class, 'store'])
                ->name('store');

            // Galpões por depósito
            Route::get('/depositos/{id}/galpoes', [EstoqueUniqueController::class, 'galpoesPorDeposito'])
                ->name('galpoes');

            // Locais por galpão
            Route::get('/galpoes/{id}/locais', [EstoqueUniqueController::class, 'locaisPorGalpao'])
                ->name('locais');
        });

        Route::prefix('produtos')->name('produtos.')->controller(ProdutosController::class)->group(function () {

            // (mantendo seus endpoints “antigos”, mas agora dentro de /estoque/produtos)
            Route::get('produtos_index', 'indexProdutos')->name('index');      // estoque.produtos.index
            Route::get('produtos_cad',   'cadProdutos')->name('cad');          // estoque.produtos.cad
            Route::post('create_produtos', 'createProdutos')->name('create');   // estoque.produtos.create

            Route::get('{id}/edit', 'editProdutos')->whereNumber('id')->name('edit');     // estoque.produtos.edit
            Route::put('{id}',      'updateProdutos')->whereNumber('id')->name('update'); // estoque.produtos.update

            Route::get('delete_produtos', 'deleteProdutos')->name('delete');   // estoque.produtos.delete

            Route::get('pegar_fornecedor', 'pegarFornecedor')->name('pegar_fornecedor'); // estoque.produtos.pegar_fornecedor
            Route::get('ncm/list',         'listarNcm')->name('ncm.list');                // estoque.produtos.ncm.list

            Route::get('{id}/view',        'viewProdutos')->whereNumber('id')->name('view'); // estoque.produtos.view
            Route::patch('{id}/desativar', 'desativar')->whereNumber('id')->name('desativar'); // estoque.produtos.desativar


            // =========================
            // Imagens do Produto
            // =========================
            Route::prefix('imagens')->name('imagens.')->group(function () {
                Route::put('{imagem}/principal', 'tornarImagemPrincipal')->whereNumber('imagem')->name('principal');
                Route::delete('{imagem}',        'removerImagem')->whereNumber('imagem')->name('remover');
                Route::get('{produto}/', 'galeriaImagens')->whereNumber('produto')->name('parcial');
            });
        });



        // futuras rotas internas
        // Route::get('/entradas', ...)->name('entradas.index');
        // Route::get('/transferencias', ...)->name('transferencias.index');
        // Route::get('/relatorios', ...)->name('relatorios.index');
    });

    Route::prefix('supplychain-novo')->name('supplychain.novo.')->group(function () {
        Route::get('/', [SupplyChainNovoController::class, 'index'])->name('index');
    });

    /*
    |---------------- Supply Chain (um único prefix) ----------------
    | Evita 'supplychain/supplychain'.
    */
    Route::prefix('supplychain')->group(function () {

        Route::prefix('estoque')->name('sc.estoque.')->group(function () {

            Route::get('unique-entry', [EstoqueUniqueController::class, 'create'])->name('unique.create');

            Route::post('unique-entry', [EstoqueUniqueController::class, 'store'])->name('unique.store');

            // NOVO: galpões por depósito
            Route::get('/depositos/{id}/galpoes', [EstoqueUniqueController::class, 'galpoesPorDepositoteste'])
                ->name('galpoes_por_depositoteste');

            // NOVO: locais por galpão
            Route::get('/galpoes/{id}/locais', [EstoqueUniqueController::class, 'locaisPorGalpaoteste'])
                ->name('locais_por_galpaoteste');
        });


        Route::prefix('sc/relatorios')
            ->name('sc.rel.')
            ->group(function () {

                Route::get('/buscar-produtos', [RelatoriosEstoqueController::class, 'buscarProdutosRelatorio'])->name('buscar_produtos_rel');

                // 1) Estoque por Produto (Entradas / Saídas / Disponível)
                Route::get('/estoque/produto', [RelatoriosEstoqueController::class, 'estoquePorProduto'])
                    ->name('estoque_produto');

                // 2) Estoque por Posição (Depósito / Galpão / Local)
                Route::get('/estoque/posicao', [RelatoriosEstoqueController::class, 'estoquePorPosicao'])
                    ->name('estoque_posicao');

                // 3) Movimentos por Produto (Detalhado)
                Route::get('/movimentos/produto', [RelatoriosEstoqueController::class, 'movimentosPorProduto'])
                    ->name('mov_produto');

                Route::get('/noteiros', [RelatoriosEstoqueController::class, 'relatorioNoteiros'])
                    ->name('noteiros');
            });

        Route::prefix('chamadosNovo')->name('supplychain.chamados.')->group(function () {

            // páginas base
            Route::get('/',                [ChamadosNovoController::class, 'index'])->name('index');
            Route::get('/create',          [ChamadosNovoController::class, 'create'])->name('create');
            Route::get('/lista',           [ChamadosNovoController::class, 'lista'])->name('lista');
            Route::post('/store',          [ChamadosNovoController::class, 'store'])->name('store');

            // APIs / dados (ESPECÍFICAS)
            Route::get('/s2/operadores',   [ChamadosNovoController::class, 's2Operadores'])->name('s2.operadores');
            Route::get('/s2/locais',       [ChamadosNovoController::class, 's2Locais'])->name('s2.locais');
            Route::get('/s2/maquinas',     [ChamadosNovoController::class, 's2Maquinas'])->name('s2.maquinas');

             // ✅ NOVAS ROTAS: Depósitos e Galpões (dinâmicos)
            Route::get('/depositos',       [ChamadosNovoController::class, 'getDepositos'])->name('depositos');
            Route::get('/galpoes',         [ChamadosNovoController::class, 'getGalpoes'])->name('galpoes.byDeposito');


            Route::get('/galpoes/{deposito_id}', [ChamadosNovoController::class, 'galpoesByDeposito'])
                ->whereNumber('deposito_id')->name('galpoes');
            Route::get('/locais/{galpao_id}',    [ChamadosNovoController::class, 'locaisByGalpao'])
                ->whereNumber('galpao_id')->name('locais');

            // NOVOS: categorias e tipos (precisam vir ANTES do {id})
            Route::get('/tipos/categorias', [ChamadosNovoController::class, 'tiposCategorias'])->name('tipos.categorias');
            Route::get('/tipos',            [ChamadosNovoController::class, 'tiposListar'])->name('tipos.listar');

            // === BUSCA + SALDO (para a tela de Materiais) ===
            // Busca única (SKU ou nome) → id/sku/nome
            //Route::get('/buscar-produto', [ChamadosNovoController::class, 'buscarProduto'])->name('buscarProduto');
            // Saldo disponível por produto (default depósito=4, pode sobrescrever com ?deposito_id=)
            Route::get('/produto/disponivel', [ChamadosNovoController::class, 'produtoDisponivel'])->name('saldoProduto');


            // --- tudo que tem {id} por último (e restrito a número)
            Route::get('/{id}',                 [ChamadosNovoController::class, 'show'])
                ->whereNumber('id')->name('show');

            // Comentários
            Route::get('/{id}/comentarios',    [ChamadosNovoController::class, 'comentarios'])
                ->whereNumber('id')->name('comentarios');
            Route::post('/{id}/comentar',      [ChamadosNovoController::class, 'comentar'])
                ->whereNumber('id')->name('comentar');

            // Status / técnico
            Route::post('/{id}/status',        [ChamadosNovoController::class, 'mudarStatus'])
                ->whereNumber('id')->name('status');
            Route::post('/{id}/finalizar',     [ChamadosNovoController::class, 'finalizar'])
                ->whereNumber('id')->name('finalizar');

            // Itens / Materiais
            Route::get('/{id}/itens',          [ChamadosNovoController::class, 'itens'])
                ->whereNumber('id')->name('itens');
            Route::post('/{id}/itens',         [ChamadosNovoController::class, 'addItem'])->whereNumber('id')->name('itens.add');
            Route::post('/{id}/itens/lancar', [ChamadosNovoController::class, 'lancarEstoque'])->name('itens.lancar');
            // Gerar OS + Print
            Route::post('/{id}/gerar-os', [ChamadosNovoController::class, 'gerarOS'])->whereNumber('id')->name('gerarOS');

            Route::get('/{id}/print', [ChamadosNovoController::class, 'print'])->whereNumber('id')->name('ordens.print');
            Route::delete('/{id}/itens/{item}', [ChamadosNovoController::class, 'removerItem'])->whereNumber('id')->whereNumber('item')->name('itens.remover');

            // Anexos
            Route::get('/{id}/anexos',         [ChamadosNovoController::class, 'anexos'])
                ->whereNumber('id')->name('anexos');
            Route::post('/{id}/anexar',        [ChamadosNovoController::class, 'anexar'])
                ->whereNumber('id')->name('anexar');

                
        });

        // ========== Manutenção ==========
        Route::prefix('manutencao')->name('sc.manut.')->group(function () {
            // ---- Chamados ----
            Route::get('chamados',               [ManutChamadosController::class, 'index'])->name('chamados.index');
            Route::get('chamados/create',        [ManutChamadosController::class, 'create'])->name('chamados.create');
            Route::post('chamados',              [ManutChamadosController::class, 'store'])->name('chamados.store');
            Route::get('chamados/{id}',          [ManutChamadosController::class, 'show'])->whereNumber('id')->name('chamados.show');
            Route::post('chamados/{id}/gerar-os', [ManutChamadosController::class, 'gerarOS'])->whereNumber('id')->name('chamados.gerarOS');
            Route::post('chamados/{id}/cancelar', [ManutChamadosController::class, 'cancelar'])->whereNumber('id')->name('chamados.cancelar');
            Route::get('select2/operadores', [ManutChamadosController::class, 'select2Operadores'])->name('sel2.operadores');
            Route::get('select2/locais_por_operador', [ManutChamadosController::class, 'select2LocaisPorOperador'])->name('sel2.locais_operador');
            Route::get('select2/maquinas_por_local', [ManutChamadosController::class, 'select2MaquinasPorLocal'])->name('sel2.maquinas_por_local');
            Route::get('sc/manut/galpoes-by-deposito', [ManutChamadosController::class, 'galpoesByDeposito'])->name('galpoes.byDeposito');
            Route::get('sc/manut/locais-by-galpao', [ManutChamadosController::class, 'locaisByGalpao'])->name('locais.byGalpao');
            Route::get('sc/manut/select2/produtos-estoque',  [ManutChamadosController::class, 'select2ProdutosEstoque'])->name('sel2.prod_estoque');

            // ---- Ordens de Serviço (OS) ----
            Route::get('os',              [ManutOrdensController::class, 'index'])->name('os.index');
            Route::get('os/{id}',         [ManutOrdensController::class, 'show'])->whereNumber('id')->name('os.show');
            Route::post('os',             [ManutOrdensController::class, 'store'])->name('os.store');
            Route::post('os/{id}/confirmar', [ManutOrdensController::class, 'confirmar'])->whereNumber('id')->name('os.confirmar');
            Route::post('os/{id}/iniciar',   [ManutOrdensController::class, 'iniciar'])->whereNumber('id')->name('os.iniciar');
            Route::post('os/{id}/qa',        [ManutOrdensController::class, 'qa'])->whereNumber('id')->name('os.qa');
            Route::post('manutencao/os/{id}/executor-nome',  [ManutOrdensController::class, 'definirExecutorNome'])->name('os.definirExecutorNome');
            Route::get('{id}/imprimir', [ManutOrdensController::class, 'imprimir'])->name('os.imprimir');
            Route::post('os/{id}/finalizar', [ManutOrdensController::class, 'finalizar'])->whereNumber('id')->name('os.finalizar');
            Route::post('{id}/retorno',  [ManutOrdensController::class, 'storeRetorno'])->name('os.retorno.store');
            // (GET) Tela/listagem de lançamentos 'E' pendentes ("Devolvido — OS ...") para autorizar/negar
            Route::get('os/{id}/devolvidos-pendentes',   [ManutOrdensController::class, 'devolvidosPendentes'])->whereNumber('id')->name('os.devolvidosPendentes');
            // (POST) Recebe as decisões (autoriza=1 / nega=0 + observação) e conclui a OS
            Route::post('os/{id}/finalizar-revisao',     [ManutOrdensController::class, 'finalizarRevisao'])->whereNumber('id')->name('os.finalizarRevisao');

            // ---- Select2 (apoio) ----
            Route::get('select2/equipamentos', [ManutOrdensController::class, 'select2Equipamentos'])->name('sel2.equip');
            Route::get('select2/produtos',     [ManutOrdensController::class, 'select2Produtos'])->name('sel2.prod');
        });

        Route::prefix('agrupamentos')->name('agrupamentos.')->group(function () {

            // Página principal
            Route::get('/', [AgrupamentoProdutosController::class, 'index'])->name('index');
            Route::post('/confirmar-all', [AgrupamentoProdutosController::class, 'confirmarAll'])->name('confirmarAll');
            Route::post('/store', [AgrupamentoProdutosController::class, 'store'])->name('store');
            Route::post('/confirmar/{id}', [AgrupamentoProdutosController::class, 'confirmar'])->name('confirmar');
            Route::post('/cancelar/{id}', [AgrupamentoProdutosController::class, 'cancelar'])->name('cancelar');
            Route::get('/{id}/itens', [AgrupamentoProdutosController::class, 'listarItens'])->name('itens.list');
            Route::post('/{id}/itens/add', [AgrupamentoProdutosController::class, 'addItem'])->name('itens.add');
            Route::delete('/{id}/itens/{itemId}', [AgrupamentoProdutosController::class, 'removeItem'])->name('itens.remove');
            Route::get('/{id}/historico', [AgrupamentoProdutosController::class, 'historico'])->name('historico');
            Route::get('/produtos/select2', [AgrupamentoProdutosController::class, 'produtosSelect2'])->name('produtos.select2');
            Route::get('/produtos/no-endereco', [AgrupamentoProdutosController::class, 'produtosNoEnderecoSelect2'])->name('produtos.no_endereco');

            // Apoio
            Route::get('/depositos', [AgrupamentoProdutosController::class, 'depositos'])->name('depositos');
            Route::get('/galpoes/{deposito}', [AgrupamentoProdutosController::class, 'galpoes'])->name('galpoes');
            Route::get('/locais/{galpao}',   [AgrupamentoProdutosController::class, 'locais'])->name('locais');
        });

        Route::prefix('pedidos-saida')->name('sc.pedidos_saida.')->group(function () {
            Route::get('/',              [PedidoSaidaQBController::class, 'index'])->name('index');
            Route::get('/detalhes',        [PedidoSaidaQBController::class, 'detalhes'])->name('detalhes_pedidosaida');

            Route::get('/list',          [PedidoSaidaQBController::class, 'list'])->name('list');       // JSON p/ DataTable
            Route::get('/create',        [PedidoSaidaQBController::class, 'create'])->name('create');
            Route::post('/',             [PedidoSaidaQBController::class, 'store'])->name('store');

            Route::get('/{id}/edit',     [PedidoSaidaQBController::class, 'edit'])->name('edit');
            Route::put('/{id}',          [PedidoSaidaQBController::class, 'update'])->name('update');
            Route::delete('/{id}',       [PedidoSaidaQBController::class, 'destroy'])->name('destroy');

            // Ações de fluxo
            Route::post('/{id}/aprovar', [PedidoSaidaQBController::class, 'aprovar'])->name('aprovar');
            Route::post('/{id}/cancelar', [PedidoSaidaQBController::class, 'cancelar'])->name('cancelar');

            Route::get('/detalhes-produtos', [PedidoSaidaQBController::class, 'detalhes_produtos'])
                ->name('detalhes_produtos');


            // 2) Verificação de estoque (modal)
            Route::get('/{pedidoId}/verificar-estoque', [PedidoSaidaQBController::class, 'verificarEstoque'])
                ->whereNumber('pedidoId')
                ->name('verificar_estoque_pedido');

            // 3) Aprovar pedido (total ou por terminal) — POST { terminal_id? }
            Route::post('/{pedidoId}/aprovar-pedido', [PedidoSaidaQBController::class, 'aprovarPedido'])
                ->whereNumber('pedidoId')
                ->name('aprovar_pedido');

            // 4) Checklist de produção (modal)
            Route::get('/{pedidoId}/checklist-producao', [PedidoSaidaQBController::class, 'checklistProducao'])
                ->whereNumber('pedidoId')
                ->name('checklist_producao');

            // 5) Salvar checklist (POST JSON: {pedido_id, checklist[]})
            Route::post('/salvar-checklist', [PedidoSaidaQBController::class, 'salvarChecklist'])
                ->name('salvar_checklist');
        });

        Route::get('/movimentacao',        [MovimentacaoMercadoriasController::class, 'index'])->name('sc.mov.index');
        Route::get('/movimentacao/data',   [MovimentacaoMercadoriasController::class, 'datatable'])->name('sc.mov.data');   // JSON p/ DataTable
        Route::get('/movimentacao/export', [MovimentacaoMercadoriasController::class, 'exportCsv'])->name('sc.mov.export'); // CS

        // ========== Entrada de Mercadorias ==========
        Route::prefix('entrada_mercadorias')->name('entrada.')->group(function () {
            Route::get('/',                 [EntradaMercadoriaController::class, 'index'])->name('index');
            Route::get('/create',           [EntradaMercadoriaController::class, 'create'])->name('create');
            Route::post('/store',           [EntradaMercadoriaController::class, 'store'])->name('store');
            Route::get('/{id}/edit',        [EntradaMercadoriaController::class, 'edit'])->name('edit');
            Route::post('/{id}/update',     [EntradaMercadoriaController::class, 'update'])->name('update');
            Route::delete('/{id}',          [EntradaMercadoriaController::class, 'destroy'])->name('destroy');

            // ações
            Route::post('/{id}/aprovar',    [EntradaMercadoriaController::class, 'aprovar'])->name('aprovar');
            Route::post('/import-xml',      [EntradaMercadoriaController::class, 'importXml'])->name('importXml');

            // ajax
            Route::get('/pedido/{id}/itens', [EntradaMercadoriaController::class, 'pedidoItens'])->name('pedido.itens');
            Route::get('/{id}/itens',       [EntradaMercadoriaController::class, 'itensEntrada'])->name('itensEntrada');
            Route::post('/locais/quick-store', [EntradaMercadoriaController::class, 'storeLocalQuick'])->name('locais.quickStore');

            // Ajax cascata/apoio gerais (sem duplicar prefixo)
            Route::get('galpoes/por-deposito/{deposito}', [EntradaMercadoriaController::class, 'galpoesPorDepositoEntrada'])->name('galpoesPorDeposito');
            Route::get('locais/por-galpao/{galpao}',      [EntradaMercadoriaController::class, 'locaisPorGalpaoEntrada'])->name('locaisPorGalpao');
            Route::get('depositos/json',                  [EntradaMercadoriaController::class, 'depositosJson'])->name('depositos.json');
        });



        // ========== Pedidos de Compra ==========
        Route::prefix('pedidos-compra')->name('pedidoscompra.')->group(function () {
            Route::get('/',             [PedidoCompraController::class, 'index'])->name('index');
            Route::get('/create',       [PedidoCompraController::class, 'create'])->name('create');
            Route::post('/',            [PedidoCompraController::class, 'store'])->name('store');
            Route::get('/{id}/edit',    [PedidoCompraController::class, 'edit'])->name('edit');
            Route::put('/{id}',         [PedidoCompraController::class, 'update'])->name('update');

            // ajax auxiliares
            Route::get('/detalhes/{id}',            [PedidoCompraController::class, 'detalhes'])->name('detalhes');
            Route::post('/items/{itemId}/receive',  [PedidoCompraController::class, 'receiveItem'])->name('items.receive');

            // status
            Route::patch('/{id}/status',            [PedidoCompraController::class, 'updateStatus'])->name('status');
        });

        // ========== Fornecedores utilidades ==========
        // mantém o name('supplychain.pegar_uf_cidade') usado no JS
        Route::get('pegar_uf_cidade', [FornecedoresController::class, 'pegarUfEstado'])
            ->name('supplychain.pegar_uf_cidade');

        // ========== Fornecedores ==========
        Route::prefix('fornecedores')->name('fornecedores.')->group(function () {
            Route::get('/',            [FornecedoresController::class, 'index'])->name('index');
            Route::get('/create',      [FornecedoresController::class, 'create'])->name('create');
            Route::post('/',           [FornecedoresController::class, 'store'])->name('store');
            Route::get('/{id}/edit',   [FornecedoresController::class, 'edit'])->name('edit');
            Route::put('/{id}',        [FornecedoresController::class, 'update'])->name('update');
            Route::delete('/{id}',     [FornecedoresController::class, 'destroy'])->name('destroy');
        });

        // ========== Locais de Armazenamento ==========
        Route::name('supplychain.')->group(function () {
            Route::resource('locais', LocaisArmazenamentoController::class)->names('locais');

            Route::get('depositos/{deposito}/locais',   [LocaisArmazenamentoController::class, 'porDeposito'])->name('locais.por_deposito');
            Route::get('depositos/{deposito}/galpoes',  [LocaisArmazenamentoController::class, 'galpoesPorDeposito'])->name('galpoes.por_deposito');
            Route::post('depositos/{deposito}/galpoes', [LocaisArmazenamentoController::class, 'storeGalpao'])->name('galpoes.store');

            Route::get('galpoes/{galpao}/locais',       [LocaisArmazenamentoController::class, 'locaisPorGalpao'])->name('locais.por_galpao');
            Route::post('galpoes/{galpao}/locais',      [LocaisArmazenamentoController::class, 'storeLocal'])->name('locais.store_vinculado');

            Route::post('depositos',                    [LocaisArmazenamentoController::class, 'storeDeposito'])->name('depositos.store');
            Route::patch('locais/{id}/toggle-status',   [LocaisArmazenamentoController::class, 'toggleStatus'])->name('locais.toggle_status');

            Route::get('depositos/{id}/json',           [LocaisArmazenamentoController::class, 'showDeposito'])->name('depositos.json');
            Route::put('depositos/{id}',                [LocaisArmazenamentoController::class, 'updateDeposito'])->name('depositos.update');

            Route::get('galpoes/{id}/json',             [LocaisArmazenamentoController::class, 'showGalpao'])->name('galpoes.json');
            Route::put('galpoes/{id}',                  [LocaisArmazenamentoController::class, 'updateGalpao'])->name('galpoes.update');

            Route::get('locais/{id}/json',              [LocaisArmazenamentoController::class, 'showLocal'])->name('locais.json');
            Route::put('locais/{id}',                   [LocaisArmazenamentoController::class, 'updateLocal'])->name('locais.update');
        });

        // ========== Transferências ==========
        Route::name('sc.')->group(function () {
            Route::get('transferencias',                         [TransferenciasController::class, 'index'])->name('transferencias.index');
            Route::get('transferencias/buscar-produtos',         [TransferenciasController::class, 'buscarProdutos'])->name('transferencias.buscar_produtos');
            Route::get('transferencias/resumo-produto',          [TransferenciasController::class, 'resumoProduto'])->name('transferencias.resumo_produto');
            Route::get('transferencias/depositos',               [TransferenciasController::class, 'listarDepositos'])->name('transferencias.depositos');
            Route::get('transferencias/enderecos/{depositoId}',  [TransferenciasController::class, 'enderecosPorDeposito'])->whereNumber('depositoId')->name('transferencias.enderecos_por_deposito');
            Route::post('transferencias',                        [TransferenciasController::class, 'store'])->name('transferencias.store');
            Route::get('transferencias/galpoes/{depositoId}',    [TransferenciasController::class, 'galpoesPorDeposito'])->whereNumber('depositoId')->name('transferencias.galpoes_por_deposito');
            Route::get('transferencias/locais/{galpaoId}',       [TransferenciasController::class, 'locaisPorGalpao'])->whereNumber('galpaoId')->name('transferencias.locais_por_galpao');
            Route::get('transferencias/historico',               [TransferenciasController::class, 'historicoProduto'])->name('transferencias.historico_produto');
            Route::get('/ajax/transfer/noteiros', [TransferenciasController::class, 'noteirosSelect2'])->name('transferencias.noteiros'); // usado pelo Select2
            Route::get('/transfer/noteiros-por-endereco', [TransferenciasController::class, 'noteirosPorEndereco'])->name('transferencias.noteirosPorEndereco');
        });

        // ========== HUB SupplychainController ==========
        Route::name('supplychain.')->controller(SupplychainController::class)->group(function () {
            // Dashboard
            Route::get('index', 'index')->name('index');
            Route::get('painelprod_index', 'indexpainelprod')->name('painelprod_index');

            // Bens Imobilizados
            Route::get('bens_imobilizados_index', 'bens_imobilizados_index')->name('bens_imobilizados_index');
            Route::get('bens_imobilizados_cad', 'bens_imobilizados_cad')->name('bens_imobilizados_cad');
            Route::post('create_bensimobilizados', 'createBensImobilizados')->name('create_bensimobilizados');
            Route::get('detalhes-bensimobilizados', 'DetalhesBensImobilizados')->name('detalhes_bensimobilizados');
            Route::get('pegar_centro_custo', 'pegarCentroCusto')->name('pegar_centro_custo');
            Route::get('edit-bens_imobilizados/{id}', 'editBendImobilizados')->name('edit_bens_imobilizados');
            Route::post('update_bens_imobilizados', 'updateBensImobilizados')->name('update_bens_imobilizados');
            Route::get('delete_bensimobilizados', 'deleteBensImobilizados')->name('delete_bensimobilizados');

            // Centro de Custo
            Route::get('centro_custo_index', 'centro_custo_index')->name('centro_custo_index');
            Route::get('centro_custo_cad', 'centro_custo_cad')->name('centro_custo_cad');
            Route::any('filtro_centro_custo', 'filtro_centro_custo')->name('filtro_centro_custo');
            Route::post('create_centrocusto', 'createCentroCusto')->name('create_centrocusto');
            Route::get('edit-centrocusto/{id}', 'editCentroCusto')->name('edit_centro_custo');
            Route::post('update_centro_custo', 'updateCentroCusto')->name('update_centro_custo');
            Route::get('delete_centro_custo', 'deleteCentroCusto')->name('delete_centro_custo');

            // Grupo de Bens
            Route::get('grupo_bens_index', 'grupo_bens_index')->name('grupo_bens_index');
            Route::get('grupo_bens_cad', 'grupo_bens_cad')->name('grupo_bens_cad');
            Route::any('filtro_grupo_bens', 'filtro_grupo_bens')->name('filtro_grupo_bens');
            Route::post('create_grupo_bens', 'createGrupoBens')->name('create_grupo_bens');
            Route::get('edit-grupo_bens/{id}', 'editGrupoBens')->name('edit_grupo_bens');
            Route::post('update_grupo_bens', 'updateGrupoBens')->name('update_grupo_bens');
            Route::get('delete_grupo_bens', 'deleteGrupoBens')->name('delete_grupo_bens');

            // Depósito (visões)
            Route::get('deposito_view_produtos/{id}', 'porDeposito')->name('deposito_view_produtos');

            // PDV
            Route::get('ponto_venda_index', 'indexPontoVenda')->name('ponto_venda_index');
            Route::get('ponto_venda_cad', 'cadPontoVenda')->name('ponto_venda_cad');
            Route::post('create_ponto_venda', 'createPontoVenda')->name('create_ponto_venda');
            Route::get('detalhes_ponto_venda', 'DetalhesPontoVenda')->name('detalhes_ponto_venda');
            Route::get('edit_ponto_venda/{id}', 'editPontoVenda')->name('edit_ponto_venda');
            Route::post('update_ponto_venda', 'updatePontoVenda')->name('update_ponto_venda');
            Route::get('view_ponto_venda', 'viewPontoVenda')->name('view_ponto_venda');
            Route::get('delete_ponto_venda', 'deletePontoVenda')->name('delete_ponto_venda');
            Route::get('apiterminal', 'getTerminal')->name('apiterminal');
            Route::get('delete_terminais', 'deleteTerminais')->name('delete_terminais');

            // Produtos (novo)
            Route::get('produtos_index', 'indexProdutos')->name('produtos_index');
            Route::get('produtos_cad', 'cadProdutos')->name('produtos_cad');
            Route::post('create_produtos', 'createProdutos')->name('create_produtos');
            Route::get('produtos/{id}/edit', 'editProdutos')->name('edit_produtos');
            Route::put('produtos/{id}', 'updateProdutos')->name('update_produtos');
            Route::get('delete_produtos', 'deleteProdutos')->name('delete_produtos');
            Route::get('pegar_fornecedor', 'pegarFornecedor')->name('pegar_fornecedor');
            Route::get('ncm/list', 'listarNcm')->name('ncm.list');
            Route::get('produtos/{id}/view', 'viewProdutos')->whereNumber('id')->name('produtos.view');
            Route::patch('produtos/{id}/desativar', 'desativar')->name('produtos.desativar');

            // imagens produto
            Route::put('/imagens/{imagem}/principal', 'tornarImagemPrincipal')->name('produtos.imagens.principal');
            Route::delete('/imagens/{imagem}',        'removerImagem')->name('produtos.imagens.remover');
            Route::get('/imagens',                    'galeriaImagens')->name('produtos.imagens.parcial');


            Route::get('pegar_pdv', 'pegar_pdv')->name('pegar_pdv');


            // OS / Logística / Visualização
            Route::get('pedidosaida_ordemservico/{id}', 'Ordempedidosaida')->name('pedidosaida_ordemservico');
            Route::get('pedidosaida_visu/{id}', 'showPedidoSaida')->name('pedidosaida_visu');
        });
    });
});
