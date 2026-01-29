<div class="mail-body-wrapper" id="cad_gbens">
    <div class="card-header">
        <h5>Cadastro - Grupo de Bens</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formgrupobens" name="formgrupobens" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="grupo">Grupo</label>
                        <input class="form-control" id="grupo" name="grupo" type="text" required="">
                    </div>
                    <div class="col-md-4  mb-4">
                        <label class="form-label" for="ccagrupado">C.C.Agrupado</label>
                        <select class="form-select" id="ccagrupado" name="ccagrupado" required="">
                            <option value=""></option>
                            @foreach($ccagrupado as $agr)
                            <option value="{{ $agr->codigo }}">{{ $agr->codigo }} - {{ $agr->nome_centro_custo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="tipo_bens">Tipo</label>
                        <input class="form-control" id="tipo_bens" name="tipo_bens" type="text" required="">
                    </div>
                    <!--<div class="col-md-4 mb-3">
                        <label class="col-form-label pt-0" for="cod_ccusto">Cod Centro de Custo</label>
                        <input class="form-control" id="cod_ccusto" name="cod_ccusto" type="text" required="">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="n_ccusto">Nome Centro de Custo</label>
                        <input class="form-control" id="n_ccusto" name="n_ccusto" type="text" required="">
                    </div>-->
                </div>
                <div class="row g-3">
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="business_bens">Business</label>
                        <input class="form-control" id="business_bens" name="business_bens" type="text" required="">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="vida_util">Vida Útil</label>
                        <input class="form-control" id="vida_util" name="vida_util" type="text" required="">
                    </div>  
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="tx_anual">TX Depreciação Anual</label>
                        <input class="form-control" id="tx_anual" name="tx_anual" type="text" required="">
                    </div>   
                </div>             
            </form>
            <div class="card-footer text-end">
                <button id="btn_cadastrar_grupo_bens" onclick="cad_grupobens(this);" class="btn btn-primary" type="submit">Salvar</button>
                <a onclick="VoltarGbens();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>