@extends('layouts.master')
@section('title', 'Knowledgebase')

@section('css')
@endsection

@section('style')
@endsection

@section('breadcrumb-title')
<h3>Knowledgebase</h3>
@endsection

@section('breadcrumb-items')
<li class="breadcrumb-item">Estoque</li>
<li class="breadcrumb-item active">Relatórios</li>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-sm-12">
            <div class="header-faq">
                <h5 class="mb-0">Relatorios</h5>
            </div>
            <div class="row">
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5></h5>
                        </div>
                        <div class="card-body">
                            <div class="row browse g-sm-4 g-3">
                                <div class="col-xl-4 xl-50 col-md-6">
                                    <div class="browse-articles">
                                        <h6><span><i data-feather="archive"></i></span>Cadastros</h6>
                                        <ul>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatório de Produtos</span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatório de Fornecedores </span><span
                                                        class="badge badge-primary pull-right"></span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatório de Transpostadoras </span></a></li>
                                            
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-xl-4 xl-50 col-md-6">
                                    <div class="browse-articles">
                                        <h6><span><i data-feather="archive"></i></span>Vendas</h6>
                                        <ul>
                                            <li><a href="#"><span><i data-feather="file-text"></i></span><span>Relatório de vendas</span><span
                                                        class="badge badge-primary pull-right"></span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Notas Fiscais por produto</span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Notas Fiscais por pedido </span><span
                                                        class="badge badge-primary pull-right"></span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Notas Fiscais por cliente </span></a></li>
                                            
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-xl-4 xl-50 col-md-6">
                                    <div class="browse-articles">
                                        <h6><span><i data-feather="archive"></i></span>Controle de Estoque</h6>
                                        <ul>
                                            <li><a href="#"><span><i data-feather="file-text"></i></span><span>Entradas e Saídas de Estoque
                                                    </span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatórios Saldos em Estoque </span><span
                                                        class="badge badge-primary pull-right"></span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatórios de Produtos de Maior Circulacao </span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatórios de Produtos Abaixo do Estoque Minimo</span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="file-text"></i></span><span>Relatórios de Visão Financeira do Estoque</span></a></li>
                                            <li><a href="#"><span><i
                                                            data-feather="arrow-right"></i></span><span>See More
                                                        (50)</span></a></li>
                                        </ul>
                                    </div>
                                </div>
                            
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
       
      
    </div>
</div>
@endsection

@section('script')
@endsection