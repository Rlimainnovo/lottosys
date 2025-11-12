<div class="container-fluid tp-page" data-url-noteiros="{{ route('sc.transferencias.noteiros') }}"
    data-url-noteiros-endereco="{{ route('sc.transferencias.noteirosPorEndereco') }}"
    data-placeholder-noteiros="Selecione ou digite o ID">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2" aria-hidden="true">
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
                        <a href="{{ route('supplychain.novo.index') }}" class="text-decoration-none">Início</a>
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
            <form id="frm-filtro" class="row g-2 align-items-end filter-row" autocomplete="off">
                <div class="col-12 col-lg-7 col-md-6 col-product">
                    <label for="busca_produto" class="form-label">Buscar Produto (SKU, Nome ou Apelido)</label>
                    <div class="position-relative autocomplete-wrapper">
                        <input type="text" id="busca_produto" class="form-control form-control-sm"
                            placeholder="Digite para pesquisar..." inputmode="search" aria-describedby="produto_chip">
                        <input type="hidden" id="produto_id" name="produto_id">
                        <small id="produto_chip" class="form-text text-truncate"></small>
                    </div>
                </div>

                <div class="col-lg-2 col-md-3">
                    <label for="dt_ini" class="form-label">Data Início</label>
                    <input type="date" id="dt_ini" name="dt_ini" class="form-control form-control-sm">
                </div>

                <div class="col-lg-2 col-md-3">
                    <label for="dt_fim" class="form-label">Data Fim</label>
                    <input type="date" id="dt_fim" name="dt_fim" class="form-control form-control-sm">
                </div>

                <div class="col-lg-auto col-md-12 d-flex gap-2 align-items-end">
                    <button id="btn_buscar" type="button" class="btn btn-primary btn-ml px-4">Buscar</button>
                </div>
            </form>
        </div>
    </div>

    {{-- RESUMO --}}
    <div class="card mb-3 d-none" id="card_resumo" aria-live="polite">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-2">
                <h6 class="mb-0">Resumo de Armazenamento</h6>
            </div>

            <div class="row g-3 align-items-start resumo-grid">
                <div class="col-12 col-xl-9">
                    <div class="table-responsive mb-0">
                        <table class="table table-sm table-striped align-middle table-compact" id="tbl_resumo">
                            <thead class="table-light">
                                <tr>
                                    <th>Depósito</th>
                                    <th>Galpão</th>
                                    <th>Rua</th>
                                    <th>Local</th>
                                    <th class="text-end">Entradas</th>
                                    <th class="text-end">Saídas</th>
                                    <th class="text-end">Reservado</th>
                                    <th class="text-end">Disponível</th>
                                    <th class="text-center">Efetivar</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end">Totais:</th>
                                    <th class="text-end" id="ft_entradas">0</th>
                                    <th class="text-end" id="ft_saidas">0</th>
                                    <th class="text-end" id="ft_reservado">0</th>
                                    <th class="text-end fw-semibold" id="ft_disponivel">0</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <!-- Nota: depósito 8 (Montagem) não entra nos totais -->
                    <div id="dep8_hint" class="alert alert-secondary py-2 px-3 small d-none mt-2" role="note">
                        <strong>Atenção:</strong> os movimentos do <strong>depósito 8 (Montagem)</strong>
                        são exibidos apenas para rastreio e <u>não entram nos totais</u> de Entradas, Saídas,
                        Reservado e Disponível.
                    </div>
                </div>

                <aside class="col-12 col-xl-3">
                    <div class="card produto-aside h-100">
                        <div class="card-body d-flex flex-column align-items-center gap-3">
                            <div class="tp-preview-wrap w-100">
                                <img id="resumo_img" class="tp-preview-img d-none" alt="Imagem do produto">
                                <div id="resumo_img_empty" class="tp-preview-empty">Sem imagem para este produto.</div>
                                <button type="button" id="btn_zoom_preview" class="tp-zoom-pill"
                                    aria-label="Ampliar imagem" title="Ampliar imagem">
                                    <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>

    {{-- HISTÓRICO --}}
    <div class="card mb-3 d-none" id="card_historico">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Histórico de Movimentação (por hora)</h6>
            <button id="btn_hist_toggle" type="button" class="btn btn-sm btn-outline-secondary"
                data-bs-toggle="collapse" data-bs-target="#hist_collapse" aria-expanded="true"
                aria-controls="hist_collapse">Minimizar</button>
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

    {{-- MODAL: Pré-visualização de imagem --}}
    <div class="modal fade" id="modal_img_prod" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <img id="modal_img_prod_src" src="" class="img-fluid rounded" alt="Imagem do Produto">
            </div>
        </div>
    </div>

    {{-- MODAL: Transferência --}}
    <div class="modal fade" id="modal_transferencia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Efetivar Transferência</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        {{-- ORIGEM --}}
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Origem</h6>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label for="dep_origem" class="form-label">Depósito</label>
                                        <select id="dep_origem" class="form-select">
                                            <option value="">Selecione...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="galpao_origem" class="form-label">Galpão</label>
                                        <select id="galpao_origem" class="form-select">
                                            <option value="">Selecione o depósito...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="end_origem" class="form-label">Local (Rua / Local)</label>
                                        <select id="end_origem" class="form-select">
                                            <option value="">Selecione o galpão...</option>
                                        </select>
                                        <small class="text-muted d-block mt-1">
                                            A lista de <strong>noteiros</strong> da transferência mostrará somente os
                                            que estão aqui.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- DESTINO --}}
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="mb-2">Destino</h6>
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label for="dep_destino" class="form-label">Depósito</label>
                                        <select id="dep_destino" class="form-select">
                                            <option value="">Selecione...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="galpao_destino" class="form-label">Galpão</label>
                                        <select id="galpao_destino" class="form-select">
                                            <option value="">Selecione o depósito...</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label for="end_destino" class="form-label">
                                            Local (Rua / Local) <span class="text-muted">(opcional)</span>
                                        </label>
                                        <select id="end_destino" class="form-select">
                                            <option value="">(opcional) Se vazio, usaremos/criaremos o local
                                                "GERAL".</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Linha Quantidade / Data / Noteiros / Motivo --}}
                    <div class="row g-3 mt-3">
                        <div class="col-md-3">
                            <label for="data_movimento" class="form-label">Data da transferência</label>
                            <input type="date" id="data_movimento" name="data_movimento" class="form-control"
                                value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-md-3">
                            <label for="qtd" class="form-label">Quantidade</label>
                            <input type="number" step="0.001" min="0" id="qtd" class="form-control"
                                placeholder="0,000" inputmode="decimal">
                        </div>

                        {{-- NOTEIROS (fonte = ENDEREÇO) --}}
                        <div class="col-md-5 col-lg-6">
                            <label for="noteiro_id_modal" class="form-label">
                                IDs dos Noteiros <span class="text-muted">(selecione um ou mais)</span>
                            </label>
                            <select id="noteiro_id_modal" class="form-select s2-noteiros" multiple
                                data-source="endereco" data-placeholder="Selecione ou digite os IDs"></select>

                            {{-- chips/“pílulas” dos selecionados --}}
                            <div id="noteiro_tags" class="noteiro-tags mt-2" aria-live="polite"></div>
                            <small id="noteiro_count" class="text-muted d-block mt-1">0 selecionado(s)</small>

                            <small class="text-muted">A quantidade será definida pelo número de noteiros
                                selecionados.</small>
                        </div>

                        {{-- MOTIVO --}}
                        <div class="col-md-7 col-lg-6">
                            <label for="motivo_transfer" class="form-label">
                                Motivo Transferência <span class="text-danger">*</span>
                            </label>
                            <select id="motivo_transfer" class="form-select" required>
                                <option value="">Selecione...</option>
                                <option>Saída para teste e Manutenção</option>
                                <option>Saída para Manutenção Interna de VLT</option>
                                <option>Retorno pós teste ou Manutenção</option>
                                <option>Saída para teste</option>
                                <option>Saída Para assistência técnica- externa </option>
                                <option>saída para Troca de peça no VLT</option>
                                <option>Saída para Montagem de novo VLT </option>
                                <option>descarte</option>
                                <option>Saída referente a troca de peças de operadores</option>
                                <option>Transferidas de almoxarifado</option>
                                <option>Operador</option>
                                <option>Configuração de Placa</option>
                                <option>Teste Peça</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button id="btn_limpar" type="button" class="btn btn-outline-secondary">Limpar</button>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
                    <button id="btn_transferir" type="button" class="btn btn-success">Transferir</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ===== STYLES ===== --}}
<style>
    .badge-consumo {
        background-color: #ffc107;
        /* amarelo (Bootstrap warning) */
        color: #212529;
        /* texto escuro p/ contraste */
        font-weight: 700;
        padding: .40rem .70rem;
        /* maior que o badge padrão */
        font-size: .95rem;
        /* ligeiramente maior */
        border-radius: 999px;
        /* pílula */
        border: 1px solid rgba(0, 0, 0, .06);
        box-shadow: 0 1px 2px rgba(0, 0, 0, .06);
        white-space: nowrap;
    }

    .badge.text-bg-secondary {
        background-color: #6c757d !important;
        border: 1px solid rgba(0, 0, 0, .05);
    }

    #tbl_hist tbody tr.pair-hi {
        background: rgba(0, 148, 181, .08);
        outline: 2px dashed #0b7285
    }

    #tbl_hist tbody tr.is-origem td:nth-child(2)::before {
        content: "↘ ";
        color: #b02a37
    }

    #tbl_hist tbody tr.is-destino td:nth-child(2)::before {
        content: "↗ ";
        color: #198754
    }

    .tp-page .resumo-grid {
        row-gap: 1rem
    }

    .tp-page #resumo_img {
        max-height: 240px;
        object-fit: contain;
        background: #fff
    }

    .tp-page .table-compact>:not(caption)>*>* {
        padding-top: .45rem;
        padding-bottom: .45rem
    }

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

    .tp-page .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800;
        letter-spacing: .2px;
        line-height: 1.15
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

    @media (min-width:992px) {
        .tp-page .page-header {
            position: sticky;
            top: 12px;
            z-index: 2
        }
    }

    .tp-page #dt_ini,
    .tp-page #dt_fim {
        min-width: 150px
    }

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

    .tp-page #tbl_resumo thead th {
        background-color: rgba(0, 148, 181, .12);
        border-color: rgba(0, 148, 181, .3)
    }

    .tp-page #tbl_hist thead th,
    .tp-page #tbl_hist thead.table-light th {
        background-color: rgba(0, 148, 181, .12) !important;
        border-color: rgba(0, 148, 181, .3) !important
    }

    .tp-page #tbl_resumo tfoot th {
        font-weight: 600
    }

    .tp-preview-wrap {
        position: relative;
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        background: #fff;
        overflow: hidden
    }

    .tp-preview-img {
        display: block;
        width: 100%;
        max-height: 260px;
        object-fit: contain;
        border-radius: 12px
    }

    .tp-zoom-pill {
        position: absolute;
        top: 10px;
        right: 10px;
        display: inline-flex;
        align-items: center;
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

    #modal_img_prod_src {
        width: 100%;
        height: auto;
        object-fit: contain;
        max-height: 85vh
    }

    /* Select2 base */
    .select2-container--bootstrap-5 .select2-selection--single,
    .select2-container--bootstrap-5 .select2-selection--multiple {
        border: 1px solid var(--bs-border-color, #dee2e6) !important;
        border-radius: .375rem !important;
        background-color: #fff !important;
        min-height: calc(1.5em + .75rem + 2px)
    }

    .select2-container--bootstrap-5 .select2-selection--single {
        overflow: hidden;
        position: relative
    }

    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        padding-left: .75rem;
        padding-right: 3.25rem;
        line-height: calc(1.5em + .75rem);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .select2-container--bootstrap-5 .select2-selection__arrow {
        height: 100%;
        right: .5rem
    }

    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__clear {
        position: absolute;
        right: 2.1rem;
        top: 50%;
        transform: translateY(-50%);
        margin-right: 0;
        z-index: 2
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: #86b7fe !important;
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .25) !important
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        border-radius: .25rem
    }

    #noteiro_id_modal+.select2,
    #filtro_noteiro_id+.select2 {
        width: 100% !important
    }

    /* ====== SELECT2 — NOTEIROS (chips + dropdown) ====== */
    .s2-noteiros.select2-hidden-accessible+.select2 .select2-selection--multiple {
        min-height: auto !important;
        padding: .25rem .35rem;
        display: flex;
        gap: .35rem;
        flex-wrap: wrap
    }

    .s2-noteiros.select2-hidden-accessible+.select2 .select2-selection__rendered {
        display: flex;
        gap: .35rem;
        flex-wrap: wrap;
        margin: 0;
        padding: 0
    }

    .s2-noteiros.select2-hidden-accessible+.select2 .select2-selection__choice {
        display: none !important
    }

    /* pílulas personalizadas */
    .noteiro-tags {
        display: flex;
        flex-wrap: wrap;
        gap: .35rem
    }

    .noteiro-tags .noteiro-tag {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .25rem .5rem;
        border: 1px solid #cfe9f2;
        border-radius: 999px;
        background: rgba(0, 148, 181, .08);
        font-size: .85rem;
        line-height: 1
    }

    .noteiro-tags .noteiro-tag .id {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace
    }

    .noteiro-tags .noteiro-tag .rm {
        border: 0;
        background: transparent;
        line-height: 1;
        cursor: pointer;
        color: #0b7285
    }

    .noteiro-tags .noteiro-tag .rm:hover {
        color: #b02a37
    }

    /* dropdown */
    .s2-noteiros-dd .select2-results__options {
        max-height: 280px !important
    }

    .s2-item-line {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem
    }

    .s2-item-line .s2-id {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace
    }

    .s2-item-line .s2-status {
        font-size: .85rem;
        color: #6c757d;
        white-space: nowrap
    }

    .s2-dot {
        display: inline-block;
        width: .55rem;
        height: .55rem;
        border-radius: 50%;
        background: #adb5bd;
        margin-right: .35rem;
        vertical-align: middle
    }

    .s2-dot-ok {
        background: #198754
    }

    /* em_estoque */
    .s2-dot-down {
        background: #b02a37
    }

    /* baixado */
</style>
