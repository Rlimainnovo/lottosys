<div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-header">
        <h5>Cadastro de Fornecedores</h5>
    </div>
    <div class="card-body">
        <div class="card-wrapper border rounded-3">
            <form class="theme-form needs-validation" name="fornecedores_form" id="fornecedores_form" novalidate="" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationNome">Nome*</label>
                        <input class="form-control" id="validationNome" name="validationNome" type="text" oninput="handleInput(event)" required="">
                        <div class="valid-feedback">Looks good!</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationFantasia">Fantasia</label>
                        <input class="form-control" id="validationFantasia" name="validationFantasia" oninput="handleInput(event)" type="text">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationTipo_pessoa">Tipo Pessoa</label>
                        <select class="form-select" id="validationTipo_pessoa" name="validationTipo_pessoa" onchange="ModuloTp_Pessoa(this.value)" required="">
                            <option value=""></option>
                            @foreach($TipoFornecedor as $tf)
                            <option value="{{ $tf->id }}">{{ $tf->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3" id="div_cpf" style="display:none;">
                        <label class="form-label" for="validationCPF">CPF</label>
                        <input class="form-control" placeholder="___.___.___-__" id="validationCPF" name="validationCPF" type="text" oninput="handleInput2(event)">
                    </div>
                    <div class=" col-md-4 mb-3" id="div_cnpj">
                        <label class="form-label" for="validationCNPJ">CNPJ</label>
                        <input class="form-control" placeholder="__.___.___/____-__" id="validationCNPJ" name="validationCNPJ" type="text" oninput="handleInput2(event)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationContribuinte">Contribuinte</label>
                        <select class="form-select" id="validationContribuinte" name="validationContribuinte">
                            <option value=""></option>
                            @foreach($IndicadorIE as $ie)
                            <option value="{{ $ie->id }}">{{ $ie->descricao }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationIE">Inscrição Estadual </label>
                        <input class="form-control" id="validationIE" name="validationIE" type="text" oninput="handleInput(event)">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationRG">RG</label>
                        <input class="form-control" id="validationRG" name="validationRG" type="text" oninput="handleInput(event)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationOE">Órgão Emissor</label>
                        <input class="form-control" id="validationOE" name="validationOE" type="text" oninput="handleInput(event)">
                    </div>
                </div>

                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Endereço</h5>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCep">Cep</label>
                        <input class="form-control" name="validationCep" id="validationCep" type="text" required="" onkeyup="MaskCepForn(this)" oninput="handleInput(event)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationEnd">Endereço</label>
                        <input class="form-control" name="validationEnd" id="validationEnd" type="text" required="">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationNum">Número</label>
                        <input class="form-control" id="validationNum" name="validationNum" type="text" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationBairro">Bairro</label>
                        <input class="form-control" id="validationBairro" name="validationBairro" type="text" required="">
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="validationUF">UF</label>
                        <input class="form-control" id="validationUF" name="validationUF" type="text" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCid">Cidade</label>
                        <input class="form-control" id="validationCid" name="validationCid" type="text" required="">
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationCompl">Ponto de Referência</label>
                        <input class="form-control" id="validationCompl" name="validationCompl" type="text">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationdistrito">Distrito</label>
                        <input class="form-control" id="validationdistrito" name="validationdistrito" type="text">
                    </div>
                </div>               
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Contato</h5><span><a href="#"></a></span>
                    </div>
                </div>            
                <div class="row g-3  mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationInfoC">Nome Responsável</label>
                        <input class="form-control" id="validationInfoC" name="validationInfoC" type="text" oninput="handleInput(event)" required="">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationTel">Telefone</label>
                        <input class="form-control" id="validationTel" name="validationTel" type="text" maxlength="15" onkeyup="handlePhone(event)" oninput="handleInput(event)">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="validationCel">Celular</label>
                        <input class="form-control" id="validationCel" name="validationCel" type="text" maxlength="15" onkeyup="handlePhone(event)" oninput="handleInput(event)">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="validationEmail">E-mail</label>
                        <input class="form-control" id="validationEmail" name="validationEmail" type="email" onblur="validacaoEmail(fornecedores_form.validationEmail)" oninput="handleInput(event)" required="">
                        <div id="msgemail" class="invalid-feedback"></div>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="card-header">
                        <h5>Contatos Adicionais</h5><span><a href="#"></a></span>
                    </div>
                </div>
                <div class="row g-3  mb-3">
                    <div class="col-md-5">
                        <label class="form-label" for="validationNomeAd">Nome</label>
                        <input class="form-control" id="validationNomeAd" name="validationNomeAd" type="text" oninput="handleInput(event)">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="validationEmailAd">E-mail</label>
                        <input class="form-control" id="validationEmailAd" name="validationEmailAd" type="email" aria-describedby="emailHelp" onblur="validacaoEmail(fornecedores_form.validationEmailAd)" oninput="handleInput(event)">
                        <div id="msgemail" class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="validationCelAd">Celular</label>
                        <input class="form-control" id="validationCelAd" name="validationCelAd" type="text" onkeyup="handlePhone(event)" oninput="handleInput(event)">
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Observações</h5><span><a href="#"></a></span>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-12">
                        <label class="form-label" for="validationObs"></label>
                        <textarea class="form-control" id="validationObs" name="validationObs" oninput="handleInput(event)"></textarea>
                    </div>
                </div>
                
            </form>
            <div class="card-footer text-end">
                    <button id="btn_cadastrar_fornecedores" onclick="cad_fornecedores(this);" class="btn btn-primary" type="submit">Salvar</button>
                    <a onclick="VoltarForn();" class="btn button-light-primary">Voltar</a>
                </div>
        </div>
    </div>
</div>
<script>

function handleInput2(event) {
    const input = event.target;
    let value = input.value.replace(/\D/g, '');

    if (input.id === 'validationCPF') {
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
    } else if (input.id === 'validationCNPJ') {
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
