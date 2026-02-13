@extends('layouts.simple.master')
@section('title', 'Chamados')

{{-- ================= CSS ================= --}}
@section('css')
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/vendors/select.bootstrap5.css') }}">
    {{-- Select2 (tema bootstrap-5) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">

    <style>
      
        .sc-page {
            --sc-accent: #0094B5;
        }

        /* cor base do botão INICIAR (ajuste se tiver um HEX exato) */
        :root {
            --status-iniciar: #F26A08;
        }

        /* Badge base */
        .badge-status {
            font-size: .75rem;
            padding: .4rem .6rem;
            border: 1px solid rgba(0, 0, 0, .08);
            border-radius: 999px;
            line-height: 1;
        }

        /* em_andamento: laranja contornado (igual ao INICIAR) */
        .badge-status.is-em-andamento {
            background: var(--status-iniciar);
            color: #fff;
            border-radius: var(--bs-border-radius-pill) !important;
            /* leve realce */
        }

        /* Select2 dentro de modal */
        .select2-container.select2-container--open {
            z-index: 2055 !important;
        }

        /* Ajustes de contraste (opcionais) para variantes Bootstrap */
        .badge-status.bg-warning {
            color: #8a5b00;
        }

        /* laranja legível */
        .badge-status.bg-info {
            color: #0b4d6e;
        }

        .badge-status.bg-success {
            color: #0d5e2b;
        }

        .badge-status.bg-danger {
            color: #7a1a1a;
        }

        .badge-status.bg-primary {
            color: #0a2f6e;
        }

        /* Wrapper dos botões do DataTable */
        .sc-page .dt-buttons {
            gap: .5rem;
            margin-bottom: .5rem;
        }

        /* Botões (Bootstrap integration e vanilla DT) */
        .sc-page .dt-buttons .btn,
        .sc-page .dt-buttons .dt-button {
            --dt-orange: #0094b5;
            /* ajuste aqui se mudar o tom */
            background: #fff !important;
            color: var(--dt-orange) !important;
            border: 1px solid var(--dt-orange) !important;
            border-radius: 12px !important;
            padding: .4rem .75rem !important;
            line-height: 1.2 !important;
            font-weight: 500 !important;
            box-shadow: none !important;
            background-image: none !important;
            /* remove gradiente padrão DT */
        }

        /* Hover / focus */
        .sc-page .dt-buttons .btn:hover,
        .sc-page .dt-buttons .dt-button:hover,
        .sc-page .dt-buttons .btn:focus,
        .sc-page .dt-buttons .dt-button:focus {
            background: var(--dt-orange) !important;
            color: #fff !important;
            box-shadow: 0 0 0 .2rem rgba(242, 106, 8, .18) !important;
        }

        /* Active */
        .sc-page .dt-buttons .btn:active,
        .sc-page .dt-buttons .dt-button:active {
            background: var(--dt-orange) !important;
            color: #fff !important;
            box-shadow: none !important;
        }

        /* Disabled/processing */
        .sc-page .dt-buttons .dt-button.disabled,
        .sc-page .dt-buttons .dt-button:disabled {
            opacity: .45 !important;
            pointer-events: none !important;
        }
    </style>
@endsection

{{-- =============== CONTEÚDO =============== --}}
@section('main_content')
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper">

            @if (View::exists('components.sc-page-header'))
                <x-sc-page-header title="Chamados" subtitle="Registro e acompanhamento de chamados."
                    icon="fa-screwdriver-wrench" sticky="true" skin="panel" :breadcrumbs="[
                        [
                            'label' => 'Início',
                            'href' => Route::has('supplychain.novo.index') ? route('supplychain.novo.index') : '#',
                        ],
                        ['label' => 'Supply Chain'],
                        ['label' => 'Chamados', 'active' => true],
                    ]" />
            @endif

            {{-- Filtros --}}
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select id="f-status" class="form-select">
                                <option value="">Todos</option>
                                <option>aberto</option>
                                <option>em_andamento</option>
                                <option>aguardando_peca</option>
                                <option>aguardando_aprovacao</option>
                                <option>finalizado</option>
                                <option>cancelado</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Prioridade</label>
                            <select id="f-prioridade" class="form-select">
                                <option value="">Todas</option>
                                <option>baixa</option>
                                <option>media</option>
                                <option>alta</option>
                                <option>critica</option>
                            </select>
                            {{-- NOTE: prioridade ainda não é usada no backend --}}
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Tipo</label>
                            <select id="f-tipo" class="form-select">
                                <option value="">Todos</option>
                                                                <option value="manutencao_interna">Manutenção Interna</option>
                                <option value="manutencao_externa">Manutenção Externa</option>
                                <option value="suporte">Suporte</option>
                                <option value="solicitacao">Solicitação</option>
                                <option value="instalacao">Instalação</option>
                                <option value="calibracao">Calibração</option>
                                <option value="preventiva">Preventiva</option>
                                <option value="corretiva">Corretiva</option>
                                <option value="outros">Outros</option>
                            </select>
                            
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Busca</label>
                            <input id="f-q" class="form-control" placeholder="Nº chamado / cliente">
                        </div>

                        <div class="col-md-2 text-end">
                            <button type="button" class="btn btn-primary w-100" id="btn_open_mdl_chamado"
                                data-bs-toggle="modal" data-bs-target="#mdlChamado">
                                <i class="fa fa-plus"></i> Novo Chamado
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabela --}}
            <div class="card">
                <div class="card-body">
                    <table id="tb-chamados" class="display table table-striped w-100">
                        <thead>
                            <tr>
                                <th>Nº</th>
                                <th>Categoria</th>
                                <th>Tipo</th>
                                <th>Operador</th>
                                <th>Local</th>
                                <th>Equipamento</th>
                                <th>Data Abertura</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL: Abrir Chamado --}}
    <div class="modal fade" id="mdlChamado" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-circle-plus me-2"></i> Abrir Chamado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <form id="frm-chamado">@csrf
                        {{-- Linha 1 --}}
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label">Nº chamado</label>
                                <input class="form-control" value="{{ $numero_preview ?? '(automático)' }}" >
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Data de abertura</label>
                                <!--<input class="form-control" value="{{ $data_preview ?? '(automático)' }}" disabled>-->
                                <input class="form-control" type="datetime-local" name="data_abertura" value="{{ now()->format('Y-m-d\\TH:i') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Solicitante (login)</label>
                                <input class="form-control" value="{{ auth()->user()->first_name ?? 'Usuário' }}" disabled>
                                <input type="hidden" name="solicitante_id" value="{{ auth()->id() }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Prioridade</label>
                                <select name="prioridade" class="form-select">
                                    <option value="baixa">Baixa</option>
                                    <option value="media" selected>Média</option>
                                    <option value="alta">Alta</option>
                                    <option value="critica">Crítica</option>
                                </select>
                            </div>
                        </div>

                        {{-- Linha 2 --}}
                        <div class="row g-3 mt-1">
                            <div class="col-md-3">
                                <label class="form-label">Categoria</label>
                                <select name="categoria" id="f_categoria" class="form-select" required>
                                    <option value="">— selecione —</option>
                                </select>
                                <div class="form-text">Vem da tabela <code>tipo_chamado</code>.</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tipo</label>
                                <select name="tipo" id="f_tipo" class="form-select" required>
                                    <option value="">Selecione a categoria…</option>
                                </select>
                                <div class="form-text">O tipo controla os campos abaixo.</div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Gerar OS?</label>
                                <select name="precisa_os" id="f_precisa_os" class="form-select">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                               <label class="form-label">Depósito</label>
                                <select name="deposito_id" id="f_dep" class="form-select" disabled>
                                    <option value="">— selecione —</option>
                                    @foreach ($depositos ?? [] as $d)
                                        <option value="{{ $d->id }}">{{ $d->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Descrição --}}
                        <div class="mt-3">
                            <label class="form-label">Descrição</label>
                            <textarea name="descricao" class="form-control" rows="3" maxlength="2000" required></textarea>
                        </div>

                        {{-- Externa (Operador/Local/Equipamentos) --}}
                        <div id="box-ext" class="row g-3 mt-3" style="display:none">
                            <div class="col-md-4">
                                <label class="form-label">Operador</label>
                                <select id="f_operador_id" name="operador_id" class="form-select"
                                    data-url="{{ route('supplychain.chamados.s2.operadores') }}"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Local do operador</label>
                                <select id="f_operador_local_id" name="local_operador_id" class="form-select"
                                    data-url="{{ route('supplychain.chamados.s2.locais') }}"></select>
                                <input type="hidden" name="local_operador_nome" id="f_operador_local_nome">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Equipamentos</label>
                                <select id="f_equipamentos" name="equipamentos[]" multiple class="form-select"
                                    data-url="{{ route('supplychain.chamados.s2.maquinas') }}"></select>
                            </div>
                        </div>

                        {{-- (Espaço reservado para "Mais informações" / endereçamento e materiais, se ativar depois) --}}
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button id="salvar_chamados" type="submit" form="frm-chamado"
                        class="btn btn-primary">Salvar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

{{-- =============== ROTAS JS (antes do bundle) =============== --}}
@push('scripts')
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.chamados = {
            lista: @json(route('supplychain.chamados.lista')),
            show: @json(route('supplychain.chamados.show', ['id' => '__ID__'])),
            index: @json(route('supplychain.chamados.index')),
            store: @json(route('supplychain.chamados.store')),
            tiposCategorias: @json(route('supplychain.chamados.tipos.categorias')),
            tiposListar: @json(route('supplychain.chamados.tipos.listar')),
            s2Operadores: @json(route('supplychain.chamados.s2.operadores')),
            s2Locais: @json(route('supplychain.chamados.s2.locais')),
            s2Maquinas: @json(route('supplychain.chamados.s2.maquinas')),
            galpoesByDeposito: @json(route('supplychain.chamados.galpoes', ['deposito_id' => '__ID__'])),
            locaisByGalpao: @json(route('supplychain.chamados.locais', ['galpao_id' => '__ID__'])),
        };
    </script>
@endpush

{{-- =============== VENDOR JS (antes do bundle) =============== --}}
@push('vendor_js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    {{-- Select2 --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush

{{-- =============== BUNDLE DA FEATURE (POR ÚLTIMO) =============== --}}
@push('scripts')
    <script src="{{ asset('assets/js/chamados.js') }}?v={{ filemtime(public_path('assets/js/chamados.js')) }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush
