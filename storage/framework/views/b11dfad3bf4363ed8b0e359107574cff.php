
<div class="container-fluid">
    <div class="row project-cards">
        <div class="col-md-12 project-list">
            <div class="card">
                <div class="card-header">
                    <div class="header-top d-flex justify-content-between align-items-center">
                        <h5 class="m-0">Pedidos de Saída — Novo</h5>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        <form class="theme-form needs-validation" novalidate id="formPedidoSaida" name="formPedidoSaida"
                            method="POST" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>

                            
                            <div class="row g-3">
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saida_tpoperacao">Tipo de Operação</label>
                                    <select class="form-select" id="saida_tpoperacao" name="saida_tpoperacao" required>
                                        <option value="">Escolha</option>
                                        <option value="Venda de Produtos">Venda de Produtos</option>
                                        <option value="Remessa para conserto ou reparo">Remessa para conserto ou reparo
                                        </option>
                                        <option value="Demonstração ou exposição">Demonstração ou exposição</option>
                                        <option value="Transferência entre Filiais ou Depósitos">Transferência entre
                                            Filiais ou Depósitos</option>
                                        <option value="Remessa para consignação">Remessa para consignação</option>
                                    </select>
                                </div>

                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saida_pedsaida">N° Pedido Saída</label>
                                    <input class="form-control" id="saida_pedsaida" name="saida_pedsaida" type="text"
                                        readonly value="<?php echo e($saida); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_dtpedido">Data do Pedido</label>
                                    <input class="form-control" id="saida_dtpedido" name="saida_dtpedido" type="text"
                                        readonly value="<?php echo e(\Carbon\Carbon::now()->format('d/m/Y H:i')); ?>">
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_solicitante">Solicitante</label>
                                    <input class="form-control" id="saida_solicitante" name="saida_solicitante"
                                        type="text" readonly value="<?php echo e(auth()->user()->name ?? ''); ?>">
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="saida_ccagrupado">C.C Agrupado</label>
                                    <select class="form-select" id="saida_ccagrupado" name="saida_ccagrupado" required>
                                        <option value=""></option>
                                        <?php $__currentLoopData = $cc_agrupado; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cc): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($cc->id); ?>"><?php echo e($cc->codigo); ?> -
                                                <?php echo e($cc->nome_centro_custo); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="saida_depositos">Depósito</label>
                                    <select class="form-select" id="saida_depositos" name="saida_depositos" required>
                                        <option value=""></option>
                                        <?php $__currentLoopData = $depositos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dep): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($dep->id); ?>"><?php echo e($dep->nome); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                            </div>

                            
                            <div class="row g-3 mb-3">
                                <div class="card-header">
                                    <h5>PDV/Clientes</h5>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_pdv">Id PDV/Destino</label>
                                    <select class="form-select" id="saida_pdv" name="saida_pdv" required
                                        onchange="pegarDadosPdvGeral(this)">
                                        <option value=""></option>
                                        <?php $__currentLoopData = $clientes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pdv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($pdv->id); ?>"><?php echo e($pdv->id); ?> -
                                                <?php echo e($pdv->nome); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_pdv_cnpj">CNPJ</label>
                                    <input class="form-control" id="saida_pdv_cnpj" name="saida_pdv_cnpj"
                                        type="text">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_pdv_tipo">Tipo PDV</label>
                                    <input class="form-control" id="saida_pdv_tipo" name="saida_pdv_tipo"
                                        type="text">
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="saida_end_pdv">Endereço</label>
                                    <input class="form-control" id="saida_end_pdv" name="saida_end_pdv" type="text"
                                        readonly required>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saida_cep_pdv">CEP</label>
                                    <input class="form-control" id="saida_cep_pdv" name="saida_cep_pdv"
                                        type="text" readonly>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saida_bairro_pdv">Bairro</label>
                                    <input class="form-control" id="saida_bairro_pdv" name="saida_bairro_pdv"
                                        type="text" readonly>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saida_telefone_pdv">Telefone</label>
                                    <input class="form-control" id="saida_telefone_pdv" name="saida_telefone_pdv"
                                        type="text" readonly>
                                </div>
                            </div>

                            
                            <div class="row g-3 mb-3">
                                <div class="card-header">
                                    <h5>Fornecedor</h5>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3 mb-3">
                                    <label class="col-form-label pt-0" for="ped_forn_prod">Id Fornecedor</label>
                                    <select class="form-select" id="ped_forn_prod" name="ped_forn_prod" required
                                        onchange="pegarDadosFornGEral(this)">
                                        <option value=""></option>
                                        <?php $__currentLoopData = $fornecedores_prod; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f_prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($f_prod->id); ?>"><?php echo e($f_prod->id); ?> -
                                                <?php echo e($f_prod->nome); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="ped_nome_forn_prod">Fornecedor</label>
                                    <input class="form-control" id="ped_nome_forn_prod" name="ped_nome_forn_prod"
                                        type="text" readonly required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="ped_cnpj_prod">CNPJ</label>
                                    <input class="form-control" id="ped_cnpj_prod" name="ped_cnpj_prod"
                                        type="text" readonly required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="ped_insc_prod">Inscrição Estadual</label>
                                    <input class="form-control" id="ped_insc_prod" name="ped_insc_prod"
                                        type="text" readonly required>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="ped_end_forn_prod">Endereço</label>
                                    <input class="form-control" id="ped_end_forn_prod" name="ped_end_forn_prod"
                                        type="text" readonly required>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="ped_cep_forn_prod">CEP</label>
                                    <input class="form-control" id="ped_cep_forn_prod" name="ped_cep_forn_prod"
                                        type="text" readonly>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="ped_bairro_forn_prod">Bairro</label>
                                    <input class="form-control" id="ped_bairro_forn_prod" name="ped_bairro_forn_prod"
                                        type="text" readonly>
                                </div>
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="ped_tel_forn_prod">Telefone</label>
                                    <input class="form-control" id="ped_tel_forn_prod" name="ped_tel_forn_prod"
                                        type="text" readonly>
                                </div>
                            </div>

                            
                            <div class="row g-3 mb-3">
                                <div class="card-header">
                                    <h5>Transportadora</h5>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saida_frete">Frete</label>
                                    <select class="form-select" id="saida_frete" name="saida_frete">
                                        <option value=""></option>
                                        <option value="FOB">FOB</option>
                                        <option value="CIF">CIF</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="col-form-label pt-0" for="saida_transp">Id Transportadora</label>
                                    <select class="form-select" id="saida_transp" name="saida_transp" 
                                        onchange="pegarDadosTransp(this)">
                                        <option value=""></option>
                                        <?php $__currentLoopData = $transportadora; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $transp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($transp->id); ?>"><?php echo e($transp->id); ?> -
                                                <?php echo e($transp->nome); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                </div>
                            </div>

                            
                            <div class="row g-3 mb-2">
                                <div class="card-header d-flex align-items-center justify-content-between">
                                    <h5 class="mb-0">Produtos</h5>
                                    <button type="button" id="btnAddProduto" class="btn btn-outline-primary-2x"
                                        onclick="cart_fieldsSaida();">
                                        <i class="fas fa-plus-circle"></i> Adicionar produto
                                    </button>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saidaprodutos_0">Produto*</label>
                                    <select class="form-select" id="saidaprodutos_0" name="saidaprodutos[]"
                                        onchange="pegaDadosProdSaida(this, 0);" required>
                                        <option value="">ESCOLHA</option>
                                        <?php $__currentLoopData = $produtos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            
                                            <option value="<?php echo e($prod->id); ?>"><?php echo e($prod->sku); ?> -
                                                <?php echo e($prod->nome); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <div class="invalid-feedback">Selecione o Produto</div>
                                </div>

                                <div class="col-md-1 mb-3">
                                    <label class="form-label" for="saidaSku_0">SKU</label>
                                    <input class="form-control" id="saidaSku_0" name="saidaSku[]" type="text"
                                        readonly>
                                </div>

                                <div class="col-md-1 mb-3">
                                    <label class="form-label" for="saidaunid_0">Unid</label>
                                    <input class="form-control" id="saidaunid_0" name="saidaunid[]" type="text"
                                        readonly>
                                </div>

                                <div class="col-md-1 mb-3">
                                    <label class="form-label" for="saidaQuant_0">Qtde</label>
                                    <input class="form-control" id="saidaQuant_0" name="saidaQuant[]" type="text"
                                        onchange="updateSums();" required>
                                </div>

                                <div class="col-md-1 mb-3">
                                    <label class="form-label" for="saidaVlrUnit_0">Valor Unit</label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control" id="saidaVlrUnit_0" name="saidaVlrUnit[]"
                                            type="text" onchange="updateSums();" required>
                                    </div>
                                </div>

                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saidaVlrPRod_0">Valor dos Produtos</label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control" id="saidaVlrPRod_0" name="saidaVlrPRod[]"
                                            type="text" readonly>
                                    </div>
                                </div>

                                
                                <div class="col-md-2 mb-3 d-flex justify-content-start" style="margin:44px 0 0 0;">
                                    <div class="input-group-btn">
                                        <button class="btn btn-outline-info-2x" type="button" data-bs-toggle="modal"
                                            data-bs-target="#modal_tributos_0">
                                            <i class="fa-solid fa-ellipsis-h"></i>
                                        </button>

                                        
                                        <div id="modal_tributos_0" class="modal fade" tabindex="-1" role="dialog"
                                            aria-labelledby="titulo_modal_tributos_0" aria-hidden="true">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h4 class="modal-title" id="titulo_modal_tributos_0">Dados
                                                            Fiscais</h4>
                                                        <button class="btn-close py-0" type="button"
                                                            data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>

                                                    <div class="modal-body dark-modal">
                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidancm_0">NCM</label>
                                                                <input class="form-control" id="saidancm_0"
                                                                    name="saidancm" type="text"
                                                                    placeholder="Digite o código NCM"
                                                                    onclick="initAutocompleteNCM(0);">
                                                                <ul id="autocomplete-list_0" class="list-group"
                                                                    style="position:absolute; z-index:1000; display:none;">
                                                                </ul>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidaicmsAliq_0">Aliq
                                                                    ICMS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidaicmsAliq_0"
                                                                        name="saidaicmsAliq[]" type="text"
                                                                        onchange="updateSums();">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label"
                                                                    for="saidaicms_0">ICMS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidaicms_0"
                                                                        name="saidaicms[]" type="text">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidaipialiq_0">Aliq
                                                                    IPI</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidaipialiq_0"
                                                                        name="saidaipialiq[]" type="text">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidaipi_0">IPI</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidaipi_0"
                                                                        name="saidaipi[]" type="text">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidapisaliq_0">Aliq
                                                                    PIS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidapisaliq_0"
                                                                        name="saidapisaliq[]" type="text">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidapis_0">PIS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidapis_0"
                                                                        name="saidapis[]" type="text">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label" for="saidacofinsaliq_0">Aliq
                                                                    COFINS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidacofinsaliq_0"
                                                                        name="saidacofinsaliq[]" type="text">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label"
                                                                    for="saidaconfins_0">COFINS</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text"></span>
                                                                    <input class="form-control" id="saidaconfins_0"
                                                                        name="saidaconfins[]" type="text">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="form-label"
                                                                    for="saidavalorTotalTributos_0">Total dos
                                                                    Tributos</label>
                                                                <div class="input-group">
                                                                    <span class="input-group-text">R$</span>
                                                                    <input class="form-control"
                                                                        id="saidavalorTotalTributos_0"
                                                                        name="saidavalorTotalTributos[]"
                                                                        type="text">
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="card-footer text-end">
                                                            <button class="btn btn-primary" data-bs-dismiss="modal"
                                                                type="button">Aplicar</button>
                                                            <button class="btn button-light-primary"
                                                                data-bs-dismiss="modal"
                                                                type="button">Cancelar</button>
                                                        </div>
                                                    </div> 
                                                </div>
                                            </div>
                                        </div> 
                                    </div>
                                </div>

                                <div id="cart_fields"></div>
                                <div class="clear"></div>
                            </div>

                            
                            <div class="row">
                                <div class="card-header">
                                    <h5>Totais</h5>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saidaimp">Valor Total dos Tributos</label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control" id="saidaimp" name="saidaimp" type="text"
                                            value="0">
                                    </div>
                                </div>

                                <div class="col-md-2 mb-3">
                                    <label class="form-label" for="saidaTotalProds">Valor Total de Produtos</label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control" id="saidaTotalProds" name="saidaTotalProds"
                                            type="text" readonly>
                                    </div>
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label" for="saidaTotalVenda">Valor Total do Pedido</label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control" id="saidaTotalVenda" name="saidaTotalVenda"
                                            type="text" readonly>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="card-footer text-end">
                            <button id="btn_cadastrar_pedidoSaida" onclick="cad_pedidosSaida(this);"
                                class="btn btn-primary" type="button">
                                <span class="label">Salvar</span>
                                <span class="spinner-border spinner-border-sm ms-2 d-none" role="status"
                                    aria-hidden="true"></span>
                            </button>

                            <button type="button" class="btn button-light-primary" onclick="VoltarPedidoSaida();">
                                Voltar
                            </button>
                        </div>
                    </div> 
                </div> 
            </div>
        </div>
    </div>
</div>


<div id="tpl_options_produtos" class="d-none">
    <?php $__currentLoopData = $produtos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($prod->id); ?>"><?php echo e($prod->sku); ?> - <?php echo e($prod->nome); ?></option>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>


<script>
    window.SC_ROUTES = window.SC_ROUTES || {};
    window.SC_ROUTES.pedidosSaida = Object.assign({}, window.SC_ROUTES.pedidosSaida || {}, {
        store: <?php echo json_encode(route('sc.pedidos_saida.store'), 15, 512) ?>,
        index: <?php echo json_encode(route('sc.pedidos_saida.index'), 15, 512) ?>,
        detalhesProdutos: <?php echo json_encode(route('sc.pedidos_saida.detalhes_produtos'), 15, 512) ?> // <- usada no pegaDadosProdSaida
    });
</script>


<script>
    (function() {
        "use strict";
        const R = (window.SC_ROUTES && window.SC_ROUTES.pedidosSaida) || {};
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // util testável no console: window.setVal('campo','valor')
        window.setVal = function(id, val) {
            const el = document.getElementById(id);
            if (!el) return;
            const v = (val ?? '').toString();
            el.value = v;
            if (window.jQuery) $('#' + id).val(v);
        };

        function parseNumeroBR(str) {
            if (!str) return 0;
            let s = String(str).trim().replace(/[^\d.,-]/g, '');
            if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
            const n = Number(s);
            return Number.isFinite(n) ? n : 0;
        }

        function formatMoedaBR(valor) {
            const v = Number.isFinite(+valor) ? +valor : 0;
            return v.toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        // Totais
        window.updateSums = function() {
            let totalGeral = 0;
            document.querySelectorAll('input[name="saidaQuant[]"]').forEach((qEl) => {
                const id = (qEl.id && qEl.id.includes('_')) ? qEl.id.split('_').slice(1).join('_') : '';
                const unitEl =
                    document.getElementById('saidaVlrUnit_' + id) ||
                    qEl.closest('tr, .row, .item, .linha')?.querySelector(
                        'input[name="saidaVlrUnit[]"]');
                const totalEl =
                    document.getElementById('saidaVlrPRod_' + id) ||
                    qEl.closest('tr, .row, .item, .linha')?.querySelector(
                        'input[name="saidaVlrPRod[]"], input[name="saidaVlrProd[]"]');

                const qtd = parseNumeroBR(qEl.value);
                const unit = parseNumeroBR(unitEl?.value);
                const tot = qtd * unit;

                if (totalEl) totalEl.value = formatMoedaBR(tot);
                if (Number.isFinite(tot)) totalGeral += tot;
            });

            const tp = document.getElementById('saidaTotalProds');
            if (tp) tp.value = formatMoedaBR(totalGeral);
            const tv = document.getElementById('saidaTotalVenda');
            if (tv) tv.value = formatMoedaBR(totalGeral);
        };

        // Salvar

        window.cad_pedidosSaida = function(btn) {
            // pega contexto/rotas já injetadas
            const Rlocal = (window.SC_ROUTES && window.SC_ROUTES.pedidosSaida) || {};
            const Rstore = Rlocal.store || window.R?.store || null;

            // spinner/lock opcionais (se botão foi passado)
            const $btn = btn ? (window.jQuery ? $(btn) : null) : (window.jQuery ? $(
                '#btn_cadastrar_pedidoSaida') : null);
            const lock = () => {
                if (!$btn) return;
                $btn.prop('disabled', true);
                $btn.find('.spinner-border').removeClass('d-none');
                $btn.find('.label').text('Salvando...');
            };
            const unlock = () => {
                if (!$btn) return;
                $btn.prop('disabled', false);
                $btn.find('.spinner-border').addClass('d-none');
                $btn.find('.label').text('Salvar');
            };

            // helpers (usam os seus, com fallback)
            const _parseNumeroBR = (typeof parseNumeroBR === 'function') ?
                parseNumeroBR :
                (str) => {
                    if (!str) return 0;
                    let s = String(str).trim().replace(/[^\d.,-]/g, '');
                    if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
                    const n = Number(s);
                    return Number.isFinite(n) ? n : 0;
                };

            // valida form HTML5
            const form = document.getElementById('formPedidoSaida');
            if (!form || !form.checkValidity()) {
                if (form) form.classList.add('was-validated');
                return;
            }

            if (!Rstore) {
                if (window.Swal && Swal.fire) Swal.fire('Ops', 'Rota de gravação não configurada.', 'info');
                else alert('Rota store não configurada.');
                return;
            }

            // confirmação
            (window.Swal ? Swal.fire({
                title: 'Deseja incluir o pedido?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Salvar',
                cancelButtonText: 'Cancelar'
            }) : Promise.resolve({
                isConfirmed: true
            }))
            .then(function(res) {
                if (res && res.isConfirmed === false) return;

                // coleta itens
                const itens = [];
                const sels = document.querySelectorAll('select[name="saidaprodutos[]"]');
                const qts = document.querySelectorAll('input[name="saidaQuant[]"]');
                const vus = document.querySelectorAll('input[name="saidaVlrUnit[]"]');

                sels.forEach((sel, i) => {
                    const det_id_produtos = parseInt(sel.value, 10);
                    if (!det_id_produtos) return;
                    const det_quantidade = _parseNumeroBR(qts[i]?.value);
                    const det_vlr_uni = vus[i]?.value ||
                    ''; // mantém string; servidor normaliza
                    if (det_quantidade > 0) itens.push({
                        det_id_produtos,
                        det_quantidade,
                        det_vlr_uni
                    });
                });

                if (!itens.length) {
                    if (window.Swal) Swal.fire('Aviso',
                        'Informe ao menos 1 produto com quantidade > 0.', 'info');
                    else alert('Informe ao menos 1 produto com quantidade > 0.');
                    return;
                }

                // valida campos essenciais (client-side rápido)
                const idPdv = parseInt(document.getElementById('saida_pdv')?.value || 0, 10) || null;
                const tipoOp = document.getElementById('saida_tpoperacao')?.value || null;
                if (!idPdv) {
                    if (window.Swal) Swal.fire('Aviso', 'Selecione o PDV.', 'info');
                    else alert('Selecione o PDV.');
                    return;
                }
                if (!tipoOp) {
                    if (window.Swal) Swal.fire('Aviso', 'Informe o tipo de operação.', 'info');
                    else alert('Informe o tipo de operação.');
                    return;
                }

                // monta payload
                const payload = {
                    id_fornecedor: parseInt(document.getElementById('ped_forn_prod')?.value || 0,
                        10) || null,
                    id_centro_custo: parseInt(document.getElementById('saida_ccagrupado')?.value ||
                        0, 10) || null,
                    id_deposito: parseInt(document.getElementById('saida_depositos')?.value || 0,
                        10) || null,
                    id_pdv: idPdv,
                    id_transportadora: parseInt(document.getElementById('saida_transp')?.value || 0,
                        10) || null,
                    tipo_op: tipoOp,
                    frete: document.getElementById('saida_frete')?.value || null,
                    dt_pedido_saida: document.getElementById('saida_dtpedido')?.value || null,
                    valor_total_produtos: document.getElementById('saidaTotalProds')?.value || null,
                    valor_total_tributos: document.getElementById('saidaimp')?.value || null,
                    valor_total_pedido: document.getElementById('saidaTotalVenda')?.value || null,
                    itens
                };

                // trava UI
                lock();

                $.ajax({
                    url: Rstore,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': (typeof csrfToken !== 'undefined' && csrfToken) ?
                            csrfToken :
                            (document.querySelector('meta[name="csrf-token"]')?.getAttribute(
                                'content') || '')
                    },
                    contentType: 'application/json; charset=utf-8',
                    dataType: 'json',
                    data: JSON.stringify(payload),
                    success: function(resp) {
                        if (resp && (resp.ok || resp.success)) {
                            (window.Swal ? Swal.fire('Sucesso',
                                    'Pedido criado com sucesso!', 'success') : Promise
                                .resolve())
                            .then(() => {
                                // navegação pós-sucesso
                                if (window.recarregarPedidosSaida) {
                                    location.hash = '#pedidos_saida';
                                    window.recarregarPedidosSaida(true);
                                } else if (Rlocal.index) {
                                    location.href = Rlocal.index;
                                } else {
                                    location.reload();
                                }
                            });
                        } else {
                            unlock();
                            const msg = (resp && (resp.message || resp.error)) ||
                                'Erro ao criar o pedido.';
                            if (window.Swal) Swal.fire('Erro', msg, 'error');
                            else alert(msg);
                        }
                    },
                    error: function(xhr) {
                        unlock();
                        const msg = xhr?.responseJSON?.message ||
                            'Ocorreu um erro inesperado.';
                        if (window.Swal) Swal.fire('Erro', msg, 'error');
                        else alert(msg);
                        console.error(xhr?.responseText || xhr);
                    }
                });
            });
        };



        // Voltar
        window.VoltarPedidoSaida = function() {
            if (window.recarregarPedidosSaida) {
                location.hash = '#pedidos_saida';
                window.recarregarPedidosSaida(true);
            } else if (R.index) {
                location.href = R.index;
            } else {
                history.back();
            }
        };

        // Dados auxiliares
        window.pegaDadosProdSaida = function(el, id) {
            const prodId = $(el).val();
            if (!prodId) return;

            const url = (window.SC_ROUTES && window.SC_ROUTES.pedidosSaida && window.SC_ROUTES.pedidosSaida
                    .detalhesProdutos) ?
                window.SC_ROUTES.pedidosSaida.detalhesProdutos :
                '/supplychain/detalhes-produtos'; // fallback seguro

            $.get(url, {
                    id_produto: prodId
                })
                .done(function(resp) {
                    const d = resp && resp.data ? resp.data : resp; // aceita {data:{...}} ou {...}
                    $('#saidaSku_' + id).val(d?.sku ?? '');
                    $('#saidaQuant_' + id).val('0');
                    $('#saidaunid_' + id).val(d?.unidade_descricao ?? d?.u_com ?? '');
                    $('#saidaVlrUnit_' + id).val(d?.preco ?? '');
                    $('#saidancm_' + id).val(d?.ncm ?? d?.ncm_id ?? '');
                    if (typeof updateSums === 'function') updateSums();
                })
                .fail(function(xhr) {
                    console.error('Falha ao buscar detalhes do produto', xhr?.responseText || xhr);
                    if (window.Swal && Swal.fire) {
                        Swal.fire('Ops!', 'Não foi possível carregar os detalhes do produto.', 'error');
                    }
                });
        };

        window.pegarDadosPdvGeral = function(el) {
            const pdvId = $(el).val();
            if (!pdvId) return;
            $.get('pegar_pdv', {
                item_pdv: pdvId
            }, function(data) {
                const r = data?.dcpdv || {};
                $('#saida_pdv_cnpj').val(r.cnpj || '');
                $('#saida_pdv_tipo').val(r.tipo_pdv || '');
                $('#saida_end_pdv').val(r.logradouro || '');
                $('#saida_cep_pdv').val(r.cep || '');
                $('#saida_bairro_pdv').val(r.bairro || '');
                $('#saida_telefone_pdv').val(r.telefone || '');
            });
        };

        // usa sua rota nomeada existente
        const URL_PEGAR_FORNECEDOR = <?php echo json_encode(route('supplychain.pegar_fornecedor'), 15, 512) ?>;

        // helper
        const $form = $('#formPedidoSaida');

        function setF(id, val) {
            $form.find('#' + id).val(val ?? '').trigger('input').trigger('change');
        }

        function limparFornecedor() {
            setF('ped_nome_forn_prod', '');
            setF('ped_cnpj_prod', '');
            setF('ped_insc_prod', '');
            setF('ped_end_forn_prod', '');
            setF('ped_cep_forn_prod', '');
            setF('ped_bairro_forn_prod', '');
            setF('ped_tel_forn_prod', '');
        }

        window.pegarDadosFornGEral = function(el) {
            const id = String($(el).val() || '').trim();
            if (!id) {
                limparFornecedor();
                return;
            }

            $.ajax({
                url: URL_PEGAR_FORNECEDOR,
                type: 'GET',
                dataType: 'json',
                data: {
                    id
                }, // sua controller aceita 'id' ou 'idforn_prod'
                success: function(resp) {
                    const f = resp?.dadosFornecedor || {};
                    setF('ped_nome_forn_prod', f.nome || '');
                    setF('ped_cnpj_prod', f.cnpj || '');
                    setF('ped_insc_prod', f.inscricao_estadual || '');
                    setF('ped_end_forn_prod', f.endereco || '');
                    setF('ped_cep_forn_prod', f.cep || '');
                    setF('ped_bairro_forn_prod', f.bairro || '');
                    setF('ped_tel_forn_prod', f.telefone || '');
                },
                error: function(xhr) {
                    if (xhr.status === 422) return;
                    const msg = xhr?.responseJSON?.message || 'Erro ao consultar fornecedor.';
                    if (window.Swal) Swal.fire('Erro', msg, 'error');
                    else alert(msg);
                }
            });
        };

        // Campos dinâmicos — agora só pelo botão "Adicionar produto"
        let room = 0; // 0 já existe na tela
        window.cart_fieldsSaida = function() {
            // (opcional) evita criar várias linhas vazias: se existir um select vazio, foca nele
            const vazio = Array.from(document.querySelectorAll('select[name="saidaprodutos[]"]')).find(s => !s
                .value);
            if (vazio) {
                vazio.focus();
                return;
            }

            room++;
            const opts = document.getElementById('tpl_options_produtos')?.innerHTML?.trim() || '';
            const objTo = document.getElementById('cart_fields');
            const div = document.createElement('div');
            div.className = 'form-group removeclass' + room;

            div.innerHTML =
                '<div class="row g-3">' +
                '<div class="col-md-3 mb-3">' +
                '<label class="form-label">Produto*</label>' +
                '<select class="form-select" id="saidaprodutos_' + room + '" name="saidaprodutos[]" ' +
                'onchange="pegaDadosProdSaida(this,' + room + ')" required>' +
                '<option value="">ESCOLHA</option>' + opts +
                '</select>' +
                '</div>' +
                '<div class="col-md-1 mb-3">' +
                '<label class="form-label">SKU</label>' +
                '<input class="form-control" id="saidaSku_' + room +
                '" name="saidaSku[]" type="text" readonly>' +
                '</div>' +
                '<div class="col-md-1 mb-3">' +
                '<label class="form-label">Unid</label>' +
                '<input class="form-control" id="saidaunid_' + room +
                '" name="saidaunid[]" type="text" readonly>' +
                '</div>' +
                '<div class="col-md-1 mb-3">' +
                '<label class="form-label">Qtde</label>' +
                '<input class="form-control" id="saidaQuant_' + room +
                '" name="saidaQuant[]" type="text" onchange="updateSums();">' +
                '</div>' +
                '<div class="col-md-1 mb-3">' +
                '<label class="form-label">Valor Unit</label>' +
                '<div class="input-group"><span class="input-group-text">R$</span>' +
                '<input class="form-control" id="saidaVlrUnit_' + room +
                '" name="saidaVlrUnit[]" type="text" onchange="updateSums();">' +
                '</div>' +
                '</div>' +
                '<div class="col-md-2 mb-3">' +
                '<label class="form-label">Valor dos Produtos</label>' +
                '<div class="input-group"><span class="input-group-text">R$</span>' +
                '<input class="form-control" id="saidaVlrPRod_' + room +
                '" name="saidaVlrPRod[]" type="text" readonly>' +
                '</div>' +
                '</div>' +
                '<div class="col-md-2 mb-3 d-flex justify-content-start" style="margin:44px 0 0 0;">' +
                '<button style="margin-right:4px" class="btn btn-danger" onclick="remove_cart_fields_saida(' +
                room + ');" type="button"><i class="fas fa-trash-alt"></i></button>' +
                '<div class="input-group-btn">' +
                '<button class="btn btn-outline-info-2x" type="button" data-bs-toggle="modal" data-bs-target="#modal_tributos_' +
                room + '">' +
                '<i class="fa-solid fa-ellipsis-h"></i>' +
                '</button>' +
                '<div id="modal_tributos_' + room +
                '" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="titulo_modal_tributos_' +
                room + '" aria-hidden="true">' +
                '<div class="modal-dialog modal-lg"><div class="modal-content">' +
                '<div class="modal-header">' +
                '<h4 class="modal-title" id="titulo_modal_tributos_' + room + '">Dados Fiscais</h4>' +
                '<button class="btn-close py-0" type="button" data-bs-dismiss="modal" aria-label="Close"></button>' +
                '</div>' +
                '<div class="modal-body dark-modal">' +
                '<div class="row g-3"><div class="col-md-6 mb-3">' +
                '<label class="form-label">NCM</label>' +
                '<input class="form-control" id="saidancm_' + room +
                '" name="saidancm" type="text" placeholder="Digite o código NCM" onclick="initAutocompleteNCM(' +
                room + ');">' +
                '<ul id="autocomplete-list_' + room +
                '" class="list-group" style="position:absolute;z-index:1000;display:none;"></ul>' +
                '</div></div>' +
                '<div class="row g-3">' +
                '<div class="col-md-6 mb-3"><label class="form-label">Aliq ICMS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidaicmsAliq_' + room +
                '" name="saidaicmsAliq[]" type="text" onchange="updateSums();">' +
                '</div>' +
                '</div>' +
                '<div class="col-md-6 mb-3"><label class="form-label">ICMS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidaicms_' + room + '" name="saidaicms[]" type="text">' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="row g-3">' +
                '<div class="col-md-6 mb-3"><label class="form-label">Aliq IPI</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidaipialiq_' + room +
                '" name="saidaipialiq[]" type="text">' +
                '</div>' +
                '</div>' +
                '<div class="col-md-6 mb-3"><label class="form-label">IPI</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidaipi_' + room + '" name="saidaipi[]" type="text">' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="row g-3">' +
                '<div class="col-md-6 mb-3"><label class="form-label">Aliq PIS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidapisaliq_' + room +
                '" name="saidapisaliq[]" type="text">' +
                '</div>' +
                '</div>' +
                '<div class="col-md-6 mb-3"><label class="form-label">PIS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidapis_' + room + '" name="saidapis[]" type="text">' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="row g-3">' +
                '<div class="col-md-6 mb-3"><label class="form-label">Aliq COFINS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidacofinsaliq_' + room +
                '" name="saidacofinsaliq[]" type="text">' +
                '</div>' +
                '</div>' +
                '<div class="col-md-6 mb-3"><label class="form-label">COFINS</label>' +
                '<div class="input-group"><span class="input-group-text"></span>' +
                '<input class="form-control" id="saidaconfins_' + room +
                '" name="saidaconfins[]" type="text">' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="row g-3">' +
                '<div class="col-md-6 mb-3"><label class="form-label">Total dos Tributos</label>' +
                '<div class="input-group"><span class="input-group-text">R$</span>' +
                '<input class="form-control" id="saidavalorTotalTributos_' + room +
                '" name="saidavalorTotalTributos[]" type="text">' +
                '</div>' +
                '</div>' +
                '</div>' +
                '<div class="card-footer text-end">' +
                '<button class="btn btn-primary" data-bs-dismiss="modal" type="button">Aplicar</button>' +
                '<button class="btn button-light-primary" data-bs-dismiss="modal" type="button">Cancelar</button>' +
                '</div>' +
                '</div>' +
                '</div></div>' +
                '</div>' +
                '</div>' +
                '</div>' +
                '</div>';

            objTo.appendChild(div);
        };

        window.remove_cart_fields_saida = function(rid) {
            document.querySelectorAll('.removeclass' + rid).forEach(el => el.remove());
            updateSums();
        };

        // input live
        document.addEventListener('input', (e) => {
            if (e.target.matches('input[name="saidaQuant[]"], input[name="saidaVlrUnit[]"]')) updateSums();
        });

        // Fallback: garante abertura de modal para conteúdo injetado
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('[data-bs-toggle="modal"][data-bs-target]');
            if (!btn) return;
            const sel = btn.getAttribute('data-bs-target');
            const el = document.querySelector(sel);
            if (!el) return;
            if (window.bootstrap?.Modal) {
                e.preventDefault();
                bootstrap.Modal.getOrCreateInstance(el).show();
            } else if (window.jQuery) {
                e.preventDefault();
                $(el).modal('show');
            }
        });
    })();
</script>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/movimentacao/pedido_saida/cad_pedidosSaida.blade.php ENDPATH**/ ?>