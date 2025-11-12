
<div class="container-fluid">
    <div class="row project-cards">
        <div class="col-md-12 project-list">
            <div class="card">
                <div class="card-header">
                    <div class="header-top d-flex align-items-center justify-content-between">
                        <h5 class="m-0">Pedidos de Compras — Novo</h5>
                        <small class="text-muted">Preencha os campos obrigatórios (*)</small>
                    </div>
                </div>

                <div class="card-body">
                    <form class="theme-form needs-validation" id="formPedidoCompra" name="formPedidoCompra" novalidate>
                        <?php echo csrf_field(); ?>

                        
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label" for="n_ped_compra">Nº Pedido</label>
                                <input class="form-control" id="n_ped_compra" name="n_ped_compra" type="text"
                                    value="<?php echo e($venda); ?>" readonly>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="dt_ped_compra">Data do Pedido</label>
                                <input class="form-control" id="dt_ped_compra" name="dt_ped_compra" type="text"
                                    value="<?php echo e(now()->format('d-m-Y H:i')); ?>" readonly>
                            </div>

                            <div class="col-md-4">
                                <label class="col-form-label pt-0" for="tipo_compra">Tipo Compra *</label>
                                <select class="form-select" id="tipo_compra" name="tipo_compra" required>
                                    <option value="" selected hidden>Selecione...</option>
                                    <option value="consumo">Consumo</option>
                                    <option value="industrializacao">Industrialização</option>
                                    <option value="revenda">Revenda</option>
                                </select>
                                <div class="invalid-feedback">Selecione o tipo da compra.</div>
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-3">
                                <label class="form-label" for="cond_ped_compra">Condições de Pagamento</label>
                                <input class="form-control" id="cond_ped_compra" name="cond_ped_compra" type="text"
                                    placeholder="ex.: 28/56 dias">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="frete_ped_compra">Frete *</label>
                                <select class="form-select" id="frete_ped_compra" name="frete_ped_compra" required>
                                    <option value="" selected hidden>Selecione...</option>
                                    <option value="fob">FOB</option>
                                    <option value="cif">CIF</option>
                                </select>
                                <div class="invalid-feedback">Informe o tipo de frete.</div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="prazo_ped_compra">Prazo Entrega</label>
                                <input class="form-control" id="prazo_ped_compra" name="prazo_ped_compra" type="text"
                                    placeholder="ex.: 10 dias">
                            </div>
                        </div>

                        <div class="row g-3 mt-1">
                            <div class="col-md-4">
                                <label class="form-label" for="ccagrupado">C.C Agrupado *</label>
                                <select class="form-select" id="ccagrupado" name="ccagrupado" required>
                                    <option value="" selected hidden>Selecione...</option>
                                    <?php $__currentLoopData = $cc_agrupado; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($cc->id); ?>"><?php echo e($cc->codigo); ?> -
                                            <?php echo e($cc->nome_centro_custo); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <div class="invalid-feedback">Selecione o centro de custo.</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="depositos">Depósitos *</label>
                                <select class="form-select" id="depositos" name="depositos" required>
                                    <option value="" selected hidden>Selecione...</option>
                                    <?php $__currentLoopData = $depositos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dep): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($dep->id); ?>"><?php echo e($dep->nome); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <div class="invalid-feedback">Selecione o depósito.</div>
                            </div>
                        </div>

                        
                        <div class="row g-3 mt-3">
                            <div class="col-12 d-flex align-items-center justify-content-between">
                                <div class="card-header px-0">
                                    <h5>Fornecedor</h5>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="col-form-label pt-0" for="forn_prod">Fornecedor *</label>
                                <select class="form-select" id="forn_prod" name="forn_prod" required
                                    onchange="pegarDadosFornGEral(this)">
                                    <option value="" selected hidden>Selecione...</option>
                                    <?php $__currentLoopData = $fornecedores_prod; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($f->id); ?>"><?php echo e($f->id); ?> - <?php echo e($f->nome); ?>

                                        </option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                                <div class="invalid-feedback">Selecione o fornecedor.</div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label" for="nome_forn_prod">Razão Social</label>
                                <input class="form-control" id="nome_forn_prod" name="nome_forn_prod" type="text"
                                    readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="cnpj_prod">CNPJ</label>
                                <input class="form-control mascaraNumerica" id="cnpj_prod" name="cnpj_prod"
                                    type="text" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="insc_prod">Inscrição Estadual</label>
                                <input class="form-control mascaraNumerica" id="insc_prod" name="insc_prod"
                                    type="text" readonly>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="end_forn_prod">Endereço</label>
                                <input class="form-control" id="end_forn_prod" name="end_forn_prod" type="text"
                                    readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="cep_forn_prod">CEP</label>
                                <input class="form-control" id="cep_forn_prod" name="cep_forn_prod" type="text"
                                    readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="bairro_forn_prod">Bairro</label>
                                <input class="form-control" id="bairro_forn_prod" name="bairro_forn_prod"
                                    type="text" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="tel_forn_prod">Telefone</label>
                                <input class="form-control" id="tel_forn_prod" name="tel_forn_prod" type="text"
                                    readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="vendedor_prod">Vendedor</label>
                                <input class="form-control" id="vendedor_prod" name="vendedor_prod" type="text"
                                    placeholder="Contato do vendedor">
                            </div>
                        </div>

                        
                        <div class="row g-3 mt-4">
                            <div class="col-12 d-flex align-items-center justify-content-between">
                                <div class="card-header px-0">
                                    <h5>Produtos</h5>
                                </div>
                                <div>
                                    <button class="btn btn-outline-primary" type="button" id="btn-add-item">
                                        <i class="fa-solid fa-plus"></i> Adicionar produto
                                    </button>
                                </div>
                            </div>

                            
                            <div id="itens-container">
                                <div class="row g-3 item-row" data-i="0" id="item-row-0">
                                    <div class="col-md-3">
                                        <label class="form-label" for="validationprodutos_0">Produto *</label>
                                        <select class="form-select" id="validationprodutos_0"
                                            name="validationprodutos[]" onchange="pegaDadosProd(this, 0);" required>
                                            <option value="" selected hidden>Selecione...</option>
                                            <?php $__currentLoopData = $produtos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <option value="<?php echo e($prod->id); ?>"><?php echo e($prod->sku); ?> -
                                                    <?php echo e($prod->nome_descricao); ?></option>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </select>
                                        <div class="invalid-feedback">Selecione o produto.</div>
                                    </div>

                                    <div class="col-md-1">
                                        <label class="form-label" for="validationsku_0">SKU</label>
                                        <input class="form-control" id="validationsku_0" name="validationsku[]"
                                            type="text" readonly required>
                                    </div>

                                    <div class="col-md-1">
                                        <label class="form-label" for="validationunid_0">Unid</label>
                                        <input class="form-control" id="validationunid_0" name="validationunid[]"
                                            type="text" readonly required>
                                    </div>

                                    <div class="col-md-1">
                                        <label class="form-label" for="validationQuant_0">Qtde *</label>
                                        <input class="form-control" id="validationQuant_0" name="validationQuant[]"
                                            type="text" onchange="updateSums();" required>
                                        <div class="invalid-feedback">Informe a quantidade.</div>
                                    </div>

                                    <div class="col-md-1">
                                        <label class="form-label" for="validationVlr_uni_0">Valor Unit *</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input class="form-control mascaraMoeda" id="validationVlr_uni_0"
                                                name="validationVlr_uni[]" type="text"
                                                oninput="formatarMoeda(this)" onblur="finalizarMoeda(this)"
                                                onfocus="removerPrefixoMoeda(this)"
                                                onchange="updateSums(); cad_tributos_automatico(0);" required>
                                            <div class="invalid-feedback">Informe o valor unitário.</div>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label" for="validationTotal_0">Valor dos Produtos</label>
                                        <div class="input-group">
                                            <span class="input-group-text">R$</span>
                                            <input class="form-control" id="validationTotal_0"
                                                name="validationTotal[]" type="text" readonly>
                                        </div>
                                    </div>

                                    <div class="col-md-2 d-flex align-items-end gap-2">
                                        <button class="btn btn-danger btn-remove-item" type="button" data-i="0">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>

                                        <button class="btn btn-outline-info-2x btn-tributos" type="button" disabled
                                            title="Campos fiscais inativos no momento">
                                            <i class="fa-solid fa-ellipsis-h"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            
                            <div class="modal fade bd-example-modal-lg_0" tabindex="-1" role="dialog"
                                aria-labelledby="myExtraLargeModal_0" aria-hidden="true">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h4 class="modal-title" id="myExtraLargeModal_0">Dados Fiscais</h4>
                                            <button class="btn-close py-0" type="button" data-bs-dismiss="modal"
                                                aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body dark-modal">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="ncmprod_0">NCM</label>
                                                    <input class="form-control" id="ncmprod_0" name="ncmprod[]"
                                                        type="text" placeholder="Digite o código NCM"
                                                        onclick="initAutocompleteNCM(0);">
                                                    <ul id="autocomplete-list_0" class="list-group"
                                                        style="position:absolute; z-index:1000; display:none;"></ul>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="cestprod_0">CEST</label>
                                                    <input class="form-control" id="cestprod_0" name="cestprod[]"
                                                        type="text">
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-1">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="icms_prod_percent_0">ICMS
                                                        (%)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">%</span>
                                                        <input class="form-control mascaraNumerica"
                                                            id="icms_prod_percent_0" name="icms_prod_percent[]"
                                                            type="text"
                                                            onchange="updateSums(); cad_tributos_automatico(0);">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="icms_prod_0">ICMS (R$)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">R$</span>
                                                        <input class="form-control mascaraNumerica" id="icms_prod_0"
                                                            name="icms_prod[]" type="text">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-1">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="ipi_prod_percent_0">IPI (%)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">%</span>
                                                        <input class="form-control mascaraNumerica"
                                                            id="ipi_prod_percent_0" name="ipi_prod_percent[]"
                                                            type="text"
                                                            onchange="updateSums(); cad_tributos_automatico(0);">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="ipi_prod_0">IPI (R$)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">R$</span>
                                                        <input class="form-control mascaraNumerica" id="ipi_prod_0"
                                                            name="ipi_prod[]" type="text">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-1">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="pis_prod_percent_0">PIS (%)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">%</span>
                                                        <input class="form-control mascaraNumerica"
                                                            id="pis_prod_percent_0" name="pis_prod_percent[]"
                                                            type="text"
                                                            onchange="updateSums(); cad_tributos_automatico(0);">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="pis_prod_0">PIS (R$)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">R$</span>
                                                        <input class="form-control mascaraNumerica" id="pis_prod_0"
                                                            name="pis_prod[]" type="text">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-1">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="cofins_prod_percent_0">COFINS
                                                        (%)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">%</span>
                                                        <input class="form-control mascaraNumerica"
                                                            id="cofins_prod_percent_0" name="cofins_prod_percent[]"
                                                            type="text"
                                                            onchange="updateSums(); cad_tributos_automatico(0);">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="cofins_prod_0">COFINS (R$)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">R$</span>
                                                        <input class="form-control mascaraNumerica" id="cofins_prod_0"
                                                            name="cofins_prod[]" type="text">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row g-3 mt-1">
                                                <div class="col-md-6">
                                                    <label class="form-label" for="icmsst_prod_0">ICMS ST (%)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">%</span>
                                                        <input class="form-control mascaraNumerica" id="icmsst_prod_0"
                                                            name="icmsst_prod[]" type="text">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="piscoMonofasico_prod_0">PIS/COFINS
                                                        Monofásico</label>
                                                    <select class="form-select" id="piscoMonofasico_prod_0"
                                                        name="piscoMonofasico_prod[]">
                                                        <option value="">Selecione...</option>
                                                        <option value="sim">Sim</option>
                                                        <option value="nao">Não</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label" for="valorTotalTributos_0">Total
                                                        Tributos (ICMS+IPI+PIS+COFINS)</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">R$</span>
                                                        <input class="form-control mascaraNumerica"
                                                            id="valorTotalTributos_0" name="valorTotalTributos[]"
                                                            type="text">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-footer text-end">
                                            <button class="btn btn-primary" type="button" data-bs-dismiss="modal"
                                                aria-label="Close">Aplicar</button>
                                            <button class="btn button-light-primary" type="button"
                                                data-bs-dismiss="modal" aria-label="Close">Cancelar</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- TEMPLATE: nova linha de produto (usado pelo JS cart_fields) -->
                            <script type="text/x-template" id="tpl-item-produto">
  <div class="row g-3 item-row" data-i="__I__" id="item-row-__I__">
    <div class="col-md-3">
      <label class="form-label" for="validationprodutos___I__">Produto *</label>
      <select class="form-select" id="validationprodutos___I__" name="validationprodutos[]"
              onchange="pegaDadosProd(this, __I__);" required>
        <option value="" selected hidden>Selecione...</option>
        <?php $__currentLoopData = $produtos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <option value="<?php echo e($prod->id); ?>"><?php echo e($prod->sku); ?> - <?php echo e($prod->nome_descricao); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </select>
      <div class="invalid-feedback">Selecione o produto.</div>
    </div>

    <div class="col-md-1">
      <label class="form-label" for="validationsku___I__">SKU</label>
      <input class="form-control" id="validationsku___I__" name="validationsku[]" type="text" readonly required>
    </div>

    <div class="col-md-1">
      <label class="form-label" for="validationunid___I__">Unid</label>
      <input class="form-control" id="validationunid___I__" name="validationunid[]" type="text" readonly required>
    </div>

    <div class="col-md-1">
      <label class="form-label" for="validationQuant___I__">Qtde *</label>
      <input class="form-control" id="validationQuant___I__" name="validationQuant[]" type="text"
             onchange="updateSums();" required>
      <div class="invalid-feedback">Informe a quantidade.</div>
    </div>

    <div class="col-md-1">
      <label class="form-label" for="validationVlr_uni___I__">Valor Unit *</label>
      <div class="input-group">
        <span class="input-group-text">R$</span>
        <input class="form-control mascaraMoeda" id="validationVlr_uni___I__" name="validationVlr_uni[]" type="text"
               oninput="formatarMoeda(this)" onblur="finalizarMoeda(this)" onfocus="removerPrefixoMoeda(this)"
               onchange="updateSums(); cad_tributos_automatico(__I__);" required>
        <div class="invalid-feedback">Informe o valor unitário.</div>
      </div>
    </div>

    <div class="col-md-2">
      <label class="form-label" for="validationTotal___I__">Valor dos Produtos</label>
      <div class="input-group">
        <span class="input-group-text">R$</span>
        <input class="form-control" id="validationTotal___I__" name="validationTotal[]" type="text" readonly>
      </div>
    </div>

    <div class="col-md-2 d-flex align-items-end gap-2">
      <!-- Remover esta linha -->
      <button class="btn btn-danger" type="button" onclick="remove_cart_fields(__I__);">
        <i class="fas fa-trash-alt"></i>
      </button>

      <!-- Abrir modal fiscal desta linha -->
      <button class="btn btn-outline-info-2x btn-tributos" type="button" disabled
        title="Campos fiscais inativos no momento">
        <i class="fa-solid fa-ellipsis-h"></i>
      </button>
    </div>
  </div>

  <!-- Modal fiscal da linha __I__ -->
  <div class="modal fade bd-example-modal-lg___I__" tabindex="-1" role="dialog"
       aria-labelledby="myExtraLargeModal___I__" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h4 class="modal-title" id="myExtraLargeModal___I__">Dados Fiscais</h4>
          <button class="btn-close py-0" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body dark-modal">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="ncmprod___I__">NCM</label>
              <input class="form-control" id="ncmprod___I__" name="ncmprod[]" type="text"
                     placeholder="Digite o código NCM" onclick="initAutocompleteNCM(__I__);">
              <ul id="autocomplete-list___I__" class="list-group" style="position:absolute; z-index:1000; display:none;"></ul>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="cestprod___I__">CEST</label>
              <input class="form-control" id="cestprod___I__" name="cestprod[]" type="text">
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="icms_prod_percent___I__">ICMS (%)</label>
              <div class="input-group">
                <span class="input-group-text">%</span>
                <input class="form-control mascaraNumerica" id="icms_prod_percent___I__" name="icms_prod_percent[]" type="text"
                       onchange="updateSums(); cad_tributos_automatico(__I__);">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="icms_prod___I__">ICMS (R$)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input class="form-control mascaraNumerica" id="icms_prod___I__" name="icms_prod[]" type="text">
              </div>
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="ipi_prod_percent___I__">IPI (%)</label>
              <div class="input-group">
                <span class="input-group-text">%</span>
                <input class="form-control mascaraNumerica" id="ipi_prod_percent___I__" name="ipi_prod_percent[]" type="text"
                       onchange="updateSums(); cad_tributos_automatico(__I__);">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="ipi_prod___I__">IPI (R$)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input class="form-control mascaraNumerica" id="ipi_prod___I__" name="ipi_prod[]" type="text">
              </div>
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="pis_prod_percent___I__">PIS (%)</label>
              <div class="input-group">
                <span class="input-group-text">%</span>
                <input class="form-control mascaraNumerica" id="pis_prod_percent___I__" name="pis_prod_percent[]" type="text"
                       onchange="updateSums(); cad_tributos_automatico(__I__);">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="pis_prod___I__">PIS (R$)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input class="form-control mascaraNumerica" id="pis_prod___I__" name="pis_prod[]" type="text">
              </div>
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="cofins_prod_percent___I__">COFINS (%)</label>
              <div class="input-group">
                <span class="input-group-text">%</span>
                <input class="form-control mascaraNumerica" id="cofins_prod_percent___I__" name="cofins_prod_percent[]" type="text"
                       onchange="updateSums(); cad_tributos_automatico(__I__);">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="cofins_prod___I__">COFINS (R$)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input class="form-control mascaraNumerica" id="cofins_prod___I__" name="cofins_prod[]" type="text">
              </div>
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-md-6">
              <label class="form-label" for="icmsst_prod___I__">ICMS ST (%)</label>
              <div class="input-group">
                <span class="input-group-text">%</span>
                <input class="form-control mascaraNumerica" id="icmsst_prod___I__" name="icmsst_prod[]" type="text">
              </div>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="piscoMonofasico_prod___I__">PIS/COFINS Monofásico</label>
              <select class="form-select" id="piscoMonofasico_prod___I__" name="piscoMonofasico_prod[]">
                <option value="">Selecione...</option>
                <option value="sim">Sim</option>
                <option value="nao">Não</option>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label" for="valorTotalTributos___I__">Total Tributos (ICMS+IPI+PIS+COFINS)</label>
              <div class="input-group">
                <span class="input-group-text">R$</span>
                <input class="form-control mascaraNumerica" id="valorTotalTributos___I__" name="valorTotalTributos[]" type="text">
              </div>
            </div>
          </div>
        </div>

        <div class="card-footer text-end">
          <button class="btn btn-primary" type="button" data-bs-dismiss="modal" aria-label="Close">Aplicar</button>
          <button class="btn button-light-primary" type="button" data-bs-dismiss="modal" aria-label="Close">Cancelar</button>
        </div>
      </div>
    </div>
  </div>
</script>

                        </div>

                        
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card-header px-0">
                                    <h5>Totais</h5>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label" for="validationNitens">Nº de Itens</label>
                                <input class="form-control" id="validationNitens" name="validationNitens"
                                    type="text" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="validationSomaQtdes">Soma de Qtdes</label>
                                <input class="form-control" id="validationSomaQtdes" name="validationSomaQtdes"
                                    type="text" readonly>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="validationimp">Total Tributos</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input class="form-control" id="validationimp" name="validationimp"
                                        type="text" value="0">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label" for="validationTotalProds">Total Produtos</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input class="form-control" id="validationTotalProds" name="validationTotalProds"
                                        type="text" readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="validationTotalVenda">Total do Pedido</label>
                                <div class="input-group">
                                    <span class="input-group-text">R$</span>
                                    <input class="form-control" id="validationTotalVenda" name="validationTotalVenda"
                                        type="text" readonly>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="card-footer text-end">
                    <button id="btn_cadastrar_pedidoCompra" class="btn btn-primary" type="button"
                        onclick="cad_pedidosComprateste(this);">Salvar</button>
                    <a class="btn button-light-primary" href="javascript:void(0);"
                        onclick="VoltarPedidoCompraTeste();">Voltar</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/movimentacao/pedido_compra/cad_pedidosCompra.blade.php ENDPATH**/ ?>