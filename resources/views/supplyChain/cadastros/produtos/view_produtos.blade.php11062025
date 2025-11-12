<div class="container-fluid">
    <div class="page-title" style=" margin: 0 -12px 28px !important; background-color: transparent !important;">
        <div class="row">
            <div class="col-sm-6">
                <h3>Produtos Detalhes</h3>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href=""> <svg class="stroke-icon">
                                <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                            </svg></a></li>
                    <li class="breadcrumb-item">Materiais e Produtos</li>
                    <li class="breadcrumb-item active">Produtos Detalhes</li>
                </ol>
            </div>
        </div>
    </div>
</div>
<div class="col-sm-12">
    <div class="row product-page-main p-0">
        <div class="col-xxl-4 col-md-6 box-col-6">
            <div class="card">
                <div class="card-body">
                    <div class="blog-single">
                        <div class="blog-box blog-details"><img class="img-fluid w-100" src="{{ asset('storage/produtos/' . $produto->anexo) }}" alt="img" style="width: 86% !important;"> </div>

                    </div>

                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-md-6 box-col-6">
            <div class="card">
                <div class="card-body">
                    <div class="collection-filter-block">
                        <ul class="pro-services">
                            <li>
                                <div class="d-flex"><i class="far fa-check-square" style="font-size: 25px; margin: 14px;color: #22d922;"></i>
                                    <div class="flex-grow-1">
                                        <h6>Descrição</h6><span>{{$produto->nome_descricao}}</span>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="d-flex"><i class="far fa-check-square" style="font-size: 25px; margin: 14px;color: #22d922;"></i>
                                    <div class="flex-grow-1">
                                        <h6>SKU</h6><span>{{$produto->sku}}</span>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div class="d-flex"><i class="far fa-check-square" style="font-size: 25px; margin: 14px;color: #22d922;"></i>
                                    <div class="flex-grow-1">
                                        <h6>Apelido</h6><span>{{$produto->apelido}}</span>
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div><!-- side-bar block end-->
            </div>
        </div>
    </div>
    <div class="card">
        <div class="row product-page-main">
            <div class="col-sm-12">
                <ul class="nav nav-tabs border-tab nav-primary mb-0" id="top-tab" role="tablist">
                    <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-bs-toggle="tab"
                            href="#top-home" role="tab" aria-controls="top-home"
                            aria-selected="false">Dados Cadastrais</a>
                        <div class="material-border"></div>
                    </li>
                    <li class="nav-item"><a class="nav-link" id="contact-top-tab" data-bs-toggle="tab"
                            href="#top-contact" role="tab" aria-controls="top-contact"
                            aria-selected="true">Dados Fiscais</a>
                        <div class="material-border"></div>
                    </li>
                    <li class="nav-item"><a class="nav-link" id="brand-top-tab" data-bs-toggle="tab"
                            href="#top-brand" role="tab" aria-controls="top-brand" aria-selected="true">Dados Fornecedor</a>
                        <div class="material-border"></div>
                    </li>
                    <li class="nav-item"><a class="nav-link" id="operacionais-top-tab" data-bs-toggle="tab"
                            href="#top-operacionais" role="tab" aria-controls="top-operacionais" aria-selected="true">Dados Operacionais</a>
                        <div class="material-border"></div>
                    </li>
                </ul>
                <div class="tab-content" id="top-tabContent">
                    <div class="tab-pane fade active show" id="top-home" role="tabpanel" aria-labelledby="top-home-tab">
                        <div class="info-part">
                            <p class="c-o-light"></p>
                        </div>
                        <div class="product-info-table table-responsive custom-scrollbar">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Descrição</th>
                                        <th>SKU</th>
                                        <th>Apelido</th>
                                        <th>Cód Fornecedor(Nota)</th>
                                        <th>Categoria</th>
                                        <th>Observação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->nome_descricao}}</th>
                                        <td>{{$produto->sku}}</td>
                                        <td>{{$produto->apelido}}</td>
                                        <td>{{$produto->cod_forn_nota}}</td>
                                        <td>{{$produto->tipo_item_descricao}}</td>
                                        <td>{{$produto->obs}}</td>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="top-contact" role="tabpanel" aria-labelledby="contact-top-tab">
                        <div class="product-info-table table-responsive custom-scrollbar">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>NCM</th>
                                        <th>Cest</th>
                                        <th>Valor</th>
                                        <th>%ICMS</th>
                                        <th colspan="2">%IPI</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->ncm}}</th>
                                        <td>{{$produto->cest}}</td>
                                        <td>{{$produto->valor_ad}}</td>
                                        <td>{{$produto->icms}}</td>
                                        <td colspan="2">{{$produto->ipi}}</td>
                                </tbody>
                                <thead>
                                    <tr>
                                        <th>%PIS</th>
                                        <th>%COFINS</th>
                                        <th>%ICMS ST</th>
                                        <th>PISCO MONOFÁSICO</th>
                                        <th>Origem</th>
                                        <th>Distrito</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->pis}}</th>
                                        <td>{{$produto->cofins}}</td>
                                        <td>{{$produto->icms_st}}</td>
                                        <td>{{$produto->pisco_monofasico}}</td>
                                        <td>{{$produto->origem}}</td>
                                        <td>{{$produto->distrito}}</td>
                                </tbody>
                            </table>
                        </div>

                    </div>
                    <div class="tab-pane fade" id="top-brand" role="tabpanel" aria-labelledby="brand-top-tab">
                        <div class="product-info-table table-responsive custom-scrollbar">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Id Fornecedor</th>
                                        <th>Fornecedor</th>
                                        <th>Cnpj</th>
                                        <th colspan="2">Inscrição Estadual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->id_fornecedor}}</th>
                                        <td>{{$produto->nome}}</td>
                                        <td>{{$produto->cnpj}}</td>
                                        <td colspan="2">{{$produto->inscricao_estadual}}</td>
                                </tbody>
                                <thead>
                                    <tr>
                                        <th>Endereço</th>
                                        <th>Cep</th>
                                        <th>Bairro</th>
                                        <th>Telefone</th>
                                        <th>Vendedor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->endereco}} - {{$produto->numero}}</th>
                                        <td>{{$produto->cep}}</td>
                                        <td>{{$produto->bairro}}</td>
                                        <td>{{$produto->telefone}}</td>
                                        <td>{{$produto->vendedor}}</td>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="top-operacionais" role="tabpanel" aria-labelledby="operacionais-top-tab">
                        <div class="product-info-table table-responsive custom-scrollbar">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Unidade Med</th>
                                        <th>Estoque Mínimo</th>
                                        <th>Estoque Máximo</th>
                                        <th>Prazo de Reposição</th>
                                        <th>Status do Produto</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th>{{$produto->unidade_descricao}}</th>
                                        <td>{{$produto->estoque_minimo}}</td>
                                        <td>{{$produto->estoque_maximo}}</td>
                                        <td>{{$produto->prazo_reposicao}}</td>
                                        <td>{{$produto->distrito}}</td>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer text-end">
                        <a onclick="VoltarProd();" class="btn button-light-primary">Voltar</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>

</script>
@endsection