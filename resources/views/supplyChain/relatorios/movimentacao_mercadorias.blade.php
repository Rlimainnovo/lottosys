<div class="container-fluid tp-page">
    {{-- HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-arrows-move"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Relatório de Movimentação de Mercadorias</h1>
                    <div class="page-subtitle text-muted small">
                    </div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">Início</a>
                    </li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Movimentações</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- BARRA DE AÇÕES + FILTRO DE DATAS (apenas datas) --}}
    <div class="card mb-2">
        <div class="card-body d-flex align-items-end justify-content-between flex-wrap gap-2">
            <div class="d-flex gap-2">
                <button id="btnCsv" type="button" class="btn btn-sm btn-light border">CSV</button>
                <button id="btnExcel" type="button" class="btn btn-sm btn-light border">Excel</button>
            </div>

            <form id="mov-filtros" class="d-flex align-items-end gap-2 flex-wrap">
                <div>
                    <label class="form-label mb-1 small">De</label>
                    <input type="date" name="de" class="form-control form-control-sm"
                        value="{{ now()->subDays(30)->format('Y-m-d') }}">
                </div>
                <div>
                    <label class="form-label mb-1 small">Até</label>
                    <input type="date" name="ate" class="form-control form-control-sm"
                        value="{{ now()->format('Y-m-d') }}">
                </div>
                <!-- NOVO: SKU (texto livre – o controller já filtra por igualdade) -->
                <div>
                    <label class="form-label mb-1 small">SKU</label>
                    <input type="text" name="sku" id="mov-sku" class="form-control form-control-sm"
                        placeholder="SKU exato">
                </div>

                <!-- NOVO: Produto (autocomplete) -->
                <div class="position-relative" style="min-width:260px">
                    <label class="form-label mb-1 small">Produto</label>
                    <input type="text" id="mov-produto-busca" class="form-control form-control-sm"
                        placeholder="Digite para pesquisar produto...">
                    <input type="hidden" name="produto" id="mov-produto-id">
                    <small id="mov-produto-chip" class="text-muted d-block"></small>
                    <!-- popup do autocomplete será inserido aqui via JS -->
                </div>
                <button type="button" id="mov-buscar" class="btn btn-primary btn-sm">
                    <i class="bi bi-search"></i> Filtrar
                </button>
            </form>
        </div>
    </div>

    {{-- TABELA no layout do print --}}
    <div class="card">
        <div class="card-body">

            <!-- wrapper: scroll horizontal se precisar -->
            <div class="table-wrap table-scroll-y">
                <table id="mov-tabela" class="table table-sm align-middle table-sticky">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>SKU</th>
                            <th>Apelido</th>
                            <th>Produto</th>
                            <th>Fornecedor / Cliente</th>
                            <th>Documento</th>
                            <th class="text-end">Entrada</th>
                            <th class="text-end">Saída</th>
                            <th class="text-end">Saldo</th>
                            <th class="text-end">Entrada R$</th>
                            <th class="text-end">Saída R$</th>
                            <th class="text-end">Saldo R$</th>
                            <th>Status</th>
                            <th class="no-export">Ações</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- rodapé: info + paginação -->
            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                <div id="mov-info" class="small text-muted"></div>
                <nav id="mov-pag"></nav>
            </div>
            <div class="mt-2 small text-muted">
                <i class="bi bi-info-circle"></i> Legenda:
                <span class="badge bg-info">TS</span> Transferência Saída (origem) &nbsp;
                <span class="badge bg-info">TE</span> Transferência Entrada (destino)
            </div>

        </div>
    </div>
</div>

{{-- Rotas usadas no JS --}}
<script>
    window.SC_ROUTES = window.SC_ROUTES || {};
    window.SC_ROUTES.mov = Object.assign({}, window.SC_ROUTES.mov, {
        data: @json(route('sc.mov.data')),
        export: @json(route('sc.mov.export'))
        buscarProdutos: @json(route('sc.transferencias.buscar_produtos')) // ajuste o nome/alias
    });
</script>


<style>
    /* ====== VARS (cor do sistema) ====== */
    :root {
        --tp-accent: #0094b5;
        --tp-head: #eaf7fb;
        /* fundo sólido do cabeçalho */
        --tp-head-border: rgba(0, 148, 181, .30);
        /* borda do cabeçalho */
    }

    /* =======================
   PAGE HEADER (tema TP)
   ======================= */
    /* ====== HEADER ====== */
    /* container do header */
    .tp-page .page-header {
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 1rem 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
    }

    /* tira qualquer fundo interno aplicado por temas */
    .tp-page .page-header__inner {
        background: transparent !important;
        box-shadow: none !important;
        align-items: flex-start;
        /* alinha título e subtítulo no topo */
        gap: .25rem 1rem;
    }

    /* força o bloco do título a alinhar pelo topo (sobrescreve classes utilitárias) */
    .tp-page .page-header__inner>.d-flex.align-items-center {
        align-items: flex-start !important;
    }

    /* remove o ícone para encostar o texto à esquerda (opcional) */
    .tp-page .ph-icon {
        display: none !important;
    }

    /* título sem fundo e sem “cartão” */
    .tp-page .page-header .page-title {
        margin: 0;
        padding: 0;
        background: transparent !important;
        line-height: 1.25;
        font-weight: 800;
        font-size: clamp(1.1rem, 1rem + .6vw, 1.4rem);
    }

    /* subtítulo exatamente abaixo do título, sem fundo */
    .tp-page .page-header .page-subtitle {
        margin: .25rem 0 0 0 !important;
        padding: 0;
        background: transparent !important;
        color: #6c757d;
        line-height: 1.2;
    }

    /* breadcrumb mantém o estilo do tema */
    .tp-page .page-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
    }

    /* =======================
   TABELA (print/look)
   ======================= */
    /* wrapper com scroll apenas na tabela */
    .table-wrap {
        position: relative;
    }

    .table-scroll-y {
        max-height: 60vh;
        overflow: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-gutter: stable both-edges;
        border-radius: .5rem;
    }

    /* células do corpo sempre com fundo sólido para não “vazar” */
    #mov-tabela tbody td {
        background: #fff;
    }

    /* estilos base do cabeçalho (fundo SÓLIDO) */
    #mov-tabela thead th {
        background-color: var(--tp-head) !important;
        border-color: var(--tp-head-border) !important;
        font-weight: 600;
        padding: .55rem .6rem;
    }

    /* cabeçalho fixo durante o scroll */
    .table-sticky thead th {
        position: sticky;
        top: 0;
        z-index: 30;
        /* z-index alto */
        background-color: var(--tp-head) !important;
        /* sólido, não translúcido */
        border-bottom: 1px solid var(--tp-head-border) !important;
        box-shadow: 0 2px 0 rgba(0, 0, 0, .05);
        /* separação visual */
    }

    /* células */
    #mov-tabela td,
    #mov-tabela th {
        padding: .55rem .6rem;
        background-clip: padding-box
    }

    #mov-tabela tbody tr:hover {
        background: rgba(0, 148, 181, .06)
    }

    /* =======================
   Paginação (Bootstrap)
   ======================= */
    #mov-pag .pagination {
        margin-bottom: 0
    }

    #mov-pag .page-link {
        color: var(--tp-accent);
        border-color: #e9ecef;
        border-radius: .5rem;
    }

    #mov-pag .page-link:hover {
        color: #fff;
        background-color: var(--tp-accent);
        border-color: var(--tp-accent);
    }

    #mov-pag .page-item.active .page-link {
        color: #fff;
        background-color: var(--tp-accent);
        border-color: var(--tp-accent);
    }

    #mov-pag .page-item.disabled .page-link {
        color: #adb5bd;
        background-color: #f8f9fa;
        border-color: #e9ecef;
    }
</style>
