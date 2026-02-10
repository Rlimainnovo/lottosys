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

        .col-id-unico {
            white-space: nowrap;
            max-width: 110px;
        }

        .dep-box {
            background: #f8f9fa;
            border: 1px dashed #dee2e6;
            border-radius: .5rem;
            padding: .75rem;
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

    // ✅ Defaults simples (primeiro depósito/galpão)
    $DEFAULT_DEP_FORM = 1;
    $DEFAULT_GAL_FORM = 1;
@endphp

@section('main_content')
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper">

            {{-- HEADER --}}
            <div class="card mb-3">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">

                    {{-- ESQUERDA --}}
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
                                    <span id="show-status" class="badge bg-secondary badge-status">
                                        {{ str_replace('_', ' ', $ch->status) }}
                                    </span>
                                </div>

                                <div class="kv">
                                    <small>Categoria:</small>
                                    <span id="show-categoria">{{ $ch->tipo_categoria ?? '-' }}</span>
                                </div>

                                <div class="kv">
                                    <small>Tipo:</small>
                                    <span id="show-tipo">{{ $ch->tipo_nome ?? '-' }}</span>
                                </div>
                                @if (!empty($ch->deposito_id) || !empty($ch->deposito_nome))
                                    <small>Depósito:</small>
                                    <span id="show-tipo">{{ $ch->deposito_nome ?? $ch->deposito_id }}</span>
                                @endif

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

                    {{-- DIREITA: ações --}}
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
                                            <div><strong>Status:</strong> <span
                                                    id="resumo-status">{{ str_replace('_', ' ', $ch->status) }}</span>
                                            </div>
                                            <div><strong>Categoria:</strong> {{ $ch->tipo_categoria ?? '-' }}</div>
                                            <div><strong>Tipo:</strong> {{ $ch->tipo_nome ?? '-' }}</div>
                                            <div><strong>Precisa OS:</strong> {{ $ch->precisa_os ? 'Sim' : 'Não' }}</div>
                                            <div><strong>Abertura:</strong>
                                                {{ \Carbon\Carbon::parse($ch->created_at)->format('d/m/Y H:i') }}</div>
                                            <div><strong>Atualizado:</strong>
                                                {{ \Carbon\Carbon::parse($ch->updated_at)->format('d/m/Y H:i') }}</div>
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
                                            <div><strong>Nome:</strong> <span
                                                    id="cli-op-nome">{{ $operador->nome ?? ($operador->operador ?? '—') }}</span>
                                            </div>
                                            <div><strong>E-mail:</strong> <span
                                                    id="cli-op-email">{{ $operador->email ?? '—' }}</span></div>
                                        </div>

                                        <hr class="my-2">

                                        {{-- LOCAL --}}
                                        <div class="small mb-2">
                                            <div class="text-uppercase text-muted fw-bold small mb-1">Local</div>
                                            <div><strong>ID:</strong> {{ $ch->operador_local_id ?? '—' }}</div>
                                            <div><strong>Nome:</strong>
                                                <span id="cli-loc-nome">
                                                    {{ $local->nome ?? ($local->descricao ?? ($local->local ?? ($ch->operador_local_nome ?? '—'))) }}
                                                </span>
                                            </div>
                                            <div><strong>Estabelecimento:</strong> <span
                                                    id="cli-loc-estab">{{ $local->estabelecimento ?? '—' }}</span></div>
                                            <div><strong>Business:</strong> <span
                                                    id="cli-loc-business">{{ $local->business ?? '—' }}</span></div>
                                            <div><strong>Endereço:</strong> <span
                                                    id="cli-loc-endereco">{{ $local->endereco ?? ($local->rua ?? '—') }}</span>
                                            </div>
                                            <div><strong>Responsável:</strong> <span
                                                    id="cli-loc-responsavel">{{ $local->responsavel ?? ($local->responsavel_pdv ?? '—') }}</span>
                                            </div>
                                            <div><strong>Contato:</strong> <span
                                                    id="cli-loc-contato">{{ $local->contato_pdv ?? ($local->contato ?? '—') }}</span>
                                            </div>
                                        </div>

                                        <hr class="my-2">

                                        {{-- EQUIPAMENTO --}}
                                        <div class="small">
                                            <div class="text-uppercase text-muted fw-bold small mb-1">Equipamento</div>
                                            <div><strong>Número:</strong> {{ $ch->equipamento_id ?? '—' }}</div>
                                            <div><strong>Tipo:</strong> <span
                                                    id="cli-eq-tipo">{{ $equip->tipo ?? '—' }}</span></div>
                                            <div><strong>Descrição:</strong> <span
                                                    id="cli-eq-descricao">{{ $equip->descricao ?? ($equip->nome ?? ($equip->jogo ?? '—')) }}</span>
                                            </div>
                                            <div><strong>Interface:</strong> <span
                                                    id="cli-eq-interface">{{ $equip->interface ?? ($equip->id_interface ?? '—') }}</span>
                                            </div>
                                        </div>

                                        <div id="cliente-extra" data-op-id="{{ $ch->operador_id ?? 0 }}"
                                            data-op-local-id="{{ $ch->operador_local_id ?? 0 }}"
                                            data-equip-id="{{ $ch->equipamento_id ?? 0 }}" style="display:none;">
                                        </div>

                                        @if ($canChangeStatus)
                                            <div class="mt-3 d-flex align-items-center gap-2" id="os-actions">
                                                @if ($osExistente)
                                                    <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                                        target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fa fa-print"></i> Imprimir OS
                                                        <span class="text-monospace">{{ $osExistente->numero_os }}</span>
                                                    </a>
                                                    <div id="os-info" class="small text-muted">
                                                        OS gerada: {{ $osExistente->numero_os }}
                                                    </div>
                                                @elseif ($ch->precisa_os)
                                                     <!--<button type="button"
                                                        class="btn btn-sm btn-outline-warning js-gerar-os"
                                                        data-id="{{ $ch->id }}">
                                                        <i class="fa fa-file-invoice"></i> Gerar OS
                                                    </button>
                                                    <div id="os-info" class="small text-muted" style="display:none;">
                                                    </div>-->
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if ($canChangeStatus && $ch->precisa_os)
                                <fieldset class="mt-4 p-3 border rounded os-fieldset">
                                    <legend class="float-none w-auto px-2 small text-muted">
                                        Ordem de Serviço
                                    </legend>

                                    <div class="d-flex align-items-center gap-2">
                                        @if ($osExistente)
                                            <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                                target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fa fa-print"></i>
                                                Imprimir OS
                                                <span class="text-monospace">{{ $osExistente->numero_os }}</span>
                                            </a>

                                            <span class="small text-muted">
                                                OS gerada
                                            </span>
<<<<<<< HEAD
                                        </div>
                                        <div><strong>Estabelecimento:</strong> <span id="cli-loc-estab">{{ $local->estabelecimento ?? '—' }}</span></div>
                                        <div><strong>Business:</strong> <span id="cli-loc-business">{{ $local->business ?? '—' }}</span></div>
                                        <div><strong>Endereço:</strong> <span id="cli-loc-endereco">{{ $local->endereco ?? ($local->rua ?? '—') }}</span></div>
                                        <div><strong>Responsável:</strong> <span id="cli-loc-responsavel">{{ $local->responsavel ?? ($local->responsavel_pdv ?? '—') }}</span></div>
                                        <div><strong>Contato:</strong> <span id="cli-loc-contato">{{ $local->contato_pdv ?? ($local->contato ?? '—') }}</span></div>
                                    </div>

                                    <hr class="my-2">

                                    {{-- EQUIPAMENTO --}}
                                    <div class="small">
                                        <div class="text-uppercase text-muted fw-bold small mb-1">Equipamento</div>
                                        <div><strong>Número:</strong> {{ $ch->equipamento_id ?? '—' }}</div>
                                        <div><strong>Tipo:</strong> <span id="cli-eq-tipo">{{ $equip->tipo ?? '—' }}</span></div>
                                        <div><strong>Descrição:</strong> <span id="cli-eq-descricao">{{ $equip->descricao ?? ($equip->nome ?? ($equip->jogo ?? '—')) }}</span></div>
                                        <div><strong>Interface:</strong> <span id="cli-eq-interface">{{ $equip->interface ?? ($equip->id_interface ?? '—') }}</span></div>
                                    </div>

                                    {{-- IDs para o JS --}}
                                    <div id="cliente-extra"
                                         data-op-id="{{ $ch->operador_id ?? 0 }}"
                                         data-op-local-id="{{ $ch->operador_local_id ?? 0 }}"
                                         data-equip-id="{{ $ch->equipamento_id ?? 0 }}"
                                         style="display:none;">
                                    </div>
                                        
                                    @if ($canChangeStatus)
                                        <div class="mt-3 d-flex align-items-center gap-2" id="os-actions">
                                            @if ($osExistente)
                                                <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                                   target="_blank"
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fa fa-print"></i>
                                                    Imprimir OS
                                                    <span class="text-monospace">{{ $osExistente->numero_os }}</span>
                                                </a>
                                                <div id="os-info" class="small text-muted">
                                                    OS gerada: {{ $osExistente->numero_os }}
                                                </div>
                                            @elseif ($ch->precisa_os)
                                               <!-- <button type="button" class="btn btn-sm btn-outline-warning js-gerar-os" data-id="{{ $ch->id }}">
                                                    <i class="fa fa-file-invoice"></i> Gerar OS
                                                </button>
                                                <div id="os-info" class="small text-muted" style="display:none;"></div>-->
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if ($canChangeStatus && $ch->precisa_os)
                        <fieldset class="mt-4 p-3 border rounded os-fieldset">
                            <legend class="float-none w-auto px-2 small text-muted">
                                Ordem de Serviço
                            </legend>

                            <div class="d-flex align-items-center gap-2">
                                @if ($osExistente)
                                    <a href="{{ route('supplychain.chamados.ordens.print', ['id' => $osExistente->id]) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fa fa-print"></i>
                                        Imprimir OS
                                        <span class="text-monospace">{{ $osExistente->numero_os }}</span>
                                    </a>

                                    <span class="small text-muted">
                                        OS gerada
                                    </span>
                                @else
                                    <button type="button"
                                            class="btn btn-sm btn-outline-warning js-gerar-os"
                                            data-id="{{ $ch->id }}">
                                        <i class="fa fa-file-invoice"></i>
                                        Gerar OS
                                    </button>

                                    <span id="os-info" class="small text-muted"></span>
                                @endif
                            </div>
                        </fieldset>
                    @endif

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
=======
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-warning js-gerar-os"
                                                data-id="{{ $ch->id }}">
                                                <i class="fa fa-file-invoice"></i>
                                                Gerar OS
>>>>>>> 88eccb8 (fix(supplychain): ajustes nos relatorios, transferencias, chamados)
                                            </button>

                                            <span id="os-info" class="small text-muted"></span>
                                        @endif
                                    </div>
                                </fieldset>
                            @endif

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

                        {{-- MATERIAIS --}}
                        <div class="tab-pane fade" id="pane-itens" role="tabpanel" aria-labelledby="tab-itens">
                            <div class="row g-3">

                                {{-- Lista --}}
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
                                                    <th class="col-id-unico">ID único</th>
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

                                {{-- Form --}}
                                @if ($canAddItem)
                                    <div class="col-md-5">

                                        {{-- ✅ ORIGEM: Selects dinâmicos --}}
                                        <div class="dep-box mb-3 small">
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <div class="fw-bold">
                                                    <i class="fa fa-warehouse me-1"></i> Origem do material
                                                </div>
                                                <span class="text-muted">Escolha de onde vai sair a peça</span>
                                            </div>

                                            <div class="row g-2 mt-1">
                                                <div class="col-7">
                                                    <label class="form-label mb-1">Depósito</label>
                                                    <select class="form-select form-select-sm" id="sel_deposito"
                                                        name="deposito_id">
                                                        <option value="">Carregando...</option>
                                                    </select>
                                                </div>
                                                <div class="col-5">
                                                    <label class="form-label mb-1">Galpão</label>
                                                    <select class="form-select form-select-sm" id="sel_galpao"
                                                        name="galpao_id">
                                                        <option value="">Selecione depósito</option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="mt-2 text-muted">
                                                <i class="fa fa-info-circle"></i>
                                                IDs únicos e locais são buscados considerando o depósito/galpão selecionado.
                                            </div>
                                        </div>

                                        <form id="frm-item" class="border rounded p-3">
                                            @csrf
                                            <h6 class="mb-2">Adicionar material</h6>

                                            {{-- Busca --}}
                                            <div class="mb-2">
                                                <label class="form-label">Buscar produto (SKU)</label>
                                                <input type="text" class="form-control" id="busca_prod"
                                                    placeholder="Digite o SKU e confirme…">
                                                <div class="form-text">
                                                    Os produtos mostrados terão estoque no depósito/galpão selecionado.
                                                </div>
                                            </div>

                                            {{-- Prévia --}}
                                            <div class="prod-preview mb-3" id="preview_prod" hidden>
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <div class="label">SKU</div>
                                                        <div id="prev_sku">-</div>
                                                    </div>

                                                    <div class="text-end">
                                                        <div class="label">Saldo disponível</div>
                                                        <div id="prev_saldo" class="saldo-zerado">0</div>
                                                    </div>
                                                </div>

                                                <div class="mt-1">
                                                    <div class="label">Produto</div>
                                                    <div id="prev_nome">-</div>
                                                </div>
                                            </div>

                                            {{-- NOTEIROS --}}
                                            <div id="box_noteiros" style="display:none" class="mb-2">
                                                <label class="form-label">IDs únicos disponíveis</label>

                                                <div class="prod-preview">
                                                    <input type="text" id="busca_noteiro"
                                                        class="form-control form-control-sm mb-2"
                                                        placeholder="Filtrar ID único">

                                                    <div id="noteiros_list" class="list-group"
                                                        style="max-height:200px;overflow:auto"></div>

                                                    <div class="form-text">Cada ID equivale a 1 unidade.</div>
                                                </div>
                                            </div>

                                            {{-- LOCAIS (JS monta dentro) --}}
                                            <div id="box_locais_mount" class="mb-2"></div>

                                            {{-- PAYLOAD --}}
                                            <input type="hidden" name="produto_id" id="produto_id">
                                            <input type="hidden" name="sku" id="produto_sku">
                                            <input type="hidden" name="tipo_lancamento" id="tipo_lancamento"
                                                value="S">

                                            {{-- ✅ hidden sincronizado pelo JS --}}
                                            <input type="hidden" name="deposito_id" id="deposito_id"
                                                value="{{ $DEFAULT_DEP_FORM }}">
                                            <input type="hidden" name="galpao_id" id="galpao_id"
                                                value="{{ $DEFAULT_GAL_FORM }}">

                                            <div class="mt-2">
                                                <label class="form-label">Observação</label>
                                                <input type="text" class="form-control" name="observacao">
                                            </div>

                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" id="autoriza"
                                                    name="autoriza" value="1" checked>
                                                <label class="form-check-label" for="autoriza">Autoriza lançamento
                                                    imediato</label>
                                            </div>

                                            {{-- FOOTER --}}
                                            <div id="box_footer_add"
                                                class="d-flex justify-content-between align-items-center mt-3"
                                                style="display:none">
                                                <div class="small">
                                                    <strong>Total:</strong> <span id="sum_sel">0</span>
                                                    <span class="mx-2">|</span>
                                                    <strong>Falta:</strong> <span id="sum_falta"
                                                        class="text-danger">0</span>
                                                </div>

                                                <div class="d-flex gap-2">
                                                    <button type="button" id="btn_limpar_busca"
                                                        class="btn btn-light">Limpar</button>

                                                    <button type="button" id="btn-add-selecionados"
                                                        class="btn btn-primary" disabled>
                                                        <i class="fa fa-plus"></i> Adicionar selecionados
                                                    </button>
                                                </div>
                                            </div>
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

            produtosSelect2: @json(route('produtos.select2')),
            produtoDisponivel: @json(route('supplychain.chamados.saldoProduto')),

            s2Operadores: @json(route('supplychain.chamados.s2.operadores')),
            s2Locais: @json(route('supplychain.chamados.s2.locais')),
            s2Maquinas: @json(route('supplychain.chamados.s2.maquinas')),

            gerarOS: @json(route('supplychain.chamados.gerarOS', ['id' => $ch->id])),
            ordemPrintTmpl: @json(route('supplychain.chamados.ordens.print', ['id' => '__ID__'])),

            // ✅ NOVAS ROTAS: Depósitos e Galpões dinâmicos
            depositos: @json(route('supplychain.chamados.depositos')),
            galpoes: @json(route('supplychain.chamados.galpoes.byDeposito')),

            depositoId: @json($DEFAULT_DEP_FORM),
            galpaoId: @json($DEFAULT_GAL_FORM),

            isTech: @json($isTech),
        };
    </script>

    <script src="{{ asset('assets/js/chamados-show.js') }}?v={{ uniqid() }}"></script>
@endpush
