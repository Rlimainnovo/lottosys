<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header card-no-border">
                        <div class="card-header-right-icon">
                            <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadProdutos();">Incluir Produtos</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="top-body">
                            <div class="row common-f-start g-sm-3 g-2">

                            </div>
                        </div>
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">
                                <table class="table" id="produtos">
                                    <thead>
                                        <tr>
                                            <th><span class="c-o-light f-w-600">ID</span></th>
                                            <th><span class="c-o-light f-w-600">Nome</span></th>
                                            <th><span class="c-o-light f-w-600">Código (SKU)</span></th>
                                            <th><span class="c-o-light f-w-600">Unidade</span></th>
                                            <th><span class="c-o-light f-w-600">Status</span></th>
                                            <th><span class="c-o-light f-w-600">Ações</span></th>
                                        </tr>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($produtos as $prod )
                                        <tr>
                                            <td>{{ $prod->id }}</td>
                                            <td>{{ $prod->nome_descricao }}</td>
                                            <td>{{ $prod->sku }}</td>
                                            <td>{{ $prod->unidade_descricao }}</td>
                                            @if($prod->id_status == '1')
                                            <td>Ativo</td>
                                            @else
                                            <td>Inativo</td>
                                            @endif
                                            <td>
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-prod" data-id="{{$prod->id}}"><i class="icon-pencil-alt" style="font-size:20px;"></i></a>
                                                    @if($prod->id_status == '1')
                                                    <a href="javascript:void(0)" class="link-excluir-prod" data-id="{{$prod->id}}" data-status="2">
                                                        <div class="approval-box">
                                                            <i class="fa-solid fa-ban txt-danger" style="font-size:20px;"></i>
                                                        </div>
                                                    </a>
                                                    <a href="javascript:void(0)" class="link-view-prod" data-id="{{$prod->id}}"><i class="fa-solid fa-eye" style="font-size:20px;"></i> </a>
                                                    @else
                                                    <a href="javascript:void(0)" class="link-excluir-prod" data-id="{{$prod->id}}" data-status="1">
                                                        <div><i class="fa-solid fa-check" style="font-size:20px; font-size:20px; color: green;"></i></div>
                                                    </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>