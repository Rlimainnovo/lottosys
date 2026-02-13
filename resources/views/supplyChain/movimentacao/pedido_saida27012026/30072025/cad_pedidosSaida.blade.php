 <div class="container-fluid">
     <div class="row project-cards">
         <div class="col-md-12 project-list">
             <div class="card">
                 <div class="card-header">
                     <div class="header-top">
                         <h5 class="m-0">Pedidos de Saida</h5>
                     </div>
                 </div>
                 <div class="card-body">
                     <div class="row g-3">
                         <form class="theme-form needs-validation" novalidate="" id="formPedidoSaida"
                             name="formPedidoSaida" method="POST" enctype="multipart/form-data">
                             <div class="row g-3">
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="saida_tpoperacao">Tipo de Operação</label>
                                     <select class="form-select" id="saida_tpoperacao" name="saida_tpoperacao"
                                         required="">
                                         <option value="">Escolha</option>
                                         <option value="venda de proutos">Venda de Produtos</option>
                                         <option value="Remessa para conserto ou reparo">Remessa para conserto ou reparo
                                         </option>
                                         <option value="Demonstração ou exposição">Demonstração ou exposição</option>
                                         <option value="Transferência entre Filiais ou Depósitos">Transferência entre
                                             Filiais ou Depósitos</option>
                                         <option value="Remessa para consignação">Remessa para consignação</option>
                                     </select>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="saida_pedsaida">N° Pedido Saida</label>
                                     <input class="form-control" id="saida_pedsaida" readonly name="saida_pedsaida"
                                         type="text" required="" value="{{ $saida }}">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saida_dtpedido">Data do Pedido</label>
                                     <input class="form-control" id="saida_dtpedido" name="saida_dtpedido" readonly
                                         type="text" value="<?php echo date('d-m-Y H:i'); ?>">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saida_solicitante">Solicitante</label>
                                     <input class="form-control" id="saida_solicitante" name="saida_solicitante"
                                         readonly type="text">
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="saida_ccagrupado">C.C Agrupado</label>
                                     <select class="form-select" id="saida_ccagrupado" name="saida_ccagrupado"
                                         required="">
                                         <option value=""></option>
                                         @foreach ($cc_agrupado as $cc)
                                             <option value="{{ $cc->id }}">{{ $cc->codigo }} -
                                                 {{ $cc->nome_centro_custo }}</option>
                                         @endforeach
                                     </select>
                                     </select>
                                 </div>
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="saida_depositos">Dépositos</label>
                                     <select class="form-select" id="saida_depositos" name="saida_depositos"
                                         required="">
                                         <option value=""></option>
                                         @foreach ($depositos as $dep)
                                             <option value="{{ $dep->id }}">{{ $dep->nome }}</option>
                                         @endforeach
                                     </select>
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
                                     <select class="form-select" id="saida_pdv" name="saida_pdv" required=""
                                         onchange="pegarDadosPdvGeral(this)">
                                         <option value=""></option>
                                         @foreach ($clientes as $pdv)
                                             <option value="{{ $pdv->id }}">{{ $pdv->id }} -
                                                 {{ $pdv->nome }}</option>
                                         @endforeach
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saida_pdv_cnpj">Cnpj</label>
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
                                     <input class="form-control" id="saida_end_pdv" name="saida_end_pdv"
                                         type="text" readonly required="">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="saida_cep_pdv">Cep</label>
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

                             </div>

                             <div class="row g-3 mb-3">
                                 <div class="card-header">
                                     <h5>Transportadora</h5>
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saida_frete">Frete</label>
                                     <select class="form-select" id="saida_frete" name="saida_frete" required="">
                                         <option value=""></option>
                                         <option value="fob">FOB</option>
                                         <option value="cif">CIF</option>
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="col-form-label pt-0" for="saida_transp">Id Transportadora</label>
                                     <select class="form-select" id="saida_transp" name="saida_transp"
                                         required="" onchange="pegarDadosTransp(this)">
                                         <option value=""></option>
                                         @foreach ($transportadora as $transp)
                                             <option value="{{ $transp->id }}">{{ $transp->id }} -
                                                 {{ $transp->nome }}</option>
                                         @endforeach
                                     </select>
                                 </div>
                             </div>

                             <div class="row g-3 mb-3">
                                 <div class="card-header">
                                     <h5>Produtos</h5>
                                 </div>
                             </div>

                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saidaprodutos">Produto*</label>
                                     <select class="form-select" id="saidaprodutos_0" name="saidaprodutos[]"
                                         onchange="pegaDadosProdSaida(this, 0); cart_fieldsSaida();" required="">
                                         <option value="">ESCOLHA</option>
                                         @foreach ($produtos as $prod)
                                             <option value="{{ $prod->sku }}">{{ $prod->sku }} -
                                                 {{ $prod->nome }}</option>
                                         @endforeach
                                     </select>
                                     <div class="invalid-feedback">Selecione o Produto</div>
                                 </div>
                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="saidaSku">SKU</label>
                                     <input class="form-control" id="saidaSku_0" readonly name="saidaSku[]"
                                         type="text" required="">
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="saidaunid">Unid</label>
                                     <input class="form-control" id="saidaunid_0" readonly name="saidaunid[]"
                                         type="text" required="">
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="saidaQuant">Qtde</label>
                                     <input class="form-control" id="saidaQuant_0" name="saidaQuant[]"
                                         type="text" onchange="updateSums();" required="">
                                 </div>
                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="saidaVlrUnit">Valor Unit</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control mascaraMoeda" id="saidaVlrUnit_0"
                                             name="saidaVlrUnit[]" type="text" onchange="updateSums();"
                                             required="">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="saidaVlrPRod">Valor dos Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="saidaVlrPRod_0" readonly
                                             name="saidaVlrPRod[]" type="text" oninput="handleInput(event)">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3 d-flex justify-content-start"
                                     style="margin: 44px 0px 0px 0px;">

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
                                                                 <label class="form-label" for="saidancm">NCM</label>
                                                                 <input class="form-control" id="saidancm_0"
                                                                     name="saidancm" type="text"
                                                                     placeholder="Digite o código NCM"
                                                                     onclick="initAutocompleteNCM(0);"
                                                                     data-bs-original-title="" title="">
                                                                 <ul id="autocomplete-list_0" class="list-group"
                                                                     style="position: absolute; z-index: 1000; display: none;">
                                                                 </ul>
                                                             </div>

                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidaicmsAliq">Aliq
                                                                     ICMS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidaicmsAliq_0" name="saidaicmsAliq[]"
                                                                         type="text"
                                                                         onchange="updateSums(); cad_tributos_automatico(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="saidaicms">ICMS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidaicms_0" name="saidaicms[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">

                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidaipialiq">Aliq
                                                                     IPI</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidaipialiq_0" name="saidaipialiq[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidaipi">IPI</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidaipi_0" name="saidaipi[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidapisaliq">Aliq
                                                                     PIS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidapisaliq_0" name="saidapisaliq[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidapis">PIS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidapis_0" name="saidapis[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="saidacofinsaliq">Aliq
                                                                     COFINS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidacofinsaliq_0"
                                                                         name="saidacofinsaliq[]" type="text">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="saidaconfins">COFINS</label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text"></span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidaconfins_0" name="saidaconfins[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>
                                                         </div>
                                                         <div class="row g-3">
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label"
                                                                     for="saidavalorTotalTributos">Total dos Tributos
                                                                 </label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="saidavalorTotalTributos_0"
                                                                         name="saidavalorTotalTributos[]"
                                                                         type="text">
                                                                 </div>
                                                             </div>

                                                         </div>
                                                         <div class="card-footer text-end">
                                                             <button id="btn_modal_aplicar_saida"
                                                                 class="btn btn-primary" data-bs-dismiss="modal"
                                                                 aria-label="Close" type="button">Aplicar</button>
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
                                     <label class="form-label" for="saidaimp">Valor Total dos Tributos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="saidaimp" name="saidaimp" type="text"
                                             value="0">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="saidaTotalProds">Valor Total de
                                         Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="saidaTotalProds" name="saidaTotalProds"
                                             type="text" readonly>
                                     </div>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="saidaTotalVenda"> Valor Total do
                                         Pedido</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="saidaTotalVenda" name="saidaTotalVenda"
                                             type="text" readonly>
                                     </div>
                                 </div>
                             </div>

                         </form>

                         <div class="card-footer text-end">
                             <button id="btn_cadastrar_pedidoSaida" onclick="cad_pedidosSaida(this);"
                                 class="btn btn-primary" type="submit">Salvar</button>
                             <a onclick="" class="btn button-light-primary">Voltar</a>
                         </div>

                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>
 <script>
     function cad_pedidosSaida(element, id) {
         const form = $('#formPedidoSaida');

         if (!form[0].checkValidity()) {
             form.addClass('was-validated');
             return;
         }

         Swal.fire({
             title: "Deseja incluir o pedido?",
             icon: "warning",
             showCancelButton: true,
             confirmButtonText: "Salvar",
             cancelButtonText: "Cancelar"
         }).then((result) => {
             if (!result.isConfirmed) return;

             const csrfToken = $('meta[name="csrf-token"]').attr('content');

             const formData = new FormData();
             const getVal = (id) => $(`#${id}`).val();

             // Campos principais
             formData.append('saida_dtpedido', getVal('saida_dtpedido'));
             formData.append('saida_solicitante', getVal('saida_solicitante'));
             formData.append('saida_tpoperacao', getVal('saida_tpoperacao'));
             formData.append('saida_ccagrupado', getVal('saida_ccagrupado'));
             formData.append('forn_prod', getVal('forn_prod'));
             formData.append('saida_pdv', getVal('saida_pdv'));
             formData.append('depositos', getVal('saida_depositos'));
             formData.append('saida_frete', getVal('saida_frete'));
             formData.append('saida_transp', getVal('saida_transp'));
             formData.append('saidaimp', getVal('saidaimp'));
             formData.append('saidaTotalProds', getVal('saidaTotalProds'));
             formData.append('saidaTotalVenda', getVal('saidaTotalVenda'));

             // Captura os produtos dinamicamente
             const produtosSaida = $('input[name="saidaSku[]"]').map((index, el) => {
                 return {
                     idProduto: $('select[name="saidaprodutos[]"]').eq(index).val(),
                     sku: $(el).val(),
                     unid: $('input[name="saidaunid[]"]').eq(index).val(),
                     qtd: $('input[name="saidaQuant[]"]').eq(index).val(),
                     vlr_uni: $('input[name="saidaVlrUnit[]"]').eq(index).val(),
                     total: $('input[name="saidaVlrPRod[]"]').eq(index).val(),
                     tributosprod: $('input[name="saidavalorTotalTributos[]"]').eq(index).val(),
                     icms_aliq: $('input[name="saidaicmsAliq[]"]').eq(index).val(),
                     icms: $('input[name="saidaicms[]"]').eq(index).val(),
                     ipi_aliq: $('input[name="saidaipialiq[]"]').eq(index).val(),
                     ipi: $('input[name="saidaipi[]"]').eq(index).val(),
                     pis_aliq: $('input[name="saidapisaliq[]"]').eq(index).val(),
                     pis: $('input[name="saidapis[]"]').eq(index).val(),
                     cofins_aliq: $('input[name="saidacofinsaliq[]"]').eq(index).val(),
                     cofins: $('input[name="saidaconfins[]"]').eq(index).val()
                 };
             }).get();

             formData.append('produtosSaida', JSON.stringify(produtosSaida));

             $.ajax({
                 type: "POST",
                 url: "create_pedidosaida",
                 headers: {
                     'X-CSRF-TOKEN': csrfToken
                 },
                 data: formData,
                 processData: false,
                 contentType: false,
                 success: function(res) {
                     if (res.success) {
                         Swal.fire({
                             icon: 'success',
                             title: 'Sucesso!',
                             text: 'Pedido criado com sucesso!',
                         }).then(() => {
                             location.reload(); // ou redirecionamento, se preferir
                         });
                     } else {
                         Swal.fire({
                             icon: 'error',
                             title: 'Erro!',
                             text: res.error || 'Erro ao criar o pedido.',
                         });
                     }
                 },
                 error: function() {
                     Swal.fire({
                         icon: 'error',
                         title: 'Erro!',
                         text: 'Ocorreu um erro inesperado. Tente novamente.',
                     });
                 }
             });
         });
     }


     function parseMoeda(valor) {
         if (!valor) return 0;
         return parseFloat(valor.replace(/[^0-9,]/g, '').replace(',', '.')) || 0;
     }

     function formatMoeda(valor) {
         return valor.toLocaleString('pt-BR', {
             minimumFractionDigits: 2,
             maximumFractionDigits: 2
         });
     }

     function updateSums() {
         let totalGeral = 0;

         // Conta quantos produtos existem com base nos campos de quantidade
         const quantidadeInputs = document.querySelectorAll('input[name="saidaQuant[]"]');



         quantidadeInputs.forEach((quantInput, index) => {
             const id = quantInput.id.split('_')[1]; // extrai o número do campo

             console.log(id);

             const quantidade = parseFloat(document.getElementById(`saidaQuant_${id}`).value) || 0;
             const vlrUnitarioEl = document.getElementById(`saidaVlrUnit_${id}`);
             const vlrUnitario = parseMoeda(vlrUnitarioEl?.value) || 0;

             const totalProduto = quantidade * vlrUnitario;

             console.log(totalProduto);

             // Atualiza o campo de valor total do produto
             const vlrProdEl = document.getElementById(`saidaVlrPRod_${id}`);
             if (vlrProdEl) {
                 vlrProdEl.value = formatMoeda(totalProduto);
             }

             totalGeral += totalProduto;
         });

         // Atualiza total geral de produtos
         const totalProdsEl = document.getElementById("saidaTotalProds");
         if (totalProdsEl) totalProdsEl.value = formatMoeda(totalGeral);

         // Atualiza total geral da venda (assumindo que seja igual aos produtos)
         const totalVendaEl = document.getElementById("saidaTotalVenda");
         if (totalVendaEl) totalVendaEl.value = formatMoeda(totalGeral);
     }




     function pegaDadosProdSaida(element, id) {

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

                 $('#saidaSku_' + id).val(data.sku);
                 $('#saidaQuant_' + id).val('0');
                 $('#saidaunid_' + id).val(data.unidade_descricao);
                 $('#saidaVlrUnit_' + id).val(data.preco);
                 $('#saidancm_' + id).val(data.ncm);
                 //$('#cestprod_' + id).val(data.cest);
                 //$('#valor_prod_' + id).val(data.preco);
                 //$('#icms_prod_percent_' + id).val(data.icms);
                 //$('#ipi_prod_percent_' + id).val(data.ipi);
                 //$('#pis_prod_percent_' + id).val(data.pis);
                 //$('#cofins_prod_percent_' + id).val(data.cofins);
                 //$('#icmsst_prod_' + id).val(data.icms_st);
                 //$('#piscoMonofasico_prod_' + id).val(data.pisco_monofasico);
             }
         });
     }

     function pegarDadosPdvGeral(element, id) {

         var pdv_sel = $(element).val();

         // $('#validationTotal_' + id).val("R$ 0.00");

         $.ajax({
             'processing': true,
             'serverSide': false,
             type: "GET",
             data: {
                 item_pdv: pdv_sel
             },
             url: "pegar_pdv",
             success: function(data) {

                 result = data.dcpdv;

                 console.log(result);

                 $('#saida_pdv_cnpj').val(result.cnpj);
                 $('#saida_pdv_tipo').val(result.tipo_pdv);
                 $('#saida_end_pdv').val(result.logradouro);
                 $('#saida_cep_pdv').val(result.cep);
                 $('#saida_bairro_pdv').val(result.bairro);
                 $('#saida_telefone_pdv').val(result.telefone);

             }
         });
     }

     var room = 1;

     function cart_fieldsSaida() {
         room++;
         var objTo = document.getElementById("cart_fields");
         var divtest = document.createElement("div");
         divtest.setAttribute("class", "form-group removeclass" + room);
         var rdiv = "removeclass" + room;
         divtest.innerHTML =
             '<div class="row g-3">' +
             '<div class="col-md-3 mb-3">' +
             '<label class="form-label" for="saidaprodutos">Produto*</label>' +
             '<select class="form-select" id="saidaprodutos_' + room +
             '" name="saidaprodutos[]" onchange="pegaDadosProdSaida(this, ' + room + '); cart_fieldsSaida();">' +
             '<option value="0">ESCOLHA</option>' +
             '@foreach ($produtos as $prod)<option value="{{ $prod->sku}}">{{ $prod->sku }} - {{ $prod->nome }}</option>@endforeach' +
             '</select>' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="saidaSku">SKU</label>' +
             '<input class="form-control" id="saidaSku_' + room +
             '" disabled="disabled" name="saidaSku[]" type="text">' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="saidaunid">Unid</label>' +
             '<input class="form-control" id="saidaunid_' + room +
             '" readonly name="saidaunid[]" type="text" >' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="saidaQuant">Qtde</label>' +
             '<input class="form-control" id="saidaQuant_' + room +
             '" onchange="updateSums()"  name="saidaQuant[]" type="text">' +
             '</div>' +
             '<div class="col-md-1 mb-3">' +
             '<label class="form-label" for="saidaVlrUnit">Valor Unit</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control" id="saidaVlrUnit_' + room +
             '" onchange="updateSums()" name="saidaVlrUnit[]" type="text">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-2 mb-3">' +
             '<label class="form-label" for="saidaVlrPRod">Valor dos Produtos</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control" id="saidaVlrPRod_' + room +
             '" disabled="disabled" name="saidaVlrPRod[]" type="text">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-2 mb-3 d-flex justify-content-start" style="margin: 44px 0px 0px 0px;">' +
             '<button style="margin-right: 4px; !important" class="btn btn-danger" onclick="remove_cart_fields_saida(' +
             room +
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
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidancm">NCM</label>' +
             '<input class="form-control" id="saidancm_' + room +
             '" name="saidancm" type="text" placeholder="Digite o código NCM" onclick="initAutocompleteNCM(' + room +
             ');" data-bs-original-title="" title="" >' +
             '<ul id="autocomplete-list_' + room + '" class="list-group"' +
             'style="position: absolute; z-index: 1000; display: none;"></ul>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidaicmsAliq">Aliq ICMS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidaicmsAliq_' + room +
             '" name="saidaicmsAliq[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidaicms">ICMS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidaicms_' + room +
             '" name="saidaicms[]" type="text" onchange="updateSums(); cad_tributos_automatico(' + room +
             ');">  ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +

             '<div class="col-md-6 mb-3">' +
             ' <label class="form-label" for="saidaipialiq">Aliq IPI</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidaipialiq_' + room +
             '" name="saidaipialiq[]" type="text" >   ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidaipi">IPI</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidaipi_' + room +
             '" name="saidaipi[]" type="text"> ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +

             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidapisaliq">Aliq PIS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidapisaliq_' + room +
             '" name="saidapisaliq[]" type="text" >   ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label"  for="saidapis">PIS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidapis_' + room +
             '" name="saidapis[]" type="text">' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidacofinsaliq">Aliq COFINS</label> ' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidacofinsaliq_' + room +
             '" name="saidacofinsaliq[]" type="text" > ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="saidaconfins">COFINS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text"></span>' +
             '<input class="form-control mascaraNumerica" id="saidaconfins_' + room +
             '" name="saidaconfins[]" type="text" > ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="card-footer text-end">' +
             '<button id="btn_modal_aplicar_saida" class="btn btn-primary" data-bs-dismiss="modal"  aria-label="Close" type="button">Aplicar</button>' +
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
         //updateSums(); //atualiza
     }

     function remove_cart_fields_saida(rid) {
         $(".removeclass" + rid).remove();
         // updateSums();
     }
 </script>
