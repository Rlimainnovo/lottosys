<style>
    .tp-page .page-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
    }
    .tp-page #tbl_itens thead th,
    .tp-page #tbl_hist thead th {
        background-color: rgba(0, 148, 181, .12) !important;
        border-color: rgba(0, 148, 181, .3) !important;
    }
    .table-compact>:not(caption)>*>*{padding-top:.45rem;padding-bottom:.45rem}
    .select2-container .select2-selection--single{
        display:flex;align-items:center;height:calc(2.25rem + 2px);
        border:1px solid var(--bs-border-color,#ced4da);border-radius:.375rem
    }
    .select2-container .select2-selection--single .select2-selection__rendered{padding-left:.5rem}
    .select2-container .select2-selection--single .select2-selection__arrow{height:100%;right:.5rem}
    .select2-container--default .select2-selection--single:focus,
    .select2-container--default.select2-container--focus .select2-selection--single{
        outline:0;border-color:#86b7fe;box-shadow:0 0 0 .25rem rgba(13,110,253,.25)
    }
    .select2-container{width:100%!important}
</style>

<div class="container-fluid tp-page" id="agp-app">
    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="fa-solid fa-diagram-project"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Agrupamento de Produtos</h1>
                    <div class="page-subtitle text-muted small">
                        Forme kits de pré-montagem agrupando componentes/peças em um produto “mãe”.
                    </div>
                </div>
            </div>
            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="" class="text-decoration-none">Início</a></li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Agrupamento</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- CABEÇALHO --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <input type="hidden" id="agp_id" value="">

                <div class="col-lg-4">
                    <label class="form-label">Produto Mãe (SKU / Nome)</label>
                    <select id="produto_mae_id" class="form-select"></select>
                    <small class="text-muted">O produto que receberá os componentes.</small>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Data</label>
                    <input type="date" id="data_agrupamento" class="form-control" value="{{ date('Y-m-d') }}">
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Quantidade Mãe</label>
                    <input type="number" step="0.001" min="0.001" id="qtd_mae" class="form-control" value="1.000">
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label">Lote (auto)</label>
                    <input type="text" id="lote" class="form-control" placeholder="gerado ao confirmar" readonly>
                </div>

                <div class="col-12"></div>

                {{-- ⬅️ COMPONENTES (no lugar da antiga ORIGEM) --}}
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-2">
                            <h6 class="mb-0">Componentes do Agrupamento</h6>
                            <div class="d-flex gap-2">
                                <button id="btn_add_row" class="btn btn-outline-primary btn-sm">
                                    <i class="fa-solid fa-plus"></i> Adicionar Componente
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle table-compact" id="tbl_itens">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:32px"></th>
                                        <th style="min-width:340px">Produto (SKU / Nome) + Origem (Dep/Galpão/Local)</th>
                                        <th class="text-end" style="width:140px">Qtd / Mãe</th>
                                        <th class="text-end" style="width:140px">Qtd Total</th>
                                        <th class="text-end" style="width:140px">Custo Unit</th>
                                        <th style="width:44px"></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end">Totais:</th>
                                        <th class="text-end" id="ft_qtd_total">0,000</th>
                                        <th class="text-end" id="ft_custo_total">0,00</th>
                                        <th></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <small class="text-muted d-block mt-2">
                            Dica: cada linha pode usar uma origem diferente.
                        </small>
                    </div>
                </div>

                {{-- ➡️ DESTINO (entrada do produto mãe) --}}
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <h6 class="mb-2">Destino (entrada do produto mãe)</h6>
                        <div class="row g-2">
                            <div class="col-12">
                                <label class="form-label">Depósito</label>
                                <select id="destino_deposito_id" class="form-select">
                                    <option value="">Selecione...</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Galpão</label>
                                <select id="destino_galpao_id" class="form-select">
                                    <option value="">Selecione o depósito...</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Rua / Local</label>
                                <select id="destino_local_id" class="form-select">
                                    <option value="">Selecione o galpão...</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Ações --}}
                <div class="col-12 d-flex gap-2 justify-content-end">
                    <button id="btn_confirmar" class="btn btn-success btn-ml">
                        <i class="fa-solid fa-circle-check me-1"></i> Confirmar Agrupamento
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- HISTÓRICO --}}
    <div class="card mb-3 d-none" id="card_historico">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Histórico do Agrupamento</h6>
            <button id="btn_hist_toggle" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                data-bs-target="#hist_collapse" aria-expanded="true" aria-controls="hist_collapse">Minimizar</button>
        </div>
        <div id="hist_collapse" class="collapse show">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle" id="tbl_hist">
                        <thead class="table-light">
                            <tr>
                                <th style="width:120px">Data</th>
                                <th>Lote</th>
                                <th>Produto Mãe</th>
                                <th class="text-end">Qtd Mãe</th>
                                <th>Componente</th>
                                <th class="text-end">Qtd Total</th>
                                <th class="text-end">Custo Unit</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
                <small class="text-muted">Fonte: view <code>v_agrupamento_historico</code>.</small>
            </div>
        </div>
    </div>

    {{-- MODAL CONFIRMAÇÃO --}}
    <div class="modal fade" id="modal_confirmar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <h5 class="mb-2">Confirmar Agrupamento?</h5>
                    <p class="text-muted mb-0">
                        Será lançada <strong>saída</strong> dos componentes nas origens de cada linha
                        e <strong>entrada</strong> do produto mãe no destino. Esta ação não pode ser desfeita aqui.
                    </p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" data-bs-dismiss="modal">Voltar</button>
                    <button id="btn_do_confirmar" class="btn btn-success">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Rotas para o JS --}}
<script>
    window.SC_ROUTES = window.SC_ROUTES || {};
    window.SC_ROUTES.agrupamentos = {
        index: @json(route('agrupamentos.index')),
        store: @json(route('agrupamentos.store')), // fallback legado
        confirmarTpl: @json(route('agrupamentos.confirmar', ['id' => '__ID__'])),
        cancelarTpl: @json(route('agrupamentos.cancelar', ['id' => '__ID__'])),
        itensListTpl: @json(route('agrupamentos.itens.list', ['id' => '__ID__'])),
        itensAddTpl: @json(route('agrupamentos.itens.add', ['id' => '__ID__'])),
        itensRemTpl: @json(route('agrupamentos.itens.remove', ['id' => '__ID__', 'itemId' => '__ITEM__'])),
        historicoTpl: @json(route('agrupamentos.historico', ['id' => '__ID__'])),
        produtosSel2: @json(route('agrupamentos.produtos.select2')),

        // Apoio
        depositosSelTpl: @json(route('agrupamentos.depositos')),
        galpoesSelTpl: @json(route('agrupamentos.galpoes', ['deposito' => '__ID__'])),
        locaisSelTpl: @json(route('agrupamentos.locais', ['galpao' => '__ID__'])),

        // Novos
        confirmarAll: @json(route('agrupamentos.confirmarAll')),
        produtosPorEndereco: @json(route('agrupamentos.produtos.no_endereco')),
    };
</script>
