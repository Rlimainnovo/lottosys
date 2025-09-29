<div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-header">
         <h5 id="textoTituloViewBens"></h5>
        <h5 id="textoTituloEditBEns"></h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formeditbensImobilizados" name="formeditbensImobilizados" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" id="id" value="{{$bensImobEdit->id}}">
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <label class="col-form-label pt-0" for="imagem">Imagem Atual</label>
                        @if($bensImobEdit->anexo) <!-- Verifica se a imagem foi carregada -->
                        <div class="mb-2">
                            <img src="{{ asset('storage/bens/' . $bensImobEdit->anexo) }}" alt="Imagem do Produto" width="100" height="100"> <!-- Exibe a imagem -->
                            <br>
                            <a href="{{ asset('storage/bens/' . $bensImobEdit->anexo) }}" target="_blank">Ver imagem completa</a> <!-- Link para visualizar a imagem completa -->
                        </div>
                        @endif
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="npatrimonio">N° Patrimonio</label>
                        <input class="form-control" id="npatrimonio" name="npatrimonio" type="text" required="" value="{{ $bensImobEdit->num_patrimonio }}" readonly="true">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="col-form-label pt-0" for="imagem">Imagem do Produto</label>
                        <input class="form-control" id="imagem" name="imagem" type="file" accept=".png, .jpg, .jpeg" disabled="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-8  mb-3">
                        <label class="form-label" for="desc_produto">Descrição do Produto</label>
                        <input class="form-control" id="desc_produto" name="desc_produto" type="text" required="" value="{{$bensImobEdit->desc_produto}}" readonly="true"> 
                    </div>
                    <div class="col-md-4  mb-3">
                        <label class="form-label" for="tipo_produto">Tipo de Produto</label>
                        <select class="form-select" id="tipo_produto" name="tipo_produto" required="" disabled="true">
                            <option value=""></option>
                            @foreach($tipo_produto as $tp)
                            <option value="{{ $tp->id }}"
                                {{ (old('tipo_produto', $bensImobEdit->tipo_produto ?? '') == $tp->id) ? 'selected' : '' }}>
                                {{ $tp->grupo }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="medida" disabled="true">Medida</label>
                        <select class="form-select" id="medida" name="medida" required="" disabled="true">
                            <option value="">ESCOLHA</option>
                            <option value="{{ $bensImobEdit->medida}}" selected>{{$bensImobEdit->medida}}</option>
                            <option value="Unidade">Unidade</option>
                            <option value="Volume">Volume</option>
                            <option value="Litros">Litros</option>
                        </select>
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="qtdpecas">Qtd Pçs</label>
                        <input class="form-control" id="qtdpecas" name="qtdpecas" type="text" required="" value="{{$bensImobEdit->qtd_pcs}}" readonly="true">
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="valoruni">Valor Unid</label>
                        <input class="form-control mascaraMoeda" id="valoruni" name="valoruni" oninput="formatarMoeda(this)" onblur="finalizarMoeda(this)" onfocus="removerPrefixoMoeda(this)" type="text" required="" value="{{$bensImobEdit->valo_unid}}" readonly="true">
                    </div>
                    <div class="col-md-3  mb-3">
                        <label class="form-label" for="valortot">Valor Total</label>
                        <input class="form-control" id="valortot" name="valortot" type="text" required="" value="{{$bensImobEdit->valor_total}}" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="data_aquisicao">Data Aquisição</label>
                        <input class="form-control digits" name="data_aquisicao" id="data_aquisicao" type="datetime-local" value="{{$bensImobEdit->data_aquisicao}}" required="" readonly="true">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="data_ativ">Data Ativação</label>
                        <input class="form-control digits" name="data_ativ" id="data_ativ" type="datetime-local" value="{{$bensImobEdit->data_ativacao}}" required="" readonly="true"> 
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="doc_fiscal">Documento Fiscal</label>
                        <input class="form-control" id="doc_fiscal" name="doc_fiscal" type="text" required="" value="{{$bensImobEdit->doc_fiscal}}" readonly="true">
                    </div>
                    <div class="col-md-8 mb-3">
                        <label class="form-label" for="xml_fiscal">Xml Fiscal</label>
                        <input class="form-control" id="xml_fiscal" name="xml_fiscal" type="text" required="" value="{{$bensImobEdit->xml_fiscal}}" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <label class="form-label" for="validationAtuaComo">Uso do bem</label>
                    <div class="col-md-12 mb-3">                        
                        <div class="card-wrapper border rounded-3 checkbox-checked">
                            <div class="radio-form">
                                <div class="form-check">
                                    <input class="form-check-input" id="edo-ani" type="radio" name="rdo-ani" value="Administrativo" onchange="selecionacusto(this)" {{$bensImobEdit->uso_do_bem === 'Administrativo' ? 'checked' : '' }} disabled="true"> 
                                    <label class="form-check-label" for="edo-ani">Administrativo</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" id="edo-ani1" type="radio" name="rdo-ani" value="Operações" onchange="selecionacusto(this)" {{$bensImobEdit->uso_do_bem === 'Industrial' ? 'checked' : '' }} disabled="true">
                                    <label class="form-check-label" for="edo-ani1">Operações</label>
                                </div>
                                 <div class="form-check">
                                    <input class="form-check-input" id="edo-ani2" type="radio" name="rdo-ani" value="Loja" onchange="selecionacusto(this)" {{$bensImobEdit->uso_do_bem === 'Loja' ? 'checked' : '' }} disabled="true">
                                    <label class="form-check-label" for="edo-ani2">Loja</label>
                                </div>
                            </div>                             
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="centro_custo">Centro de Custo</label>
                        <select class="form-control" name="centro_custo" id="centro_custo" required="" disabled="true"></select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="local_inicial">Local Inicial</label>
                        <input class="form-control" id="local_inicial" name="local_inicial" type="text" required="" value="{{$bensImobEdit->local_inicial}}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="local_atual">Local Atual</label>
                        <input class="form-control" id="local_atual" name="local_atual" type="text" value="{{$bensImobEdit->local_atual}}" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <label class="form-label" for="obs">Observação</label>
                        <textarea class="form-control" id="obs" name="obs" readonly="true">{{$bensImobEdit->obs}}</textarea>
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
                        <input class="form-control" readonly id="vida_util_estimada" name="vida_util_estimada" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="tx_depre">Tx de Depreciação</label>
                        <input class="form-control" readonly id="tx_depre" name="tx_depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_patr">Conta Patrimônial</label>
                        <input class="form-control" readonly id="conta_patr" name="conta_patr" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="inicio_depre">Inicio da Depreciação</label>
                        <input class="form-control" readonly id="inicio_depre" name="inicio_depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_passiva">Conta Passiva</label>
                        <input class="form-control" readonly id="conta_passiva" name="conta_passiva" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="vlr_ini_depre">Valor Inicial Depreciação</label>
                        <input class="form-control" readonly id="vlr_ini_depre" name="vlr_ini_depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_result">Conta de Resultado</label>
                        <input class="form-control" readonly id="conta_result" name="conta_result" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="valor_Depre">Valor Depreciado</label>
                        <input class="form-control" readonly id="valor_Depre" name="valor_Depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="conta_depre">Conta de Depreciação</label>
                        <input class="form-control" readonly id="conta_depre" name="conta_depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="saldo_depre">Saldo Depreciar</label>
                        <input class="form-control" readonly id="saldo_depre" name="saldo_depre" type="text" style="background-color: #cccccc6e !important;">
                    </div>
                </div>

            </form>
            <div class="card-footer text-end">
                 <button id="btn_altera_bens" onclick="AcessarEditBens(this);" class="btn btn-primary" type="submit" style="display:">Alterar</button>
                <button id="btn_bens" onclick="inicializarEditValidacao(this);" class="btn btn-primary" style="display:">Salvar</button>
                <a onclick="VoltarBens();" class="btn button-light-primary">Voltar</a>
            </div>

        </div>
    </div>
</div>