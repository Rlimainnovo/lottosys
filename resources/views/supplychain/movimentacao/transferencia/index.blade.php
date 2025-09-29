<div class="container-fluid tp-page">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Transferência de Produtos</h1>
                    <div class="page-subtitle text-muted small">
                        Movimente estoque entre depósitos, galpões, ruas e locais.
                    </div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="" class="text-decoration-none">Início</a>
                    </li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Transferência</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- FILTRO --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-lg-5 col-md-6 col-product">
                    <label class="form-label">Buscar Produto (SKU, Nome ou Apelido)</label>
                    <div class="position-relative autocomplete-wrapper">
                        <input type="text" id="busca_produto" class="form-control form-control-sm"
                            placeholder="Digite para pesquisar...">
                        <input type="hidden" id="produto_id">
                        <small id="produto_chip" class="form-text text-truncate"></small>
                    </div>
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label">Data Início</label>
                    <input type="date" id="dt_ini" class="form-control form-control-sm">
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label">Data Fim</label>
                    <input type="date" id="dt_fim" class="form-control form-control-sm">
                </div>

                <div class="col-lg-auto col-md-12 d-flex align-items-end">
                    <button id="btn_buscar" class="btn btn-primary btn-ml px-4"
                        style="white-space:nowrap;">Buscar</button>
                </div>
            </div>
        </div>
    </div>

    {{-- RESUMO --}}
    <div class="card mb-3 d-none" id="card_resumo">
        <div class="card-body">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-2">
                <h6 class="mb-0">Resumo de Armazenamento</h6>
            </div>

            <!-- grid: tabela (esquerda) + imagem (direita) -->
            <div class="row g-3 align-items-start resumo-grid">
                <!-- Tabela -->
                <div class="col-12 col-xl-9">
                    <div class="table-responsive mb-0">
                        <table class="table table-sm table-striped align-middle table-compact" id="tbl_resumo">
                            <thead class="table-light">
                                <tr>
                                    <th>Depósito</th>
                                    <th>Galpão</th>
                                    <th>Rua</th>
                                    <th>Local</th>
                                    <th class="text-end">Físico</th>
                                    <th class="text-end">Reservado</th>
                                    <th class="text-end">Disponível</th>
                                    <th class="text-center">Efetivar</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end">Totais:</th>
                                    <th class="text-end" id="ft_fisico">0</th>
                                    <th class="text-end" id="ft_reservado">0</th>
                                    <th class="text-end" id="ft_disponivel">0</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Aside com imagem -->
                <aside class="col-12 col-xl-3">
                    <div class="card produto-aside h-100">
                        <div class="card-body d-flex flex-column align-items-center gap-3">

                            <div class="tp-preview-wrap w-100">
                                <!-- ÚNICA imagem controlada pelo JS -->
                                <img id="resumo_img" class="tp-preview-img d-none" alt="Imagem do produto" />

                                <!-- Placeholder quando não há imagem -->
                                <div id="resumo_img_empty" class="tp-preview-empty">
                                    Sem imagem para este produto.
                                </div>

                                <!-- Botão/pílula de zoom -->
                                <button type="button" id="btn_zoom_preview" class="tp-zoom-pill"
                                    aria-label="Ampliar imagem">
                                    <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                </button>
                            </div>

                        </div>
                    </div>
                </aside>
            </div>

        </div>
    </div>


    <!-- HISTÓRICO -->
    <div class="card mb-3 d-none" id="card_historico">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Histórico de Movimentação (por hora)</h6>
            <button id="btn_hist_toggle" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                data-bs-target="#hist_collapse" aria-expanded="true" aria-controls="hist_collapse">
                Minimizar
            </button>
        </div>
        <div id="hist_collapse" class="collapse show">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle" id="tbl_hist">
                        <thead class="table-light">
                            <tr>
                                <th style="width:140px">Data</th>
                                <th>Operação</th>
                                <th>Depósito</th>
                                <th>Galpão</th>
                                <th>Rua</th>
                                <th>Local</th>
                                <th class="text-end">Entrada</th>
                                <th class="text-end">Saída</th>
                                <th class="text-end">Saldo</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAIS --}}
    <div class="modal fade" id="modal_img_prod" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <img id="modal_img_prod_src" src="" class="img-fluid rounded" alt="Imagem do Produto">
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal_transferencia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Efetivar Transferência</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Origem</h6>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label">Depósito</label>
                                        <select id="dep_origem" class="form-select">
                                            <option value="">Selecione...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Galpão</label>
                                        <select id="galpao_origem" class="form-select">
                                            <option value="">Selecione o depósito...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Local (Rua / Local)</label>
                                        <select id="end_origem" class="form-select">
                                            <option value="">Selecione o galpão...</option>
                                        </select>
                                        <small class="text-muted">Origem requer um local (para dar saída).</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Destino</h6>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label">Depósito</label>
                                        <select id="dep_destino" class="form-select">
                                            <option value="">Selecione...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Galpão</label>
                                        <select id="galpao_destino" class="form-select">
                                            <option value="">Selecione o depósito...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Local (Rua / Local) <span
                                                class="text-muted">(opcional)</span></label>
                                        <select id="end_destino" class="form-select">
                                            <option value="">(opcional) Se vazio, usaremos/criaremos o local
                                                "GERAL".</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-3">
                        <div class="col-md-3">
                            <label class="form-label">Data da transferência</label>
                            <input type="date" id="data_movimento" name="data_movimento" class="form-control"
                                value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Quantidade</label>
                            <input type="number" step="0.001" min="0" id="qtd" class="form-control"
                                placeholder="0,000">
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">Motivo Transferência <span class="text-danger">*</span></label>
                            <select id="motivo_transfer" class="form-select" required>
                                <option value="">Selecione...</option>
                                <option>Saída para teste e Manutenção</option>
                                <option>Saída para Manutenção Interna de VLT</option>
                                <option>Retorno pós teste ou Manutenção</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button id="btn_limpar" class="btn btn-outline-secondary">Limpar</button>
                    <button class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
                    <button id="btn_transferir" class="btn btn-success">Transferir</button>
                </div>
            </div>
        </div>
    </div>

</div>

<style>
    /* destaque das linhas pareadas */
    #tbl_hist tbody tr.pair-hi {
        background: rgba(0, 148, 181, .08);
        outline: 2px dashed #0b7285;
    }

    /* diferencia visualmente as pernas (opcional) */
    #tbl_hist tbody tr.is-origem td:nth-child(2)::before {
        content: "↘ ";
        color: #b02a37;
    }

    #tbl_hist tbody tr.is-destino td:nth-child(2)::before {
        content: "↗ ";
        color: #198754;
    }

    .tp-page .btn-zoom {
        background: #fff;
        border-color: #0094B5;
        color: #000;
        transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }

    .tp-page .btn-zoom:hover,
    .tp-page .btn-zoom:focus {
        background: #0094B5;
        border-color: #0094B5;
        color: #fff
    }

    .tp-page .btn-zoom:active {
        background: #077e97;
        border-color: #077e97
    }

    /* layout do resumo em 2 colunas */
    .tp-page .resumo-grid {
        row-gap: 1rem
    }

    /* painel lateral da imagem */
    .tp-page .produto-aside .card-body {
        padding: 1rem
    }

    /* imagem antiga do resumo (se usar) */
    .tp-page #resumo_img {
        max-height: 240px;
        object-fit: contain;
        background: #fff
    }

    /* tabela “baixa” */
    .tp-page .table-compact>:not(caption)>*>* {
        padding-top: .45rem;
        padding-bottom: .45rem
    }

    /* ====== PAGE HEADER ====== */
    .tp-page .page-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
        overflow: hidden;
        position: relative
    }

    .tp-page .page-header__inner {
        width: 100%;
        max-width: 100%;
        padding: 0;
        box-sizing: border-box
    }

    .tp-page .page-header__inner>* {
        min-width: 0
    }

    .tp-page .page-header .ph-icon {
        display: none !important
    }

    .tp-page .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800;
        letter-spacing: .2px;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.15;
        background: transparent !important
    }

    .tp-page .page-title::before,
    .tp-page .page-title::after {
        content: none !important;
        display: none !important
    }

    .tp-page .page-subtitle {
        margin-top: .25rem
    }

    .tp-page .page-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
        margin: .25rem 0 0 0
    }

    .tp-page .page-header .breadcrumb .breadcrumb-item a {
        color: var(--ph-accent);
        text-decoration: none
    }

    .tp-page .page-header .breadcrumb .breadcrumb-item.active {
        color: #6c757d
    }

    .tp-page .page-header .breadcrumb .breadcrumb-item+.breadcrumb-item::before {
        color: rgba(0, 0, 0, .35)
    }

    @media (min-width:992px) {
        .tp-page .page-header {
            position: sticky;
            top: 12px;
            z-index: 2
        }
    }

    /* ====== CONTEÚDO ====== */
    .tp-page .link-produto-imagem {
        font-weight: 600;
        text-decoration: none
    }

    .tp-page .link-produto-imagem:hover {
        text-decoration: underline
    }

    /* tamanhos utilitários de botão */
    .tp-page .btn-ms {
        --bs-btn-padding-y: .32rem;
        --bs-btn-padding-x: .8rem;
        --bs-btn-font-size: .94rem;
        --bs-btn-border-radius: .375rem
    }

    .tp-page .btn-ml {
        --bs-btn-padding-y: .5rem;
        --bs-btn-padding-x: 1rem;
        --bs-btn-font-size: 1.06rem;
        --bs-btn-border-radius: .5rem
    }

    .tp-page .btn-xs {
        --bs-btn-padding-y: .25rem;
        --bs-btn-padding-x: .6rem;
        --bs-btn-font-size: .75rem;
        --bs-btn-border-radius: .2rem;
        line-height: 1.1
    }

    /* inputs de data */
    .tp-page #dt_ini,
    .tp-page #dt_fim {
        min-width: 150px
    }

    /* chip do produto */
    .tp-page #produto_chip {
        position: absolute;
        left: 0;
        top: calc(100% + 2px);
        margin: 0;
        line-height: 1;
        white-space: nowrap;
        pointer-events: none;
        color: var(--bs-secondary-color)
    }

    /* head da tabela resumo */
    .tp-page #tbl_resumo thead th {
        background-color: rgba(0, 148, 181, .12);
        color: inherit;
        border-color: rgba(0, 148, 181, .3)
    }

    .tp-page #tbl_hist thead th,
    .tp-page #tbl_hist thead.table-light th {
        background-color: rgba(0, 148, 181, .12) !important;
        color: inherit !important;
        border-color: rgba(0, 148, 181, .3) !important;
    }

    .tp-page #tbl_resumo thead.table-light th {
        background-color: rgba(0, 148, 181, .12) !important;
        color: inherit !important;
        border-color: rgba(0, 148, 181, .3) !important
    }

    .tp-page #tbl_resumo tfoot th {
        font-weight: 600
    }

    /* thumb opcional */
    .tp-page .thumb-frame {
        width: 96px;
        height: 96px;
        padding: 6px;
        border: 1px solid #e9ecef;
        border-radius: 14px;
        background: #fff;
        box-shadow: 0 1px 6px rgba(16, 24, 40, .08);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: zoom-in
    }

    .tp-page .thumb-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10px;
        display: block
    }

    @media (min-width:768px) {
        .tp-page .thumb-frame {
            width: 120px;
            height: 120px;
            padding: 8px;
            border-radius: 16px
        }

        .tp-page .thumb-img {
            border-radius: 12px
        }
    }

    @media (min-width:1200px) {
        .tp-page .thumb-frame {
            width: 140px;
            height: 140px
        }
    }

    .tp-page .btn-transfer {
        font-weight: 600
    }

    /* grid do filtro */
    .tp-page .filter-row {
        align-items: end
    }

    @media (min-width:768px) {
        .tp-page .filter-row .col-product {
            padding-bottom: 18px
        }
    }

    /* ====== PRÉVIA DA IMAGEM ====== */
    .tp-preview-wrap {
        position: relative;
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 0;
        /* sem padding para a imagem encostar nas bordas */
        background: #fff;
        overflow: hidden
            /* garante que nada “escape” do container */
    }

    .tp-preview-img {
        display: block;
        width: 100%;
        max-height: 260px;
        /* controla a altura visível no card */
        object-fit: contain;
        /* mantém proporção */
        background: #fff;
        border: 0;
        /* sem borda adicional */
        border-radius: 12px
    }

    /* Botão “pill” de zoom no topo direito, sobre a imagem */
    .tp-zoom-pill {
        position: absolute;
        top: 10px;
        right: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        height: 34px;
        padding: 0 .85rem;
        border-radius: 999px;
        border: 1px solid #cfe9f2;
        background: #fff;
        color: #0b7285;
        font-size: .875rem;
        line-height: 1;
        box-shadow: 0 1px 6px rgba(0, 0, 0, .06);
        cursor: pointer;
        z-index: 5
    }

    .tp-zoom-pill i {
        font-size: 1rem;
        color: #0094B5
    }

    .tp-zoom-pill:hover {
        border-color: #0094B5;
        color: #0094B5;
        box-shadow: 0 2px 8px rgba(0, 148, 181, .15)
    }

    .tp-zoom-pill:focus {
        outline: none;
        box-shadow: 0 0 0 3px rgba(0, 148, 181, .18)
    }

    /* Imagem no modal: grande, sem ultrapassar a tela */
    #modal_img_prod_src {
        width: 100%;
        height: auto;
        object-fit: contain;
        max-height: 85vh
    }
</style>
