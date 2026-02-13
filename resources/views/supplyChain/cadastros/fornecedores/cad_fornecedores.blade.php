@php
    $isEdit   = isset($fornecedor);
    $tpPessoa = old('validationTipo_pessoa', $fornecedor->tipo_fornecedor_id ?? '');
@endphp

<div class="cad_forn">
  {{-- PAGE HEADER --}}
  <div class="page-header mb-3">
    <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
      <div class="d-flex align-items-center gap-3">
        <div class="ph-icon d-none d-sm-inline-flex me-2">
          <i class="fa-solid fa-people-group"></i>
        </div>
        <div>
          <h1 class="page-title mb-0">{{ $isEdit ? 'Editar Fornecedor' : 'Cadastrar Fornecedor' }}</h1>
          <div class="page-subtitle text-muted small">Cadastre, consulte e gerencie seus fornecedores.</div>
        </div>
      </div>

      <nav aria-label="breadcrumb" class="ms-auto">
        <ol class="breadcrumb mb-0 small">
          <li class="breadcrumb-item"><a href="{{ url('/') }}" class="text-decoration-none">Supply Chain</a></li>
          <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="VoltarForn()">Fornecedores</a></li>
          <li class="breadcrumb-item active" aria-current="page">{{ $isEdit ? 'Editar' : 'Cadastrar' }}</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-body">
      <div class="card-wrapper border rounded-3">

        {{-- FORM (create + edit) --}}
        <form class="theme-form needs-validation"
              id="{{ $isEdit ? 'formeditfornecedores' : 'fornecedores_form' }}"
              novalidate method="POST" enctype="multipart/form-data">
          @csrf
          @if($isEdit)
            @method('PUT')
            <input type="hidden" name="id"              value="{{ $fornecedor->id }}">
            <input type="hidden" name="id_end"          value="{{ $fornecedor->end_id }}">
            <input type="hidden" name="id_cont_forn"    value="{{ $fornecedor->cont_id }}">
            <input type="hidden" name="id_cont_ad_forn" value="{{ $fornecedor->cont_ad_id }}">
          @endif

          {{-- erros 422 do AJAX --}}
          <div id="form-errors" class="mb-3"></div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Dados Cadastrais</h5></div></div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationNome">Nome <span class="req">*</span></label>
              <input class="form-control" id="validationNome" name="validationNome" type="text"
                     value="{{ old('validationNome', $fornecedor->nome ?? '') }}"
                     oninput="handleInput(event)" required autocomplete="name" maxlength="200">
              <div class="invalid-feedback">Informe o nome.</div>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationFantasia">Fantasia</label>
              <input class="form-control" id="validationFantasia" name="validationFantasia" type="text"
                     value="{{ old('validationFantasia', $fornecedor->nome_fantasia ?? '') }}"
                     oninput="handleInput(event)" maxlength="200" autocomplete="organization">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationTipo_pessoa">Tipo Pessoa <span class="req">*</span></label>
              <select class="form-select" id="validationTipo_pessoa" name="validationTipo_pessoa"
                      onchange="ModuloTp_Pessoa(this.value)" required>
                <option value=""></option>
                @foreach($tiposFornecedor as $tf)
                  <option value="{{ $tf->id }}" @selected($tpPessoa == $tf->id)>{{ $tf->descricao }}</option>
                @endforeach
              </select>
              <div class="invalid-feedback">Selecione o tipo de pessoa.</div>
            </div>
          </div>

          <div class="row g-3">
            {{-- CPF/CNPJ: required é aplicado via JS em ModuloTp_Pessoa --}}
            <div class="col-md-4 mb-3" id="div_cpf" style="display:none;">
              <label class="form-label" for="validationCPF">CPF</label>
              <input class="form-control" maxlength="14" placeholder="___.___.___-__"
                     id="validationCPF" name="validationCPF" type="text"
                     value="{{ old('validationCPF', $fornecedor->cpf ?? '') }}"
                     oninput="maskCpfInput(this)" inputmode="numeric" autocomplete="off">
              <div class="invalid-feedback">Informe um CPF válido.</div>
            </div>

            <div class="col-md-4 mb-3" id="div_cnpj" style="display:none;">
              <label class="form-label" for="validationCNPJ">CNPJ</label>
              <input class="form-control" maxlength="18" placeholder="__.___.___/____-__"
                     id="validationCNPJ" name="validationCNPJ" type="text"
                     value="{{ old('validationCNPJ', $fornecedor->cnpj ?? '') }}"
                     oninput="maskCnpjInput(this)" inputmode="numeric" autocomplete="off">
              <div class="invalid-feedback">Informe um CNPJ válido.</div>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationContribuinte">Contribuinte</label>
              <select class="form-select" id="validationContribuinte" name="validationContribuinte">
                <option value=""></option>
                @foreach($indicadoresIE as $ie)
                  <option value="{{ $ie->id }}"
                    @selected(old('validationContribuinte', $fornecedor->indicador_ie_fornecedor_id ?? '') == $ie->id)>
                    {{ $ie->descricao }}
                  </option>
                @endforeach
              </select>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationIE">Inscrição Estadual</label>
              <input class="form-control" id="validationIE" name="validationIE" type="text"
                     value="{{ old('validationIE', $fornecedor->inscricao_estadual ?? '') }}"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationRG">RG</label>
              <input class="form-control" id="validationRG" name="validationRG" type="text"
                     value="{{ old('validationRG', $fornecedor->rg ?? '') }}"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationOE">Órgão Emissor</label>
              <input class="form-control" id="validationOE" name="validationOE" type="text"
                     value="{{ old('validationOE', $fornecedor->orgao_emissor ?? '') }}"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Endereço</h5></div></div>

          <div class="row g-3">
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCep">CEP</label>
              <input class="form-control" id="validationCep" name="validationCep" type="text"
                     value="{{ old('validationCep', $fornecedor->cep ?? '') }}"
                     onkeyup="MaskCepForn(this)" maxlength="9" inputmode="numeric" autocomplete="postal-code">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationEnd">Endereço <span class="req">*</span></label>
              <input class="form-control" id="validationEnd" name="validationEnd" type="text"
                     value="{{ old('validationEnd', $fornecedor->endereco ?? '') }}"
                     required maxlength="300" autocomplete="address-line1">
              <div class="invalid-feedback">Informe o endereço.</div>
            </div>
            <div class="col-md-1 mb-3">
              <label class="form-label" for="validationNum">Número</label>
              <input class="form-control" id="validationNum" name="validationNum" type="text"
                     value="{{ old('validationNum', $fornecedor->numero ?? '') }}"
                     maxlength="60" autocomplete="address-line2">
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationBairro">Bairro</label>
              <input class="form-control" id="validationBairro" name="validationBairro" type="text"
                     value="{{ old('validationBairro', $fornecedor->bairro ?? '') }}"
                     maxlength="500" autocomplete="address-level3">
            </div>
            <div class="col-md-1 mb-3">
              <label class="form-label" for="validationUF">UF <span class="req">*</span></label>
              <select class="form-select" id="validationUF" name="validationUF"
                      onchange="selecionaUfCid(this)" required>
                <option value=""></option>
                @foreach($estados as $uf)
                  <option value="{{ $uf->id }}"
                    @selected(old('validationUF', $fornecedor->uf_id ?? '') == $uf->id)>
                    {{ $uf->sigla }} - {{ $uf->nome }}
                  </option>
                @endforeach
              </select>
              <div class="invalid-feedback">Selecione a UF.</div>
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCid">Cidade <span class="req">*</span></label>
              <select class="form-select" id="validationCid" name="validationCid" required>
                <option value=""></option>
                @foreach($cidades as $cid)
                  <option value="{{ $cid->cod_cidades }}"
                    @selected(old('validationCid', $fornecedor->cidade_id ?? '') == $cid->cod_cidades)>
                    {{ $cid->nome }}
                  </option>
                @endforeach
              </select>
              <div class="invalid-feedback">Selecione a cidade.</div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationCompl">Ponto de Referência</label>
              <input class="form-control" id="validationCompl" name="validationCompl" type="text"
                     value="{{ old('validationCompl', $fornecedor->complemento ?? '') }}" maxlength="500">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationdistrito">Distrito</label>
              <input class="form-control" id="validationdistrito" name="validationdistrito" type="text"
                     value="{{ old('validationdistrito', $fornecedor->distrito ?? '') }}" maxlength="500">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Contato</h5></div></div>

          <div class="row g-3 mb-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationInfoC">Nome Responsável <span class="req">*</span></label>
              <input class="form-control" id="validationInfoC" name="validationInfoC" type="text"
                     value="{{ old('validationInfoC', $fornecedor->informacao_contato ?? '') }}"
                     oninput="handleInput(event)" required maxlength="300" autocomplete="name">
              <div class="invalid-feedback">Informe o nome do responsável.</div>
            </div>

            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationTel">Telefone</label>
              <input class="form-control" id="validationTel" name="validationTel" type="text"
                     maxlength="15" placeholder="(11) 3456-7890" inputmode="tel" autocomplete="tel"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="{{ old('validationTel', $fornecedor->telefone ?? '') }}">
            </div>

            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCel">Celular</label>
              <input class="form-control" id="validationCel" name="validationCel" type="text"
                     maxlength="15" placeholder="(11) 91234-5678" inputmode="tel" autocomplete="tel-national"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="{{ old('validationCel', $fornecedor->celular ?? '') }}">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationEmail">E-mail</label>
              <input class="form-control" id="validationEmail" name="validationEmail" type="email"
                     value="{{ old('validationEmail', $fornecedor->email_principal ?? '') }}"
                     onblur="validacaoEmail(this)" maxlength="300" autocomplete="email"
                     aria-describedby="msgemail_principal">
              <small id="msgemail_principal" class="text-muted"></small>
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Contatos Adicionais</h5></div></div>

          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label class="form-label" for="validationNomeAd">Nome</label>
              <input class="form-control" id="validationNomeAd" name="validationNomeAd" type="text"
                     value="{{ old('validationNomeAd', $fornecedor->contato_adicional ?? '') }}"
                     oninput="handleInput(event)" maxlength="100">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="validationEmailAd">E-mail</label>
              <input class="form-control" id="validationEmailAd" name="validationEmailAd" type="email"
                     value="{{ old('validationEmailAd', $fornecedor->email_adicional ?? '') }}"
                     onblur="validacaoEmail(this)" maxlength="200" aria-describedby="msgemail_adicional">
              <small id="msgemail_adicional" class="text-muted"></small>
            </div>
            <div class="col-md-3">
              <label class="form-label" for="validationCelAd">Celular</label>
              <input class="form-control" id="validationCelAd" name="validationCelAd" type="text"
                     maxlength="15" placeholder="(11) 91234-5678" inputmode="tel" autocomplete="tel-national"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="{{ old('validationCelAd', $fornecedor->celular_adicional ?? '') }}">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Observações</h5></div></div>

          <div class="row g-3 mb-3">
            <div class="col-md-12">
              <textarea class="form-control" id="validationObs" name="validationObs" rows="3"
                        oninput="handleInput(event)" maxlength="500">{{ old('validationObs', $fornecedor->obs ?? '') }}</textarea>
            </div>
          </div>
        </form>

        <div class="card-footer text-end">
          <button id="btn_cadastrar_fornecedores" class="btn btn-primary" type="button"
                  onclick="salvarFornecedor(this)">Salvar</button>
          <a class="btn button-light-primary" onclick="VoltarForn()">Voltar</a>
        </div>

      </div>
    </div>
  </div>
</div>

{{-- Inicializações + máscaras locais de CPF/CNPJ --}}
<script>
  // Máscara CPF/CNPJ locais (independentes do arquivo JS geral)
  function maskCPF(value) {
    value = (value || '').replace(/\D/g, '').slice(0,11);
    return value
      .replace(/^(\d{3})(\d)/, '$1.$2')
      .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
  }
  function maskCNPJ(value) {
    value = (value || '').replace(/\D/g, '').slice(0,14);
    return value
      .replace(/^(\d{2})(\d)/, '$1.$2')
      .replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/^(\d{2})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3/$4')
      .replace(/^(\d{2})\.(\d{3})\.(\d{3})\/(\d{4})(\d)/, '$1.$2.$3/$4-$5');
  }
  function maskCpfInput(el)  { el.value = maskCPF(el.value); }
  function maskCnpjInput(el) { el.value = maskCNPJ(el.value); }

  document.addEventListener('DOMContentLoaded', function () {
    var tp = "{{ $tpPessoa }}";
    if (tp) { ModuloTp_Pessoa(tp); } else { $('#div_cpf, #div_cnpj').hide(); }

    @if($isEdit)
      // IDs resolvidos (vêm do controller como uf_id / cidade_id)
      const ufVal  = "{{ old('validationUF', $fornecedor->uf_id ?? '') }}";
      const cidVal = "{{ old('validationCid', $fornecedor->cidade_id ?? '') }}";
      if (ufVal) {
        $('#validationUF').val(ufVal);
        selecionaUfCid(function () {
          if (cidVal) $('#validationCid').val(cidVal).trigger('change');
        });
      }

      // Aplica máscaras visuais aos valores existentes
      var cpfEl  = document.getElementById('validationCPF');
      var cnpjEl = document.getElementById('validationCNPJ');
      if (cpfEl  && cpfEl.value)  { cpfEl.value  = maskCPF(cpfEl.value); }
      if (cnpjEl && cnpjEl.value) { cnpjEl.value = maskCNPJ(cnpjEl.value); }

      ['#validationTel', '#validationCel', '#validationCelAd'].forEach(function(sel){
        var el = document.querySelector(sel);
        if (el && el.value && typeof window.phoneMask === 'function') {
          el.value = window.phoneMask(el.value);
        }
      });
    @endif

    // Liga as máscaras ao digitar (caso venha sem os oninput por cache do navegador)
    $('#validationCPF').on('input', function(){ this.value = maskCPF(this.value); });
    $('#validationCNPJ').on('input', function(){ this.value = maskCNPJ(this.value); });
  });

  // Rotas para o JS
  window.SC_ROUTES = Object.assign({}, window.SC_ROUTES, {
    fornecedoresStoreUrl:    @json(route('fornecedores.store')),
    fornecedoresUpdateUrl:   @json($isEdit ? route('fornecedores.update', ['id' => $fornecedor->id]) : null),
    fornecedoresUfCidadeUrl: @json(route('supplychain.pegar_uf_cidade')),
  });
</script>
