@extends('layouts.simple.master')

@section('title', 'Entrada de Mercadorias — Incluir')

@section('css')
  @include('estoque.partials.styles')
  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
@endsection

@section('main_content')
<div class="container-fluid mt-3">
  <div class="row">
    <div class="col-lg-3 col-xl-2">
      @include('estoque.partials.sidebar')
    </div>

    <div class="col-lg-9 col-xl-10">
      <div id="retorno_entrada_mercadorias">
        @include('supplyChain.movimentacao.entrada_mercadoria.partials.create')
      </div>
    </div>
  </div>
</div>
@endsection