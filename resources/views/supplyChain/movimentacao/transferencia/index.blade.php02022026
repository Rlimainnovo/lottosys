@extends('layouts.simple.master')

@section('title', 'Transferência de Produtos')

@section('css')
    @include('estoque.partials.styles')

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@endsection

@section('main_content')
    <div class="container-fluid mt-3">
        <div class="row">

            <div class="col-lg-3 col-xl-2">
                @include('estoque.partials.sidebar')
            </div>

            <div class="col-lg-9 col-xl-10">
                <div id="retorno_transferencias">
                    @include('supplyChain.movimentacao.transferencia.partials.index')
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

    <script>
        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            transfIndex: @json(route('estoque.transferencias.index')),
            transfStore: @json(route('estoque.transferencias.store')),

            transfBuscarProd: @json(route('estoque.transferencias.buscar_produtos')),
            transfResumo: @json(route('estoque.transferencias.resumo_produto')),
            transfDepositos: @json(route('estoque.transferencias.depositos')),

            // ✅ NOMES QUE O JS USA COMO FALLBACK:
            transfEnderecosDep: @json(route('estoque.transferencias.enderecos_por_deposito', ['depositoId' => '__ID__'])),
            transfGalpoesDep: @json(route('estoque.transferencias.galpoes_por_deposito', ['depositoId' => '__ID__'])),
            transfLocaisGalp: @json(route('estoque.transferencias.locais_por_galpao', ['galpaoId' => '__ID__'])),

            transfHistorico: @json(route('estoque.transferencias.historico_produto')),

            transfNoteiros: @json(route('estoque.transferencias.noteiros')),
            transfNoteirosEndereco: @json(route('estoque.transferencias.noteiros_por_endereco')),
        });
    </script>


    {{-- seu JS da transferência (o híbrido que você já tem / ou o antigo) --}}
    <script src="{{ asset('assets/js/transferencia.js') }}"></script>
@endsection
