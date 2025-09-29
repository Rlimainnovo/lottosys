 <div class="container-fluid">
     <div class="row project-cards">
         <div class="col-md-12 project-list">
             <div class="card">
                 <div class="card-header">
                     <div class="row g-3">
                         <div class="col-md-6 mb-3">
                             <div class="common-flex mix-hover-btn">
                                 <h5 id="textoTituloPedidoCompra"></h5>
                                 <h5 id="textoTituloEditPedidoCompra"></h5>
                             </div>
                         </div>
                         <div class="col-md-6 mb-3">
                             <div>
                                 <button id="btn_apv" data-idped="{{$pedidos_edit->ped_id}}" data-aprovado="2" class="btn btn-success" >Aprovado</button>
                                 <button id="btn_canc" class="btn btn-danger" data-idped="{{$pedidos_edit->ped_id}}" data-cancelado="4" >Cancelado</button>
                             </div>
                         </div>
                     </div>

                 </div>
                 <div class="card-body">
                     <div class="row g-3">
                         <form class="theme-form needs-validation" novalidate="" id="formEditPedidoCompra"
                             name="formEditPedidoCompra" method="POST" enctype="multipart/form-data">
                             <input type="hidden" name="ped_id" id="ped_id" value="{{ $pedidos_edit->ped_id }}">
                             <div class="row g-3">
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="n_ped_compra">N° Pedido Compra</label>
                                     <input class="form-control" id="n_ped_compra" name="n_ped_compra" type="text"
                                         required="" value="{{ $pedidos_edit->ped_id }}" readonly>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="dt_ped_compra">Data do Pedido</label>
                                     <input class="form-control" id="dt_ped_compra" name="dt_ped_compra" type="text"
                                         value="{{ $pedidos_edit->ped_dt_pedido_compra }}" readonly>
                                 </div>
                                 <div class="col-md-4 mb-3">
                                     <label class="col-form-label pt-0" for="tipo_compra">Tipo Compra</label>
                                     <select class="form-select" id="tipo_compra" name="tipo_compra" required=""
                                         disabled="true">
                                         <option value=""></option>
                                         <option value="{{ $pedidos_edit->ped_tipo_compra }}" selected>
                                             {{ $pedidos_edit->ped_tipo_compra }}</option>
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
                                         type="text" value="{{ $pedidos_edit->ped_cond_pag }}" readonly="true">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="frete_ped_compra">Frete</label>
                                     <select class="form-select" id="frete_ped_compra" name="frete_ped_compra"
                                         required="" disabled="true">
                                         <option value=""></option>
                                         <option value="{{ $pedidos_edit->ped_frete }}" selected>
                                             {{ $pedidos_edit->ped_frete }}</option>
                                         <option value="fob">FOB</option>
                                         <option value="cif">CIF</option>
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="prazo_ped_compra">Prazo Entrega</label>
                                     <input class="form-control" id="prazo_ped_compra" name="prazo_ped_compra"
                                         type="text" value="{{ $pedidos_edit->ped_prazo_entrega }}" readonly="true">
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="ccagrupado">C.C Agrupado</label>
                                     <select class="form-select" id="ccagrupado" name="ccagrupado" required=""
                                         disabled="true">
                                         <option value=""></option>
                                         <option value="{{ $pedidos_edit->centro_custo_id }}" selected>
                                             {{ $pedidos_edit->centro_custo_codigo }} -
                                             {{ $pedidos_edit->cc_nome_centro_custo }}</option>
                                         @foreach ($cc_agrupado as $cc)
                                             <option value="{{ $cc->id }}">{{ $cc->codigo }} -
                                                 {{ $cc->nome_centro_custo }}</option>
                                         @endforeach
                                     </select>
                                     </select>
                                 </div>
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="depositos">Dépositos</label>
                                     <select class="form-select" id="depositos" name="depositos" required=""
                                         disabled="true">
                                         <option value=""></option>
                                         <option value="materia_prima" selected>Matéria-Prima</option>
                                         <option value="materia_prima">Matéria-Prima</option>
                                         <option value="produtos_acabados">Produtos Acabados</option>
                                         <option value="consumo">Consumo</option>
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
                                         onchange="pegarDadosFornGEral(this)" disabled="true">
                                         <option value=""></option>
                                         <option value="{{ $fornecedores_edit->id_fornecedor }}" selected>
                                             {{ $fornecedores_edit->id_fornecedor }} - {{ $fornecedores_edit->nome }}
                                         </option>
                                         @foreach ($fornecedores_prod as $f_prod)
                                             <option value="{{ $f_prod->id }}">{{ $f_prod->id }} -
                                                 {{ $f_prod->nome }}</option>
                                         @endforeach
                                     </select>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="nome_forn_prod">Fornecedor</label>
                                     <input class="form-control" id="nome_forn_prod" name="nome_forn_prod"
                                         type="text" readonly required=""
                                         value="{{ $fornecedores_edit->nome }}">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="cnpj_prod">CNPJ</label>
                                     <input class="form-control mascaraNumerica" id="cnpj_prod" name="cnpj_prod"
                                         type="text" readonly required=""
                                         value="{{ $fornecedores_edit->cnpj }}">
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="insc_prod">Inscrição Estadual</label>
                                     <input class="form-control mascaraNumerica" id="insc_prod" name="insc_prod"
                                         type="text" readonly required=""
                                         value="{{ $fornecedores_edit->inscricao_estadual }}">
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-4 mb-3">
                                     <label class="form-label" for="end_forn_prod">Endereço</label>
                                     <input class="form-control" id="end_forn_prod" name="end_forn_prod"
                                         type="text" readonly required=""
                                         value="{{ $fornecedores_edit->endereco }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="cep_forn_prod">Cep</label>
                                     <input class="form-control" id="cep_forn_prod" name="cep_forn_prod"
                                         type="text" readonly value="{{ $fornecedores_edit->cep }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="bairro_forn_prod">Bairro</label>
                                     <input class="form-control" id="bairro_forn_prod" name="bairro_forn_prod"
                                         type="text" readonly value="{{ $fornecedores_edit->bairro }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="tel_forn_prod">Telefone</label>
                                     <input class="form-control" id="tel_forn_prod" name="tel_forn_prod"
                                         type="text" readonly value="{{ $fornecedores_edit->telefone }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="vendedor_prod">Vendedor</label>
                                     <input class="form-control" id="vendedor_prod" name="vendedor_prod"
                                         type="text" value="">
                                 </div>
                             </div>
                             <div class="row g-3 mb-3">
                                 <div class="card-header">
                                     <h5>Produtos</h5>
                                 </div>
                             </div>
                             <div class="col-sm-12">
                                 <div class="card">
                                     <div class="row g-3">
                                         <div class="card-body">
                                             <div id="alert_remove" class="alert txt-warning double-border border-warning alert-dismissible fade show alert-icons" role="alert" style="display: none;">
                                                <i data-feather="alert-triangle"></i>
                                                 <p>Ao Remover um <b class="txt-warning">Produto </b> do <b
                                                         class="txt-warning"> Pedido
                                                     </b>é necessário Salvar o Pedido para que haja atualização dos novos valores.</p><button
                                                     class="btn-close" type="button" data-bs-dismiss="alert"
                                                     aria-label="Close"></button>
                                             </div>
                                             <div class="recent-table table-responsive custom-scrollbar">
                                                 <table class="table" id="produtos_pedido_compra_edit">
                                                     <thead>
                                                         <tr>
                                                             <th>Produto</th>
                                                             <th>SKU</th>
                                                             <th>Unidade</th>
                                                             <th>Qtde</th>
                                                             <th>Valor Unitário</th>
                                                             <th>Valor Tributos</th>
                                                             <th>Valor Produtos</th>
                                                             <th>Ações</th>
                                                     </thead>
                                                     @foreach ($pedidos_det_edit as $det)
                                                         <tr id="removeProd_{{ $det->det_id_produtos }}">
                                                             <td>{{ $det->nome_descricao }}</td>
                                                             <td>{{ $det->sku }}</td>
                                                             <td>{{ $det->unidade_descricao }}</td>
                                                             <td>{{ $det->det_quantidade }}</td>
                                                             <td>{{ $det->det_vlr_uni }}</td>
                                                             <td>{{ $det->det_valor_tot_tributos }}</td>
                                                             <td>{{ $det->det_valor_tot_prod }}</td>
                                                             <td>
                                                                 <div class="common-align gap-2 justify-content-start">
                                                                     <a href="javascript:void(0)"
                                                                         class="link-remover-pedido"
                                                                         data-idprod="{{ $det->det_id_produtos }}"
                                                                         data-ped="{{ $det->det_id_pedido }}">
                                                                         <div class="div_remove_produto"
                                                                             style="display:"><i
                                                                                 class="fas fa-trash-alt"
                                                                                 style="font-size:20px; font-size:20px; color: #fc564a;"
                                                                                 data-bs-toggle="tooltip"
                                                                                 data-bs-placement="top"
                                                                                 class="fa-solid fa-arrows-rotate"
                                                                                 title="Remover Produto"></i>
                                                                         </div>
                                                                     </a>
                                                                 </div>
                                                             </td>
                                                         </tr>
                                                     @endforeach
                                                 </table>
                                             </div>
                                         </div>
                                     </div>
                                 </div>
                             </div>
                             <div class="row g-3">
                                 <div class="col-md-3 mb-3">
                                     <input type="hidden" name="valorTotalEdit" id="valorTotalEdit" value="">
                                     <input type="hidden" name="valorQuantEdit" id="valorQuantEdit" value="">
                                     <input type="hidden" name="valorTotalTri" id="valorTotalTri" value="">
                                     <label class="form-label" for="validationprodutos">Produto*</label>
                                     <select class="form-select" id="validationprodutos_0"
                                         name="validationprodutos[]" onchange="pegaDadosProd(this, 0);"
                                         disabled="true">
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
                                     <input class="form-control" id="validationsku_0" name="validationsku[]"
                                         type="text" readonly>
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationunid">Unid</label>
                                     <input class="form-control" id="validationunid_0" name="validationunid[]"
                                         type="text" readonly>
                                 </div>

                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationQuant">Qtde</label>
                                     <input class="form-control" id="validationQuant_0" name="validationQuant[]"
                                         type="text" onchange="updateSums();" readonly="true">
                                 </div>
                                 <div class="col-md-1 mb-3">
                                     <label class="form-label" for="validationVlr_uni">Valor Unit</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control mascaraMoeda" id="validationVlr_uni_0"
                                             name="validationVlr_uni[]" type="text" oninput="formatarMoeda(this)"
                                             onblur="finalizarMoeda(this)" onfocus="removerPrefixoMoeda(this)"
                                             onchange="updateSums();" readonly="true">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationTotal">Valor dos Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotal_0" name="validationTotal[]"
                                             type="text" oninput="handleInput(event)" readonly>
                                     </div>
                                 </div>
                                 <div class="col-md-1 mb-3" style="margin: 44px 0px 0px 9px;">
                                     <div class="input-group-btn">
                                         <button class="btn btn-outline-info-2x" type="button"
                                             data-bs-toggle="modal" data-bs-target=".bd-example-modal-lg_0"
                                             onclick="cad_tributos_edit(0);"><i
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
                                                                         onchange="cad_tributos_edit(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="icms_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="icms_prod_0" name="icms_prod[]"
                                                                         type="text" readonly>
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
                                                                         onchange="cad_tributos_edit(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="ipi_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="ipi_prod_0" name="ipi_prod[]"
                                                                         type="text" readonly>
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
                                                                         onchange="cad_tributos_edit(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="pis_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="pis_prod_0" name="pis_prod[]"
                                                                         type="text" readonly>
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
                                                                         onchange="cad_tributos_edit(0);">
                                                                 </div>
                                                             </div>
                                                             <div class="col-md-6 mb-3">
                                                                 <label class="form-label" for="cofins_prod"></label>
                                                                 <div class="input-group ">
                                                                     <span class="input-group-text">R$</span>
                                                                     <input class="form-control mascaraNumerica"
                                                                         id="cofins_prod_0" name="cofins_prod[]"
                                                                         type="text" readonly>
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
                                                                         name="valorTotalTributos[]" type="text"
                                                                         value="">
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
                                 <div class="col-12">
                                     <div class="input-group-btn">
                                         <button id="btn_ped_prod" class="btn btn-success" type="button"
                                             onclick="cart_fields();" style="display:none;">Adicionar Item<span
                                                 class="fa-solid fa-plus" aria-hidden="true"></span>
                                         </button>
                                     </div>
                                 </div>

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
                                         type="text" readonly value="{{ $pedidos_edit->ped_n_itens }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationSomaQtdes">Soma de Qtdes</label>
                                     <input class="form-control" id="validationSomaQtdes" name="validationSomaQtdes"
                                         type="text" maxlength="15" readonly
                                         value="{{ $pedidos_edit->ped_soma_qtdes }}">
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationimp">Valor Total dos Tributos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationimp" name="validationimp"
                                             type="text" value="{{ $pedidos_edit->ped_valor_total_tributos }}">
                                     </div>
                                 </div>
                                 <div class="col-md-2 mb-3">
                                     <label class="form-label" for="validationTotalProds">Valor Total de
                                         Produtos</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotalProds"
                                             name="validationTotalProds" type="text" readonly
                                             value="{{ $pedidos_edit->ped_valor_total_produtos }}">
                                     </div>
                                 </div>
                                 <div class="col-md-3 mb-3">
                                     <label class="form-label" for="validationTotalVenda"> Valor Total do
                                         Pedido</label>
                                     <div class="input-group ">
                                         <span class="input-group-text">R$</span>
                                         <input class="form-control" id="validationTotalVenda"
                                             name="validationTotalVenda" type="text" readonly
                                             value="{{ $pedidos_edit->ped_valor_total_pedido }}">
                                     </div>
                                 </div>
                             </div>

                         </form>

                         <div class="card-footer text-end">
                             <button id="btn_cadastrar_pedidoCompra" onclick="edit_pedidosCompra(this);"
                                 class="btn btn-primary" type="submit">Salvar</button>
                             <button id="btn_alterar_pedidoCompra" onclick="AcessarEditpedidoCompra(this);"
                                 class="btn btn-primary" type="submit" style="display:">Alterar</button>
                             <button id="btn_voltar_pedidoCompra" style="display:" onclick="VoltarPedidoCompraTeste();"
                                 class="btn button-light-primary">Voltar</button>
                         </div>

                     </div>
                 </div>
             </div>
         </div>
     </div>
 </div>

 <script>
     $(document).ready(function() {
        // alert('gdhsgf');
         Produtos_pedido_compra_edit();
     });


     function Produtos_pedido_compra_edit() {

         $("#produtos_pedido_compra_edit").DataTable({
             searching: false, // remove barra de busca
             paging: false, // remove paginação
             info: false, // remove o texto "Mostrando X de Y"
             lengthChange: false,
             footerCallback: function(row, data, start, end, display) {

                 var api = this.api(),
                     data;

                 // converting to interger to find total
                 var intVal = function(i) {
                     return typeof i === 'string' ?
                         i.replace(/[\$,]/g, '') * 1 :
                         typeof i === 'number' ?
                         i : 0;
                 };

                 var quatTotal = api
                     .column(3)
                     .data()
                     .reduce(function(a, b) {
                         return intVal(a) + intVal(b);
                     }, 0);

                 console.log("valorQuantEdit");
                 console.log(quatTotal);

                 $('#valorQuantEdit').val(quatTotal);

                 var TriTotal = api
                     .column(5)
                     .data()
                     .reduce(function(a, b) {
                         return intVal(a) + intVal(b);
                     }, 0);

                 console.log("valorTotalTri");
                 console.log(TriTotal);

                 $('#valorTotalTri').val(TriTotal);

                 var friTotal = api
                     .column(6)
                     .data()
                     .reduce(function(a, b) {
                         return intVal(a) + intVal(b);
                     }, 0);

                 console.log("valorTotalEdit");
                 console.log(friTotal);

                 $('#valorTotalEdit').val(friTotal);
             },

         });

     }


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
             '" name="validationprodutos[]" onchange="pegaDadosProd(this, ' + room + ');">' +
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
             '" onchange="updateSums();" oninput="formatarMoeda(this)" onblur="finalizarMoeda(this)"  onfocus="removerPrefixoMoeda(this)" name="validationVlr_uni[]" type="text" >' +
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
             '<div class="col-md-1 mb-3" style="margin: 44px 0px 0px 0px;">' +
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
             '" name="icms_prod_percent[]" type="text" onchange="updateSums(); cad_tributos_edit(' + room +
             ');">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="icms_prod"></label> ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="icms_prod_' + room +
             '" name="icms_prod[]" type="text" readonly> ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="ipi_prod_percent">%IPI</label>  ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="ipi_prod_percent_' + room +
             '" name="ipi_prod_percent[]" type="text" onchange=" cad_tributos_edit(' + room +
             ');">  ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="ipi_prod"></label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="ipi_prod_' + room +
             '" name="ipi_prod[]" type="text" readonly>   ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="pis_prod_percent">%PIS</label>  ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="pis_prod_percent_' + room +
             '" name="pis_prod_percent[]" type="text" onchange="cad_tributos_edit(' + room +
             ');">  ' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="pis_prod"></label>   ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="pis_prod_' + room +
             '" name="pis_prod[]" type="text" readonly>   ' +
             '</div>' +
             '</div>' +
             '</div>' +
             '<div class="row g-3">' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="cofins_prod_percent">%COFINS</label>' +
             '<div class="input-group ">' +
             '<span class="input-group-text">%</span>' +
             '<input class="form-control mascaraNumerica" id="cofins_prod_percent_' + room +
             '" name="cofins_prod_percent[]" type="text" onchange="cad_tributos_edit(' + room +
             ');">' +
             '</div>' +
             '</div>' +
             '<div class="col-md-6 mb-3">' +
             '<label class="form-label" for="cofins_prod"></label> ' +
             '<div class="input-group ">' +
             '<span class="input-group-text">R$</span>' +
             '<input class="form-control mascaraNumerica" id="cofins_prod_' + room +
             '" name="cofins_prod[]" type="text" readonly> ' +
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

         var tableoi = new $('#produtos_pedido_compra_edit').DataTable();
         var totalVisiveis = tableoi.rows().count();
         //console.log('Linhas visíveis:', totalVisiveis);

         // Atualiza quantidade de itens
         const allQuantities = document.querySelectorAll("[id^=validationQuant_]");
         document.getElementById("validationNitens").value = allQuantities.length;


         //pega valor total da coluna Qtde do datatble
         let valorQuantEdit = parseFloat(document.getElementById("valorQuantEdit").value) || 0;
         // caso haja produtos novos pega as quantidades acrescidas
         let sumQuantities = 0;
         allQuantities.forEach(input => {
             sumQuantities += parseFloat(input.value.replace(',', '.')) || 0;
         });

         //soma de todos os as qtdes dos produtos do pedido
         let totalQuantEdit = 0;
         totalQuantEdit = valorQuantEdit + sumQuantities;

         // Atualiza o campo Soma de Qtdes
         document.getElementById("validationSomaQtdes").value = totalQuantEdit;

         //pega valor total da coluna valor produtos do datatable
         let valordeTudo = parseFloat(document.getElementById("valorTotalEdit").value) || 0;
         //caso haja produtos novos pega o total acrescido
         let sumTotal = 0;
         let allvalidationTotal = document.querySelectorAll("[id^=validationTotal_]");

         allvalidationTotal.forEach(input => {
             sumTotal += parseFloat(input.value.replace(',', '.')) || 0;
         });

         //soma os valores de todos os produtos do pedido 
         let totalProdutosEdit = 0;
         totalProdutosEdit = valordeTudo + sumTotal;

         // Atualiza o campo Valor Total de Produtos 
         document.getElementById("validationTotalProds").value = totalProdutosEdit.toFixed(2);




         setTimeout(() => {

             //pega valor total da coluna valor produtos do datatable
             let valordeTributosTable = parseFloat(document.getElementById("valorTotalTri").value) || 0;
             //caso haja produtos novos pega o total acrescido
             let sumTri = 0;
             let allvalidationTri = document.querySelectorAll("[id^=valorTotalTributos_]");

             //console.log(allvalidationTri);

             allvalidationTri.forEach(input => {
                 console.log(input.value);
                 sumTri += parseFloat(input.value.replace(',', '.')) || 0;
             });

             //console.log(sumTri);
             //soma os valores de todos os produtos do pedido 
             let totalTributosEdit = 0;
             totalTributosEdit = valordeTributosTable + sumTri;

             //console.log("totalTributosEdit");
             //console.log(totalTributosEdit);

             // Atualiza o campo Valor Total de Produtos 
             document.getElementById("validationimp").value = totalTributosEdit.toFixed(2);




             //total de tributo + total produto
             let impRaw = $('#validationimp').val() || '0';
             let totalProdsRaw = $('#validationTotalProds').val() || '0';

             let imp = parseFloat(impRaw.replace(',', '.')) || 0;
             let totalProds = parseFloat(totalProdsRaw.replace(',', '.')) || 0;

             let totalVenda = (imp + totalProds).toFixed(2);
             // alert(totalVenda);
             $('#validationTotalVenda').val(totalVenda);

         }, 2000);

     }


     function cad_tributos_edit(index) {

         let valorRaw = $('#validationTotal_' + index).val() || '0';
         let valorLimpo = valorRaw.replace(',', '.');
         let valorTotal = parseFloat(valorLimpo) || 0;

         // correge as variaveis caso a porcentagem for 0 ou  undefined
         let icmsPercent = parseFloat(($('#icms_prod_percent_' + index).val() || '0').replace(',', '.')) || 0;
         let ipiPercent = parseFloat(($('#ipi_prod_percent_' + index).val() || '0').replace(',', '.')) || 0;
         let pisPercent = parseFloat(($('#pis_prod_percent_' + index).val() || '0').replace(',', '.')) || 0;
         let cofinsPercent = parseFloat(($('#cofins_prod_percent_' + index).val() || '0').replace(',', '.')) || 0;

         // Calcula os valores
         let icmsValor = (valorTotal * icmsPercent / 100).toFixed(2);
         let ipiValor = (valorTotal * ipiPercent / 100).toFixed(2);
         let pisValor = (valorTotal * pisPercent / 100).toFixed(2);
         let cofinsValor = (valorTotal * cofinsPercent / 100).toFixed(2);

         // Atualiza os campos de valor
         $('#icms_prod_' + index).val(icmsValor);
         $('#ipi_prod_' + index).val(ipiValor);
         $('#pis_prod_' + index).val(pisValor);
         $('#cofins_prod_' + index).val(cofinsValor);

         // Soma total de tributos
         let totalTributos =
             parseFloat(icmsValor) +
             parseFloat(ipiValor) +
             parseFloat(pisValor) +
             parseFloat(cofinsValor);

         //alert(totalTributos);
        // console.log(index);

         $('#valorTotalTributos_' + index).val(totalTributos);
         /* let somaTotalTributos = 0;
          $('[id^="valorTotalTributos_"]').each(function() {
              let valor = parseFloat($(this).val().replace(',', '.')) || 0;
              somaTotalTributos += valor;
          });*/

         // $('#validationimp').val(somaTotalTributos.toFixed(2));

         //total de tributo + total produto
         // let impRaw = $('#validationimp').val() || '0';
         // let totalProdsRaw = $('#validationTotalProds').val() || '0';

         // let imp = parseFloat(impRaw.replace(',', '.')) || 0;
         // let totalProds = parseFloat(totalProdsRaw.replace(',', '.')) || 0;

         // let totalVenda = (imp + totalProds).toFixed(2);
         // $('#validationTotalVenda').val(totalVenda);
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



     /*function fnDesconto() {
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
     }*/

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
