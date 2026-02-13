<div class="col-sm-12">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">

                {{-- PAGE HEADER - Entrada de Mercadorias --}}
                <div class="page-header mb-3 em-header">
                    <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ph-icon d-none d-sm-inline-flex me-2"><i class="bi bi-box-seam"></i></div>
                            <div>
                                <h1 class="page-title mb-0">Entrada de Mercadorias</h1>
                                <div class="page-subtitle text-muted small">Lance entradas manualmente por pedido ou sem
                                    pedido.</div>
                            </div>
                        </div>

                        <nav aria-label="breadcrumb" class="ms-auto">
                            <ol class="breadcrumb mb-0 small">
                                <li class="breadcrumb-item"><a href="" class="text-decoration-none">Início</a>
                                </li>
                                <li class="breadcrumb-item">Supply Chain</li>
                                <li class="breadcrumb-item active" aria-current="page">Entrada</li>
                            </ol>
                        </nav>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header card-no-border">
                        <h5>Incluir Entrada de Mercadorias</h5>
                    </div>

                    <div class="card-body">
                        {{-- ===================== FORM ÚNICO ===================== --}}
                        <form id="formEntrada" method="POST" action="{{ route('entrada.store') }}"
                            enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="qtd_nota_manual" id="qtd_nota_manual">

                            {{-- Linha: Modo + Pedido na mesma linha --}}
                            <div class="row g-3 mb-3 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label">Modo de Inclusão</label>
                                    <select id="entrada_modo" name="entrada_modo" class="form-select">
                                        <option value="manual" selected>Manual (selecionar Pedido)</option>
                                        <option value="manual_sem_pedido">Manual (sem Pedido)</option>
                                        <!-- <option value="xml">Automático (XML NF-e)</option> -->
                                    </select>
                                </div>

                                <div class="col-md-5" id="col-pedido-compra">
                                    <label class="form-label">Pedido de Compra</label>
                                    <select name="pedido_compra_id" id="pedido_compra_id" class="form-select">
                                        <option value="">Selecione...</option>
                                        @foreach ($pedidos as $p)
                                            <option value="{{ $p->id }}">#{{ $p->id }} -
                                                {{ $p->dt_pedido_compra }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- ===================== SECÇÃO: MANUAL COM PEDIDO ===================== --}}
                            <div id="section-manual-pedido">
                                <div class="row g-3 mb-3 align-items-end">
                                    {{-- Fornecedor (oculto aqui) --}}
                                    <div class="col-md-4 d-none">
                                        <label class="form-label">Fornecedor</label>
                                        <select name="fornecedor_id" id="fornecedor_id" class="form-select">
                                            <option value="">Selecione...</option>
                                            @foreach ($fornecedores as $f)
                                                <option value="{{ $f->id }}">{{ $f->nome }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                {{-- Info do pedido selecionado --}}
                                <div id="pedido_header" class="mb-2" style="display:none"></div>

                                {{-- Metadados da conferência --}}
                                <div id="box-meta" class="row g-3 mb-3" style="display:none">
                                    <div class="col-md-3">
                                        <label class="form-label">Status Conferência</label>
                                        <select name="status_conferencia" id="status_conferencia" class="form-select">
                                            <option value="completo">Completo</option>
                                            <option value="divergente">Completo com Divergência</option>
                                            <option value="incompleto">Incompleto</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label">Número da Nota</label>
                                        <input type="text" name="numero_nota" id="numero_nota" class="form-control"
                                            placeholder="Ex.: 12345">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Conferido por</label>
                                        <input type="text" name="conferido_por" id="conferido_por"
                                            class="form-control" value="{{ auth()->user()->name ?? '' }}" readonly>
                                    </div>
                                </div>

                                {{-- RESUMO DO PEDIDO --}}
                                <div id="box-resumo" class="mb-3" style="display:none">
                                    <div class="border rounded p-3 mb-3 linha-sp">
                                        <h6 class="mb-2">Histórico total de produtos</h6>
                                        <div class="recent-table table-responsive custom-scrollbar">
                                            <table class="table table-sm align-middle" id="tblResumoPedido">
                                                <thead>
                                                    <tr>
                                                        <th style="min-width:80px">ID Produto</th>
                                                        <th>Nome Produto</th>
                                                        <th style="min-width:120px">Qtd Pedido (Total)</th>
                                                        <th style="min-width:160px">Lançar Qtd Nota (Total)</th>
                                                        <th style="min-width:140px">Qtd Digitada (Detalhe)</th>
                                                        <th style="min-width:120px">Diferença</th>
                                                        <th style="min-width:160px">Depósito</th>
                                                        <th style="min-width:160px">Galpão</th>
                                                        <th style="min-width:160px">Local</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyResumo"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                {{-- DETALHE (com pedido) --}}
                                <div id="box-itens" style="display:none">
                                    <div class="border rounded p-3 mb-3 linha-sp">
                                        <h6 class="mb-2">Histórico detalhado de produtos</h6>
                                        <div class="recent-table table-responsive custom-scrollbar">
                                            <table class="table" id="tblItensPedido">
                                                <thead>
                                                    <tr>
                                                        <th style="min-width:80px">ID Produto</th>
                                                        <th>Nome Produto</th>
                                                        <th style="min-width:90px">Qtd Pedido</th>
                                                        <th style="min-width:120px">Valor</th>
                                                        <th style="min-width:130px">Nº Lote</th>
                                                        <th style="min-width:130px">Nº Série</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyItens"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>{{-- /section-manual-pedido --}}

                            {{-- ===================== SECÇÃO: MANUAL SEM PEDIDO ===================== --}}
                            <div id="section-manual-sem-pedido" style="display:none">
                                <div class="card sp-card mb-3">
                                    <div class="card-body p-3">
                                        {{-- Linha única/dupla via grid (responsivo) --}}
                                        <div class="sp-row align-items-end">
                                            <div class="sp-col sp-prod" style="margin: 0px 0px -21px 0px;">
                                                <label class="form-label">Produto</label>
                                                <select id="sp_produto_sel" class="form-select control-std"
                                                    required></select>
                                            </div>

                                            <div class="sp-col sp-saldo">
                                                <label class="form-label">Saldo Atual</label>
                                                <input id="sp_saldo" type="text" class="form-control control-std"
                                                    value="0" readonly>
                                                <small id="sp_saldo_hint" class="text-muted d-none"></small>
                                            </div>

                                            <div class="sp-col sp-qtd">
                                                <label class="form-label">Qtd</label>
                                                <input id="sp_qtd_sel" type="number"
                                                    class="form-control control-std" min="0" step="0.0001"
                                                    required>
                                            </div>

                                            <div class="sp-col sp-vl">
                                                <label class="form-label">Valor Unit.</label>
                                                <input id="sp_vl_sel" type="text" inputmode="decimal"
                                                    class="form-control control-std" placeholder="0,00" required>
                                            </div>

                                            <div class="sp-col sp-vltot">
                                                <label class="form-label">Valor Total</label>
                                                <input id="sp_vl_total" type="text"
                                                    class="form-control control-std" value="0,00" readonly>
                                            </div>

                                            <div class="sp-col sp-dep">
                                                <label class="form-label">Depósito</label>
                                                <select id="sp_dep_sel" class="form-select control-std" required>
                                                    <option value="">Selecione...</option>
                                                </select>
                                            </div>

                                            <div class="sp-col sp-galp">
                                                <label class="form-label">Galpão</label>
                                                <select id="sp_galp_sel" class="form-select control-std" disabled
                                                    required>
                                                    <option value="">Selecione...</option>
                                                </select>
                                            </div>

                                            <div class="sp-col sp-local">
                                                <label class="form-label">Local</label>
                                                <select id="sp_local_sel" class="form-select control-std" disabled
                                                    required>
                                                    <option value="">Selecione...</option>
                                                </select>
                                                <input id="sp_local_outro" type="text"
                                                    class="form-control mt-2 d-none"
                                                    placeholder="Digite o novo local">
                                            </div>

                                            <div class="sp-col sp-acao">
                                                <label class="form-label d-block">&nbsp;</label>
                                                <button type="button" class="btn btn-outline-primary w-100"
                                                    onclick="spAddProduto()">Adicionar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="border rounded p-3 mb-3 linha-sp">
                                    <div class="table-responsive mt-3">
                                        <table class="table table-sm align-middle">
                                            <thead>
                                                <tr>
                                                    <th style="min-width:80px">ID Produto</th>
                                                    <th>Produto</th>
                                                    <th style="min-width:120px">Saldo Atual</th> <!-- NOVA -->
                                                    <th style="min-width:120px">Qtd Lançar</th>
                                                    <th style="min-width:140px">Saldo Atualizado</th> <!-- NOVA -->
                                                    <th style="min-width:120px">Valor Unit.</th>
                                                    <th style="min-width:120px">Valor Total</th>
                                                    <th style="min-width:160px">Depósito</th>
                                                    <th style="min-width:160px">Galpão</th>
                                                    <th style="min-width:160px">Local</th>
                                                    <th style="min-width:80px">Ação</th>
                                                </tr>
                                            </thead>
                                            <tbody id="sp_tbodyItens">
                                                <tr id="sp_emptyRow">
                                                    <td colspan="11" class="text-center text-muted py-4">
                                                        Nenhum item adicionado. Use o formulário acima e clique em
                                                        <strong>Adicionar</strong>.
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>{{-- /section-manual-sem-pedido --}}

                            {{-- ===================== SECÇÃO: XML ===================== --}}
                            <div id="box-xml" style="display:none">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Arquivo XML NF-e</label>
                                        <input type="file" name="xml_nfe" class="form-control" accept=".xml">
                                    </div>
                                </div>
                                <div class="mt-3 d-flex gap-2">
                                    <a class="btn btn-light" onclick="VoltarEntradaMerc()">Voltar</a>
                                    <button class="btn btn-primary" type="submit">Importar XML</button>
                                </div>
                            </div>

                            {{-- Botões gerais --}}
                            <div class="mt-3 d-flex gap-2" id="footer-buttons">
                                <button id="btn_cadastrar_pedidoCompra" class="btn btn-primary" type="button"
                                    onclick="entrada_mercadoriasStore(this);">Salvar</button>
                                <a class="btn btn-light" onclick="VoltarEntradaMerc()">Voltar</a>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
    /* tudo à esquerda no grid “sem pedido” */
    #sp_tbodyItens td {
        text-align: left !important;
    }

    /* destaque em vermelho + negrito */
    #sp_tbodyItens td.sc-emph {
        color: #dc3545;
        font-weight: 700;
    }

    /* Select2 – produto: SKU e Nome em azul (dropdown e seleção) */
    .select2-prod-dd .s2-card .s2-id,
    .select2-prod-dd .s2-card .s2-name {
        color: #0094B5;
    }

    /* Ajuste do traço (—) para acompanhar o azul */
    .select2-prod-dd .s2-card .s2-dash {
        color: #0094B5;
    }

    /* Na área de seleção (controle fechado) */
    #sp_produto_sel+.select2 .select2-selection__rendered {
        color: #000;
    }



    /* (2) HOVER/FOCUS: só quando o item está destacado */
    .select2-prod-dd .select2-results__option--highlighted[aria-selected] .s2-card .s2-id,
    .select2-prod-dd .select2-results__option--highlighted[aria-selected] .s2-card .s2-name,
    .select2-prod-dd .select2-results__option--highlighted[aria-selected] .s2-card .s2-dash {
        color: #0a58ca !important;
    }

    /* (opcional) se você tinha definido fundo colorido antes, neutraliza: */
    .select2-prod-dd .select2-results__option--highlighted[aria-selected] {
        background-color: inherit !important;
        /* remova esta linha se quiser manter o fundo padrão */
    }

    /* ------------ rótulos de botões: escondem até 1920px de largura ------------ */
    .btn-label-fhd {
        display: inline;
    }

    @media (max-width:1920px) {
        .btn-label-fhd {
            display: none !important;
        }
    }

    /* altura única */
    :root {
        --ctrl-h: 44px;
    }

    /* inputs/selects nativos */
    .form-control,
    .form-select {
        height: var(--ctrl-h) !important;
        padding: .375rem .75rem !important;
        line-height: 1.5 !important;
        font-size: .95rem !important;
        box-sizing: border-box !important;
    }

    /* Select2 – base */
    .select2-container {
        width: 100% !important;
    }

    .select2-container--bootstrap-5 .select2-selection {
        min-height: var(--ctrl-h) !important;
        height: var(--ctrl-h) !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 .75rem !important;
        border: 1px solid var(--bs-border-color, #ced4da) !important;
        border-radius: .375rem !important;
        background: #fff !important;
        box-sizing: border-box !important;
    }

    .select2-container--bootstrap-5 .select2-selection__rendered {
        line-height: normal !important;
        padding-left: 0 !important;
        font-size: .95rem !important;
    }

    .select2-container--bootstrap-5 .select2-selection__arrow {
        height: 100% !important;
        right: .5rem !important;
    }

    /* ===== Cabeçalho "Sem pedido" — Grid com áreas ===== */
    #section-manual-sem-pedido .sp-row {
        display: grid !important;
        gap: .75rem;
        align-items: end;
        overflow: visible !important;
        /* BASE: 1 linha para telas largas */
        grid-template-columns: 2.2fr 1.0fr .7fr .8fr .9fr 1.0fr 1.1fr 2.0fr .8fr;
        /* prod saldo qtd vl vltot dep galp local acao */
        grid-template-areas: "prod saldo qtd vl vltot dep galp local acao";
    }

    /* mapeamento das áreas */
    #section-manual-sem-pedido .sp-prod {
        grid-area: prod;
    }

    #section-manual-sem-pedido .sp-saldo {
        grid-area: saldo;
    }

    #section-manual-sem-pedido .sp-qtd {
        grid-area: qtd;
    }

    #section-manual-sem-pedido .sp-vl {
        grid-area: vl;
    }

    #section-manual-sem-pedido .sp-vltot {
        grid-area: vltot;
    }

    #section-manual-sem-pedido .sp-dep {
        grid-area: dep;
    }

    #section-manual-sem-pedido .sp-galp {
        grid-area: galp;
    }

    #section-manual-sem-pedido .sp-local {
        grid-area: local;
    }

    #section-manual-sem-pedido .sp-acao {
        grid-area: acao;
    }

    /* ≤1920px: quebrar em 2 linhas */
    @media (max-width:1920px) {
        #section-manual-sem-pedido .sp-row {
            grid-template-columns: 2.2fr 1.0fr .7fr .8fr .9fr;
            grid-template-areas:
                "prod  saldo qtd  vl   vltot"
                "dep   galp  local local acao";
        }
    }

    @media (max-width:1200px) {
        #section-manual-sem-pedido .sp-row {
            grid-template-columns: 2fr .9fr .6fr .7fr .8fr;
            grid-template-areas:
                "prod  saldo qtd  vl   vltot"
                "dep   galp  local local acao";
        }
    }

    @media (max-width:992px) {
        #section-manual-sem-pedido .sp-row {
            grid-template-columns: 1.6fr .9fr .6fr .7fr .8fr;
            grid-template-areas:
                "prod  saldo qtd  vl   vltot"
                "dep   galp  local local acao";
        }
    }

    /* Zera larguras antigas para não conflitar */
    #section-manual-sem-pedido .sp-col,
    #section-manual-sem-pedido .sp-prod,
    #section-manual-sem-pedido .sp-saldo,
    #section-manual-sem-pedido .sp-qtd,
    #section-manual-sem-pedido .sp-vl,
    #section-manual-sem-pedido .sp-vltot,
    #section-manual-sem-pedido .sp-dep,
    #section-manual-sem-pedido .sp-galp,
    #section-manual-sem-pedido .sp-local,
    #section-manual-sem-pedido .sp-acao {
        min-width: 0 !important;
        flex: initial !important;
        width: auto !important;
    }

    /* Números alinhados à direita */
    #section-manual-sem-pedido .sp-qtd input,
    #section-manual-sem-pedido .sp-vl input,
    #section-manual-sem-pedido .sp-vltot input {
        text-align: right;
    }

    /* Mesma altura dentro da linha */
    #section-manual-sem-pedido .sp-row .form-control,
    #section-manual-sem-pedido .sp-row .form-select {
        height: var(--ctrl-h) !important;
    }

    #section-manual-sem-pedido .sp-row .select2-container--bootstrap-5 .select2-selection--single {
        height: var(--ctrl-h) !important;
        min-height: var(--ctrl-h) !important;
    }

    /* tabela vazia “Sem itens” */
    #sp_emptyRow td {
        color: #6c757d;
    }

    /* ===== Header ===== */
    .em-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
        overflow: hidden;
        position: relative;
    }

    /* garante o layout mesmo se mudar utilitários no HTML */
    .em-header .page-header__inner {
        width: 100%;
        max-width: 100%;
        padding: 0;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .em-header .page-header__inner>* {
        min-width: 0;
    }

    /* ícone oculto (como no index) */
    .em-header .ph-icon {
        display: none !important;
    }

    /* título sem fundo algum e com o tamanho do index */
    .em-header .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800;
        letter-spacing: .2px;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.15;
        background: transparent !important;
        /* remove “fundo branco” */
    }

    .em-header .page-title::before,
    .em-header .page-title::after {
        content: none !important;
        display: none !important;
        /* bloqueia ornamentos do tema */
    }

    /* subtítulo alinhado ao título (linha de baixo) */
    .em-header .page-subtitle {
        margin-top: .25rem;
        color: #6c757d;
        background: transparent;
        font-size: .875rem;
        /* equivalente ao .small */
    }

    /* breadcrumb (lado direito) */
    .em-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
        margin: .25rem 0 0 0;
        background: transparent;
    }

    .em-header .breadcrumb .breadcrumb-item a {
        color: var(--ph-accent);
        text-decoration: none;
    }

    .em-header .breadcrumb .breadcrumb-item.active {
        color: #6c757d;
    }

    .em-header .breadcrumb .breadcrumb-item+.breadcrumb-item::before {
        color: rgba(0, 0, 0, .35);
    }

    /* sticky somente em telas grandes (como no index) */
    @media (min-width:992px) {
        .em-header {
            position: sticky;
            top: 12px;
            z-index: 2;
        }
    }

    /* --- Quick Local (inline) --- */
    .local-quick-wrap {
        width: 100%;
    }

    .local-quick-wrap .input-group {
        width: 100%;
    }

    .local-quick-wrap .input-group>.form-control {
        height: var(--ctrl-h);
    }

    .local-quick-wrap .input-group>.btn {
        height: var(--ctrl-h);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        /* evita encolher */
        min-width: 44px;
        /* garante ícone visível */
        padding-inline: .75rem;
    }

    .local-quick-wrap .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>

{{-- Rotas para o JS --}}
<script>
    window.SC_ROUTES = Object.assign({}, window.SC_ROUTES, {
        entradaIndex: @json(route('entrada.index')),
        entradaCreate: @json(route('entrada.create')),
        entradaStore: @json(route('entrada.store')),
        entradaPedidoItens: @json(route('entrada.pedido.itens', ['id' => '__ID__'])),
        galpoesPorDeposito: @json(route('supplychain.galpoes.por_deposito', ['deposito' => '__ID__'])),
        locaisPorGalpao: @json(route('supplychain.locais.por_galpao', ['galpao' => '__ID__'])),
        fornecedoresSelect2: @json(route('fornecedores.select2')),
        produtosSelect2: @json(route('produtos.select2')),
        entradaAprovar: @json(route('entrada.aprovar', ['id' => '__ID__'])),
        itensEntrada: @json(route('entrada.itensEntrada', ['id' => '__ID__'])),
        produtosSaldo: @json(route('produtos.saldo')),
        localQuickStore: @json(route('entrada.locais.quickStore')),
    });

    window.SC_DATA = Object.assign({}, window.SC_DATA, {
        depositos: @json($depositos ?? []),
        userName: @json(auth()->user()->name ?? '')
    });

    // Toggle das seções conforme modo
    (function() {
        const $modo = document.getElementById('entrada_modo');
        const $secPedido = document.getElementById('section-manual-pedido');
        const $secSemPedido = document.getElementById('section-manual-sem-pedido');
        const $boxXML = document.getElementById('box-xml');
        const $footer = document.getElementById('footer-buttons');
        const $colPedido = document.getElementById('col-pedido-compra');
        const $selPedido = document.getElementById('pedido_compra_id');

        function toggleByMode() {
            const v = $modo.value;
            const showPedido = (v === 'manual');
            const showSemPedido = (v === 'manual_sem_pedido');
            const showXML = (v === 'xml');

            $secPedido.style.display = showPedido ? '' : 'none';
            $secSemPedido.style.display = showSemPedido ? '' : 'none';
            $boxXML.style.display = showXML ? '' : 'none';
            $footer.style.display = showXML ? 'none' : '';

            const hidePedido = (v === 'manual_sem_pedido');
            $colPedido.style.display = hidePedido ? 'none' : '';
            if (hidePedido) {
                $selPedido.disabled = true;
                $selPedido.value = '';
            } else {
                $selPedido.disabled = false;
            }
        }
        $modo.addEventListener('change', toggleByMode);
        toggleByMode();
    })();

    // Cálculo Valor Total (linha sem pedido)
    (function() {
        const qtdEl = document.getElementById('sp_qtd_sel');
        const vlEl = document.getElementById('sp_vl_sel');
        const totEl = document.getElementById('sp_vl_total');

        function parseBR(s) {
            return parseFloat(String(s || '0').replace(/\./g, '').replace(',', '.')) || 0;
        }

        function fmtBR(n) {
            return Number(n || 0).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function recalc() {
            const qtd = parseFloat(qtdEl.value || '0') || 0;
            const vlu = parseBR(vlEl.value || '0');
            totEl.value = fmtBR(qtd * vlu);
        }
        ['input', 'change'].forEach(evt => {
            qtdEl.addEventListener(evt, recalc);
            vlEl.addEventListener(evt, recalc);
        });
        recalc();
    })();
</script>
