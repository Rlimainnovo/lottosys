<div class="mail-body-wrapper" id="edit_ccusto">
    <div class="card-header">
        <h5>Editar - Centro de Custo</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formeditcentrocusto" name="formeditcentrocusto" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" id="id" value="{{$centroCustoEdit->id}}">
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="codigo">Código</label>
                        <input class="form-control" id="codigo" name="codigo" type="text" required="" value="{{ $centroCustoEdit->codigo }}">
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="col-form-label pt-0" for="nome">Nome</label>
                        <input class="form-control" id="nome" name="nome" type="text" required="" value="{{ $centroCustoEdit->nome_centro_custo }}">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="tipo">Tipo</label>
                        <input class="form-control" id="tipo" name="tipo" type="text" required="" value="{{ $centroCustoEdit->tipo }}">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="business">Business</label>
                        <input class="form-control" id="business" name="business" type="text" required="" value="{{ $centroCustoEdit->business }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="responsavel">Responsável</label>
                        <input class="form-control" id="responsavel" name="responsavel" type="text" value="{{ $centroCustoEdit->responsavel }}">
                    </div>   
                </div>             
            </form>
            <div class="card-footer text-end">
                <button id="btn_c_custo" onclick="editCentroCusto(this);" class="btn btn-primary" type="submit">Salvar</button>
                <a onclick="VoltarCentro();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>