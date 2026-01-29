<div class="mail-body-wrapper" id="edit_gbens">
    <div class="card-header">
        <h5>Editar - Grupo de Bens</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formeditgrupobens" name="formeditgrupobens" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" id="id" value="{{$grupobens->id}}">
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="grupo">Grupo</label>
                        <input class="form-control" id="grupo" name="grupo" type="text" required="" value="{{ $grupobens->grupo }}">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="ccagrupado">C.C.Agrupado</label>
                        <select class="form-select" id="ccagrupado" name="ccagrupado" required="">
                            <option value=""></option>
                            <option value="{{ $grupobens->codigo_centro_custo}}" selected>{{$grupobens->codigo_centro_custo}} - {{$grupobens->nome_centro_custo}}</option>
                            @foreach($ccagrupado as $agr)
                            <option value="{{ $agr->codigo }}">{{ $agr->codigo }} - {{ $agr->nome_centro_custo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="tipo_bens">Tipo</label>
                        <input class="form-control" id="tipo_bens" name="tipo_bens" type="text" required="" value="{{ $grupobens->tipo }}">
                    </div>                    
                </div>
                <div class="row g-3">
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="business_bens">Business</label>
                        <input class="form-control" id="business_bens" name="business_bens" type="text" required="" value="{{ $grupobens->business }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="vida_util">Vida Útil</label>
                        <input class="form-control" id="vida_util" name="vida_util" type="text" required="" value="{{ $grupobens->vida_util }}">
                    </div>  
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="tx_anual">TX Depreciação Anual</label>
                        <input class="form-control" id="tx_anual" name="tx_anual" type="text" required="" value="{{ $grupobens->T_depr_Anual }}">
                    </div>   
                </div>             
            </form>
            <div class="card-footer text-end">
                <button id="btn_bens" onclick="editGrupobens(this);" class="btn btn-primary" type="submit">Salvar</button>
                <a onclick="VoltarGbens();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>