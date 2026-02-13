{{-- resources/views/supplyChain/movimentacao/pedido_saida/create.blade.php --}}
@extends('layouts.simple.master')

@section('title', 'Saída — Novo Pedido')

@section('css')
  @include('estoque.partials.styles')

  <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
  <style>
    .card-header h5 { margin: 0; }
    .btn-outline-primary-2x { border-width: 2px; }
  </style>
@endsection

@section('main_content')
<div class="container-fluid mt-3">
  <div class="row">
    <div class="col-lg-3 col-xl-2">
      @include('estoque.partials.sidebar')
    </div>

    <div class="col-lg-9 col-xl-10">
      {{-- Aqui a página completa renderiza a mesma partial --}}
      @include('supplyChain.movimentacao.pedido_saida.partials.create')
    </div>
  </div>
</div>
@endsection

@section('scripts')
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <script>
    window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
      saidaIndex:   @json(route('estoque.saida.index')),
      saidaStore:   @json(route('estoque.saida.store')),
      detalhesProdutos: @json(route('estoque.saida.detalhes_produtos')),
      // se você usa outra rota para detalhesProdutos, troque aqui
    });

    window.SC_DATA = Object.assign({}, window.SC_DATA || {}, {
      userName: @json(auth()->user()->name ?? ''),
    });
  </script>

 
@endsection
