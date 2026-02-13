{{-- resources/views/estoque/transferencias/partials/index.blade.php --}}
@php
    // Depósitos bloqueados como DESTINO na transferência
    // Regra atual no JS: Dep 7 bloqueado; Dep 4 permitido SOMENTE Galpão 14 (Manutenção)
    $depositosConsumo = [7];
@endphp

<div class="container-fluid tp-page"
     data-url-noteiros="{{ route('estoque.transferencias.noteiros') }}"
     data-url-noteiros-endereco="{{ route('estoque.transferencias.noteiros_por_endereco') }}"
     data-placeholder-noteiros="Selecione ou digite o ID único"
     data-depositos-consumo='@json($depositosConsumo)'>

    {{-- CSRF para AJAX --}}
    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    {{-- CARD MASTER (padrão igual Entrada de Mercadorias) --}}
    <div class="card tp-master">
        <div class="card-body tp-master__body">

            {{-- HEADER (padrão Entrada) --}}
            <div class="tp-header">
                <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                    <div>
                        <div class="rel-title">Transferência de Produtos</div>
                        <div class="rel-sub">
                            Movimente estoque entre depósitos, galpões, ruas e locais.
                        </div>
                    </div>

                    {{-- Ações (lado direito, igual Entrada) --}}
                    <div class="d-flex align-items-center gap-2">
                        {{-- ações futuras --}}
                    </div>
                </div>
            </div>

            <hr class="my-4">

            {{-- ===================== FILTRO ===================== --}}
            <section class="tp-section tp-filtro">
                <form id="frm-filtro" class="row g-2 align-items-end filter-row" autocomplete="off">

                    {{-- PRODUTO --}}
                    <div class="col-12 col-xl-5 col-lg-4 col-md-12 col-product">
                        <label for="busca_produto" class="form-label">Buscar Produto (SKU, Nome ou Apelido)</label>
                        <div class="position-relative autocomplete-wrapper">
                            <input type="text" id="busca_produto" class="form-control form-control-sm"
                                   placeholder="Digite para pesquisar..." inputmode="search"
                                   aria-describedby="produto_chip">
                            <input type="hidden" id="produto_id" name="produto_id">
                            <small id="produto_chip" class="form-text text-truncate"></small>
                        </div>
                    </div>

                    {{-- ID ÚNICO (filtro topo) --}}
                    <div class="col-12 col-xl-3 col-lg-3 col-md-6 col-idunico">
                        <label for="filtro_noteiro" class="form-label">ID único (opcional)</label>
                        <div class="position-relative autocomplete-wrapper">
                            <input type="text" id="filtro_noteiro" class="form-control form-control-sm"
                                   placeholder="Digite o ID único para filtrar" inputmode="numeric"
                                   aria-describedby="noteiro_chip">
                            <input type="hidden" id="filtro_noteiro_id" name="noteiro_id">
                            <small id="noteiro_chip" class="form-text text-truncate"></small>
                        </div>
                    </div>

                    {{-- DATA INÍCIO --}}
                    <div class="col-6 col-xl-2 col-lg-2 col-md-3">
                        <label for="dt_ini" class="form-label">Data Início</label>
                        <input type="date" id="dt_ini" name="dt_ini" class="form-control form-control-sm">
                    </div>

                    {{-- DATA FIM --}}
                    <div class="col-6 col-xl-2 col-lg-2 col-md-3">
                        <label for="dt_fim" class="form-label">Data Fim</label>
                        <input type="date" id="dt_fim" name="dt_fim" class="form-control form-control-sm">
                    </div>

                    {{-- BOTÕES --}}
                    <div class="col-12 col-xl-auto col-lg-auto col-md-12 d-flex gap-2 align-items-end justify-content-md-start">
                        <button id="btn_buscar" type="button" class="btn btn-primary btn-ml px-4">Buscar</button>
                        <button id="btn_limpar_filtros" type="button" class="btn btn-outline-secondary btn-ml">Limpar</button>
                    </div>

                </form>
            </section>

            {{-- ===================== RESUMO ===================== --}}
            <section class="tp-section tp-resumo d-none" id="card_resumo" aria-live="polite">

                <div class="row g-3 align-items-start resumo-grid">
                    {{-- TABELA MODERNA --}}
                    <div class="col-12 col-xl-9">
                        <div class="resumo-estoque-card">
                            {{-- Header Gradiente --}}
                            <div class="resumo-header">
                                <div>
                                    <h5 class="mb-0">Resumo de Estoque por Endereço</h5>
                                    <small style="opacity: 0.9;" id="resumo_produto_nome">—</small>
                                </div>
                                <div class="text-end">
                                    <div class="badge bg-white text-primary px-3 py-2">
                                        <strong id="resumo_total_enderecos">0</strong> endereços
                                    </div>
                                </div>
                            </div>

                            {{-- Tabela --}}
                            <div class="table-responsive">
                                <table class="table resumo-table mb-0" id="tbl_resumo">
                                    <thead>
                                    <tr>
                                        <th style="text-align: left; width: 25%;">Local</th>
                                        <th style="width: 9%;">Entradas<br>(E)</th>
                                        <th style="width: 9%;">Transf.<br>Ent. (TE)</th>
                                        <th style="width: 9%;">Saídas<br>(S)</th>
                                        <th style="width: 9%;">Transf.<br>Saída (TS)</th>
                                        <th style="width: 9%;">Reservado</th>
                                        <th style="width: 11%;">Disponível</th>
                                        <th style="width: 10%;">Ação</th>
                                    </tr>
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot class="totais-row">
                                    <tr>
                                        <td><strong>TOTAIS:</strong></td>
                                        <td class="text-center"><strong id="ft_e">0</strong></td>
                                        <td class="text-center"><strong id="ft_te">0</strong></td>
                                        <td class="text-center"><strong id="ft_s">0</strong></td>
                                        <td class="text-center"><strong id="ft_ts">0</strong></td>
                                        <td class="text-center"><strong id="ft_reservado">0</strong></td>
                                        <td class="text-center">
                                            <strong class="text-primary" style="font-size: 1.1rem;" id="ft_disponivel">0</strong>
                                        </td>
                                        <td></td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>

                            {{-- Footer Info --}}
                            <div id="dep8_hint" class="info-footer d-none">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Atenção:</strong> Depósitos de Consumo (4 e 7) são excluídos dos totais,
                                exceto Depósito 4 / Galpão 9 (Montagem).
                            </div>
                        </div>
                    </div>

                    {{-- IMAGEM DO PRODUTO --}}
                    <aside class="col-12 col-xl-3">
                        <div class="card produto-aside h-100">
                            <div class="card-body d-flex flex-column align-items-center gap-3">
                                <div class="tp-preview-wrap w-100">
                                    <img id="resumo_img" class="tp-preview-img d-none" alt="Imagem do produto">
                                    <div id="resumo_img_empty" class="tp-preview-empty">Sem imagem para este produto.</div>

                                    <button type="button" id="btn_zoom_preview" class="tp-zoom-pill d-none"
                                            aria-label="Ampliar imagem" title="Ampliar imagem">
                                        <i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            {{-- ===================== HISTÓRICO ===================== --}}
            <section class="tp-section tp-historico d-none" id="card_historico">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h6 class="mb-0">Movimentações do ID Único (por hora)</h6>
                    <button id="btn_hist_toggle" type="button" class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="collapse" data-bs-target="#hist_collapse"
                            aria-expanded="true" aria-controls="hist_collapse">
                        Minimizar
                    </button>
                </div>

                <div id="hist_collapse" class="collapse show">
                    <div class="table-responsive">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2"
                             id="hist_pager" style="display:none;">
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="hist_prev">Anterior</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="hist_next">Próxima</button>
                                <span class="text-muted small" id="hist_info">—</span>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <label class="text-muted small mb-0" for="hist_per_page">Por página</label>
                                <select id="hist_per_page" class="form-select form-select-sm" style="width:auto;">
                                    <option value="25">25</option>
                                    <option value="50" selected>50</option>
                                    <option value="100">100</option>
                                    <option value="200">200</option>
                                </select>
                            </div>
                        </div>

                        <table class="table table-sm table-striped align-middle" id="tbl_hist">
                            <thead>
                            <tr>
                                <th>Data</th>
                                <th>Operação</th>
                                <th>Depósito</th>
                                <th>Galpão</th>
                                <th>Rua</th>
                                <th>Local</th>
                                <th>ID único</th>
                                <th class="text-end">Entrada</th>
                                <th class="text-end">Saída</th>
                            </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <small class="text-muted d-block mt-2">
                        *Este histórico é focado no ID Único (noteiro). O histórico geral do produto será removido desta tela.
                    </small>
                </div>
            </section>

        </div> {{-- /card-body --}}
    </div> {{-- /card --}}

    {{-- ===================== MODAIS (fora do card master) ===================== --}}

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
                                            @foreach($depositos as $d)
                                                <option value="{{ $d->id }}">
                                                    {{ $d->nome }}
                                                    @if(in_array((int)$d->id, $depositosConsumo, true))
                                                        — (Consumo)
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted d-block mt-1">
                                            Origem pode ser qualquer depósito/endereço (desde que tenha saldo).
                                        </small>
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
                                            A lista de <strong>ID único</strong> mostrará somente os que estão neste endereço.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- DESTINO --}}
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <h6 class="mb-2">Destino</h6>
                                    <span class="badge-consumo d-none" id="badge_destino_consumo">Consumo (bloqueado)</span>
                                </div>

                                <div class="row g-2">
                                    <div class="col-12">
                                        <label for="dep_destino" class="form-label">Depósito</label>
                                        <select id="dep_destino" class="form-select">
                                            <option value="">Selecione...</option>
                                            @foreach($depositos as $d)
                                                @php
                                                    $id = (int) $d->id;

                                                    // Somente DEP 7 bloqueado como destino
                                                    $isBlocked = ($id === 7);

                                                    // "consumo" aqui é só para rotular (e o JS lê data-depositos-consumo)
                                                    $isConsumo = in_array($id, $depositosConsumo, true);
                                                @endphp

                                                <option value="{{ $d->id }}"
                                                        @if($isBlocked) disabled @endif
                                                        data-consumo="{{ $isConsumo ? 1 : 0 }}">
                                                    {{ $d->nome }}
                                                    @if($id === 7)
                                                        — (Consumo: bloqueado como destino)
                                                    @elseif($id === 4)
                                                        — (Somente Galpão 14)
                                                    @elseif($isConsumo)
                                                        — (Consumo: use Chamado/Pedido de Saída)
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>

                                        <small class="text-muted d-block mt-1">
                                            <strong>Depósito 7</strong> é bloqueado como destino.
                                            <strong>Depósito 4</strong> é permitido <strong>somente</strong> para <strong>Galpão 14 (Manutenção)</strong>.
                                            Para saída/consumo, use <strong>Chamado</strong> ou <strong>Pedido de Saída</strong>.
                                        </small>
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
                                            <option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Linha 1: Data / Quantidade / Motivo --}}
                    <div class="row g-3 mt-3">
                        <div class="col-12 col-md-3">
                            <label for="data_movimento" class="form-label">Data da transferência</label>
                            <input type="date" id="data_movimento" name="data_movimento" class="form-control"
                                   value="{{ date('Y-m-d') }}">
                        </div>

                        <div class="col-12 col-md-3">
                            <label for="qtd" class="form-label">
                                Quantidade
                                <small class="text-muted d-block">Definida por ID único quando aplicável</small>
                            </label>
                            <input type="number" step="0.001" min="0" id="qtd" class="form-control"
                                   placeholder="0,000" inputmode="decimal">
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="motivo_transfer" class="form-label">
                                Motivo Transferência <span class="text-danger">*</span>
                            </label>
                            <select id="motivo_transfer" class="form-select" required>
                                <option value="">Selecione...</option>
                                <option>Transferência entre endereços</option>
                                <option>Reposicionamento / Organização</option>
                                <option>Inventário / Ajuste de endereçamento</option>
                                <option>Transferidas de almoxarifado</option>
                                <option>Operador</option>
                                <option>Configuração de Placa</option>
                                <option>Saída para teste e Manutenção</option>
                                <option>Saída para Manutenção Interna de VLT</option>
                                <option>Retorno pós teste ou Manutenção</option>
                                <option>Saída Para assistência técnica - externa</option>
                                <option>Saída para Troca de peça no VLT</option>
                                <option>Saída para Montagem de novo VLT</option>
                                <option>Descarte</option>
                                <option>Saída referente a troca de peças de operadores</option>
                            </select>
                            <small class="text-muted d-block mt-1">
                                Nesta tela não existe baixa/saída: a operação é sempre <strong>TS</strong> na origem + <strong>TE</strong> no destino.
                            </small>
                        </div>
                    </div>

                    {{-- Linha 2: NOTEIROS --}}
                    <div class="row g-3 mt-1">
                        <div class="col-12">
                            <label for="noteiro_id_modal" class="form-label">
                                ID único <span class="text-muted">(selecione um ou mais)</span>
                            </label>

                            <select id="noteiro_id_modal"
                                    class="form-select s2-noteiros"
                                    multiple
                                    data-source="endereco"
                                    data-placeholder="Selecione ou digite os IDs"></select>

                            <div id="noteiro_tags" class="noteiro-tags mt-2" aria-live="polite"></div>
                            <small id="noteiro_count" class="text-muted d-block mt-1">0 selecionado(s)</small>

                            <small class="text-muted">
                                A quantidade será definida pelo número de IDs únicos selecionados (ou exigida quando o produto tiver ID único).
                            </small>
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

    {{-- ===================== STYLES ===================== --}}
    <style>
        {!! trim(preg_replace('/^\s+|\s+$/m', '', '')) !!}
        :root{
            --tp-accent: #0094b5;
            --tp-accent-2: #0b7285;

            --tp-border: #ecf3fa;
            --tp-border-2: rgba(0, 148, 181, .30);

            --tp-bg-1: #ffffff;
            --tp-bg-2: #f8fafc;
            --tp-bg-accent: rgba(0, 148, 181, .08);
            --tp-bg-accent-2: rgba(0, 148, 181, .12);

            --tp-shadow-sm: 0 1px 2px rgba(15, 23, 42, .04);
            --tp-shadow:    0 2px 6px rgba(0, 0, 0, .03);
            --tp-shadow-lg: 0 2px 8px rgba(0, 148, 181, .15);

            --tp-radius: 12px;
            --tp-radius-lg: 16px;

            --tp-master-radius: 18px;
            --tp-master-border: #e9ecef;
        }

        .tp-master{
            border: 1px solid var(--tp-master-border) !important;
            border-radius: var(--tp-master-radius) !important;
            overflow: hidden;
            background: #fff;
            box-shadow: none;
        }
        .tp-master__body{ padding: 18px 22px !important; }
        .tp-master hr{ margin: 1.25rem 0 !important; opacity: .65; }
        .tp-master .card{ border-radius: 14px; }

        .tp-header{ background: transparent; border: 0; padding: 0; box-shadow: none; }
        .tp-section{ margin-bottom: 1rem; }
        .tp-section:last-child{ margin-bottom: 0; }

        .badge-consumo{
            background-color:#ffc107;
            color:#212529;
            font-weight:800;
            padding:.40rem .70rem;
            font-size:.92rem;
            border-radius:999px;
            border:1px solid rgba(0,0,0,.06);
            box-shadow:0 1px 2px rgba(0,0,0,.06);
            white-space:nowrap;
        }
        .badge.text-bg-secondary{
            background-color:#6c757d !important;
            border:1px solid rgba(0,0,0,.05);
        }

        .tp-page .resumo-grid{ row-gap:1rem; }
        .tp-page .table-compact>:not(caption)>*>*{ padding-top:.45rem; padding-bottom:.45rem; }
        .tp-page #dt_ini, .tp-page #dt_fim{ min-width:150px; }
        .tp-filtro .form-label{ font-size: .85rem; }

        .tp-page .autocomplete-wrapper{ position:relative; padding-bottom:1.1rem; }
        .tp-page #produto_chip,
        .tp-page #noteiro_chip{
            position:absolute;
            left:0;
            margin:0;
            line-height:1;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:100%;
            pointer-events:none;
            color:var(--bs-secondary-color);
        }

        .tp-page #tbl_resumo thead th{
            background-color:var(--tp-bg-accent-2);
            border-color:var(--tp-border-2);
        }
        .tp-page #tbl_hist thead th,
        .tp-page #tbl_hist thead.table-light th{
            background-color:var(--tp-bg-accent-2) !important;
            border-color:var(--tp-border-2) !important;
        }
        .tp-page #tbl_resumo tfoot th{ font-weight:600; }

        .tp-preview-wrap{
            position:relative;
            border:1px solid var(--tp-border);
            border-radius:var(--tp-radius);
            background:var(--tp-bg-1);
            overflow:hidden;
        }
        .tp-preview-img{
            display:block;
            width:100%;
            max-height:260px;
            object-fit:contain;
            border-radius:var(--tp-radius);
            background:#fff;
        }
        .tp-page #resumo_img{
            max-height:240px;
            object-fit:contain;
            background:#fff;
        }
        .tp-preview-empty{
            width:100%;
            min-height:220px;
            display:grid;
            place-items:center;
            color:#6c757d;
            background:var(--tp-bg-2);
        }

        .tp-zoom-pill{
            position:absolute;
            top:10px;
            right:10px;
            display:inline-flex;
            align-items:center;
            gap:.35rem;
            height:34px;
            padding:0 .85rem;
            border-radius:999px;
            border:1px solid #cfe9f2;
            background:#fff;
            color:var(--tp-accent-2);
            font-size:.875rem;
            line-height:1;
            box-shadow:0 1px 6px rgba(0,0,0,.06);
            cursor:pointer;
            z-index:5;
            user-select:none;
        }
        .tp-zoom-pill i{ font-size:1rem; color:var(--tp-accent); }
        .tp-zoom-pill:hover{
            border-color:var(--tp-accent);
            color:var(--tp-accent);
            box-shadow:var(--tp-shadow-lg);
        }
        .tp-zoom-pill:focus{
            outline:none;
            box-shadow:0 0 0 3px rgba(0,148,181,.18);
        }
        #modal_img_prod_src{
            width:100%;
            height:auto;
            object-fit:contain;
            max-height:85vh;
        }

        .select2-container--bootstrap-5 .select2-selection--single,
        .select2-container--bootstrap-5 .select2-selection--multiple{
            border:1px solid var(--bs-border-color,#dee2e6) !important;
            border-radius:.375rem !important;
            background-color:#fff !important;
            min-height:calc(1.5em + .75rem + 2px);
        }

        .s2-noteiros.select2-hidden-accessible + .select2 .select2-selection--multiple{
            padding:.25rem .35rem;
            min-height:auto !important;
            display:flex;
            align-items:flex-start;
        }
        .s2-noteiros.select2-hidden-accessible + .select2 .select2-selection__rendered{
            display:block;
            width:100%;
            max-height:140px;
            overflow-y:auto;
            margin:0;
            padding:0;
        }
        .s2-noteiros.select2-hidden-accessible + .select2 .select2-selection__choice{
            display:none !important;
        }
        .s2-noteiros-dd .select2-results__options{
            max-height:280px !important;
            overflow-y:auto !important;
        }

        .noteiro-tags{
            display:flex;
            flex-wrap:wrap;
            gap:.35rem;
        }
        .noteiro-tags .noteiro-tag{
            display:inline-flex;
            align-items:center;
            gap:.35rem;
            padding:.25rem .5rem;
            border:1px solid #cfe9f2;
            border-radius:999px;
            background:var(--tp-bg-accent);
            font-size:.85rem;
            line-height:1;
        }
        .noteiro-tags .noteiro-tag .id{
            font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
        }
        .noteiro-tags .noteiro-tag .rm{
            border:0;
            background:transparent;
            line-height:1;
            cursor:pointer;
            color:var(--tp-accent-2);
            padding:0 .15rem;
        }
        .noteiro-tags .noteiro-tag .rm:hover{ color:#b02a37; }

        .noteiro-card{
            display:flex;
            align-items:center;
            gap:.75rem;
            padding:.55rem .75rem;
            border-radius:.75rem;
            border:1px solid #e3f3fb;
            background:#fff;
            box-shadow:var(--tp-shadow-sm);
            transition:border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
            cursor:pointer;
        }
        .noteiro-card:hover{
            border-color:var(--tp-accent);
            box-shadow:0 2px 6px rgba(0,148,181,.18);
            background-color:#f8fdff;
        }
        .noteiro-card .form-check{ margin:0; }
        .noteiro-card .form-check-input{
            width:1.05rem;
            height:1.05rem;
            pointer-events:none;
        }
        .noteiro-main{
            display:flex;
            flex-direction:column;
            min-width:0;
        }
        .noteiro-id{
            font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;
            font-size:.95rem;
            letter-spacing:.02em;
            color:var(--tp-accent-2);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .noteiro-status{
            font-size:.72rem;
            white-space:nowrap;
        }
        .select2-results__option[aria-selected="true"] .noteiro-card{
            border-color:rgba(0,148,181,.55);
            background:rgba(0,148,181,.05);
        }
        /* ========== NOVOS ESTILOS VERSÃO 1 MODERNA ========== */
        .resumo-estoque-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .resumo-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .resumo-table {
            margin: 0;
        }

        .resumo-table thead th {
            background: #f8f9fa;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            padding: 0.75rem 0.5rem;
            border-bottom: 2px solid #dee2e6;
            text-align: center;
            vertical-align: middle;
        }

        .resumo-table tbody td {
            padding: 0.875rem 0.5rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f3f5;
        }

        .resumo-table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge-movimentacao {
            display: inline-block;
            min-width: 45px;
            padding: 0.35rem 0.6rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .badge-entrada { background: #d4edda; color: #155724; }
        .badge-saida { background: #f8d7da; color: #721c24; }
        .badge-disponivel { background: #cfe2ff; color: #084298; font-size: 1rem; }
        .badge-zero { background: #e9ecef; color: #6c757d; }

        .btn-efetivar {
            padding: 0.4rem 1.2rem;
            font-size: 0.875rem;
            border-radius: 8px;
            font-weight: 600;
        }

        .totais-row {
            background: #f8f9fa;
            font-weight: 700;
            font-size: 0.95rem;
            border-top: 3px solid #dee2e6 !important;
        }

        .totais-row td {
            padding: 1rem 0.5rem !important;
        }

        .info-footer {
            background: #e7f3ff;
            border-top: 3px solid #0d6efd;
            padding: 1rem 1.5rem;
            font-size: 0.875rem;
            color: #084298;
        }

        .endereco-cell {
            font-size: 0.875rem;
            color: #495057;
            max-width: 250px;
        }

        .endereco-title {
            font-weight: 600;
            color: #212529;
            margin-bottom: 0.25rem;
        }

        .endereco-details {
            font-size: 0.8rem;
            color: #6c757d;
        }
    </style>

</div>
