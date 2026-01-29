<div class="col-12">
    <div class="card">
        <div class="card-body">
            <form class="theme-form needs-validation" novalidate="" id="filtrogrupobens" name="filtrogrupobens" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Pesquisa Grupo de Bens</label>
                        <select class="form-select" id="filtro_grupo" name="filtro_grupo">
                            <option value=""></option>
                            @foreach($grupo as $gp)
                            <option value="{{$gp->grupo}}">{{$gp->grupo}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">C.C. Agrupado</label>
                        <select class="form-select" id="filtro_cc" name="filtro_cc">
                            <option value=""></option>
                            @foreach($ccusto as $cc)
                            <option value="{{$cc->nome_centro_custo}}">{{$cc->codigo_centro_custo}} - {{$cc->nome_centro_custo}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">Business</label>
                        <select class="form-select" id="filtro_business" name="filtro_business">
                            <option value=""></option>
                            @foreach($business as $b)
                            <option value="{{$b->business}}">{{$b->business}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col d-flex justify-content-start align-items-center m-t-40">
                        <button id="btn_filtrar_grupo_bens" class="btn btn-primary" type="button">Pesquisar</button>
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
                            <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadGbens();">Incluir Grupo Bens</a>
                        </div>
                    </div>
                    <div class="card-body">                        
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">
                                <table class="table" id="grupo-bens-report-table">
                                    <thead>
                                        <tr>
                                            <th> <span class="c-o-light f-w-600">Grupo de Bens</span></th>
                                            <th> <span class="c-o-light f-w-600">Código Centro Custo</span></th>
                                            <th> <span class="c-o-light f-w-600">Descrição Centro Custo</span></th>
                                            <th> <span class="c-o-light f-w-600">Tipo</span></th>
                                            <th> <span class="c-o-light f-w-600">Business</span></th>
                                            <th> <span class="c-o-light f-w-600">Vida Útil</span></th>
                                            <th> <span class="c-o-light f-w-600">TX Deprec.</span></th>
                                            <th> <span class="c-o-light f-w-600">Status</span></th>
                                            <th> <span class="c-o-light f-w-600">Ações</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($grupo_bens as $gb )
                                        <tr>
                                            <td>{{ $gb->grupo }}</td>
                                            <td>{{ $gb->codigo_centro_custo }}</td>
                                            <td>{{ $gb->nome_centro_custo }}</td>
                                            <td>{{ $gb->tipo }}</td>
                                            <td>{{ $gb->business }}</td>
                                            <td>{{ $gb->vida_util }}</td>
                                            <td>{{ $gb->T_depr_Anual }}</td>
                                            @if($gb->status == '1')
                                            <td>Ativo</td>
                                            @else
                                            <td>Inativo</td>
                                            @endif
                                            <td style="text-align: left;">
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-gbens" data-id="{{$gb->id}}"><i data-bs-toggle="tooltip" data-bs-placement="top" title="Editar" class="icon-pencil-alt" style="font-size:20px;"></i></a>
                                                    @if($gb->status == '1')
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state">
                                                            <label class="switch mb-0">
                                                                <input id="grupocheckbox" type="checkbox"  data-id="{{$gb->id}}" onclick="getValueGrupo(this)" checked>
                                                                <span class="switch-state bg-primary"></span>
                                                            </label>
                                                        </div>
                                                    </div>                                                    
                                                    @else
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state"><label class="switch mb-0"><input id="grupocheckbox" type="checkbox"  data-id="{{$gb->id}}" onclick="getValueGrupo(this)"><span class="switch-state bg-primary"></span></label>
                                                        </div>
                                                    </div>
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