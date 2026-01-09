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

        /* ID ÚNICO: só pra deixar a coluna mais compacta */
        .col-id-unico {
            white-space: nowrap;
            max-width: 110px;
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

    $osExistente = $os ?? null;

    // Depósito/Galpão fixos para o módulo de materiais (DEV)
    $FIX_DEP = 1; // depósito
    $FIX_GAL = 1; // galpão
@endphp

@section('main_content')
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper" {{-- ID ÚNICO: expomos também em data-* caso o JS queira ler direto daqui --}} data-fix-dep="{{ $FIX_DEP }}"
            data-fix-gal="{{ $FIX_GAL }}">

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
                                <div class="kv">
                                    <small>Nº interno:</small>
                                    <strong>#{{ $ch->id }}</strong>
                                </div>

                                <div class="kv">
                                    <small>Status:</small>
                                    <span id="show-status"
                                        class="badge bg-secondary badge-status">{{ str_replace('_', ' ', $ch->status) }}</span>
                                </div>

                                <div class="kv">
                                    <small>Categoria:</small>
                                    <span id="show-categoria">{{ $ch->tipo_categoria ?? '-' }}</span>
                                </div>

                                <div class="kv">
                                    <small>Tipo:</small>
                                    <span id="show-tipo">{{ $ch->tipo_nome ?? '-' }}</span>
                                </div>

                                <div class="kv">
                                    <small>Abertura:</small>
                                    <span>{{ \Carbon\Carbon::parse($ch->created_at)->format('d/m/Y H:i') }}</span>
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
                                data-bs-target="#pane-resumo" type="button" role="tab">
                                Resumo
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-coment" data-bs-toggle="tab" data-bs-target="#pane-coment"
                                type="button" role="tab">
                                Comentários
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-itens" data-bs-toggle="tab" data-bs-target="#pane-itens"
                                type="button" role="tab">
                                Materiais
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-anexos" data-bs-toggle="tab" data-bs-target="#pane-anexos"
                                type="button" role="tab">
                                Anexos
                            </button>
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
                                            <div>
                                                <strong>Status:</strong>
                                                <span id="resumo-status">{{ str_replace('_', ' ', $ch->status) }}</span>
                                            </div>
                                            <div><strong>Categoria:</strong> {{ $ch->tipo_categoria ?? '-' }}</div>
                                            <div><strong>Tipo:</strong> {{ $ch->tipo_nome ?? '-' }}</div>
                                            <div><strong>Precisa OS:</strong> {{ $ch->precisa_os ? 'Sim' : 'Não' }}</div>
                                            <div>
                                                <strong>Abertura:</strong>
                                                {{ \Carbon\Carbon::parse($ch->created_at)->format('d/m/Y H:i') }}
                                            </div>
                                            <div>
                                                <strong>Atualizado:</strong>
                                                {{ \Carbon\Carbon::parse($ch->updated_at)->format('d/m/Y H:i') }}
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

                                        {{-- OPERADOR --}}
                                        <div class="small mb-2">
                                            <div class="text-uppercase text-muted fw-bold small mb-1">Operador</div>
                                            <div><strong>ID:</strong> {{ $ch->operador_id ?? '—' }}</div>
                                            <div>
                                                <strong>Nome:</strong>
                                                <span id="cli-op-nome">
                                                    {{ $operador->nome ?? ($operador->operador ?? '—') }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>E-mail:</strong>
                                                <span id="cli-op-email">
                                                    {{ $operador->email ?? '—' }}
                                                </span>
                                            </div>
                                        </div>

                                        <hr class="my-2">

                                        {{-- LOCAL / PDV --}}
                                        <div class="small mb-2">
                                            <div class="text-uppercase text-muted fw-bold small mb-1">Local</div>
                                            <div><strong>ID:</strong> {{ $ch->operador_local_id ?? '—' }}</div>
                                            <div>
                                                <strong>Nome:</strong>
                                                <span id="cli-loc-nome">
                                                    {{ $local->nome ?? ($local->descricao ?? ($local->local ?? ($ch->operador_local_nome ?? '—'))) }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Estabelecimento:</strong>
                                                <span id="cli-loc-estab">
                                                    {{ $local->estabelecimento ?? '—' }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Business:</strong>
                                                <span id="cli-loc-business">
                                                    {{ $local->business ?? '—' }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Endereço:</strong>
                                                <span id="cli-loc-endereco">
                                                    {{ $local->endereco ?? ($local->rua ?? '—') }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Responsável:</strong>
                                                <span id="cli-loc-responsavel">
                                                    {{ $local->responsavel ?? ($local->responsavel_pdv ?? '—') }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Contato:</strong>
                                                <span id="cli-loc-contato">
                                                    {{ $local->contato_pdv ?? ($local->contato ?? '—') }}
                                                </span>
                                            </div>
                                        </div>

                                        <hr class="my-2">

                                        {{-- EQUIPAMENTO --}}
                                        <div class="small">
                                            <div class="text-uppercase text-muted fw-bold small mb-1">Equipamento</div>
                                            <div><strong>Número:</strong> {{ $ch->equipamento_id ?? '—' }}</div>
                                            <div>
                                                <strong>Tipo:</strong>
                                                <span id="cli-eq-tipo">
                                                    {{ $equip->tipo ?? '—' }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Descrição:</strong>
                                                <span id="cli-eq-descricao">
                                                    {{ $equip->descricao ?? ($equip->nome ?? ($equip->jogo ?? '—')) }}
                                                </span>
                                            </div>
                                            <div>
                                                <strong>Interface:</strong>
                                                <span id="cli-eq-interface">
                                                    {{ $equip->interface ?? ($equip->id_interface ?? '—') }}
                                                </span>
                                            </div>
                                        </div>

                                        {{-- DIV apenas para passar IDs pro JS --}}
                                        <div id="cliente-extra" data-op-id="{{ $ch->operador_id ?? 0 }}"
                                            data-op-local-id="{{ $ch->operador_local_id ?? 0 }}"
                                            data-equip-id="{{ $ch->equipamento_id ?? 0 }}" style="display:none;">
                                        </div>

                                        @if ($canChangeStatus)
                                            <div class="mt-3 d-flex align-items-center gap-2" id="os-actions">
                                                @if ($osExistente)
                                                    <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fa fa-print"></i>
                                                        Imprimir OS
                                                        <span class="text-monospace">
                                                            {{ $osExistente->numero_os }}
                                                        </span>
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
                                                <label class="form-check-label" for="visivel_cliente">
                                                    Visível ao cliente
                                                </label>
                                            </div>

                                            <input type="hidden" name="usuario_id" value="{{ auth()->id() }}">

                                            <div class="d-grid">
                                                <button id="btn_comentario" class="btn btn-primary" type="submit">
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
                                        @if ($canAddItem)
                                            <button class="btn btn-sm btn-outline-success" id="btn-lancar-estoque">
                                                <i class="fa fa-arrow-down"></i> Lançar estoque
                                            </button>
                                        @endif
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-striped align-middle">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>SKU</th>
                                                    <th>Produto</th>
                                                    <th class="col-id-unico">ID único</th> {{-- ID ÚNICO --}}
                                                    <th class="text-end">Qtd</th>
                                                    <th>Tipo</th>
                                                    <th>Obs.</th>
                                                    <th>Quando</th>
                                                    <th>Ações</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbody-itens"></tbody>
                                        </table>
                                    </div>
                                </div>

                                {{-- Formulário: busca + ids únicos + "carrinho" por LOCAL --}}
                                @if ($canAddItem)
                                    <div class="col-md-5">
                                        <div class="alert alert-info d-flex align-items-start gap-2 mb-3 small">
                                            <i class="fa fa-info-circle mt-1"></i>
                                            <div>
                                                <strong>Atenção:</strong>
                                                Toda a movimentação lançada aqui utiliza por padrão o
                                                <strong>Depósito de Matéria-Prima </strong>
                                                e o <strong>Galpão 108 </strong> para o
                                                <span class="text-decoration-underline">saldo geral</span>.
                                                <br>
                                                {{-- ID ÚNICO: explicação clara --}}
                                                Para produtos com <strong>ID único</strong>, os códigos são
                                                buscados no estoque de IDs únicos (<strong>Depósito de Matéria-Prima </strong>,
                                                galpão <strong> 108</strong>), mesmo que o saldo geral esteja em outro
                                                depósito/galpão.
                                            </div>
                                        </div>

                                        <form id="frm-item" class="border rounded p-3">
                                            @csrf
                                            <h6 class="mb-2">Adicionar material</h6>

                                            {{-- BUSCA --}}
                                            <div class="mb-2">
                                                <label class="form-label">Buscar produto (SKU ou nome)</label>
                                                <input type="text" class="form-control" id="busca_prod"
                                                    placeholder="Digite parte do SKU ou do nome…">
                                                <div class="form-text">
                                                    Saldo geral em: Depósito <strong>Matéria-Prima</strong> · Galpão
                                                    <strong>108</strong>.
                                                    Distribua a quantidade por <u>Local</u> abaixo ou selecione
                                                    <strong>IDs únicos</strong> quando o produto for controlado por
                                                    número de série.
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
                                                        <div class="label">
                                                            Saldo disponível (Dep. Matéria-Prima · Galpão
                                                            108
                                                        </div>
                                                        <div id="prev_saldo" class="saldo-zerado">0</div>
                                                    </div>
                                                </div>
                                                <div class="mt-1">
                                                    <div class="label">Produto</div>
                                                    <div id="prev_nome">-</div>
                                                </div>
                                            </div>

                                            {{-- IDS ÚNICOS / NOTEIROS (preenchido via JS) --}}
                                            <div class="mb-2" id="box_noteiros" style="display:none;">
                                                <label class="form-label">IDs únicos (noteiros) disponíveis</label>
                                                <div class="prod-preview">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <div class="label">
                                                            IDs únicos (noteiros) disponíveis
                                                        </div>

                                                        <div style="max-width: 260px;">
                                                            <input type="text" id="busca_noteiro"
                                                                class="form-control form-control-sm"
                                                                placeholder="Filtrar ID único, local, etc.">
                                                        </div>
                                                    </div>
                                                    <div id="noteiros_list" class="list-group"
                                                        style="max-height: 200px; overflow-y: auto;">
                                                        {{-- JS preenche com checkboxes name="noteiros[]" --}}
                                                    </div>
                                                    <div class="form-text">
                                                        Cada ID selecionado equivale a <strong>1 unidade</strong> deste
                                                        produto.
                                                        A quantidade total será calculada automaticamente a partir dos IDs
                                                        marcados.
                                                    </div>
                                                </div>

                                                {{-- ponto de montagem da UI de locais (criada via JS) --}}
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
                                                    <label class="form-check-label" for="autoriza">
                                                        Autoriza lançamento imediato
                                                    </label>
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center mt-3">
                                                    <div class="small">
                                                        <strong>Total selecionado:</strong>
                                                        <span id="sum_sel">0</span>
                                                        <span class="mx-2">|</span>
                                                        <strong>Indisponível (falta):</strong>
                                                        <span id="sum_falta" class="text-danger">0</span>
                                                    </div>
                                                    <div class="d-flex gap-2">
                                                        <button class="btn btn-light" type="button"
                                                            id="btn_limpar_busca">
                                                            Limpar
                                                        </button>
                                                        <button id="btn-add-selecionados" class="btn btn-primary"
                                                            type="button">
                                                            <i class="fa fa-plus"></i> Adicionar selecionados
                                                        </button>
                                                    </div>
                                                </div>
                                            </div> {{-- fecha #box_noteiros --}}
                                        </form>
                                    </div>
                                @else
                                    <div class="col-md-5">
                                        <div class="border rounded p-3 text-muted small">
                                            Apenas técnicos podem lançar materiais.
                                        </div>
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
                                                <button class="btn btn-primary" type="submit">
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

                    </div> {{-- tab-content --}}
                </div> {{-- card-body --}}
            </div> {{-- card --}}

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

            // endpoints Gecko para operador / local / equipamento
            s2Operadores: @json(route('supplychain.chamados.s2.operadores')),
            s2Locais: @json(route('supplychain.chamados.s2.locais')),
            s2Maquinas: @json(route('supplychain.chamados.s2.maquinas')),

            // template para montar o link de impressão depois de gerar a OS
            ordemPrintTmpl: @json(route('supplychain.chamados.ordens.print', ['id' => '__ID__'])),

            // para o módulo de materiais
            depositoId: @json($FIX_DEP),
            galpaoId: @json($FIX_GAL),
        };
    </script>
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/chamados-show.js') }}?v={{ uniqid() }}"></script>
@endpush
