@extends('layouts.simple.master')

@section('title', 'Menu Estoque')

{{-- IMPORTANTE: se o CSS do sidebar já está no Comercial
    e você quer reutilizar, você pode deixar só um @parent aqui
    ou simplesmente não declarar nada. Se quiser ter certeza,
    pode copiar o mesmo @section('css') do menu_comercial. --}}

@section('css')
    @include('estoque.partials.styles')
@endsection

@section('main_content')
    <div class="container-fluid mt-3">
        <div class="row">

            {{-- SIDEBAR ESQUERDA --}}
            <div class="col-lg-3 col-xl-2">
                @include('estoque.partials.sidebar')
            </div>

            {{-- CONTEÚDO PRINCIPAL --}}
            <div class="col-lg-9 col-xl-10">
                <div class="cm-card">
                    <div class="cm-header-title">Estoque</div>
                    <div class="cm-header-sub">
                        Controle de entradas, saldos, transferências e compras.
                    </div>

                    <div class="row g-3">
                        {{-- Quick cards (igual comercial, mas versão estoque) --}}
                        <div class="col-md-6 col-xl-4">
                            <div class="cm-quick-card d-flex align-items-center gap-3">
                                <div class="cm-quick-icon">
                                    <i class="fa-solid fa-boxes-stacked"></i>
                                </div>
                                <div>
                                    <strong>Estoque atual</strong><br>
                                    <small>Saldos por produto e posição.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-4">
                            <div class="cm-quick-card d-flex align-items-center gap-3">
                                <div class="cm-quick-icon">
                                    <i class="fa-solid fa-arrow-trend-up"></i>
                                </div>
                                <div>
                                    <strong>Entradas</strong><br>
                                    <small>Notas fiscais e recebimento.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-xl-4">
                            <div class="cm-quick-card d-flex align-items-center gap-3">
                                <div class="cm-quick-icon">
                                    <i class="fa-solid fa-right-left"></i>
                                </div>
                                <div>
                                    <strong>Transferências</strong><br>
                                    <small>Movimentação entre depósitos.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
@endsection
