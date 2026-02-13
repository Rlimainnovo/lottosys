@php
    // Se o controller não passar $isAjax, decide aqui pela flag ?partial=1
    $isAjax = $isAjax ?? request()->boolean('partial');
@endphp

@extends('layouts.simple.master')

@section('title', 'Relatório — Estoque por Produto')

@section('css')
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/animate.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select.bootstrap5.css') }}">

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/autoFill.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/keyTable.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/fixedHeader.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/responsive.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/rowReorder.bootstrap5.css') }}">

    <style>
        /* Deixa todas as colunas do relatório alinhadas à esquerda */
        #tb-estoque-prod th,
        #tb-estoque-prod td {
            text-align: left !important;
        }
    </style>
    {{-- Reaproveita o mesmo CSS do menu_estoque (sidebar + cards) --}}
    @include('estoque.partials.styles')
@endsection

@section('main_content')

    @if (!$isAjax)
        {{-- =========================
             MODO COMPLETO (com layout, sidebar, filtros, etc)
           ========================= --}}
        <div class="container-fluid mt-3">
            <div class="row">

                {{-- SIDEBAR ESQUERDA --}}
                <div class="col-lg-3 col-xl-2">
                    @include('estoque.partials.sidebar')
                </div>

                {{-- CONTEÚDO PRINCIPAL --}}
                <div class="col-lg-9 col-xl-10">

                    {{-- Pode usar cm-card + rel-card pra herdar estilos dos dois --}}
                    <div class="cm-card rel-card">

                        <div class="rel-title">Estoque por Produto</div>
                        <div class="rel-sub">
                            Entradas, saídas e saldo disponível consolidado por produto.
                        </div>

                        {{-- FILTROS --}}
                        <form method="GET" action="{{ route('estoque.relatorios.estoque_produto') }}"
                            class="row g-3 mb-3">

                            <div class="col-md-3">
                                <label class="form-label">Data inicial</label>
                                <input type="date" name="inicio" class="form-control" value="{{ $inicio }}">
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-primary w-100" id="btn-sm">
                                    Filtrar
                                </button>
                            </div>

                        </form>

                        {{-- AQUI ENTREGA A TABELA --}}
                        <div id="relatorio-container">
                            @include('supplyChain.relatorios.partials._estoque_produto_tabela', [
                                'rows' => $rows,
                            ])
                            {{-- se preferir continuar usando a pasta antiga:
                                 @include('supplychain.relatorios.partials._estoque_produto_tabela', ['rows' => $rows])
                             --}}
                        </div>

                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- =========================
             MODO PARCIAL (AJAX)
             Só entrega a tabela, para o JS plugar no container
           ========================= --}}
        @include('supplyChain.relatorios.partials._estoque_produto_tabela', [
            'rows' => $rows,
        ])
        {{-- idem observação acima sobre o caminho antigo, se ainda estiver usando supplychain/... --}}
    @endif

@endsection

@section('scripts')
    @if (!$isAjax)
        <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatables/dataTables1.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatables/dataTables.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.autoFill.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/autoFill.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.keyTable.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/keyTable.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.buttons.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.colVis.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.fixedHeader.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/fixedHeader.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/jszip.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/pdfmake.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/vfs_fonts.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.html5.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.print.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.responsive.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/responsive.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.rowReorder.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/rowReorder.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/custom.js') }}"></script>
        {{-- JS dos relatórios de estoque (DataTables, exportar, etc.) --}}
        <script src="{{ asset('assets/js/rel_estoque.js') }}"></script>
    @endif
@endsection
