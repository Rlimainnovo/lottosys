{{-- resources/views/supplyChain/movimentacao/pedido_saida/partials/create.blade.php --}}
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
            <form class="theme-form needs-validation" novalidate id="formPedidoSaida" name="formPedidoSaida" method="POST">
              @csrf

              {{-- Cabeçalho --}}
              <div class="row g-3">
                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saida_tpoperacao">Tipo de Operação</label>
                  <select class="form-select" id="saida_tpoperacao" name="saida_tpoperacao" required>
                    <option value="">Escolha</option>
                    <option value="Venda de Produtos">Venda de Produtos</option>
                    <option value="Remessa para conserto ou reparo">Remessa para conserto ou reparo</option>
                    <option value="Demonstração ou exposição">Demonstração ou exposição</option>
                    <option value="Transferência entre Filiais ou Depósitos">Transferência entre Filiais ou Depósitos</option>
                    <option value="Remessa para consignação">Remessa para consignação</option>
                  </select>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saida_pedsaida">N° Pedido Saída</label>
                  <input class="form-control" id="saida_pedsaida" name="saida_pedsaida" type="text" readonly value="{{ $saida }}">
                </div>

                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saida_dtpedido">Data do Pedido</label>
                  <input class="form-control" id="saida_dtpedido" name="saida_dtpedido" type="text" readonly value="{{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}">
                </div>

                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saida_solicitante">Solicitante</label>
                  <input class="form-control" id="saida_solicitante" name="saida_solicitante" type="text" readonly value="{{ auth()->user()->name ?? '' }}">
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-4 mb-3">
                  <label class="form-label" for="saida_ccagrupado">C.C Agrupado</label>
                  <select class="form-select" id="saida_ccagrupado" name="saida_ccagrupado" required>
                    <option value=""></option>
                    @foreach ($cc_agrupado as $cc)
                      <option value="{{ $cc->id }}">{{ $cc->codigo }} - {{ $cc->nome_centro_custo }}</option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-4 mb-3">
                  <label class="form-label" for="saida_depositos">Depósito</label>
                  <select class="form-select" id="saida_depositos" name="saida_depositos" required>
                    <option value=""></option>
                    @foreach ($depositos as $dep)
                      <option value="{{ $dep->id }}">{{ $dep->nome }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              {{-- PDV / Cliente --}}
              <div class="row g-3 mb-3">
                <div class="card-header"><h5>PDV/Clientes</h5></div>
              </div>

              <div class="row g-3">
                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saida_pdv">Id PDV/Destino</label>
                  {{-- AGORA VEM DA API (JS POPULA) --}}
                  <select class="form-select" id="saida_pdv" name="saida_pdv" required>
                    <option value="">Carregando...</option>
                  </select>
                  <div class="invalid-feedback">Selecione o PDV</div>
                </div>

                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saida_pdv_cnpj">CNPJ</label>
                  <input class="form-control" id="saida_pdv_cnpj" name="saida_pdv_cnpj" type="text">
                </div>

                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saida_pdv_tipo">Tipo PDV</label>
                  <input class="form-control" id="saida_pdv_tipo" name="saida_pdv_tipo" type="text">
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-4 mb-3">
                  <label class="form-label" for="saida_end_pdv">Endereço</label>
                  <input class="form-control" id="saida_end_pdv" name="saida_end_pdv" type="text" readonly required>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saida_cep_pdv">CEP</label>
                  <input class="form-control" id="saida_cep_pdv" name="saida_cep_pdv" type="text" readonly>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saida_bairro_pdv">Bairro</label>
                  <input class="form-control" id="saida_bairro_pdv" name="saida_bairro_pdv" type="text" readonly>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saida_telefone_pdv">Telefone</label>
                  <input class="form-control" id="saida_telefone_pdv" name="saida_telefone_pdv" type="text" readonly>
                </div>
              </div>

              {{-- ✅ REMOVIDO: Fornecedor --}}

              {{-- Transportadora --}}
              <div class="row g-3 mb-3">
                <div class="card-header"><h5>Transportadora</h5></div>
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
                  <select class="form-select" id="saida_transp" name="saida_transp">
                    <option value=""></option>
                    @foreach ($transportadora as $transp)
                      <option value="{{ $transp->id }}">{{ $transp->id }} - {{ $transp->nome }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              {{-- Produtos --}}
              <div class="row g-3 mb-2">
                <div class="card-header d-flex align-items-center justify-content-between">
                  <h5 class="mb-0">Produtos</h5>
                  <button type="button" id="btnAddProduto" class="btn btn-outline-primary-2x" onclick="cart_fieldsSaida();">
                    <i class="fas fa-plus-circle"></i> Adicionar produto
                  </button>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saidaprodutos_0">Produto*</label>
                  <select class="form-select" id="saidaprodutos_0" name="saidaprodutos[]" onchange="pegaDadosProdSaida(this, 0);" required>
                    <option value="">ESCOLHA</option>
                    @foreach ($produtos as $prod)
                      <option value="{{ $prod->id }}">{{ $prod->sku }} - {{ $prod->nome }}</option>
                    @endforeach
                  </select>
                  <div class="invalid-feedback">Selecione o Produto</div>
                </div>

                <div class="col-md-1 mb-3">
                  <label class="form-label" for="saidaSku_0">SKU</label>
                  <input class="form-control" id="saidaSku_0" name="saidaSku[]" type="text" readonly>
                </div>

                <div class="col-md-1 mb-3">
                  <label class="form-label" for="saidaunid_0">Unid</label>
                  <input class="form-control" id="saidaunid_0" name="saidaunid[]" type="text" readonly>
                </div>

                <div class="col-md-1 mb-3">
                  <label class="form-label" for="saidaQuant_0">Qtde</label>
                  <input class="form-control" id="saidaQuant_0" name="saidaQuant[]" type="text" onchange="updateSums();" required>
                </div>

                <div class="col-md-1 mb-3">
                  <label class="form-label" for="saidaVlrUnit_0">Valor Unit</label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control" id="saidaVlrUnit_0" name="saidaVlrUnit[]" type="text" onchange="updateSums();" required>
                  </div>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saidaVlrPRod_0">Valor dos Produtos</label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control" id="saidaVlrPRod_0" name="saidaVlrPRod[]" type="text" readonly>
                  </div>
                </div>

                <div id="cart_fields"></div>
                <div class="clear"></div>
              </div>

              {{-- Totais --}}
              <div class="row">
                <div class="card-header"><h5>Totais</h5></div>
              </div>

              <div class="row g-3">
                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saidaimp">Valor Total dos Tributos</label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control" id="saidaimp" name="saidaimp" type="text" value="0">
                  </div>
                </div>

                <div class="col-md-2 mb-3">
                  <label class="form-label" for="saidaTotalProds">Valor Total de Produtos</label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control" id="saidaTotalProds" name="saidaTotalProds" type="text" readonly>
                  </div>
                </div>

                <div class="col-md-3 mb-3">
                  <label class="form-label" for="saidaTotalVenda">Valor Total do Pedido</label>
                  <div class="input-group">
                    <span class="input-group-text">R$</span>
                    <input class="form-control" id="saidaTotalVenda" name="saidaTotalVenda" type="text" readonly>
                  </div>
                </div>
              </div>
            </form>

            <div class="card-footer text-end">
              <button id="btn_cadastrar_pedidoSaida" onclick="cad_pedidosSaida(this);" class="btn btn-primary" type="button">
                <span class="label">Salvar</span>
                <span class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
              </button>

              <button type="button" class="btn button-light-primary js-voltar-saida" data-action="voltar-saida">
                Voltar
              </button>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Template oculto com options --}}
<div id="tpl_options_produtos" class="d-none">
  @foreach ($produtos as $prod)
    <option value="{{ $prod->id }}">{{ $prod->sku }} - {{ $prod->nome }}</option>
  @endforeach
</div>
