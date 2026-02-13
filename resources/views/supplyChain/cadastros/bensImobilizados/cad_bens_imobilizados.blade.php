<div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-header">
        <h5>Cadastro de Bens - Ativo Imobilizado</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formbensImobilizados" name="formbensImobilizados" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6  mb-3">
                        <label class="form-label" for="npatrimonio">N° Patrimonio</label>
                        <input class="form-control" id="npatrimonio" name="npatrimonio" type="text" required="">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="col-form-label pt-0" for="imagem">Imagem do Produto</label>
                        <input class="form-control" id="imagem" name="imagem" type="file" accept=".png, .jpg, .jpeg" required="">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-8  mb-3">
                        <label class="form-label" for="desc_produto">Descrição do Produto</label>
                        <input class="form-control" id="desc_produto" name="desc_produto" type="text" required="">
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="tipo_produto">Tipo de Produto</label>
                        <select class="form-select" id="tipo_produto" name="tipo_produto" required="">
                            <option value=""></option>
                            @foreach($tipo_produto as $tp)
                            <option value="{{ $tp->id }}">{{ $tp->grupo }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="medida">Medida</label>
                        <select class="form-select" id="medida" name="medida" required="">
                            <option value="">ESCOLHA</option>
                            <option value="Unidade">Unidade</option>
                            <option value="Volume">Volume</option>
                            <option value="Litros">Litros</option>
                        </select>
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="qtdpecas">Qtd Pçs</label>
                        <input class="form-control" id="qtdpecas" name="qtdpecas" type="text" required="">
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="valoruni">Valor Unid</label>
                        <div class="input-group ">
                        <span class="input-group-text">R$</span>
                            <input required="" type="text" class="form-control" id="valoruni" name="valoruni"  oninput="formatarMoeda(this)"  onblur="finalizarMoeda(this)" onfocus="removerPrefixoMoeda(this)">
                        </div>
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="valortot">Valor Total</label>
                        <div class="input-group ">
                        <span class="input-group-text">R$</span>
                        <input class="form-control" id="valortot" readonly name="valortot" type="text" required="">
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="data_aquisicao">Data Aquisição</label>
                        <input class="form-control digits" name="data_aquisicao" id="data_aquisicao" type="datetime-local" value="" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="data_ativ">Data Ativação</label>
                        <input class="form-control digits" name="data_ativ" id="data_ativ" type="datetime-local" value="" required="">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="doc_fiscal">Documento Fiscal</label>
                        <input class="form-control" id="doc_fiscal" name="doc_fiscal" type="text" required="">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="xml_fiscal">Xml Fiscal</label>
                        <input class="form-control" id="xml_fiscal" name="xml_fiscal" type="text" required="">
                    </div>
                </div>
               
                <div class="row g-3">
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="validationAtuaComo">Uso do bem</label>
                        <div class="card-wrapper border rounded-3 checkbox-checked">
                            <div class="radio-form">
                                <div class="form-check">
                                    <input class="form-check-input" id="edo-ani" type="radio" name="rdo-ani" required="" value="Administrativo" onchange="selecionacusto(this)"> 
                                    <label class="form-check-label" for="edo-ani">Administrativo</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" id="edo-ani1" type="radio" name="rdo-ani" required="" value="Operações" onchange="selecionacusto(this)">
                                    <label class="form-check-label" for="edo-ani1">Operações</label>
                                </div>
                                 <div class="form-check">
                                    <input class="form-check-input" id="edo-ani2" type="radio" name="rdo-ani" required="" value="Loja" onchange="selecionacusto(this)">
                                    <label class="form-check-label" for="edo-ani2">Loja</label>
                                </div>
                            </div>                 
                        </div>
                    </div>
                     <div class="col-md-3 mb-3">
                        <label class="form-label" for="centro_custo">Centro de Custo</label>
                        <select class="form-control" name="centro_custo" id="centro_custo" required=""></select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="local_inicial">Local Inicial</label>
                        <input class="form-control" id="local_inicial" name="local_inicial" type="text" required="">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="local_atual">Local Atual</label>
                        <input class="form-control" id="local_atual" name="local_atual" type="text">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <label class="form-label" for="obs">Observação</label>
                        <textarea class="form-control" id="obs" name="obs"></textarea>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Dados Contábeis</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="vida_util_estimada">Vida útil estimada</label>
                        <input class="form-control" readonly id="vida_util_estimada" name="vida_util_estimada" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="tx_depre">Tx de Depreciação</label>
                        <input class="form-control" readonly id="tx_depre" name="tx_depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_patr">Conta Patrimônial</label>
                        <input class="form-control" readonly id="conta_patr" name="conta_patr" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="inicio_depre">Inicio da Depreciação</label>
                        <input class="form-control" readonly id="inicio_depre" name="inicio_depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_passiva">Conta Passiva</label>
                        <input class="form-control" readonly id="conta_passiva" name="conta_passiva" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="vlr_ini_depre">Valor Inicial Depreciação</label>
                        <input class="form-control" readonly id="vlr_ini_depre" name="vlr_ini_depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_result">Conta de Resultado</label>
                        <input class="form-control" readonly id="conta_result" name="conta_result" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="valor_Depre">Valor Depreciado</label>
                        <input class="form-control" readonly id="valor_Depre" name="valor_Depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_depre">Conta de Depreciação</label>
                        <input class="form-control" readonly id="conta_depre" name="conta_depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="saldo_depre">Saldo Depreciar</label>
                        <input class="form-control" readonly id="saldo_depre" name="saldo_depre" type="text" disabled="true" style="background-color: #cccccc6e !important;">
                    </div>
                </div>

            </form>
            <div class="card-footer text-end">
                <button id="btn_cadastrar_bens_imob" onclick="cad_bensimobilizados(this);" class="btn btn-primary" type="submit">Salvar</button>
                <a onclick="VoltarBens();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>

<script>
    function formatarMoeda(input) {
        let value = input.value;

        // Remove tudo que não for dígito
        value = value.replace(/\D/g, '');

        if (value.length === 0) {
            input.value = '';
            return;
        }

        // Converte para centavos e formata com duas casas
        value = (parseInt(value, 10) / 100).toFixed(2);

        // Converte ponto para vírgula
        value = value.replace('.', ',','R$');

        // Adiciona prefixo R$
        input.value = value;
    }

    function removerPrefixoMoeda(input) {
        input.value = input.value.replace('R$ ', '').replace('.', '').replace(',', '');
    }

    function finalizarMoeda(input) {
        formatarMoeda(input);
    }
</script>
