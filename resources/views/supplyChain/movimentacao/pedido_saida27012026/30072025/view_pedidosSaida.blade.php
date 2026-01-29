<div class="mail-body-wrapper" id="cad_prod">
    <div class="card-header">
         <h5 id="textoTituloProdView"></h5>
        <h5 id="textoTituloProd"></h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formEditProdutos" name="formEditProdutos" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="idprodutos" id="idprodutos" value="{{ $produto->id }}">
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>
                 <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <label class="col-form-label pt-0" for="imagem">Imagem Atual</label>
                        @if($produto->anexo) <!-- Verifica se a imagem foi carregada -->
                        <div class="mb-2">
                            <img src="{{ asset('storage/produtos/' . $produto->anexo) }}" alt="Imagem do Produto" width="100" height="100"> <!-- Exibe a imagem -->
                            <br>
                            <a href="{{ asset('storage/produtos/' . $produto->anexo) }}" target="_blank">Ver imagem completa</a> <!-- Link para visualizar a imagem completa -->
                        </div>
                        @endif
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <label class="col-form-label pt-0" for="imagemprod">Imagem do Produto</label>
                        <input class="form-control" id="imagemprod" name="imagemprod" type="file"  accept=".png, .jpg, .jpeg" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-1 mb-3">
                        <label class="col-form-label pt-0" for="codigosku_prod">SKU*</label>
                        <input class="form-control" id="codigosku_prod" name="codigosku_prod" value="{{ $produto->sku }}" type="text" value="" readonly="true" required="">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="col-form-label pt-0" for="desc_prod">Descrição*</label>
                        <input class="form-control" id="desc_prod" name="desc_prod" value="{{ $produto->nome_descricao }}"  type="text" oninput="handleInput(event)" required="" readonly="true">
                    </div>                   
                    <div class="col-md-2 mb-3">
                        <label class="col-form-label pt-0" for="apelido_prod">Apelido*</label>
                        <input class="form-control" id="apelido_prod" name="apelido_prod" type="text"  value="{{ $produto->apelido }}" required="" readonly="true" >
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="col-form-label pt-0" for="cod_forn_prod">Código Fornecedor*</label>
                        <input class="form-control" id="cod_forn_prod" name="cod_forn_prod" type="text" value="{{ $produto->cod_forn_nota }}" required="" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="col-form-label pt-0" for="id_tipo_itemprod">Categoria*</label>
                         <select class="form-select" id="id_tipo_itemprod" name="id_tipo_itemprod" required=""  disabled="true">
                            <option value=""></option>
                            @foreach($tipoItem as $tipoItens)
                            <option value="{{ $tipoItens->id }}" {{ old('id_tipo_item', $produto->id_tipo_item ?? '') == $tipoItens->id ? 'selected' : '' }}>{{ $tipoItens->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Fiscais </h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="ncmprod">NCM</label>
                        <input class="form-control" id="ncmprod" name="ncmprod" readonly="true" type="text" value="{{ $produto->ncm }}" placeholder="Digite o código NCM" data-bs-original-title="" title="" required="">
                        <ul id="autocomplete-list" class="list-group"
                            style="position: absolute; z-index: 1000; display: none;" ></ul>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="cestprod">CEST</label>
                        <input class="form-control" id="cestprod" name="cestprod" type="text" value="{{ $produto->cest }}" required="" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="valor_prod">Valor</label>
                        <input class="form-control mascaraMoeda"  id="valor_prod" value="{{ $valor_ad }}" name="valor_prod" type="text" required="" readonly="true">
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="icms_prod">%ICMS</label>
                        <input class="form-control mascaraNumerica" id="icms_prod" value="{{ $produto->icms }}" name="icms_prod" type="text" required="" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="ipi_prod">%IPI</label>
                        <input class="form-control mascaraNumerica" id="ipi_prod" value="{{ $produto->ipi }}" name="ipi_prod" type="text" required="" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="pis_prod">%PIS</label>
                        <input class="form-control mascaraNumerica" id="pis_prod" name="pis_prod" value="{{ $produto->pis }}" type="text" required="" readonly="true">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="cofins_prod">%COFINS</label>
                        <input class="form-control mascaraNumerica" id="cofins_prod" name="cofins_prod" value="{{ $produto->cofins }}" type="text" required="" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="icmsst_prod">%ICMS ST</label>
                        <input class="form-control mascaraNumerica" id="icmsst_prod" name="icmsst_prod" value="{{ $produto->pisco_monofasico }}" type="text" required="" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="piscoMonofasico_prod">PISCO MONOFÁSICO</label>
                        <input class="form-control mascaraNumerica" id="piscoMonofasico_prod" name="piscoMonofasico_prod" value="{{ $produto->ipi }}" type="text" required="" readonly="true">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="distrito_prod">Distrito</label>
                        <input class="form-control " id="distrito_prod" name="distrito_prod" value="{{ $produto->distrito }}" type="text" readonly="true">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Fornecedor</h5></span>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3 mb-3">
                        <label class="col-form-label pt-0" for="forn_prod">Id Fornecedor</label>
                          <select class="form-select" id="forn_prod" name="forn_prod" required="" onchange="pegarDadosForn(this)"  disabled="true">
                            <option value="{{$produto->id_fornecedor}}" selected>{{$produto->nome}}</option>
                            @foreach($fornecedores_prod as $f_prod)
                            <option value="{{ $f_prod->id }}">{{ $f_prod->id}} - {{ $f_prod->nome}}</option>
                            @endforeach
                        </select>                       
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="nome_forn_prod">Fornecedor</label>
                        <input class="form-control" id="nome_forn_prod" name="nome_forn_prod" value="{{ $produto->nome }}" type="text" readonly="true" required="">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="cnpj_prod">CNPJ</label>
                        <input class="form-control mascaraNumerica" id="cnpj_prod" name="cnpj_prod" value="{{ $produto->cnpj }}" type="text" readonly="true" required="">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="insc_prod">Inscrição Estadual</label>
                        <input class="form-control mascaraNumerica" id="insc_prod" name="insc_prod" value="{{ $produto->inscricao_estadual }}" type="text" readonly="true" required="">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="end_forn_prod">Endereço</label>
                        <input class="form-control" id="end_forn_prod" name="end_forn_prod" value="{{ $produto->endereco }}" type="text" readonly="true" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="cep_forn_prod">Cep</label>
                        <input class="form-control" id="cep_forn_prod" name="cep_forn_prod" value="{{ $produto->cep }}" type="text" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="bairro_forn_prod">Bairro</label>
                        <input class="form-control" id="bairro_forn_prod" name="bairro_forn_prod" value="{{ $produto->bairro }}" type="text" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="tel_forn_prod">Telefone</label>
                        <input class="form-control" id="tel_forn_prod" name="tel_forn_prod" value="{{ $produto->telefone }}" type="text" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="vendedor_prod">Vendedor</label>
                        <input class="form-control" id="vendedor_prod" name="vendedor_prod"  value="{{ $produto->vendedor }}" type="text" readonly="true">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Operacionais</h5></span>
                    </div>
                </div>
                <div class="row g-3 ">
                    <div class="col-md-3 mb-3">
                        <label class="col-form-label pt-0" for="id_unidadeprod">Unidade Med*</label>
                        <select class="form-select" id="id_unidadeprod" name="id_unidadeprod" required=""  disabled="true">
                           <option value=""></option>
                            @foreach($tiposMedida as $medida)
                            <option value="{{ $medida->id }}"
                                {{ (old('id_unidade', $produto->id_unidade ?? '') == $medida->id) ? 'selected' : '' }}>
                                {{ $medida->sigla }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="estoque_min">Estoque Minimo</label>
                        <input class="form-control" id="estoque_min" name="estoque_min" type="text" value="{{ $produto->estoque_minimo }}" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="estoque_max">Estoque Máximo</label>
                        <input class="form-control" id="estoque_max" name="estoque_max" type="text" value="{{ $produto->estoque_maximo }}" readonly="true">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="prazo_rep">Prazo de Reposição </label>
                        <input class="form-control" id="prazo_rep" name="prazo_rep" type="text" value="{{ $produto->prazo_reposicao }}" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="status_prod">Status do Produto</label>
                       <select class="form-select" id="status_prod" name="status_prod"  value="{{ $produto->vendedor }}"  disabled="true">
                            <option value=""></option>
                            @foreach ($status as $st)
                            <option value="{{ $st->id }}" {{ old('id_status', $produto->id_status ?? '') == $st->id ? 'selected' : '' }}>{{ $st->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Observação</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <textarea class="form-control" id="obs_prod" name="obs_prod" readonly="true">{{ $produto->obs }}</textarea>
                    </div>
                </div>
            </form>

            <div class="card-footer text-end">
                <button id="btn_alterar_Prod" onclick="AcessarEditProd(this);" class="btn btn-primary" type="submit" style="display:">Alterar</button>
                <button id="btn_salvar_Prod" onclick="EditProd(this);" class="btn btn-primary" type="submit" style="display:">Salvar</button>
                <a onclick="VoltarProd();" class="btn button-light-primary">Voltar</a>
            </div>

        </div>
    </div>
</div>
<script>
    setTimeout(() => {
        initAutocompleteNCM();
        initMascaraMoeda();
        initMascaraNumerica();
        initMascaraKg();
        initCampoEspecificoTributo();
        initCampoFator();
    }, 500);
</script>