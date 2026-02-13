@extends('layouts.simple.master')

@section('title', 'Saída')

@section('css')
    @include('estoque.partials.styles')

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">

    <style>
        #index_saida thead th,
        #index_saida tbody td {
            text-align: left !important;
            white-space: nowrap;
            vertical-align: middle;
        }

        #index_saida thead th {
            color: #212529 !important;
            background-color: #f8f9fa !important;
            font-weight: 700;
        }

        .dt-buttons .btn { margin-right: .35rem; }
    </style>
@endsection

@section('main_content')
    <div class="container-fluid mt-3">
        <div class="row">
            <div class="col-lg-3 col-xl-2">
                @include('estoque.partials.sidebar')
            </div>

            <div class="col-lg-9 col-xl-10">
                {{-- ✅ Container onde o JS pode recarregar a partial inteira --}}
                <div id="retorno_saida">
                    @include('supplyChain.movimentacao.pedido_saida.partials.index')
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/dataTables.bootstrap5.js') }}"></script>

    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.buttons.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.print.min.js') }}"></script>

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // ==========================================================
        // ROTAS DO MÓDULO SAÍDA (usadas no saida.js)
        // ==========================================================
        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            // base
            saidaIndex: @json(route('estoque.saida.index')),
            saidaCreate: @json(route('estoque.saida.create')),
            saidaStore: @json(route('estoque.saida.store')),
            saidaList: @json(route('estoque.saida.list')),
            saidaDetalhesTpl: @json(route('estoque.saida.detalhes_pedidosaida')),

            // estoque/componentes
            saidaVerificarEstoqueTpl: @json(route('estoque.saida.verificar_estoque_pedido', ['pedidoId' => '__ID__'])),

            // aprovar componentes
            saidaAprovarTpl: @json(route('estoque.saida.aprovar_pedido', ['pedidoId' => '__ID__'])),
            saidaAprovarDecisaoTpl: @json(route('estoque.saida.aprovar_decisao', ['pedidoId' => '__ID__'])),

            // checklist produção
            saidaChecklistTpl: @json(route('estoque.saida.checklist_producao', ['pedidoId' => '__ID__'])),
            saidaSalvarChecklist: @json(route('estoque.saida.salvar_checklist')),

            // produto info (create)
            saidaProdutoInfoTpl: @json(route('estoque.saida.detalhes_produtos')),

            // ==========================================================
            // ✅ VLT CARRINHO (por jogo)
            // ==========================================================
            saidaVltCarrinhoTpl: @json(route('estoque.saida.vlt_carrinho', ['pedidoId' => '__ID__'])),
            saidaVltReservarTpl: @json(route('estoque.saida.vlt_reservar', ['pedidoId' => '__ID__'])),
            saidaVltRemoverTpl: @json(route('estoque.saida.vlt_remover', ['pedidoId' => '__ID__'])),
            saidaVltResumoTpl: @json(route('estoque.saida.vlt_resumo', ['pedidoId' => '__ID__'])),

            // ==========================================================
            // ✅ VLT PRONTO (por terminal / SKU)
            // ==========================================================
            saidaVltProntoCheckTpl: @json(route('estoque.saida.vlt_pronto_check', ['pedidoId' => '__ID__'])),
            saidaVltProntoReservarTpl: @json(route('estoque.saida.vlt_pronto_reservar', ['pedidoId' => '__ID__'])),

            // PDV JSON
            saidaPdvsJson: @json(route('estoque.saida.pdvsJson')),
        });

        window.SC_DATA = Object.assign({}, window.SC_DATA || {}, {
            userName: @json(auth()->user()->name ?? ''),
        });
    </script>

    <script src="{{ asset('assets/js/saida.js') }}"></script>
@endsection
