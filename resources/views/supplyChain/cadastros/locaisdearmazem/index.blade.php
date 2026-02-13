@extends('layouts.simple.master')

@section('title', 'Locais de Armazenamento')

@section('css')
  @include('estoque.partials.styles')

  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">

  <style>
    #deposito-report-table thead th, #deposito-report-table tbody td {
      text-align: left !important;
      white-space: nowrap;
      vertical-align: middle;
    }
    #deposito-report-table thead th {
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
      <div id="retorno_deposito">
        {{-- Conteúdo principal --}}
        @include('supplyChain.cadastros.locaisdearmazem.partials.index')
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

  <script>
    window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
      locais: {
        // Página principal (GET /estoque/locais-armazenamento)
        index:                 @json(route('estoque.armazenamento.index')),

        // Listagens (GET)
        galpoesPorDepositoTpl: @json(route('estoque.armazenamento.galpoes.por_deposito', ['deposito' => '__ID__'])),
        locaisPorGalpaoTpl:    @json(route('estoque.armazenamento.locais.por_galpao',   ['galpao'   => '__ID__'])),

        // Criações (POST)
        storeDeposito:         @json(route('estoque.armazenamento.depositos.store')),
        storeGalpaoTpl:        @json(route('estoque.armazenamento.galpoes.store',        ['deposito' => '__ID__'])),
        storeLocalTpl:         @json(route('estoque.armazenamento.locais.store_vinculado',['galpao'   => '__ID__'])),

        // JSON (GET)
        depositoJsonTpl:       @json(route('estoque.armazenamento.depositos.json', ['id' => '__ID__'])),
        galpaoJsonTpl:         @json(route('estoque.armazenamento.galpoes.json',   ['id' => '__ID__'])),
        localJsonTpl:          @json(route('estoque.armazenamento.locais.json',    ['id' => '__ID__'])),

        // Updates (PUT/PATCH)
        depositoUpdateTpl:     @json(route('estoque.armazenamento.depositos.update', ['id' => '__ID__'])),
        galpaoUpdateTpl:       @json(route('estoque.armazenamento.galpoes.update',   ['id' => '__ID__'])),
        localUpdateTpl:        @json(route('estoque.armazenamento.locais.update',    ['id' => '__ID__'])),

        // Toggle status (PATCH) — se seu JS usar
        localToggleStatusTpl:  @json(route('estoque.armazenamento.locais.toggle_status', ['id' => '__ID__'])),
      }
    });
  </script>

  {{-- seu novo JS --}}
  <script src="{{ asset('assets/js/locaisarmazenamento.js') }}"></script>
@endsection
