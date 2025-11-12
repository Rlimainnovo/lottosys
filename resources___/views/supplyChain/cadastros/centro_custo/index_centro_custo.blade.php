<div class="col-12">
    <div class="card">
    <div class="card-body">
            <form class="theme-form needs-validation" novalidate="" id="filtrocc" name="filtrocc" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Tipo</label>
                        <select class="form-select" id="filtro_tipo" name="filtro_tipo">
                            <option value=""></option>
                            @foreach($tipo as $tp)
                            <option value="{{$tp->tipo}}">{{$tp->tipo}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Centro de Custo</label>
                        <select class="form-select" id="filtro_cc_cc" name="filtro_cc_cc">
                            <option value=""></option>
                            @foreach($ccusto as $cc)
                            <option value="{{$cc->nome_centro_custo}}">{{$cc->nome_centro_custo}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Business</label>
                        <select class="form-select" id="filtro_business_cc" name="filtro_business_cc">
                            <option value=""></option>
                            @foreach($business as $b)
                            <option value="{{$b->business}}">{{$b->business}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col d-flex justify-content-start align-items-center m-t-40">
                        <button id="btn_filtrar_cc" class="btn btn-primary" type="button">Pesquisar</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">

                    <div class="card-header card-no-border">
                        <div class="card-header-right-icon">
                            <a class="btn btn-primary f-w-500" id="btn_c_custo" onclick="CadCentroCusto();">Incluir Centro de Custo</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="top-body">
                            <div class="row common-f-start g-sm-3 g-2">

                            </div>
                        </div>
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">
                                <table class="table" id="centro-custo-report-table">
                                    <thead>
                                        <tr>
                                            <th> <span class="c-o-light f-w-600">Código</span></th>
                                            <th> <span class="c-o-light f-w-600">Nome</span></th>
                                            <th> <span class="c-o-light f-w-600">Tipo</span></th>
                                            <th> <span class="c-o-light f-w-600">Business</span></th>
                                            <th> <span class="c-o-light f-w-600">Responsável</span></th>
                                            <th> <span class="c-o-light f-w-600">Status</span></th>
                                            <th> <span class="c-o-light f-w-600">Ações</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($centro_custo as $cc )
                                        <tr>
                                            <td>{{ $cc->codigo }}</td>
                                            <td>{{ $cc->nome_centro_custo }}</td>
                                            <td>{{ $cc->tipo }}</td>
                                            <td>{{ $cc->business }}</td>
                                            <td>{{ $cc->responsavel }}</td>
                                            @if($cc->status == '1')
                                            <td>Ativo</td>
                                            @else
                                            <td>Inativo</td>
                                            @endif
                                            <td>
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-custo" data-id="{{$cc->id}}"><i class="icon-pencil-alt" style="font-size:20px;"></i></a>
                                                    @if($cc->status == '1')
                                                    <a href="javascript:void(0)" class="link-excluir-custo" data-id="{{$cc->id}}" data-status="2">
                                                        <div class="approval-box">
                                                            <i class="fa-solid fa-ban txt-danger" style="font-size:20px;"></i>
                                                        </div>
                                                    </a>
                                                    @else
                                                    <a href="javascript:void(0)" class="link-excluir-custo" data-id="{{$cc->id}}" data-status="1">
                                                        <div><i class="fa-solid fa-check" style="font-size:20px; font-size:20px; color: green;"></i>
                                                        </div>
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