@extends('layouts.simple.master')

@section('title', 'Lançamento ID Único')

@section('css')
    @include('estoque.partials.styles')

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
                <div id="retorno_id_unico">
                    @include('supplyChain.movimentacao.entrada_mercadoria.id_unico.partials.form')
                </div>
            </div>

        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

    <script>
        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            uniqueIndex: @json(route('estoque.id_unico.index')),
            uniqueStore: @json(route('estoque.id_unico.store')),

            uniqueGalpoes: @json(route('estoque.id_unico.galpoes', ['id' => '__ID__'])),
            uniqueLocais:  @json(route('estoque.id_unico.locais',  ['id' => '__ID__'])),
        });
    </script>

    {{-- ✅ mantenha o seu JS atual (o mesmo que já gera noteiros e carrega combos) --}}
    <script src="{{ asset('assets/js/estoqueUnique.js') }}"></script>
@endsection
