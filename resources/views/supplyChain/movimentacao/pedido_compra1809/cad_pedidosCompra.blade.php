 <div class="container-fluid">
     <div class="row project-cards">
         <div class="col-md-12 project-list">
             <div class="card">
                 <div class="card-header">
                     <div class="header-top">
                         <h5 class="m-0">Pedidos de Compras</h5>
                     </div>
                 </div>
                 <div class="card-body">
                     <div class="row g-3">
                         <form class="theme-form needs-validation" novalidate="" id="formPedidoCompra"
                             name="formPedidoCompra" method="POST" enctype="multipart/form-data">
                             <div class="row g-3">
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="n_ped_compra">N° Pedido Compra</label>
                                     <input class="form-control" id="n_ped_compra" readonly name="n_ped_compra"
                                         type="text" required="" value="{{ $venda }}">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="dt_ped_compra">Data do Pedido</label>
                                     <input class="form-control" id="dt_ped_compra" name="dt_ped_compra" readonly
                                         type="text" value="<?php echo date('d-m-Y H:i'); ?>">
                                 </div>
                                 <div class="col-md-4 mb-3">
                                     <label class="col-form-label pt-0" for="tipo_compra">Tipo Compra</label>
                                     <select class="form-select" id="tipo_compra" name="tipo_compra" required="">
                                         <option value=""></option>
                                         <option value="consumo">Consumo</option>
                                         <option value="industrializacao">Industrialização</option>
                                         <option value="revenda">Revenda</option>
                                     </select>
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="cond_ped_compra">Condições de Pagamento</label>
                                     <input class="form-control" id="cond_ped_compra" name="cond_ped_compra"
                                         type="text">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="frete_ped_compra">Frete</label>
                                     <select class="form-select" id="frete_ped_compra" name="frete_ped_compra"
                                         required="">
                                         <option value=""></option>
                                         <option value="fob">FOB</option>
                                         <option value="cif">CIF</option>
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="prazo_ped_compra">Prazo Entrega</label>
                                     <input class="form-control" id="prazo_ped_compra" name="prazo_ped_compra"
                                         type="text">
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="ccagrupado">C.C Agrupado</label>
                                     <select class="form-select" id="ccagrupado" name="ccagrupado" required="">
                                         <option value=""></option>
                                         @foreach ($cc_agrupado as $cc)
                                             <option value="{{ $cc->id }}">{{ $cc->codigo }} -
                                                 {{ $cc->nome_centro_custo }}</option>
                                         @endforeach
                                     </select>
                                     </select>
                                 </div>
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="depositos">Dépositos</label>
                                     <select class="form-select" id="depositos" name="depositos" required="">
                                        <option value="0"></option>
                                        <option value="1">Matéria Prima</option> 
                                        <option value="2">Revenda</option>  
                                        <option value="3">Consumo</option> 
                                     </select>
                                     </select>
                                 </div>

                             </div>
                             <div class="row g-3 mb-3">
                                 <div class="card-header">
                                     <h5>Fornecedor</h5>
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <label class="col-form-label pt-0" for="forn_prod">Id Fornecedor</label>
                                     <select class="form-select" id="forn_prod" name="forn_prod" required=""
                                         onchange="pegarDadosFornGEral(this)">
                                         <option value=""></option>
                                         @foreach ($fornecedores_prod as $f_prod)
                                             <option value="{{ $f_prod->id }}">{{ $f_prod->id }} -
                                                 {{ $f_prod->nome }}</option>
                                         @endforeach
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="nome_forn_prod">Fornecedor</label>
                                     <input class="form-control" id="nome_forn_prod" name="nome_forn_prod"
                                         type="text" readonly required="">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="cnpj_prod">CNPJ</label>
                                     <input class="form-control mascaraNumerica" id="cnpj_prod" name="cnpj_prod"
                                         type="text" readonly required="">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="insc_prod">Inscrição Estadual</label>
                                     <input class="form-control mascaraNumerica" id="insc_prod" name="insc_prod"
                                         type="text" readonly required="">
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="end_forn_prod">Endereço</label>
                                     <input class="form-control" id="end_forn_prod" name="end_forn_prod"
                                         type="text" readonly required="">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="cep_forn_prod">Cep</label>
                                     <input class="form-control" id="cep_forn_prod" name="cep_forn_prod"
                                         type="text" readonly>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="bairro_forn_prod">Bairro</label>
                                     <input class="form-control" id="bairro_forn_prod" name="bairro_forn_prod"
                                         type="text" readonly>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="tel_forn_prod">Telefone</label>
                                     <input class="form-control" id="tel_forn_prod" name="tel_forn_prod"
                                         type="text" readonly>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="vendedor_prod">Vendedor</label>
                                     <input class="form-control" id="vendedor_prod" name="vendedor_prod"
                                         type="text">
                                 </div>
                             </div>
                             <div class="row g-3 mb-3">
                                 <div class="card-header">
                                     <h5>Produtos</h5>
                                 </div>
                             </div>

                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="validationprodutos">Produto*</label>
                                     <select class="form-select" id="validationprodutos_0"
                                         name="validationprodutos[]" onchange="pegaDadosProd(this, 0); cart_fields();"
                                         required="">
                                         <option value="">ESCOLHA</option>
                                         @foreach ($produtos as $prod)
                                             <option value="{{ $prod->id }}">{{ $prod->sku }} -
                                                 {{ $prod->nome_descricao }}</option>
                                         @endforeach
                                     </select>
                                     <div class="invalid-feedback">Selecione o Produto</div>
                                 </div>
                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationsku">SKU</label>
                                     <input class="form-control" id="validationsku_0" readonly name="validationsku[]"
                                         type="text" required="">
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationunid">Unid</label>
                                     <input class="form-control" id="validationunid_0" readonly
                                         name="validationunid[]" type="text" required="">
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationQuant">Qtde</label>
                                     <input class="form-control" id="validationQuant_0" name="validationQuant[]"
                                         type="text" onchange="updateSums();" required="">
                                 </div>
                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationQuant">Valor Unit</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control mascaraMoeda" id="validationVlr_uni_0"
                                             name="validationVlr_uni[]" type="text" oninput="formatarMoeda(this)"
                                             onblur="finalizarMoeda(this)" onfocus="removerPrefixoMoeda(this)"
                                             onchange="updateSums(); cad_tributos_automatico(0);" required="">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationTotal">Valor dos Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotal_0" readonly
                                             name="validationTotal[]" type="text" oninput="handleInput(event)">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3 d-flex justify-content-start" style="margin: 44px 0px 0px 0px;">

                                     <div class="input-group-btn">
                                         <button class="btn btn-outline-info-2x" type="button"
                                             data-bs-toggle="modal" data-bs-target=".bd-example-modal-lg_0"
                                             onclick="cad_tributos_automatico(0);"><i
                                                 class="fa-solid fa-ellipsis-h"></i></button>
                                         <div class="modal fade bd-example-modal-lg_0" tabindex="-1" role="dialog"
                                             aria-labelledby="myExtraLargeModal_0" aria-hidden="true">
                                             <div class="modal-dialog modal-lg">
                                                 <div class="modal-content">
                                                     <div class="modal-header">
                                                         <h4 class="modal-title" id="myExtraLargeModal">Dados Fiscais
                                                         </h4>
                                                         <button class="btn-close py-0" type="button"
                                                             data-bs-dismiss="modal" aria-label="Close"></button>
                                                     </div>
                                                     <div class="modal-body dark-modal">
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="ncmprod">NCM</label>
                                                                 <input class="form-control" id="ncmprod_0"
                                                                     name="ncmprod" type="text"
                                                                     placeholder="Digite o código NCM"
                                                                     onclick="initAutocompleteNCM(0);"
                                                                     data-bs-original-title="" title="">
                                                                 <ul id="autocomplete-list_0" class="list-group"
                                                                     style="position: absolute; z-index: 1000; display: none;">
                                                                 </ul>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="cestprod">CEST</label>
                                                                 <input class="form-control" id="cestprod_0"
                                                                     name="cestprod[]" type="text">
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="icms_prod_percent">ICMS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">%</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="icms_prod_percent_0"
                                                                         name="icms_prod_percent[]" type="text"
                                                                         onchange="updateSums(); cad_tributos_automatico(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="icms_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="icms_prod_0" name="icms_prod[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="ipi_prod_percent">IPI</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">%</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="ipi_prod_percent_0"
                                                                         name="ipi_prod_percent[]" type="text"
                                                                         onchange="updateSums(); cad_tributos_automatico(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="ipi_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="ipi_prod_0" name="ipi_prod[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="pis_prod_percent">PIS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">%</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="pis_prod_percent_0"
                                                                         name="pis_prod_percent[]" type="text"
                                                                         onchange="updateSums(); cad_tributos_automatico(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="pis_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="pis_prod_0" name="pis_prod[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="cofins_prod_percent">COFINS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">%</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="cofins_prod_percent_0"
                                                                         name="cofins_prod_percent[]" type="text"
                                                                         onchange="updateSums(); cad_tributos_automatico(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="cofins_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="cofins_prod_0" name="cofins_prod[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="icmsst_prod">ICMS
                                                                     ST</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">%</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="icmsst_prod_0" name="icmsst_prod[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="piscoMonofasico_prod">PISCO
                                                                     MONOFÁSICO</label>
                                                                 <select class="form-select"
                                                                     id="piscoMonofasico_prod_0"
                                                                     name="piscoMonofasico_prod[]">
                                                                     <option value="">ESCOLHA</option>
                                                                     <option value="sim">Sim</option>
                                                                     <option value="nao">Nao</option>
                                                                 </select>
                                                             </div>

                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="valorTotalTributos">Total dos Tributos
                                                                     (ICMS+IPI+PIS+COFINS)</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="valorTotalTributos_0"
                                                                         name="valorTotalTributos[]" type="text">
                                                                 </div>
                                                             </div>

                                                         </div>
                                                         <div class="card-footer text-end">
                                                             <button id="btn_modal_aplicar" class="btn btn-primary"
                                                                 data-bs-dismiss="modal" aria-label="Close"
                                                                 type="button">Aplicar</button>
                                                             <button id="btn_modal_cancelar" data-bs-dismiss="modal"
                                                                 aria-label="Close" class="btn button-light-primary"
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
                                     <label class="form-label" for="validationNitens">N° de itens</label>
                                     <input class="form-control" id="validationNitens" name="validationNitens"
                                         type="text" readonly>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationSomaQtdes">Soma de Qtdes</label>
                                     <input class="form-control" id="validationSomaQtdes" name="validationSomaQtdes"
                                         type="text" maxlength="15" readonly>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationimp">Valor Total dos Tributos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationimp" name="validationimp"
                                             type="text" value="0">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationTotalProds">Valor Total de
                                         Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotalProds"
                                             name="validationTotalProds" type="text" readonly>
                                     </div>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="validationTotalVenda"> Valor Total do
                                         Pedido</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotalVenda"
                                             name="validationTotalVenda" type="text" readonly>
                                     </div>
                                 </div>
                             </div>

                         </form>

                         <div class="card-footer text-end">
                             <button id="btn_cadastrar_pedidoCompra" onclick="cad_pedidosComprateste(this);"
                                 class="btn btn-primary" type="submit">Salvar</button>
                             <a onclick="VoltarPedidoCompra();" class="btn button-light-primary">Voltar</a>
                         </div>

                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>

 <script>
     function pegaDadosProd(element, id) {

         // console.log($(element).val());

         var prod_sel = $(element).val();

         $('#validationTotal_' + id).val("R$ 0.00");
         $.ajax({
             'processing': true,
             'serverSide': false,
             type: "GET",
             data: {
                 item_produto: prod_sel
             },
             url: "detalhes_produtos",
             success: function(data) {

                 //alert(data.pis);

                 $('#validationsku_' + id).val(data.sku);
                 $('#validationQuant_' + id).val('0');
                 $('#validationunid_' + id).val(data.unidade_descricao);
                 $('#validationVlr_uni_' + id).val(data.preco);
                 $('#ncmprod_' + id).val(data.ncm);
                 $('#cestprod_' + id).val(data.cest);
                 $('#valor_prod_' + id).val(data.preco);
                 $('#icms_prod_percent_' + id).val(data.icms);
                 $('#ipi_prod_percent_' + id).val(data.ipi);
                 $('#pis_prod_percent_' + id).val(data.pis);
                 $('#cofins_prod_percent_' + id).val(data.cofins);
                 $('#icmsst_prod_' + id).val(data.icms_st);
                 $('#piscoMonofasico_prod_' + id).val(data.pisco_monofasico);
             }
         });
     }

     var room = 1;

     function cart_fields() {
         room++;
         var objTo = document.getElementById("cart_fields");
         var divtest = document.createElement("div");
         divtest.setAttribute("class", "form-group removeclass" + room);
         var rdiv = "removeclass" + room;
         divtest.innerHTML =
             '<div class="row g-3">' +
             '<div class="col-md-3 mb-3">' +
             '<label class="form-label" for="validationProd">Produto*</label>' +
             '<select class="form-select" id="validationprodutos_' + room +
             '" name="validationprodutos[]" onchange="pegaDadosProd(this, ' + room + '); cart_fields();">' +
             '<option value="0">ESCOLHA</option>' +
             '@foreach ($produtos as $prod)<option value="{{ $prod->id }}">{{ $prod->sku }} - {{ $prod->nome_descricao }}</option>@endforeach' +
             '</select>' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="validationsku">SKU</label>' +
             '<input class="form-control" id="validationsku_' + room +
             '" disabled="disabled" name="validationsku[]" type="text">' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="validationunid">Unid</label>' +
             '<input class="form-control" id="validationunid_' + room +
             '" readonly name="validationunid[]" type="text" >' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="validationQuant">Qtde</label>' +
             '<input class="form-control" id="validationQuant_' + room +
             '" onchange="updateSums()" name="validationQuant[]" type="text" >' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="validationQuant">Valor Unit</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control" id="validationVlr_uni_' + room +
             '" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');" oninput="formatarMoeda(this)" onblur="finalizarMoeda(this)"  onfocus="removerPrefixoMoeda(this)" name="validationVlr_uni[]" type="text">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-2 mb-3">' +
             '<label class="form-label" for="validationTotal">Valor dos Produtos</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control" id="validationTotal_' + room +
             '" disabled="disabled" name="validationTotal[]" type="text">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-2 mb-3 d-flex justify-content-start" style="margin: 44px 0px 0px 0px;">' +
             '<button style="margin-right: 4px; !important" class="btn btn-danger" onclick="remove_cart_fields(' + room +
             ');" type="button"><i class="fas fa-trash-alt"></i></button>' +
             '<div class="input-group-btn">' +
             '<button class="btn btn-outline-info-2x"  type="button" data-bs-toggle="modal" data-bs-target=".bd-example-modal-lg_' +
             room + '" onclick="cad_tributos_automatico(' + room +
             ');"><i class="fa-solid fa-ellipsis-h"></i></button>' +
             '<div class="modal fade bd-example-modal-lg_' + room +
             '" tabindex="-1" role="dialog" aria-labelledby="myExtraLargeModal_' + room + '" aria-hidden="true">' +
             '<div class="modal-dialog modal-lg">' +
             '<div class="modal-content">' +
             '<div class="modal-header"> ' +
             '<h4 class="modal-title" id="myExtraLargeModal_' + room + '">Dados Fiscais</h4>' +
             '<button class="btn-close py-0" type="button" data-bs-dismiss="modal" aria-label="Close"></button>' +
             '</div>' +
             '<div class="modal-body dark-modal">' +
             '<form class="theme-form needs-validation" novalidate="" id="formfiscais" name="formfiscais" method="POST" enctype="multipart/form-data">' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="ncmprod">NCM</label>' +
             '<input class="form-control" id="ncmprod_' + room +
             '" name="ncmprod" type="text" placeholder="Digite o código NCM" onclick="initAutocompleteNCM(' + room +
             ');" data-bs-original-title="" title="" >' +
             '<ul id="autocomplete-list_' + room + '" class="list-group"' +
             'style="position: absolute; z-index: 1000; display: none;"></ul>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="cestprod">CEST</label>  ' +
             '<input class="form-control" id="cestprod_' + room + '" name="cestprod[]" type="text" >' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="icms_prod_percent">ICMS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="icms_prod_percent_' + room +
             '" name="icms_prod_percent[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="icms_prod"></label> ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="icms_prod_' + room +
             '" name="icms_prod[]" type="text" > ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="ipi_prod_percent">%IPI</label>  ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="ipi_prod_percent_' + room +
             '" name="ipi_prod_percent[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">  ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="ipi_prod"></label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="ipi_prod_' + room +
             '" name="ipi_prod[]" type="text" >   ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="pis_prod_percent">%PIS</label>  ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="pis_prod_percent_' + room +
             '" name="pis_prod_percent[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">  ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="pis_prod"></label>   ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="pis_prod_' + room +
             '" name="pis_prod[]" type="text" >   ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="cofins_prod_percent">%COFINS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="cofins_prod_percent_' + room +
             '" name="cofins_prod_percent[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="cofins_prod"></label> ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="cofins_prod_' + room +
             '" name="cofins_prod[]" type="text" > ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="icmsst_prod">ICMS ST</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="icmsst_prod_' + room +
             '" name="icmsst_prod[]" type="text" > ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="piscoMonofasico_prod">PISCO MONOFÁSICO</label>' +
             '<select class="form-select" id="piscoMonofasico_prod_' + room + '" name="piscoMonofasico_prod[]">' +
             '<option value="">ESCOLHA</option>' +
             '<option value="sim">Sim</option>' +
             '<option value="nao">Nao</option>' +
             '</select>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="valorTotalTributos">Total dos Tributos (ICMS+IPI+PIS+COFINS) </label>' +
             '<input class="form-control mascaraNumerica" id="valorTotalTributos_' + room +
             '" name="valorTotalTributos[]" type="text" >  ' +
             '</div>' +
             '</div>' +
             '<div class="card-footer text-end">' +
             '<button id="btn_modal_aplicar" class="btn btn-primary" data-bs-dismiss="modal"  aria-label="Close" type="button">Aplicar</button>' +
             '<button id="btn_modal_cancelar"  data-bs-dismiss="modal"  aria-label="Close" class="btn button-light-primary" type="button">Cancelar</button>' +
             '</div>' +
             '</form> ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '</div>' +
             '</div>' +
             '</div>' +


             '</div>';

         objTo.appendChild(divtest);
         updateSums(); //atualiza
     }

     function remove_cart_fields(rid) {
         $(".removeclass" + rid).remove();
         updateSums();
     }

     function calculateTotal(id) {

         var quantity = document.getElementById("validationQuant_" + id).value;
         var unitPrice = document.getElementById("validationVlr_uni_" + id).value;

         quantity = formataNumero(quantity);
         unitPrice = formataNumero(unitPrice);

         var total = quantity * unitPrice;
         document.getElementById("validationTotal_" + id).value = total.toFixed(2);

         updateSums(); // Atualiza os totais gerais
     }

     document.addEventListener("input", function(event) {
         updateSums();
     });

     function updateSums() {

         // Contar todas as linhas
         var allQuantities = document.querySelectorAll("[id^=validationQuant_]");
         document.getElementById("validationNitens").value = allQuantities.length;

         // Somar quantidades
         var sumQuantities = 0;
         allQuantities.forEach(input => {
             sumQuantities += parseFloat(input.value) || 0;
         });
         document.getElementById("validationSomaQtdes").value = sumQuantities;

         let sumTotal = 0;
         $('[id^="validationTotal_"]').each(function() {

             let valorteste = parseFloat($(this).val().replace(',', '.')) || 0;
             console.log(valorteste);
             sumTotal += valorteste;
         });

         document.getElementById("validationTotalProds").value = sumTotal;


         /*
                         validationimp
                         validationTotalProds*/
     }


     function formataNumero(value) {
         return parseFloat(
             value.replace(/\s/g, '')
             .replace('R$', '')
             .replace('.', '')
             .replace(',', '.')
         ) || 0;
     }

     document.addEventListener("DOMContentLoaded", function() {
         atualizarTodosTotais();
     });

     // pega o evento das quantidades
     document.addEventListener("input", function(event) {
         if (event.target.matches("[id^='validationQuant_'], [id^='validationVlr_uni_']")) {
             calcularTotalItem(event.target);
         }
     });

     function calcularTotalItem(element) {
         let index = element.id.match(/\d+$/)[0];

         let quantidade = document.getElementById(`validationQuant_${index}`);
         let valorUnitario = document.getElementById(`validationVlr_uni_${index}`);
         let total = document.getElementById(`validationTotal_${index}`);

         let qtd = parseFloat(quantidade.value) || 0;
         let vlr = parseFloat(valorUnitario.value.replace(',', '.')) || 0;

         //console.log(vlr)

         let resultado = qtd * vlr;
         total.value = resultado;
     }

     function atualizarTodosTotais() {
         document.querySelectorAll("[id^='validationQuant_']").forEach(quantidade => {
             calcularTotalItem(quantidade);
         });
     }


     function limparCampos(element) {
         document.getElementById(`validationTotal_${index}`).value = "";
     }


     //* UID Autocomplet*// validationLote_0
     document.addEventListener("DOMContentLoaded", function() {
         const loteInputs = document.querySelectorAll(
         "[id^='validationLote_']"); // Seleciona todos os inputs que começam com 'validationLote_'

         async function fetchLoteData() {
             try {
                 const response = await fetch("https://www.geckobrasil.com/api/dispositivos-livres.php", {
                     method: "POST",
                     headers: {
                         "Content-Type": "application/json"
                     }
                 });
                 const data = await response.json();
                 console.log("Resposta do servidor:", data);
                 if (!Array.isArray(data)) throw new Error("Dados inválidos");
                 return data;
             } catch (error) {
                 console.error("Erro ao buscar dados:", error);
                 return [];
             }
         }

         function criarLista(id) {
             let lista = document.createElement("ul");
             lista.classList.add("autocomplete-list_" + id, "list-group");
             lista.setAttribute("id", `lote-autocomplete-list_${id}`);
             document.body.appendChild(lista);
             return lista;
         }

         loteInputs.forEach(input => {
             const inputId = input.id.split("_")[1]; // Obtém o índice do input
             let loteList = criarLista(inputId);

             async function mostrarLote() {
                 const query = input.value.trim();
                 if (query.length === 0) {
                     loteList.innerHTML = "";
                     loteList.style.display = "none";
                     return;
                 }

                 const loteData = await fetchLoteData();

                 const filteredData = loteData.filter(item =>
                     item.numero && item.numero.includes(query) ||
                     item.tipo && item.tipo.toLowerCase().includes(query.toLowerCase())
                 );

                 loteList.innerHTML = "";
                 if (filteredData.length === 0) {
                     loteList.style.display = "none";
                     return;
                 }

                 filteredData.forEach(item => {
                     const listItem = document.createElement("li");
                     listItem.classList.add("list-group-item");
                     listItem.style.cursor = "pointer";
                     listItem.textContent = `${item.numero}`;

                     listItem.addEventListener("click", function() {
                         input.value = `${item.numero}`;
                         loteList.style.display = "none";
                     });

                     loteList.appendChild(listItem);
                 });

                 let rect = input.getBoundingClientRect();
                 loteList.style.position = "absolute";
                 loteList.style.left = `${rect.left}px`;
                 loteList.style.top = `${rect.bottom + window.scrollY}px`;
                 loteList.style.display = "block";
             }

             input.addEventListener("input", mostrarLote);

             document.addEventListener("click", function(event) {
                 if (!input.contains(event.target) && !loteList.contains(event.target)) {
                     loteList.style.display = "none";
                 }
             });
         });
     });



     function fnDesconto() {
         total = $('#validationTotalProds').val();
         desconto = $('#validationDesconto').val();

         validationTotalProds = formataNumero(total);
         validationDesconto = formataNumero(desconto);
         resultado = validationTotalProds - validationDesconto;



         total = resultado.toLocaleString("pt-BR", {
             style: "currency",
             currency: "BRL"
         });

         $("#validationTotalVenda").val(total);
     }

     function formatarMoeda(input) {
         //alert("moeda")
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
         value = value.replace('.', ',', 'R$');

         // Adiciona prefixo R$
         input.value = value;
     }

     function removerPrefixoMoeda(input) {
         input.value = input.value.replace('R$ ', '').replace('.', '').replace(',', '');
     }

     function finalizarMoeda(input) {
         formatarMoeda(input);
     }

     function initAutocompleteNCM(id) {
         //alert('ncm');

         const input = document.getElementById('ncmprod_' + id);
         const list = document.getElementById('autocomplete-list_' + id);

         if (!input || !list) {
             console.warn("Campo NCM ou lista de autocomplete não encontrados.");
             return;
         }

         // Função para buscar o JSON
         async function fetchNCMData() {
             try {
                 const response = await fetch('/json/Tabela_NCM_Vigente_20250115.json'); // Caminho do JSON
                 const data = await response.json();
                 return data.Nomenclaturas; // Retorna a lista de nomenclaturas
             } catch (error) {
                 console.error('Erro ao buscar dados NCM:', error);
                 alert(error)
                 return [];
             }
         }

         // Função para filtrar e exibir sugestões
         async function showSuggestions(query) {
             const ncmData = await fetchNCMData();
             const filteredData = ncmData.filter(item => {
                 return item.Codigo.includes(query) || item.Descricao.toLowerCase().includes(query
                     .toLowerCase());
             });

             list.innerHTML = ''; // Limpa a lista de sugestões

             filteredData.forEach(item => {
                 const listItem = document.createElement('li');
                 listItem.classList.add('list-group-item');
                 listItem.style.cursor = 'pointer';
                 listItem.textContent = `${item.Codigo} - ${item.Descricao}`;
                 listItem.addEventListener('click', function() {
                     input.value = `${item.Codigo} - ${item.Descricao}`;
                     list.style.display = 'none';
                 });
                 list.appendChild(listItem);
             });

             if (filteredData.length > 0) {
                 list.style.display = 'block';
             } else {
                 list.style.display = 'none';
             }
         }

         // Evento de input
         input.addEventListener('input', function() {
             const query = input.value;
             if (query.length > 0) {
                 showSuggestions(query);
             } else {
                 list.style.display = 'none';
             }
         });

         // Evento para fechar a lista de sugestões ao clicar fora
         document.addEventListener('click', function(event) {
             if (!input.contains(event.target) && !list.contains(event.target)) {
                 list.style.display = 'none';
             }
         });
     }
 </script>
