<div class="mail-body-wrapper" id="edit_trasnp">
    <div class="card-header">
        <h5>Editar Transportadora - {{ $transportadora->nome }}</h5>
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
                            required="" value="{{ $transportadora->nome }}">
                        <div class="valid-feedback">Looks good!</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationFantasiaTransp">Fantasia</label>
                        <input class="form-control" id="validationFantasiaTransp" name="validationFantasiaTransp"
                            type="text" value="{{ $transportadora->nome_fantasia }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationTipo_pessoaTransp">Tipo Pessoa</label>
                        <select class="form-select" id="validationTipo_pessoaTransp" name="validationTipo_pessoaTransp"  onchange="ModuloTp_Pessoa_transp(this.value)">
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
                        <input class="form-control" placeholder="___.___.___-__" id="validationCPFTransp" name="validationCPF" type="text" value="{{$documento}}" oninput="handleInput_transp2(event)">
                    </div>
                    @else
                    <div class=" col-md-4 mb-3" id="div_cnpj_forn">
                        <label class="form-label" for="validationCNPJTransp">CNPJ</label>
                        <input class="form-control" placeholder="__.___.___/____-__" id="validationCNPJTransp" name="validationCNPJ" type="text" value="{{$documento}}" oninput="handleInput_transp2(event)">
                    </div>
                    @endif
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationContribuinteTransp">Contribuinte</label>
                        <select class="form-select" id="validationContribuinteTransp"
                            name="validationContribuinteTransp">
                            <option value=""></option>
                            @foreach($IndicadorIE as $ie)
                            <option value="{{ $ie->id }}" {{ old('indicador_ie_fornecedor_id', $transportadora->indicador_ie_fornecedor_id ?? '') == $ie->id ? 'selected' : '' }}>{{ $ie->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationIETransp">Inscrição estadual </label>
                        <input class="form-control" id="validationIETransp" name="validationIETransp" type="text"
                            value="{{ $transportadora->inscricao_estadual }}">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationRGTransp">RG</label>
                        <input class="form-control" id="validationRGTransp" name="validationRGTransp" type="text"
                            value="{{ $transportadora->rg }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationOETransp">Órgão Emissor</label>
                        <input class="form-control" id="validationOETransp" name="validationOETransp" type="text"
                            value="{{ $transportadora->orgao_emissor }}">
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
                        <input class="form-control" name="validationCepTransp" id="validationCepTransp" type="text" required="" value="{{ $transportadora->cep }}" onkeyup="MaskCepTransp(this)" oninput="handleInput_transp(event)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationEndTransp">Endereço</label>
                        <input class="form-control" name="validationEndTransp" id="validationEndTransp" type="text" required="" value="{{ $transportadora->endereco }}">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationNumTransp">Número</label>
                        <input class="form-control" id="validationNumTransp" name="validationNumTransp" type="text" required="" value="{{ $transportadora->numero }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationBairroTransp">Bairro</label>
                        <input class="form-control" id="validationBairroTransp" name="validationBairroTransp" type="text" required="" value="{{ $transportadora->bairro }}">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationUFTransp">UF</label>
                        <input class="form-control" id="validationUFTransp" name="validationUFTransp" type="text" required="" value="{{ $transportadora->uf }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCidTransp">Cidade</label>
                        <input class="form-control" id="validationCidTransp" name="validationCidTransp" type="text" required="" value="{{ $transportadora->cidade }}">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationComplTransp">Ponto de Referência</label>
                        <input class="form-control" id="validationComplTransp" name="validationComplTransp" type="text" value="{{ $transportadora->complemento }}">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationdistritoTransp">Distrito</label>
                        <input class="form-control" id="validationdistritoTransp" name="validationdistritoTransp" type="text" value="{{ $transportadora->distrito }}">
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
                        <input class="form-control" id="validationInfoCTransp" name="validationInfoCTransp" type="text" oninput="handleInput_transp(event)" required="" value="{{ $transportadora->informacao_contato }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationTelTransp">Telefone</label>
                        <input class="form-control" id="validationTelTransp" name="validationTelTransp" type="text" maxlength="15" onkeyup="handlePhonet(event)" oninput="handleInput_transp(event)" value="{{ $retorno_tel }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCelTransp">Celular</label>
                        <input class="form-control" id="validationCelTransp" name="validationCelTransp" type="text" maxlength="15" onkeyup="handlePhonet(event)" oninput="handleInput_transp(event)" value="{{ $retorno_celular }}">
                    </div>
                    <div class="col-md-4 mb-6">
                        <label class="form-label" for="validationEmailTransp">E-mail</label>
                        <input class="form-control" id="validationEmailTransp" name="validationEmailTransp" type="email" onblur="validacaoEmail_transp(formeditransp.validationEmailTransp)" oninput="handleInput_transp(event)" required="" value="{{ $transportadora->email }}">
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
                            type="text" value="{{ $transportadora->nomead }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="validationEmailAdTransp">E-mail</label>
                        <input class="form-control" id="validationEmailAdTransp" name="validationEmailAdTransp"  type="email" aria-describedby="emailHelp"   onblur="validacaoEmail_transp(formeditransp.validationEmailAdTransp)" value="{{ $transportadora->email }}">
                        <div id="msgemail" class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="validationCelAdTransp">Celular</label>
                        <input class="form-control" id="validationCelAdTransp" name="validationCelAdTransp"
                            type="text" onkeyup="handlePhonet(event)"
                            value="{{ $retorno_celularad }}">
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
                        <textarea class="form-control" id="validationObsTransp" name="validationObsTransp">{{ $transportadora->obs }}</textarea>
                    </div>
                </div>
            </form>
            <div class="card-footer text-end">
                <button id="btn_edit_transportadora" onclick="EditTransp(this);" class="btn btn-primary" type="submit">Salvar</button>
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