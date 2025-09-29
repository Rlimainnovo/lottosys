<div class="mail-body-wrapper" id="edit_trasnp">
    <div class="card-header">
           <h5 id="textoTituloViewTransp"></h5>
        <h5 id="textoTituloEditTransp"></h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" novalidate="" id="formeditransp" name="formeditransp" method="POST" enctype="multipart/form-data">

                @csrf
                <input type="hidden" name="idTransp" id="idTransp" value="{{ $transportadora->id_fornecedor }}">
                <input type="hidden" name="id_endTransp" id="id_endTransp" value="{{ $transportadora->id_end }}">
                <input type="hidden" name="id_cont_fornTransp" id="id_cont_fornTransp" value="{{ $transportadora->id_cont_forn }}">
                <input type="hidden" name="id_cont_ad_fornTransp" id="id_cont_ad_fornTransp" value="{{ $transportadora->id_cont_ad_forn }}">
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationNomeTransp">Nome</label>
                        <input class="form-control" id="validationNomeTransp" name="validationNomeTransp" type="text"
                            required="" value="{{ $transportadora->nome_transp }}"  readonly="true">
                        <div class="valid-feedback">Looks good!</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationFantasiaTransp">Fantasia</label>
                        <input class="form-control" id="validationFantasiaTransp" name="validationFantasiaTransp"
                            type="text" value="{{ $transportadora->nome_fantasia }}"  readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationTipo_pessoaTransp">Tipo Pessoa</label>
                        <select class="form-select" id="validationTipo_pessoaTransp" name="validationTipo_pessoaTransp"  onchange="ModuloTp_Pessoa_transp(this.value)"  disabled="true">
                            <option value=""></option>
                            @foreach($TipoFornecedor as $tf)
                            <option value="{{ $tf->id }}" {{ old('tipo_fornecedor_id', $transportadora->tipo_fornecedor_id ?? '') == $tf->id ? 'selected' : '' }}>{{ $tf->descricao }}</option>
                            @endforeach
                        </select>
                    </div>

                </div>
                <div class="row g-3">
                    @if($transportadora->tipo_fornecedor_id == 1)
                    <div class="col-md-4 mb-3" id="div_cpf_forn">
                        <label class="form-label" for="validationCPFTransp">CPF</label>
                        <input class="form-control" placeholder="___.___.___-__" id="validationCPFTransp" name="validationCPF" type="text" value="{{$documento}}" oninput="handleInput_transp2(event)"  readonly="true">
                    </div>
                    @else
                    <div class=" col-md-4 mb-3" id="div_cnpj_forn">
                        <label class="form-label" for="validationCNPJTransp">CNPJ</label>
                        <input class="form-control" placeholder="__.___.___/____-__" id="validationCNPJTransp" name="validationCNPJ" type="text" value="{{$documento}}" oninput="handleInput_transp2(event)"  readonly="true">
                    </div>
                    @endif
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationContribuinteTransp">Contribuinte</label>
                        <select class="form-select" id="validationContribuinteTransp"
                            name="validationContribuinteTransp" disabled="true">
                            <option value=""></option>
                            @foreach($IndicadorIE as $ie)
                            <option value="{{ $ie->id }}" {{ old('indicador_ie_fornecedor_id', $transportadora->indicador_ie_fornecedor_id ?? '') == $ie->id ? 'selected' : '' }}>{{ $ie->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationIETransp">Inscrição estadual </label>
                        <input class="form-control" id="validationIETransp" name="validationIETransp" type="text"
                            value="{{ $transportadora->inscricao_estadual }}" readonly="true">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationRGTransp">RG</label>
                        <input class="form-control" id="validationRGTransp" name="validationRGTransp" type="text"
                            value="{{ $transportadora->rg }}" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationOETransp">Órgão Emissor</label>
                        <input class="form-control" id="validationOETransp" name="validationOETransp" type="text"
                            value="{{ $transportadora->orgao_emissor }}" readonly="true">
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Endereço</h5>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCepTransp">Cep</label>
                        <input class="form-control" name="validationCepTransp" id="validationCepTransp" type="text" required="" value="{{ $transportadora->cep_transp }}" onkeyup="MaskCepTransp(this)" oninput="handleInput_transp(event)" readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationEndTransp">Endereço</label>
                        <input class="form-control" name="validationEndTransp" id="validationEndTransp" type="text" required="" value="{{ $transportadora->endereco }}" readonly="true">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationNumTransp">Número</label>
                        <input class="form-control" id="validationNumTransp" name="validationNumTransp" type="text" required="" value="{{ $transportadora->numero }}" readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationBairroTransp">Bairro</label>
                        <input class="form-control" id="validationBairroTransp" name="validationBairroTransp" type="text" required="" value="{{ $transportadora->bairro }}" readonly="true">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationUFTransp">UF</label>
                        <select class="form-select" id="validationUFTransp" name="validationUFTransp" onchange="selecionaUfCidTransp(this)"  disabled="true">
                            <option value="{{ $transportadora->cod_estados }}" selected>{{ $transportadora->sigla}}</option>
                            @foreach($estados as $uf)
                            <option value="{{ $uf->cod_estados }}">{{ $uf->sigla }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCidTransp">Cidade</label>
                        <select class="form-select" id="validationCidTransp" name="validationCidTransp"  disabled="true">
                            <option value="{{$transportadora->cod_cidades}}" selected>{{ $transportadora->nome_cidade }}</option>
                            @foreach($cidades as $cid)
                            <option value="{{ $cid->cod_cidades }}">{{ $cid->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationComplTransp">Ponto de Referência</label>
                        <input class="form-control" id="validationComplTransp" name="validationComplTransp" type="text" value="{{ $transportadora->complemento }}"  readonly="true">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationdistritoTransp">Distrito</label>
                        <input class="form-control" id="validationdistritoTransp" name="validationdistritoTransp" type="text" value="{{ $transportadora->distrito }}"  readonly="true">
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Contato</h5><span><a href="#"></a></span>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationInfoCTransp">Nome Responsável</label>
                        <input class="form-control" id="validationInfoCTransp" name="validationInfoCTransp" type="text" oninput="handleInput_transp(event)" required="" value="{{ $transportadora->informacao_contato }}"  readonly="true"> 
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationTelTransp">Telefone</label>
                        <input class="form-control" id="validationTelTransp" name="validationTelTransp" type="text" maxlength="15" onkeyup="handlePhonet(event)" oninput="handleInput_transp(event)" value="{{ $retorno_tel }}"  readonly="true">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCelTransp">Celular</label>
                        <input class="form-control" id="validationCelTransp" name="validationCelTransp" type="text" maxlength="15" onkeyup="handlePhonet(event)" oninput="handleInput_transp(event)" value="{{ $retorno_celular }}"  readonly="true">
                    </div>
                    <div class="col-md-4 mb-6">
                        <label class="form-label" for="validationEmailTransp">E-mail</label>
                        <input class="form-control" id="validationEmailTransp" name="validationEmailTransp" type="email" onblur="validacaoEmail_transp(formeditransp.validationEmailTransp)" oninput="handleInput_transp(event)" required="" value="{{ $transportadora->email }}"  readonly="true">
                        <div id="msgemail" class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Contatos Adicionais</h5><span><a href="#"></a></span>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label" for="validationNomeAdTransp">Nome</label>
                        <input class="form-control" id="validationNomeAdTransp" name="validationNomeAdTransp"
                            type="text" value="{{ $transportadora->nomead }}"  readonly="true">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="validationEmailAdTransp">E-mail</label>
                        <input class="form-control" id="validationEmailAdTransp" name="validationEmailAdTransp"  type="email" aria-describedby="emailHelp"   onblur="validacaoEmail_transp(formeditransp.validationEmailAdTransp)" value="{{ $transportadora->emailad }}"  readonly="true">
                        <div id="msgemail" class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="validationCelAdTransp">Celular</label>
                        <input class="form-control" id="validationCelAdTransp" name="validationCelAdTransp"
                            type="text" onkeyup="handlePhonet(event)"
                            value="{{ $retorno_celularad }}"  readonly="true">
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Observações</h5><span><a href="#"></a></span>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-12 mb-12">
                        <label class="form-label" for="validationObsTransp"></label>
                        <textarea class="form-control" id="validationObsTransp" name="validationObsTransp"  readonly="true">{{ $transportadora->obs }}</textarea>
                    </div>
                </div>
            </form>
            <div class="card-footer text-end">
                 <button id="btn_alterar_transp" onclick="AcessarEditTransp(this);" class="btn btn-primary" type="submit" style="display:">Alterar</button>
                <button id="btn_cadastrar_transp" onclick="EditTransp(this);" class="btn btn-primary" type="submit" style="display:">Salvar</button>
                <a onclick="VoltarTransp();" class="btn button-light-primary">Voltar</a>
            </div>


        </div>
    </div>
</div>
<script>
    function handleInput_transp2(event) {

        //alert('teste');
        const input = event.target;
        let value = input.value.replace(/\D/g, '');

        if (input.id === 'validationCPFTransp') {
            // Aplica máscara de CPF: 000.000.000-00
            if (value.length > 3) {
                value = value.replace(/^(\d{3})(\d)/, '$1.$2');
            }
            if (value.length > 6) {
                value = value.replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3');
            }
            if (value.length > 9) {
                value = value.replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
            }
        } else if (input.id === 'validationCNPJTransp') {
            // Aplica máscara de CNPJ: 00.000.000/0000-00
            if (value.length > 2) {
                value = value.replace(/^(\d{2})(\d)/, '$1.$2');
            }
            if (value.length > 5) {
                value = value.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
            }
            if (value.length > 8) {
                value = value.replace(/^(\d{2})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3/$4');
            }
            if (value.length > 12) {
                value = value.replace(/^(\d{2})\.(\d{3})\.(\d{3})\/(\d{4})(\d)/, '$1.$2.$3/$4-$5');
            }
        }

        input.value = value;
    }
</script>