{{-- resources\views\supplyChain\movimentacao\entrada_mercadoria\partials\create.blade.php --}}
<style>
.select2-container.select2 .selection {
    display: block !important;
    border: 1px solid #ECF3FA;
}  
</style>
<div class="cm-card rel-card">
    <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
        <div>
            <div class="rel-title">Entrada de Mercadorias</div>
            <div class="rel-sub">Lance entradas manualmente por pedido ou sem pedido.</div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-light" onclick="VoltarEntradaMerc()">
                <i class="fa-solid fa-arrow-left me-1"></i> Voltar
            </button>
        </div>
    </div>

    <hr class="my-3">

    <form id="formEntrada" method="POST" action="{{ route('estoque.entrada.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="qtd_nota_manual" id="qtd_nota_manual" value="0">

        {{-- Linha: Modo + Pedido na mesma linha --}}
        <div class="row g-3 mb-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Modo de Inclusão</label>
                <select id="entrada_modo" name="entrada_modo" class="form-select">
                    <option value="manual" selected>Manual (selecionar Pedido)</option>
                    <option value="manual_sem_pedido">Manual (sem Pedido)</option>
                    <!-- <option value="xml">Automático (XML NF-e)</option> -->
                </select>
            </div>

            <div class="col-md-5" id="col-pedido-compra">
                <label class="form-label">Pedido de Compra</label>
                <select name="pedido_compra_id" id="pedido_compra_id" class="form-select">
                    <option value="">Selecione...</option>
                    @foreach ($pedidos as $p)
                        <option value="{{ $p->id }}">#{{ $p->id }} - {{ $p->dt_pedido_compra }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- ===================== SECÇÃO: MANUAL COM PEDIDO ===================== --}}
        <div id="section-manual-pedido">
            <div class="row g-3 mb-3 align-items-end">
                {{-- Fornecedor (oculto aqui) --}}
                <div class="col-md-4 d-none">
                    <label class="form-label">Fornecedor</label>
                    <select name="fornecedor_id" id="fornecedor_id" class="form-select">
                        <option value="">Selecione...</option>
                        @foreach ($fornecedores as $f)
                            <option value="{{ $f->id }}">{{ $f->nome }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Info do pedido selecionado --}}
            <div id="pedido_header" class="mb-2" style="display:none"></div>

            {{-- Metadados da conferência --}}
            <div id="box-meta" class="row g-3 mb-3" style="display:none">
                <div class="col-md-3">
                    <label class="form-label">Status Conferência</label>
                    <select name="status_conferencia" id="status_conferencia" class="form-select">
                        <option value="completo">Completo</option>
                        <option value="divergente">Completo com Divergência</option>
                        <option value="incompleto">Incompleto</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Número da Nota</label>
                    <input type="text" name="numero_nota" id="numero_nota" class="form-control" placeholder="Ex.: 12345">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Conferido por</label>
                    <input type="text" name="conferido_por" id="conferido_por" class="form-control"
                        value="{{ auth()->user()->name ?? '' }}" readonly>
                </div>
            </div>

            {{-- RESUMO DO PEDIDO --}}
            <div id="box-resumo" class="mb-3" style="display:none">
                <div class="border rounded p-3 mb-3 linha-sp">
                    <h6 class="mb-2">Histórico total de produtos</h6>
                    <div class="recent-table table-responsive custom-scrollbar">
                        <table class="table table-sm align-middle" id="tblResumoPedido">
                            <thead>
                                <tr>
                                    <th style="min-width:80px">ID Produto</th>
                                    <th>Nome Produto</th>
                                    <th style="min-width:120px">Qtd Pedido (Total)</th>
                                    <th style="min-width:160px">Lançar Qtd Nota (Total)</th>
                                    <th style="min-width:140px">Qtd Digitada (Detalhe)</th>
                                    <th style="min-width:120px">Diferença</th>
                                    <th style="min-width:160px">Depósito</th>
                                    <th style="min-width:160px">Galpão</th>
                                    <th style="min-width:160px">Local</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyResumo"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- DETALHE (com pedido) --}}
            <div id="box-itens" style="display:none">
                <div class="border rounded p-3 mb-3 linha-sp">
                    <h6 class="mb-2">Histórico detalhado de produtos</h6>
                    <div class="recent-table table-responsive custom-scrollbar">
                        <table class="table" id="tblItensPedido">
                            <thead>
                                <tr>
                                    <th style="min-width:80px">ID Produto</th>
                                    <th>Nome Produto</th>
                                    <th style="min-width:90px">Qtd Pedido</th>
                                    <th style="min-width:120px">Valor</th>
                                    <th style="min-width:130px">Nº Lote</th>
                                    <th style="min-width:130px">Nº Série</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyItens"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>{{-- /section-manual-pedido --}}

        {{-- ===================== SECÇÃO: MANUAL SEM PEDIDO ===================== --}}
        <div id="section-manual-sem-pedido" style="display:none">
            <div class="card sp-card mb-3">
                <div class="card-body p-3">
                    <div class="row g-2 mb-2">
                        <div class="col-md-3">
                            <label class="form-label">Data da Entrada</label>
                            <input
                                id="sp_data_entrada"
                                name="data_entrada"
                                type="date"
                                class="form-control control-std"
                                value="{{ now()->toDateString() }}"
                                required
                            >
                        </div>
                    </div>
                    {{-- Linha principal via grid (responsivo) --}}
                    <div class="sp-row align-items-end">
                        <div class="sp-col sp-prod" style="margin: 0 0 -21px 0;">
                            <label class="form-label">Produto</label>
                            <select id="sp_produto_sel" class="form-select control-std" required></select>
                        </div>

                        <div class="sp-col sp-saldo">
                            <label class="form-label">Saldo Atual</label>
                            <input id="sp_saldo" type="text" class="form-control control-std" value="0" readonly>
                            <small id="sp_saldo_hint" class="text-muted d-none"></small>
                        </div>

                        <div class="sp-col sp-qtd">
                            <label class="form-label">Qtd</label>
                            <input id="sp_qtd_sel" type="number" class="form-control control-std" min="0" step="0.0001" required>
                        </div>

                        <div class="sp-col sp-vl">
                            <label class="form-label">Valor Unit.</label>
                            <input id="sp_vl_sel" type="text" inputmode="decimal" class="form-control control-std" placeholder="0,00">
                        </div>

                        <div class="sp-col sp-vltot">
                            <label class="form-label">Valor Total</label>
                            <input id="sp_vl_total" type="text" class="form-control control-std" value="0,00" readonly>
                        </div>

                        <div class="sp-col sp-dep">
                            <label class="form-label">Depósito</label>
                            <select id="em_dep_sel" class="form-select control-std" required>
                                <option value="">Selecione...</option>
                            </select>
                        </div>

                        <div class="sp-col sp-galp">
                            <label class="form-label">Galpão</label>
                            <select id="em_galp_sel" class="form-select control-std" disabled required>
                                <option value="">Selecione...</option>
                            </select>
                        </div>

                        <div class="sp-col sp-local">
                            <label class="form-label">Local</label>
                            <select id="em_local_sel" class="form-select control-std" disabled required>
                                <option value="">Selecione...</option>
                            </select>
                        </div>
                    </div>

                    {{-- Linha abaixo: Observação + Botão Adicionar --}}
                    <div class="row g-2 mt-2 align-items-end">
                        <div class="col-md-9">
                            <label class="form-label">Observação do Item</label>
                            <textarea
                                name="obs_entrada"
                                id="sp_obs_sel"
                                class="form-control"
                                rows="1"
                                placeholder="Ex.: NF avulsa, ajuste de inventário, acerto de contagem, etc."
                                style="height:auto; min-height: var(--ctrl-h);"
                            ></textarea>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label d-block">&nbsp;</label>
                            <button type="button" class="btn btn-outline-primary w-100" onclick="spAddProduto()">
                                Adicionar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border rounded p-3 mb-3 linha-sp">
                <div class="table-responsive mt-3">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th style="min-width:80px">ID Produto</th>
                                <th>Produto</th>
                                <th style="min-width:120px">Saldo Atual</th>
                                <th style="min-width:120px">Qtd Lançar</th>
                                <th style="min-width:140px">Saldo Atualizado</th>
                                <th style="min-width:120px">Valor Unit.</th>
                                <th style="min-width:120px">Valor Total</th>
                                <th style="min-width:180px">Observação</th>
                                <th style="min-width:200px">Endereço</th>
                                <th style="min-width:80px">Ação</th>
                            </tr>
                        </thead>
                        <tbody id="sp_tbodyItens">
                            <tr id="sp_emptyRow">
                                <td colspan="10" class="text-center text-muted py-4">
                                    Nenhum item adicionado. Use o formulário acima e clique em <strong>Adicionar</strong>.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>{{-- /section-manual-sem-pedido --}}

        {{-- ===================== SECÇÃO: XML ===================== --}}
        <div id="box-xml" style="display:none">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">Arquivo XML NF-e</label>
                    <input type="file" name="xml_nfe" class="form-control" accept=".xml">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <a class="btn btn-light" onclick="VoltarEntradaMerc()">Voltar</a>
                <button class="btn btn-primary" type="submit">Importar XML</button>
            </div>
        </div>

        <div class="mt-3 d-flex gap-2" id="footer-buttons">
            <button id="btn_cadastrar_pedidoCompra" class="btn btn-primary" type="button" onclick="entrada_mercadoriasStore(this);">
                Salvar
            </button>

            <button type="button" class="btn btn-light" onclick="VoltarEntradaMerc()">Voltar</button>
        </div>
    </form>
</div>

{{-- ✅ DADOS PARA O JS (lidos pelo mergeRoutesAndDataFromWrap) --}}
<script type="application/json" id="sc_data_entrada_json">
{!! json_encode([
  'depositos' => $depositos ?? [],
  'userName'  => auth()->user()->name ?? '',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>