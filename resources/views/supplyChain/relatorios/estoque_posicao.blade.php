@php
    $isAjax = $isAjax ?? request()->boolean('partial');
@endphp

@extends('layouts.simple.master')

@section('title', 'Relatório — Estoque por Posição')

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
        #tb-estoque-pos th,
        #tb-estoque-pos td {
            text-align: left !important;
        }

        #campo-busca-produto-pos {
            position: relative;
        }

        #campo-busca-produto-pos .produto-popup {
            position: absolute;
            z-index: 2500;
            top: 100%;
            left: 0;
            right: 0;
            margin-top: 2px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: .25rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .08);
            max-height: 260px;
            overflow-y: auto;
        }

        #campo-busca-produto-pos .produto-popup button {
            display: block;
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            padding: .35rem .5rem;
            font-size: .82rem;
            color: #212529;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        #campo-busca-produto-pos .produto-popup button:hover {
            background: rgba(0, 148, 181, .06);
        }
    </style>

    @include('estoque.partials.styles')
@endsection

@section('main_content')

    @if (!$isAjax)
        <div class="container-fluid mt-3">
            <div class="row">

                <div class="col-lg-3 col-xl-2">
                    @include('estoque.partials.sidebar')
                </div>

                <div class="col-lg-9 col-xl-10">

                    <div class="cm-card rel-card">

                        <div class="rel-title">Estoque por Posição</div>
                        <div class="rel-sub">
                            Saldo disponível por Depósito, Galpão e Local (exceto dep. 4 e 7 de consumo, mantendo apenas
                            dep. 4 galpão 9).
                        </div>

                        <form method="GET" action="{{ route('estoque.relatorios.estoque_posicao') }}"
                            class="row g-3 mb-3" id="form-filtro-posicao">

                            {{-- Produto com Autocomplete --}}
                            <div class="col-md-4" id="campo-busca-produto-pos">
                                <label class="form-label">Produto (SKU, Nome ou Apelido)</label>
                                <input type="text" id="busca_produto_pos" class="form-control"
                                    placeholder="Digite para pesquisar..." value="{{ $produtoNome ?? '' }}">
                                <input type="hidden" name="produto_id" id="produto_id_pos" value="{{ $produtoId ?? '' }}">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Depósito</label>
                                <select name="deposito_id" id="filtro-deposito" class="form-select">
                                    <option value="">Todos</option>
                                    @isset($depositos)
                                        @foreach ($depositos as $dep)
                                            <option value="{{ $dep->id }}"
                                                {{ (string) $dep->id === (string) ($depositoId ?? '') ? 'selected' : '' }}>
                                                {{ $dep->nome }}
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Galpões</label>
                                <select name="galpoes[]" id="filtro-galpoes" class="form-select" multiple size="1">
                                    @isset($galpoes)
                                        @foreach ($galpoes as $g)
                                            <option value="{{ $g->id }}"
                                                {{ in_array($g->id, $galpoesSelecionados ?? []) ? 'selected' : '' }}>
                                                {{ $g->nome }}
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                                <small class="text-muted">Ctrl+Click para múltiplos</small>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Locais</label>
                                <select name="locais[]" id="filtro-locais" class="form-select" multiple size="1">
                                    @isset($locais)
                                        @foreach ($locais as $l)
                                            <option value="{{ $l->id }}"
                                                {{ in_array($l->id, $locaisSelecionados ?? []) ? 'selected' : '' }}>
                                                @if ($l->rua && $l->local)
                                                    Rua: {{ $l->rua }} / Local: {{ $l->local }}
                                                @elseif($l->rua)
                                                    Rua: {{ $l->rua }}
                                                @else
                                                    Local: {{ $l->local }}
                                                @endif
                                            </option>
                                        @endforeach
                                    @endisset
                                </select>
                                <small class="text-muted">Ctrl+Click para múltiplos</small>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Data Início</label>
                                <input type="date" name="inicio" class="form-control" value="{{ $inicio }}">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Data Fim</label>
                                <input type="date" name="fim" class="form-control" value="{{ $fim ?? '' }}">
                            </div>

                            <div class="col-md-auto d-flex align-items-end">
                                <button type="submit" class="btn btn-primary" id="btn-sm">
                                    <i class="bi bi-search"></i> Filtrar
                                </button>
                            </div>

                            <div class="col-md-auto d-flex align-items-end">
                                <a href="{{ route('estoque.relatorios.estoque_posicao') }}"
                                    class="btn btn-outline-secondary" id="btn-limpar-posicao">
                                    <i class="bi bi-x-circle"></i> Limpar
                                </a>
                            </div>

                        </form>

                        <div id="relatorio-container">
                            @include('supplyChain.relatorios.partials._estoque_posicao_tabela', [
                                'rows' => $rows,
                            ])
                        </div>

                    </div>
                </div>
            </div>
        </div>
    @else
        @include('supplyChain.relatorios.partials._estoque_posicao_tabela', [
            'rows' => $rows,
        ])
    @endif

@endsection

@section('scripts')
    @if (!$isAjax)
        {{-- ✅ CONFIGURA AS ROTAS PARA O JAVASCRIPT --}}
        <script>
            window.SC_ROUTES = window.SC_ROUTES || {};
            window.SC_ROUTES.relEstoque = {
                buscarProdutos: "{{ route('estoque.relatorios.buscar_produtos_rel') }}",
                estoqueProd: "{{ route('estoque.relatorios.estoque_produto') }}",
                estoquePos: "{{ route('estoque.relatorios.estoque_posicao') }}",
                movProd: "{{ route('estoque.relatorios.mov_produto') }}",
                noteiros: "{{ route('estoque.relatorios.noteiros') }}"
            };
        </script>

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

        {{-- JavaScript dos relatórios (já tem o autocomplete) --}}
        <script src="{{ asset('assets/js/rel_estoque.js') }}"></script>
    @endif
@endsection
