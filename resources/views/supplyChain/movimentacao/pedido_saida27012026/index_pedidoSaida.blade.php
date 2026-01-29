<div class="col-sm-12">
  <div class="container-fluid product-report-wrapper">
    <div class="row">
      <div class="col-12">
        <div class="card p-3">
          <div class="common-space project-tabs">
            <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
              <li class="nav-item"><a class="nav-link active" data-id="0"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-bullseye"></i>Todos</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="1"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-warehouse"></i>Em Aberto</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="2"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-clipboard-check"></i>Aprovados</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="3"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-industry"></i>Produção</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="4"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-box-open"></i>Produtos Acabados</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="5"  data-bs-toggle="tab" href="#"><i class="fa-regular fa-file-lines"></i>Faturados</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="6"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-truck"></i>Logística</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="7"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-box-circle-check"></i>Entregue</a></li>
              <li class="nav-item"><a class="nav-link"         data-id="8"  data-bs-toggle="tab" href="#"><i class="fa-solid fa-ban"></i>Cancelado</a></li>
            </ul>
            <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadPedidosSaida();">
              Incluir Pedido Saída
            </a>
          </div>
        </div>
      </div>

      <div class="col-12">
        <div class="card">
          <div class="card-body projects-wrapper">
            <table class="table" id="pedidoSaida">
              <thead>
                <tr>
                  <th><span class="c-o-light f-w-600">Pedido</span></th>
                  <th><span class="c-o-light f-w-600">SKU</span></th>
                  <th><span class="c-o-light f-w-600">Descrição</span></th>
                  <th><span class="c-o-light f-w-600">Solicitante</span></th>
                  <th><span class="c-o-light f-w-600">C.C Agrupado</span></th>
                  <th><span class="c-o-light f-w-600">Valor Unidade</span></th>
                  <th><span class="c-o-light f-w-600">Qtd</span></th>
                  <th><span class="c-o-light f-w-600">Valor Total Produtos</span></th>
                  <th><span class="c-o-light f-w-600">NCM</span></th>
                  <th><span class="c-o-light f-w-600">Total Tributos</span></th>
                  <th><span class="c-o-light f-w-600">Total Pedido</span></th>
                  <th><span class="c-o-light f-w-600">Status</span></th>
                  <th><span class="c-o-light f-w-600">Ações</span></th>
                </tr>
              </thead>
              <tbody class="main-task-wrapper"></tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Modal: Verificação de Estoque --}}
<div class="modal fade" id="modalVerificaEstoque" tabindex="-1" aria-labelledby="modalVerificaEstoqueLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalVerificaEstoqueLabel">Verificação de Estoque</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">

        {{-- AVISO SOBRE O ESCOPO DA VERIFICAÇÃO --}}
        <div class="alert alert-warning d-flex align-items-center mb-3" role="alert" style="gap:.5rem;">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span>
            A verificação abaixo considera o <strong>estoque total</strong> do sistema,
            <strong>sem filtro por depósitos/galpões/locais de armazenamento</strong>. Os saldos exibidos são consolidados.
          </span>
        </div>

        <div id="conteudoModalEstoque"></div>
      </div>
    </div>
  </div>
</div>

{{-- Modal: Checklist Produção --}}
<div class="modal fade" id="modalChecklistProducao" tabindex="-1" aria-labelledby="modalChecklistProducaoLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Checklist de Produção</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="inputPedidoIdChecklist">
        <div id="conteudoChecklistProducao"></div>
      </div>
      <div class="modal-footer">
        <button id="salvarChecklistProducao" type="button" class="btn btn-primary" onclick="salvarChecklist()">
          💾 Salvar Checklist de Produção
        </button>
      </div>
    </div>
  </div>
</div>

<style>
  .badge-status{padding:4px 10px;border-radius:6px;font-weight:bold;font-size:13px;display:inline-block;text-align:center}
  .status-aberto{background:#f8f9fa;color:#6c757d}
  .status-aprovado{background:#e6f9ec;color:#28a745}
  .status-producao{background:#fff8e6;color:#ff9800}
  .status-finalizado{background:#e6f0ff;color:#007bff}
  .status-faturado{background:#e0f7fa;color:#17a2b8}
  .status-logistica{background:#f3e5f5;color:#9c27b0}
  .status-entregue{background:#e8f5e9;color:#4caf50}
  .status-cancelado{background:#ffecec;color:#e53935}
  .status-desconhecido{background:#f1f1f1;color:#999}
</style>

{{-- ===== Config JS das rotas (usa as novas routes nomeadas) ===== --}}
<script>
  window.SC_ROUTES = window.SC_ROUTES || {};
  window.SC_ROUTES.pedidosSaida = {
    // lista principal por status/aba
    detalhesTpl: @json(route('sc.pedidos_saida.detalhes_pedidosaida')), // GET ?dataId=0..8

    // verificar estoque (modal)
    verificarEstoqueTpl: @json(route('sc.pedidos_saida.verificar_estoque_pedido', ['pedidoId' => '__ID__'])), // GET json
    aprovarTpl:          @json(route('sc.pedidos_saida.aprovar_pedido', ['pedidoId' => '__ID__'])), // POST (aceita terminal_id)

    // checklist produção (modal)
    checklistTpl:    @json(route('sc.pedidos_saida.checklist_producao', ['pedidoId' => '__ID__'])), // GET json
    salvarChecklist: @json(route('sc.pedidos_saida.salvar_checklist')), // POST body: {pedido_id, checklist[]}

    // utilitários (se usar em outro lugar)
    // ordemServicoTpl: @json(route('supplychain.pedidosaida_ordemservico', ['id' => '__ID__'])),
    // visualizarTpl:   @json(route('supplychain.pedidosaida_visu', ['id' => '__ID__']))
  };
</script>

{{-- ===== JS da tela ===== --}}
<script src="{{ asset('assets/js/pedidoSaida.js') }}"></script>
