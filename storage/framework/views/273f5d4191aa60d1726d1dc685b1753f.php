<?php
    $isEdit   = isset($fornecedor);
    $tpPessoa = old('validationTipo_pessoa', $fornecedor->tipo_fornecedor_id ?? '');
?>

<div class="cad_forn">
  
  <div class="page-header mb-3">
    <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
      <div class="d-flex align-items-center gap-3">
        <div class="ph-icon d-none d-sm-inline-flex me-2">
          <i class="fa-solid fa-people-group"></i>
        </div>
        <div>
          <h1 class="page-title mb-0"><?php echo e($isEdit ? 'Editar Fornecedor' : 'Cadastrar Fornecedor'); ?></h1>
          <div class="page-subtitle text-muted small">Cadastre, consulte e gerencie seus fornecedores.</div>
        </div>
      </div>

      <nav aria-label="breadcrumb" class="ms-auto">
        <ol class="breadcrumb mb-0 small">
          <li class="breadcrumb-item"><a href="<?php echo e(url('/')); ?>" class="text-decoration-none">Supply Chain</a></li>
          <li class="breadcrumb-item"><a href="javascript:void(0)" onclick="VoltarForn()">Fornecedores</a></li>
          <li class="breadcrumb-item active" aria-current="page"><?php echo e($isEdit ? 'Editar' : 'Cadastrar'); ?></li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="mail-body-wrapper" id="cad_ativo_imobilizado">
    <div class="card-body">
      <div class="card-wrapper border rounded-3">

        
        <form class="theme-form needs-validation"
              id="<?php echo e($isEdit ? 'formeditfornecedores' : 'fornecedores_form'); ?>"
              novalidate method="POST" enctype="multipart/form-data">
          <?php echo csrf_field(); ?>
          <?php if($isEdit): ?>
            <?php echo method_field('PUT'); ?>
            <input type="hidden" name="id"              value="<?php echo e($fornecedor->id); ?>">
            <input type="hidden" name="id_end"          value="<?php echo e($fornecedor->end_id); ?>">
            <input type="hidden" name="id_cont_forn"    value="<?php echo e($fornecedor->cont_id); ?>">
            <input type="hidden" name="id_cont_ad_forn" value="<?php echo e($fornecedor->cont_ad_id); ?>">
          <?php endif; ?>

          
          <div id="form-errors" class="mb-3"></div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Dados Cadastrais</h5></div></div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationNome">Nome <span class="req">*</span></label>
              <input class="form-control" id="validationNome" name="validationNome" type="text"
                     value="<?php echo e(old('validationNome', $fornecedor->nome ?? '')); ?>"
                     oninput="handleInput(event)" required autocomplete="name" maxlength="200">
              <div class="invalid-feedback">Informe o nome.</div>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationFantasia">Fantasia</label>
              <input class="form-control" id="validationFantasia" name="validationFantasia" type="text"
                     value="<?php echo e(old('validationFantasia', $fornecedor->nome_fantasia ?? '')); ?>"
                     oninput="handleInput(event)" maxlength="200" autocomplete="organization">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationTipo_pessoa">Tipo Pessoa <span class="req">*</span></label>
              <select class="form-select" id="validationTipo_pessoa" name="validationTipo_pessoa"
                      onchange="ModuloTp_Pessoa(this.value)" required>
                <option value=""></option>
                <?php $__currentLoopData = $tiposFornecedor; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tf): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($tf->id); ?>" <?php if($tpPessoa == $tf->id): echo 'selected'; endif; ?>><?php echo e($tf->descricao); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
              <div class="invalid-feedback">Selecione o tipo de pessoa.</div>
            </div>
          </div>

          <div class="row g-3">
            
            <div class="col-md-4 mb-3" id="div_cpf" style="display:none;">
              <label class="form-label" for="validationCPF">CPF</label>
              <input class="form-control" maxlength="14" placeholder="___.___.___-__"
                     id="validationCPF" name="validationCPF" type="text"
                     value="<?php echo e(old('validationCPF', $fornecedor->cpf ?? '')); ?>"
                     oninput="handleInput(event)" inputmode="numeric" autocomplete="off">
              <div class="invalid-feedback">Informe um CPF válido.</div>
            </div>

            <div class="col-md-4 mb-3" id="div_cnpj" style="display:none;">
              <label class="form-label" for="validationCNPJ">CNPJ</label>
              <input class="form-control" maxlength="18" placeholder="__.___.___/____-__"
                     id="validationCNPJ" name="validationCNPJ" type="text"
                     value="<?php echo e(old('validationCNPJ', $fornecedor->cnpj ?? '')); ?>"
                     oninput="handleInput(event)" inputmode="numeric" autocomplete="off">
              <div class="invalid-feedback">Informe um CNPJ válido.</div>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationContribuinte">Contribuinte</label>
              <select class="form-select" id="validationContribuinte" name="validationContribuinte">
                <option value=""></option>
                <?php $__currentLoopData = $indicadoresIE; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ie): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($ie->id); ?>"
                    <?php if(old('validationContribuinte', $fornecedor->indicador_ie_fornecedor_id ?? '') == $ie->id): echo 'selected'; endif; ?>>
                    <?php echo e($ie->descricao); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationIE">Inscrição Estadual</label>
              <input class="form-control" id="validationIE" name="validationIE" type="text"
                     value="<?php echo e(old('validationIE', $fornecedor->inscricao_estadual ?? '')); ?>"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationRG">RG</label>
              <input class="form-control" id="validationRG" name="validationRG" type="text"
                     value="<?php echo e(old('validationRG', $fornecedor->rg ?? '')); ?>"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationOE">Órgão Emissor</label>
              <input class="form-control" id="validationOE" name="validationOE" type="text"
                     value="<?php echo e(old('validationOE', $fornecedor->orgao_emissor ?? '')); ?>"
                     oninput="handleInput(event)" maxlength="50" autocomplete="off">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Endereço</h5></div></div>

          <div class="row g-3">
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCep">CEP</label>
              <input class="form-control" id="validationCep" name="validationCep" type="text"
                     value="<?php echo e(old('validationCep', $fornecedor->cep ?? '')); ?>"
                     onkeyup="MaskCepForn(this)" maxlength="9" inputmode="numeric" autocomplete="postal-code">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationEnd">Endereço <span class="req">*</span></label>
              <input class="form-control" id="validationEnd" name="validationEnd" type="text"
                     value="<?php echo e(old('validationEnd', $fornecedor->endereco ?? '')); ?>"
                     required maxlength="300" autocomplete="address-line1">
              <div class="invalid-feedback">Informe o endereço.</div>
            </div>
            <div class="col-md-1 mb-3">
              <label class="form-label" for="validationNum">Número</label>
              <input class="form-control" id="validationNum" name="validationNum" type="text"
                     value="<?php echo e(old('validationNum', $fornecedor->numero ?? '')); ?>"
                     maxlength="60" autocomplete="address-line2">
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationBairro">Bairro</label>
              <input class="form-control" id="validationBairro" name="validationBairro" type="text"
                     value="<?php echo e(old('validationBairro', $fornecedor->bairro ?? '')); ?>"
                     maxlength="500" autocomplete="address-level3">
            </div>
            <div class="col-md-1 mb-3">
              <label class="form-label" for="validationUF">UF <span class="req">*</span></label>
              <select class="form-select" id="validationUF" name="validationUF"
                      onchange="selecionaUfCid(this)" required>
                <option value=""></option>
                <?php $__currentLoopData = $estados; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $uf): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  
                  <option value="<?php echo e($uf->id); ?>"
                    <?php if(old('validationUF', $fornecedor->uf_id ?? '') == $uf->id): echo 'selected'; endif; ?>>
                    <?php echo e($uf->sigla); ?> - <?php echo e($uf->nome); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
              <div class="invalid-feedback">Selecione a UF.</div>
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCid">Cidade <span class="req">*</span></label>
              <select class="form-select" id="validationCid" name="validationCid" required>
                <option value=""></option>
                <?php $__currentLoopData = $cidades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cid): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  
                  <option value="<?php echo e($cid->cod_cidades); ?>"
                    <?php if(old('validationCid', $fornecedor->cidade_id ?? '') == $cid->cod_cidades): echo 'selected'; endif; ?>>
                    <?php echo e($cid->nome); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
              <div class="invalid-feedback">Selecione a cidade.</div>
            </div>
          </div>

          <div class="row g-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationCompl">Ponto de Referência</label>
              <input class="form-control" id="validationCompl" name="validationCompl" type="text"
                     value="<?php echo e(old('validationCompl', $fornecedor->complemento ?? '')); ?>" maxlength="500">
            </div>
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationdistrito">Distrito</label>
              <input class="form-control" id="validationdistrito" name="validationdistrito" type="text"
                     value="<?php echo e(old('validationdistrito', $fornecedor->distrito ?? '')); ?>" maxlength="500">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Contato</h5></div></div>

          <div class="row g-3 mb-3">
            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationInfoC">Nome Responsável <span class="req">*</span></label>
              <input class="form-control" id="validationInfoC" name="validationInfoC" type="text"
                     value="<?php echo e(old('validationInfoC', $fornecedor->informacao_contato ?? '')); ?>"
                     oninput="handleInput(event)" required maxlength="300" autocomplete="name">
              <div class="invalid-feedback">Informe o nome do responsável.</div>
            </div>

            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationTel">Telefone</label>
              <input class="form-control" id="validationTel" name="validationTel" type="text"
                     maxlength="15" placeholder="(11) 3456-7890" inputmode="tel" autocomplete="tel"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="<?php echo e(old('validationTel', $fornecedor->telefone ?? '')); ?>">
            </div>

            <div class="col-md-2 mb-3">
              <label class="form-label" for="validationCel">Celular</label>
              <input class="form-control" id="validationCel" name="validationCel" type="text"
                     maxlength="15" placeholder="(11) 91234-5678" inputmode="tel" autocomplete="tel-national"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="<?php echo e(old('validationCel', $fornecedor->celular ?? '')); ?>">
            </div>

            <div class="col-md-4 mb-3">
              <label class="form-label" for="validationEmail">E-mail</label>
              <input class="form-control" id="validationEmail" name="validationEmail" type="email"
                     value="<?php echo e(old('validationEmail', $fornecedor->email_principal ?? '')); ?>"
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
                     value="<?php echo e(old('validationNomeAd', $fornecedor->contato_adicional ?? '')); ?>"
                     oninput="handleInput(event)" maxlength="100">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="validationEmailAd">E-mail</label>
              <input class="form-control" id="validationEmailAd" name="validationEmailAd" type="email"
                     value="<?php echo e(old('validationEmailAd', $fornecedor->email_adicional ?? '')); ?>"
                     onblur="validacaoEmail(this)" maxlength="200" aria-describedby="msgemail_adicional">
              <small id="msgemail_adicional" class="text-muted"></small>
            </div>
            <div class="col-md-3">
              <label class="form-label" for="validationCelAd">Celular</label>
              <input class="form-control" id="validationCelAd" name="validationCelAd" type="text"
                     maxlength="15" placeholder="(11) 91234-5678" inputmode="tel" autocomplete="tel-national"
                     onkeyup="handlePhone(event)" oninput="handleInput(event)"
                     value="<?php echo e(old('validationCelAd', $fornecedor->celular_adicional ?? '')); ?>">
            </div>
          </div>

          <div class="row g-3 mb-3"><div class="card-header"><h5>Observações</h5></div></div>

          <div class="row g-3 mb-3">
            <div class="col-md-12">
              <textarea class="form-control" id="validationObs" name="validationObs" rows="3"
                        oninput="handleInput(event)" maxlength="500"><?php echo e(old('validationObs', $fornecedor->obs ?? '')); ?></textarea>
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


<script>
  document.addEventListener('DOMContentLoaded', function () {
    var tp = "<?php echo e($tpPessoa); ?>";
    if (tp) { ModuloTp_Pessoa(tp); } else { $('#div_cpf, #div_cnpj').hide(); }

    <?php if($isEdit): ?>
      // agora usamos os IDs resolvidos: uf_id e cidade_id
      const ufVal  = "<?php echo e(old('validationUF', $fornecedor->uf_id ?? '')); ?>";
      const cidVal = "<?php echo e(old('validationCid', $fornecedor->cidade_id ?? '')); ?>";
      if (ufVal) {
        $('#validationUF').val(ufVal);
        selecionaUfCid(function () {
          if (cidVal) $('#validationCid').val(cidVal).trigger('change');
        });
      }
      // aplica máscara visual aos telefones já existentes no load
      ['#validationTel', '#validationCel', '#validationCelAd'].forEach(function(sel){
        var el = document.querySelector(sel);
        if (el && el.value) { el.value = phoneMask(el.value); }
      });
    <?php endif; ?>
  });

  // Rotas para o JS
  window.SC_ROUTES = Object.assign({}, window.SC_ROUTES, {
    fornecedoresStoreUrl:    <?php echo json_encode(route('fornecedores.store'), 15, 512) ?>,
    fornecedoresUpdateUrl:   <?php echo json_encode($isEdit ? route('fornecedores.update', ['id' => $fornecedor->id]) : null, 512) ?>,
    fornecedoresUfCidadeUrl: <?php echo json_encode(route('supplychain.pegar_uf_cidade'), 15, 512) ?>,
  });
</script>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/cadastros/fornecedores/cad_fornecedores.blade.php ENDPATH**/ ?>