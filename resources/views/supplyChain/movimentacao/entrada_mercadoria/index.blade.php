@extends('layouts.simple.master')

@section('title', 'Entrada de Mercadorias')

@section('css')
  @include('estoque.partials.styles')

  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
   <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">

  {{-- Select2 precisa estar no INDEX também, pois o CREATE entra via AJAX aqui --}}
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">

  <style>
    #index_entradaMerc thead th,
    #index_entradaMerc tbody td {
      text-align: left !important;
      white-space: nowrap;
      vertical-align: middle;
    }
    #index_entradaMerc thead th {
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
      <div id="retorno_entrada_mercadorias">
        @include('supplyChain.movimentacao.entrada_mercadoria.partials.index')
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

  {{-- Select2 JS (porque o CREATE entra via AJAX dentro do INDEX) --}}
  <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

  <script>
    window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
      entradaIndex:  @json(route('estoque.entrada.index')),
      entradaCreate: @json(route('estoque.entrada.create')),
      entradaStore:  @json(route('estoque.entrada.store')),

      entradaAprovar:     @json(route('estoque.entrada.aprovar', ['id' => '__ID__'])),
      entradaPedidoItens: @json(route('estoque.entrada.pedido.itens', ['id' => '__ID__'])),
      itensEntrada:       @json(route('estoque.entrada.itensEntrada', ['id' => '__ID__'])),

      galpoesPorDepositoEntrada: @json(route('estoque.entrada.galpoesPorDeposito', ['deposito' => '__ID__'])),
      locaisPorGalpaoEntrada:    @json(route('estoque.entrada.locaisPorGalpao', ['galpao' => '__ID__'])),

      localQuickStore: @json(route('estoque.entrada.locais.quickStore')),

      fornecedoresSelect2: @json(route('fornecedores.select2')),
      produtosSelect2:     @json(route('produtos.select2.semNoteiro')),
      produtosSaldo:       @json(route('produtos.saldo')),
    });

    window.SC_DATA = Object.assign({}, window.SC_DATA || {}, {
      userName:  @json(auth()->user()->name ?? ''),
      depositos: @json($depositos ?? []),
    });
  </script>

  <script src="{{ asset('assets/js/entrada_mercadoria.js') }}"></script>
@endsection
