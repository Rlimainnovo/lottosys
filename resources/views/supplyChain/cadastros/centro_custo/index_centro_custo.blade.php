<div class="col-12">
    <div class="card">
    <div class="card-body">
            <form class="theme-form needs-validation" novalidate="" id="filtrocc" name="filtrocc" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Cluster</label>
                        <select class="form-select" id="filtro_tipo" name="filtro_tipo">
                            <option value=""></option>
                            @foreach($tipo as $tp)
                            <option value="{{$tp->tipo}}">{{$tp->tipo}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label">C.C. Agrupado</label>
                        <select class="form-select" id="filtro_cc_cc" name="filtro_cc_cc">
                            <option value=""></option>
                            @foreach($ccusto as $cc)
                            <option value="{{$cc->nome_centro_custo}}">{{$cc->codigo}} - {{$cc->nome_centro_custo}}</option>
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
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Código</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Cluster</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Nome Centro de Custo</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Business</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">C.C. Agrupado</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Responsável</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Status</span></th>
                                            <th style="text-align: left;"> <span class="c-o-light f-w-600">Ações</span></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($centro_custo as $cc )
                                        <tr>
                                            <td>{{ $cc->codigo }}</td>
                                            <td>{{ $cc->tipo }}</td>
                                            <td style="text-align: left;">{{ $cc->nome_centro_custo }}</td>
                                            <td style="text-align: left;">{{ $cc->business }}</td>
                                            <td style="text-align: left;">{{ $cc->codigo }} - {{ $cc->nome_centro_custo }}</td>
                                            <td style="text-align: left;">{{ $cc->responsavel }}</td>
                                            @if($cc->status == '1')
                                            <td style="text-align: left;">Ativo</td>
                                            @else
                                            <td style="text-align: left;">Inativo</td>
                                            @endif
                                            <td style="text-align: left;">
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-custo" data-id="{{$cc->id}}"><i data-bs-toggle="tooltip" data-bs-placement="top" title="Editar" class="icon-pencil-alt" style="font-size:20px;"></i></a>
                                                    @if($cc->status == '1')
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state">
                                                            <label class="switch mb-0">
                                                                <input id="omycheckbox" type="checkbox"  data-teste="{{$cc->id}}" onclick="getValue(this)" checked>
                                                                <span class="switch-state bg-primary"></span>
                                                            </label>
                                                        </div>
                                                    </div>                                                    
                                                    @else
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state"><label class="switch mb-0"><input id="omycheckbox" type="checkbox"  data-teste="{{$cc->id}}" onclick="getValue(this)"><span class="switch-state bg-primary"></span></label>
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