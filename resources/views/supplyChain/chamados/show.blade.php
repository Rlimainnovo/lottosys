@extends('layouts.simple.master')
@section('title', 'Chamado ' . ($ch->numero_chamado ?? '#' . $ch->id))

@push('vendor_css')
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/select.bootstrap5.css') }}">
@endpush

@section('css')
    <style>
        .sc-page {
            --sc-accent: #0094B5;
        }

        .badge-status {
            text-transform: capitalize;
        }

        .muted {
            color: #6c757d;
        }

        .kv {
            display: flex;
            gap: .5rem;
            align-items: center;
        }

        .kv small {
            color: #6c757d;
        }

        .tab-pane {
            padding-top: .75rem;
        }

        .prod-preview {
            background: #fafafa;
            border: 1px solid #e9ecef;
            border-radius: .5rem;
            padding: .75rem;
        }

        .prod-preview .label {
            color: #6c757d;
            font-size: .8rem;
        }

        .saldo-ok {
            color: #198754;
            font-weight: 600;
        }

        .saldo-zerado {
            color: #dc3545;
            font-weight: 600;
        }
    </style>
@endsection

@php
    $uid = auth()->id();
    $isTech = in_array($uid, config('sc.tecnicos', []), true);
    $isOwner = (int) ($ch->solicitante_id ?? 0) === (int) $uid;

    $canChangeStatus = $isTech;
    $canAddItem = $isTech;
    $canAttach = $isTech;
    $canComment = $isTech || $isOwner;

    $st = (string) $ch->status;
    $canStart = $canChangeStatus && !in_array($st, ['em_andamento', 'finalizado', 'cancelado'], true);
    $canFinalize = $canChangeStatus && !in_array($st, ['finalizado', 'cancelado'], true);

    // (opcional) checar OS existente p/ exibir “Imprimir OS”
    $osExistente = DB::table('manutencao_ordens')
        ->where('chamado_id', $ch->id)
        ->first(['id', 'numero_os']);
@endphp

@section('main_content')
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper">

            {{-- HEADER --}}
            <div class="card mb-3">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">

                    {{-- ESQUERDA: Voltar + Título/infos --}}
                    <div class="d-flex align-items-start gap-3">
                        <a href="{{ route('supplychain.chamados.index') }}" class="btn btn-outline-secondary btn-sm"
                            title="Voltar para a lista">
                            <i class="fa fa-arrow-left"></i> Voltar
                        </a>

                        <div>
                            <h4 class="mb-1">
                                <i class="fa fa-ticket-alt me-2 text-primary"></i>
                                {{ $ch->numero_chamado ?? sprintf('CH-%s-%06d', \Carbon\Carbon::parse($ch->created_at)->format('Y'), $ch->id) }}
                            </h4>

                            <div class="d-flex flex-wrap gap-3">
                                <div class="kv"><small>Nº interno:</small><strong>#{{ $ch->id }}</strong></div>

                                <div class="kv">
                                    <small>Status:</small>
                                    <span id="show-status"
                                        class="badge bg-secondary badge-status">{{ str_replace('_', ' ', $ch->status) }}</span>
                                </div>

                                <div class="kv"><small>Categoria:</small><span
                                        id="show-categoria">{{ $ch->tipo_categoria ?? '-' }}</span></div>
                                <div class="kv"><small>Tipo:</small><span
                                        id="show-tipo">{{ $ch->tipo_nome ?? '-' }}</span></div>

                                <div class="kv">
                                    <small>Abertura:</small>
                                    <span>{{ optional(\Carbon\Carbon::parse($ch->created_at))->format('d/m/Y H:i') }}</span>
                                </div>

                                @if ($ch->precisa_os)
                                    <div class="kv">
                                        <i class="fa fa-file-invoice text-warning"></i>
                                        <strong class="text-warning">Precisa OS</strong>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- DIREITA: Ações de status (apenas técnicos) --}}
                    @if ($canChangeStatus)
                        <div class="btn-group">
                            @if ($canStart)
                                <button class="btn btn-outline-primary btn-sm js-status" data-status="em_andamento">
                                    <i class="fa fa-play"></i> Iniciar
                                </button>
                            @endif
                            <button class="btn btn-outline-warning btn-sm js-status" data-status="aguardando_peca">
                                <i class="fa fa-cubes"></i> Aguardar peça
                            </button>
                            <button class="btn btn-outline-info btn-sm js-status" data-status="aguardando_aprovacao">
                                <i class="fa fa-user-check"></i> Aguardar aprovação
                            </button>
                            @if ($canFinalize)
                                <button class="btn btn-outline-success btn-sm" id="btn-finalizar">
                                    <i class="fa fa-check"></i> Finalizar
                                </button>
                            @endif
                            <button class="btn btn-outline-danger btn-sm js-status" data-status="cancelado">
                                <i class="fa fa-ban"></i> Cancelar
                            </button>
                        </div>
                    @endif

                </div>
            </div>

            {{-- ABAS --}}
            <div class="card">
                <div class="card-header pb-0">
                    <ul class="nav nav-tabs card-header-tabs" id="tabChamado" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-resumo" data-bs-toggle="tab"
                                data-bs-target="#pane-resumo" type="button" role="tab">Resumo</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-coment" data-bs-toggle="tab" data-bs-target="#pane-coment"
                                type="button" role="tab">Comentários</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-itens" data-bs-toggle="tab" data-bs-target="#pane-itens"
                                type="button" role="tab">Materiais</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-anexos" data-bs-toggle="tab" data-bs-target="#pane-anexos"
                                type="button" role="tab">Anexos</button>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content" id="tabChamadoContent">

                        {{-- RESUMO --}}
                        <div class="tab-pane fade show active" id="pane-resumo" role="tabpanel"
                            aria-labelledby="tab-resumo">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <h6 class="text-muted mb-2">Dados do Chamado</h6>
                                        <div class="small">
                                            <div><strong>Nº:</strong> {{ $ch->numero_chamado ?? '-' }}</div>
                                            <div><strong>Status:</strong> <span
                                                    id="resumo-status">{{ str_replace('_', ' ', $ch->status) }}</span></div>
                                            <div><strong>Categoria:</strong> {{ $ch->tipo_categoria ?? '-' }}</div>
                                            <div><strong>Tipo:</strong> {{ $ch->tipo_nome ?? '-' }}</div>
                                            <div><strong>Precisa OS:</strong> {{ $ch->precisa_os ? 'Sim' : 'Não' }}</div>
                                            <div><strong>Abertura:</strong>
                                                {{ optional(\Carbon\Carbon::parse($ch->created_at))->format('d/m/Y H:i') }}
                                            </div>
                                            <div><strong>Atualizado:</strong>
                                                {{ optional(\Carbon\Carbon::parse($ch->updated_at))->format('d/m/Y H:i') }}
                                            </div>
                                            <div class="mt-2">
                                                <strong>Observação:</strong>
                                                <div class="text-break">{{ $ch->observacoes ?: '—' }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="border rounded p-3 h-100">
                                        <h6 class="text-muted mb-2">Cliente</h6>
                                        <div class="small">
                                            <div><strong>Operador ID:</strong> {{ $ch->operador_id ?? '-' }}</div>
                                            <div><strong>Local Operador (ID):</strong> {{ $ch->operador_local_id ?? '-' }}
                                            </div>
                                            <div><strong>Local Operador (Nome):</strong>
                                                {{ $ch->operador_local_nome ?? '-' }}</div>
                                            <div><strong>Equipamento ID:</strong> {{ $ch->equipamento_id ?? '-' }}</div>
                                        </div>

                                        @if ($canChangeStatus)
                                            <div class="mt-2 d-flex align-items-center gap-2" id="os-actions">
                                                @if ($osExistente)
                                                    <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fa fa-print"></i>
                                                        Imprimir OS <span
                                                            class="text-monospace">{{ $osExistente->numero_os }}</span>
                                                    </a>
                                                    <div id="os-info" class="small text-muted">
                                                        OS gerada: {{ $osExistente->numero_os }}
                                                    </div>
                                                @elseif ($ch->precisa_os)
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-warning js-gerar-os"
                                                        data-id="{{ $ch->id }}">
                                                        <i class="fa fa-file-invoice"></i> Gerar OS
                                                    </button>
                                                    <div id="os-info" class="small text-muted" style="display:none;">
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- COMENTÁRIOS --}}
                        <div class="tab-pane fade" id="pane-coment" role="tabpanel" aria-labelledby="tab-coment">
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <ul class="list-group" id="lista-comentarios">
                                        <li class="list-group-item text-muted text-center">Carregando…</li>
                                    </ul>
                                </div>
                                @if ($canComment)
                                    <div class="col-md-5">
                                        <form id="frm-comentario" class="border rounded p-3">
                                            @csrf
                                            <h6 class="mb-2">Novo comentário</h6>
                                            <div class="mb-2">
                                                <label class="form-label">Comentário</label>
                                                <textarea name="comentario" class="form-control" rows="4" required></textarea>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" id="visivel_cliente"
                                                    name="visivel_cliente" value="1">
                                                <label class="form-check-label" for="visivel_cliente">Visível ao
                                                    cliente</label>
                                            </div>
                                            <input type="hidden" name="usuario_id" value="{{ auth()->id() }}">
                                            <div class="d-grid">
                                                <button id="btn_tudo" class="btn btn-primary" type="submit">
                                                    <i class="fa fa-paper-plane"></i> Enviar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @else
                                    <div class="col-md-5">
                                        <div class="border rounded p-3 text-muted small">
                                            Somente o técnico responsável ou o solicitante podem comentar.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- MATERIAIS / ITENS --}}
                        <div class="tab-pane fade" id="pane-itens" role="tabpanel" aria-labelledby="tab-itens">
                            <div class="row g-3">
                                {{-- Lista de itens --}}
                                <div class="col-md-7">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Materiais</h6>
                                        <button class="btn btn-sm btn-outline-success" id="btn-lancar-estoque">
                                            <i class="fa fa-arrow-down"></i> Lançar estoque
                                        </button>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped align-middle">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>SKU</th>
                                                    <th>Produto</th>
                                                    <th class="text-end">Qtd</th>
                                                    <th>Tipo</th>
                                                    <th>Obs</th>
                                                    <th>Quando</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbody-itens">
                                                <tr>
                                                    <td colspan="8" class="text-center text-muted">Carregando…</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- Formulário: busca + "carrinho" por LOCAL --}}
                                @if ($canAddItem)
                                    @php
                                        $FIX_DEP = 4; // depósito fixo
                                        $FIX_GAL = 1; // galpão fixo
                                    @endphp

                                    <div class="col-md-5">
                                        <form id="frm-item" class="border rounded p-3">
                                            @csrf
                                            <h6 class="mb-2">Adicionar material</h6>

                                            {{-- BUSCA --}}
                                            <div class="mb-2">
                                                <label class="form-label">Buscar produto (SKU ou nome)</label>
                                                <input type="text" class="form-control" id="busca_prod"
                                                    placeholder="Digite parte do SKU ou do nome…">
                                                <div class="form-text">
                                                    Depósito <strong>{{ $FIX_DEP }}</strong> · Galpão
                                                    <strong>{{ $FIX_GAL }}</strong> (fixos). Selecione o <u>Local</u>
                                                    abaixo.
                                                </div>
                                            </div>

                                            {{-- PRÉVIA --}}
                                            <div class="prod-preview mb-3" id="preview_prod" hidden>
                                                <div class="d-flex justify-content-between flex-wrap">
                                                    <div class="me-3">
                                                        <div class="label">SKU</div>
                                                        <div id="prev_sku">-</div>
                                                    </div>
                                                    <div class="text-end">
                                                        <div class="label">Saldo disponível (Dep. {{ $FIX_DEP }})
                                                        </div>
                                                        <div id="prev_saldo" class="saldo-zerado">0</div>
                                                    </div>
                                                </div>
                                                <div class="mt-1">
                                                    <div class="label">Produto</div>
                                                    <div id="prev_nome">-</div>
                                                </div>
                                            </div>

                                            <div class="mb-2" id="box_locais_mount"></div>

                                            {{-- CAMPOS REAIS / PADRÕES --}}
                                            <input type="hidden" name="produto_id" id="produto_id">
                                            <input type="hidden" name="sku" id="produto_sku">
                                            <input type="hidden" name="tipo_lancamento" value="S">
                                            <input type="hidden" name="deposito_id" value="{{ $FIX_DEP }}">
                                            <input type="hidden" name="galpao_id" value="{{ $FIX_GAL }}">

                                            <div class="mt-2">
                                                <label class="form-label">Observação (opcional)</label>
                                                <input type="text" class="form-control" name="observacao"
                                                    maxlength="255" placeholder="Ex.: consumo manutenção, OS, etc.">
                                            </div>

                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" id="autoriza"
                                                    name="autoriza" value="1" checked>
                                                <label class="form-check-label" for="autoriza">Autoriza lançamento
                                                    imediato</label>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <div class="small">
                                                    <strong>Total selecionado:</strong> <span id="sum_sel">0</span>
                                                    <span class="mx-2">|</span>
                                                    <strong>Indisponível (falta):</strong> <span id="sum_falta"
                                                        class="text-danger">0</span>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-light" type="button"
                                                        id="btn_limpar_busca">Limpar</button>
                                                    <button id="btn-add-selecionados" class="btn btn-primary"
                                                        type="button">
                                                        <i class="fa fa-plus"></i> Adicionar selecionados
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                @else
                                    <div class="col-md-5">
                                        <div class="border rounded p-3 text-muted small">Apenas técnicos podem lançar
                                            materiais.</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- ANEXOS --}}
                        <div class="tab-pane fade" id="pane-anexos" role="tabpanel" aria-labelledby="tab-anexos">
                            <div class="row g-3">
                                <div class="col-md-7">
                                    <ul class="list-group" id="lista-anexos">
                                        <li class="list-group-item text-muted text-center">Carregando…</li>
                                    </ul>
                                </div>
                                @if ($canAttach)
                                    <div class="col-md-5">
                                        <form id="frm-anexo" class="border rounded p-3" enctype="multipart/form-data">
                                            @csrf
                                            <h6 class="mb-2">Novo anexo</h6>
                                            <div class="mb-2">
                                                <label class="form-label">Arquivo (até 10MB)</label>
                                                <input type="file" class="form-control" name="arquivo" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Tipo</label>
                                                <select class="form-select" name="tipo">
                                                    <option value="foto">Foto</option>
                                                    <option value="pdf">PDF</option>
                                                    <option value="xml">XML</option>
                                                    <option value="outro" selected>Outro</option>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label">Descrição</label>
                                                <input type="text" class="form-control" name="descricao"
                                                    maxlength="255">
                                            </div>
                                            <div class="d-grid">
                                                <button id="btn_tudo" class="btn btn-primary" type="submit">
                                                    <i class="fa fa-upload"></i> Enviar
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                @else
                                    <div class="col-md-5">
                                        <div class="border rounded p-3 text-muted small">
                                            Apenas técnicos podem enviar anexos.
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                    </div>{{-- tab-content --}}
                </div>{{-- card-body --}}
            </div>{{-- card --}}

        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_PERMS = {
            canChangeStatus: @json($canChangeStatus),
            canComment: @json($canComment),
            canAddItem: @json($canAddItem),
            canAttach: @json($canAttach),
        };
        window.SC_ROUTES.chamadoShow = {
            id: @json($ch->id),
            status: @json(route('supplychain.chamados.status', ['id' => $ch->id])),
            finalizar: @json(route('supplychain.chamados.finalizar', ['id' => $ch->id])),
            comentarios: @json(route('supplychain.chamados.comentarios', ['id' => $ch->id])),
            comentar: @json(route('supplychain.chamados.comentar', ['id' => $ch->id])),
            itens: @json(route('supplychain.chamados.itens', ['id' => $ch->id])),
            itemAdd: @json(route('supplychain.chamados.itens.add', ['id' => $ch->id])),
            itemLancar: @json(route('supplychain.chamados.itens.lancar', ['id' => $ch->id])),
            itemDel: @json(route('supplychain.chamados.itens.remover', ['id' => $ch->id, 'item' => '__ITEM_ID__'])),
            anexos: @json(route('supplychain.chamados.anexos', ['id' => $ch->id])),
            anexar: @json(route('supplychain.chamados.anexar', ['id' => $ch->id])),

            // Busca & saldo do produto:
            produtosSelect2: @json(route('produtos.select2')),
            produtoDisponivel: @json(route('supplychain.chamados.saldoProduto')),
            isTech: @json($isTech),
            gerarOS: @json(route('supplychain.chamados.gerarOS', ['id' => $ch->id])),

            // template para montar o link de impressão depois de gerar a OS
            ordemPrintTmpl: @json(route('supplychain.chamados.ordens.print', ['id' => '__ID__'])),
        };
    </script>
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/chamados-show.js') }}?v={{ uniqid() }}"></script>
@endpush
