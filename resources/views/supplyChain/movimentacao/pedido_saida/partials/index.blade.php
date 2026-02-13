{{-- =========================
   PEDIDOS DE SAÍDA — INDEX (PARTIAL)
   ========================= --}}

<div id="pedido-saida-page">
    <div class="container-fluid product-report-wrapper">
        <div class="row">

            {{-- HEADER --}}
            <div class="col-12">
                <div class="card p-3">
                    <div
                        class="common-space project-tabs d-flex align-items-center justify-content-between flex-wrap gap-2">

                        <ul class="nav nav-tabs border-tab" id="saida-top-tab" role="tablist">
                            @php
                                $tabs = [
                                    0 => ['Todos', 'bullseye'],
                                    1 => ['Em Aberto', 'warehouse'],
                                    2 => ['Aprovados', 'clipboard-check'],
                                    3 => ['Produção', 'industry'],
                                    4 => ['Produtos Acabados', 'box-open'],
                                    5 => ['Faturados', 'file-lines'],
                                    6 => ['Logística', 'truck'],
                                    7 => ['Entregue', 'box-circle-check'],
                                    8 => ['Cancelado', 'ban'],
                                ];
                            @endphp

                            @foreach ($tabs as $id => [$label, $icon])
                                <li class="nav-item" role="presentation">
                                    <a class="nav-link {{ $id === 0 ? 'active' : '' }}" href="#" role="tab"
                                        data-bs-toggle="tab" data-id="{{ $id }}"
                                        aria-selected="{{ $id === 0 ? 'true' : 'false' }}">
                                        <i class="fa-solid fa-{{ $icon }}"></i> {{ $label }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-primary" id="btn_incluir_saida">
                                <i class="fa-solid fa-plus me-1"></i> Incluir Saída
                            </button>
                        </div>

                    </div>
                </div>
            </div>

            {{-- TABELA --}}
            <div class="col-12">
                <div class="card">
                    <div class="card-body projects-wrapper">
                        <div class="table-responsive">
                            <table class="table" id="index_saida">
                                <thead>
                                    <tr>
                                        <th>Pedido</th>
                                        <th>SKU</th>
                                        <th>Descrição</th>
                                        <th>Solicitante</th>
                                        <th>C.C Agrupado</th>
                                        <th>Valor Unidade</th>
                                        <th>Qtd</th>
                                        <th>Total Produtos</th>
                                        <th>NCM</th>
                                        <th>Tributos</th>
                                        <th>Total Pedido</th>
                                        <th>Status</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>

                            {{-- fallback caso JS falhe --}}
                            <div class="text-muted small mt-2 d-none" id="saida_table_fallback">
                                Não foi possível carregar os pedidos. Recarregue a página.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>{{-- row --}}
    </div>{{-- container --}}
</div>

{{-- =========================
   MODAL CREATE
   ========================= --}}
<div class="modal fade" id="modalSaidaCreate" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Incluir Pedido de Saída</h5>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body" id="conteudoModalSaidaCreate">
                <div class="text-muted small">Carregando...</div>
            </div>
        </div>
    </div>
</div>
{{-- =========================
   MODAL PRODUÇÃO (APENAS PRODUÇÃO / COMPONENTES)
   ========================= --}}
<div class="modal fade" id="modalSaidaProducao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xxl modal-dialog-scrollable modal-saida-producao">
        <div class="modal-content">

            <div class="modal-header">
                <div class="d-flex flex-column">
                    <h5 class="modal-title mb-0">
                        <i class="fa-solid fa-industry me-1 text-warning"></i>
                        Produção — Componentes do Pedido
                    </h5>
                    <small class="text-muted">
                        Revise os componentes internos necessários para produzir os VLTs faltantes.
                        Saldo disponível = físico - reservado.
                    </small>
                </div>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>

            <div class="modal-body">

                <input type="hidden" id="saida_inputPedidoIdProducao" value="">

                {{-- Resumo simples (opcional, alimentado no JS) --}}
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge text-bg-secondary" id="saida_prod_badge_pedido">Pedido: —</span>
                    <span class="badge text-bg-light border" id="saida_prod_badge_jogo">Jogo: —</span>
                    <span class="badge text-bg-warning text-dark" id="saida_prod_badge_falta">Faltam: 0</span>
                </div>

                {{-- Componentes internos --}}
                <div class="accordion" id="saida_acc_componentes_producao">
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="headingCompProd">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                data-bs-target="#collapseCompProd" aria-expanded="true"
                                aria-controls="collapseCompProd">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-boxes-stacked"></i>
                                    <strong>Componentes internos (estoque)</strong>
                                    <span class="text-muted small ms-2">Saldo disponível = físico - reservado</span>
                                </div>
                            </button>
                        </h2>

                        <div id="collapseCompProd" class="accordion-collapse collapse show"
                            aria-labelledby="headingCompProd" data-bs-parent="#saida_acc_componentes_producao">
                            <div class="accordion-body pt-2">
                                <div id="conteudoModalSaidaProducao">
                                    <div class="text-muted small">Carregando...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>{{-- modal-body --}}

            <div class="modal-footer d-flex justify-content-between align-items-center">
                <small class="text-muted">
                    Dica: se faltar componente, você pode ajustar reservas/entrada antes de solicitar produção.
                </small>

                <div class="d-flex gap-2">
                    {{-- Se você tiver endpoint para "solicitar produção", deixa o botão aqui --}}
                    <button type="button" class="btn btn-outline-primary" id="saida_btnSolicitarProducao" disabled>
                        <i class="fa-solid fa-gears me-1"></i> Solicitar Produção
                    </button>

                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Fechar
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- =========================
   MODAL CHECKLIST
   ========================= --}}
<div class="modal fade" id="modalSaidaChecklistProducao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Checklist de Produção</h5>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="saida_inputPedidoIdChecklist">
                <div id="conteudoSaidaChecklistProducao">
                    <div class="text-muted small">Carregando...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="saida_btnSalvarChecklist">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Salvar Checklist
                </button>
            </div>
        </div>
    </div>
</div>

{{-- =========================
   MODAL CARRINHO VLT
   ========================= --}}
<div class="modal fade" id="modalSaidaVltCarrinho" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xxl modal-dialog-scrollable modal-saida-carrinho">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex flex-column">
                    <h5 class="modal-title mb-0">Carrinho VLT (por Jogo)</h5>
                    <small class="text-muted">Revise os itens selecionados e confirme a reserva.</small>
                </div>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="saida_inputPedidoIdVlt">

                <div class="row g-3">
                    <div class="col-lg-8" id="conteudoSaidaVltCarrinho">
                        <div class="text-muted small">Carregando...</div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <strong>Reservas</strong>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                    id="saida_btnRefreshReservasVlt" title="Atualizar">
                                    <i class="fa-solid fa-rotate"></i>
                                </button>
                            </div>
                            <div class="card-body" id="conteudoSaidaReservasVlt">
                                <div class="text-muted small">Carregando...</div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="saida_btnReservarVltCarrinho">
                    <i class="fa-solid fa-cart-shopping me-1"></i> Reservar Selecionados
                </button>
            </div>
        </div>
    </div>
</div>

{{-- =========================
   CSS (ISOLADO NA PÁGINA)
   ========================= --}}
<style>
    /* =========================
     PEDIDOS DE SAÍDA — CSS (isolado)
     ========================= */

    #pedido-saida-page .badge-status {
        padding: 4px 10px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 13px;
    }

    /* ✅ LARGURA REAL DAS MODAIS (sem #pedido-saida-page, pq as modais estão fora dele) */
    #modalSaidaVerificaEstoque .modal-dialog.modal-saida-estoque,
    #modalSaidaVltCarrinho .modal-dialog.modal-saida-carrinho {
        width: calc(100vw - 1.5rem) !important;
        max-width: 1700px !important;
        margin-left: auto !important;
        margin-right: auto !important;
    }

    /* telas bem grandes -> pode ficar maior */
    @media (min-width: 1600px) {

        #modalSaidaVerificaEstoque .modal-dialog.modal-saida-estoque,
        #modalSaidaVltCarrinho .modal-dialog.modal-saida-carrinho {
            max-width: 1900px !important;
            width: calc(100vw - 2rem) !important;
        }
    }

    /* Altura confortável do wizard */
    #modalSaidaVerificaEstoque .modal-content {
        min-height: min(84vh, 900px);
    }

    /* Cards do wizard */
    #pedido-saida-page .wizard-card {
        border: 1px solid rgba(0, 0, 0, .08);
        border-radius: 16px;
        box-shadow: 0 .25rem .8rem rgba(15, 23, 42, .06);
    }

    #pedido-saida-page .wiz-ico {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        background: rgba(13, 110, 253, .10);
        flex: 0 0 44px;
        font-size: 20px;
    }

    #pedido-saida-page .wiz-ico.text-warning {
        background: rgba(255, 193, 7, .18);
    }

    /* Topbar / busca */
    #pedido-saida-page .vlt-busca {
        max-width: 420px;
    }

    #pedido-saida-page .vlt-topbar {
        position: sticky;
        top: 0;
        z-index: 5;
        background: #fff;
        padding: .75rem;
        border: 1px solid rgba(0, 0, 0, .08);
        border-radius: 12px;
    }

    /* Lista / tabela VLT */
    #pedido-saida-page .vlt-list {
        border: 1px solid rgba(0, 0, 0, .08);
        border-radius: 12px;
        background: #fff;
        overflow: hidden;
    }

    #pedido-saida-page #conteudoModalSaidaVltApi .table td,
    #pedido-saida-page #conteudoModalSaidaVltApi .table th {
        vertical-align: middle;
    }

    #pedido-saida-page #conteudoModalSaidaVltApi .table td {
        white-space: nowrap;
    }

    @media (min-width: 1200px) {
        #pedido-saida-page #conteudoModalSaidaVltApi {
            max-height: 56vh;
            overflow: auto;
        }

        #pedido-saida-page #conteudoModalSaidaEstoque {
            max-height: 56vh;
            overflow: auto;
        }
    }
</style>
