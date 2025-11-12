@extends('layouts.master')

@section('title', 'Pedidos')

@section('css')
@endsection

@section('content')
<div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-sm-6">
                    <h3> Pedidos List</h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href=""> <svg class="stroke-icon">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                                </svg></a></li>
                        <li class="breadcrumb-item">Pedidos</li>
                        <li class="breadcrumb-item active">Pedidos List</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid">
        <div class="row project-cards">
            <div class="col-md-12 project-list">
                <div class="card">
                    <div class="card-header">
                        <div class="header-top">
                            <h5 class="m-0">Pedidos Overview</h5>
                        </div>
                    </div>
                    <div class="card-body">
                   
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card p-3">
                    <div class="common-space project-tabs">
                        <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-bs-toggle="tab"
                                    href="#top-home" role="tab" aria-controls="top-home" aria-selected="true"><i
                                        class="fa-solid fa-bullseye"></i>Todos</a></li>
                            <li class="nav-item"><a class="nav-link" id="progress-top-tab" data-bs-toggle="tab"
                                    href="#top-progress" role="tab" aria-controls="top-progress"
                                    aria-selected="false"><i class="fa-solid fa-bars-progress"></i>Pendentes Aprovação</a></li>
                            <li class="nav-item"><a class="nav-link" id="pending-top-tab" data-bs-toggle="tab"
                                    href="#top-pending" role="tab" aria-controls="top-pending"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Aprovados</a></li>
                            <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                                    href="#top-completed" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Separar Estoque</a></li>
                                    <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                                    href="#top-completed" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Faturar</a></li>
                                    <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                                    href="#top-completed" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Faturado</a></li>
                                    <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                                    href="#top-completed" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Entrega</a></li>
                                    <a class="btn btn-primary" href="{{ route('pedidos.new-pedidos') }}" target="_blank"><i
                                class="fa-solid fa-plus"></i> Add Pedidos </a>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-sm-12">
                <div class="card">
                  
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="{{ asset('assets/js/chart/apex-chart/apex-chart.js') }}"></script>
    <script src="{{ asset('assets/js/chart/apex-chart/stock-prices.js') }}"></script>
    <script src="{{ asset('assets/js/chart/apex-chart/moment.min.js') }}"></script>
    <script src="{{ asset('assets/js/projects/common-project-stat.js') }}"></script>
    <script src="{{ asset('assets/js/typeahead/handlebars.js') }}"></script>
    <script src="{{ asset('assets/js/typeahead/typeahead.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/typeahead/typeahead.custom.js') }}"></script>
    <script src="{{ asset('assets/js/typeahead-search/handlebars.js') }}"></script>
    <script src="{{ asset('assets/js/typeahead-search/typeahead-custom.js') }}"></script>
    <script src="{{ asset('assets/js/tooltip-init.js') }}"></script>
@endsection