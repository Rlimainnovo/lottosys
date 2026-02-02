<div class="cm-card rel-card">

  <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
    <div>
      <div class="rel-title">Entrada de Mercadorias</div>
      <div class="rel-sub">
        Registre e acompanhe entradas por pedido, sem pedido ou via XML.
      </div>
    </div>

    <div class="d-flex align-items-center gap-2">
      <button type="button" class="btn btn-primary" id="btn_entrada" onclick="CadEntradaMerc();">
        Incluir Entrada de Mercadorias
      </button>
    </div>
  </div>

  <hr class="my-3">

  <div id="entrada-dt-toolbar" class="d-flex align-items-center gap-2 flex-wrap mb-2"></div>

  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle w-100" id="index_entradaMerc">
      <thead>
        <tr>
          <th>Id</th>
          <th>Nº Pedido Compra</th>
          <th>Produto</th>
          <th>SKU</th>
          <th>Fornecedor</th>
          <th>Data Entrada</th>
          <th>Quantidade</th>
         <!-- <th>Valor Unit.</th>
          <th>Valor Total</th>-->
          <th>Depósito</th>
          <th>Galpão</th>
          <th>Local</th>
          <th>Observação item</th>
          <th>Modo de Inclusão</th>
          <th>Status</th>
        </tr>
      </thead>

      <tbody>
        @forelse($itens as $row)
          <tr id="entrada-row-{{ $row->entrada_id }}">
            <td>{{ $row->entrada_id }}</td>
            <td>{{ $row->pedido_id ?? '' }}</td>
            <td>{{ $row->produto }}</td>
            <td>{{ $row->sku }}</td>
            <td>{{ $row->fornecedor }}</td>
            <td>{{ \Carbon\Carbon::parse($row->data_entrada)->format('d/m/Y H:i') }}</td>
            <td>{{ number_format((float) $row->qtd, 0, ',', '.') }}</td>
           <!-- <td>R$ {{ number_format((float) $row->valor_unit, 2, ',', '.') }}</td>
            <td>R$ {{ number_format((float) $row->valor_total, 2, ',', '.') }}</td>-->
            <td>{{ $row->deposito }}</td>
            <td>{{ $row->galpao }}</td>
            <td>{{ $row->local }}</td>
            <td>{{ $row->obs_item }}</td>
            <td>{{ ucfirst($row->modo_inclusao) }}</td>
            <td>
              @php $st = strtolower($row->status); @endphp
              @if ($st === 'aprovado')
                <span class="badge bg-success">Aprovado</span>
              @elseif($st === 'pendente')
                <span class="badge bg-secondary">Pendente</span>
              @elseif($st === 'cancelado')
                <span class="badge bg-danger">Cancelado</span>
              @else
                <span class="badge bg-warning text-dark">{{ ucfirst($st) }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="15" class="text-center text-muted py-4">Sem registros.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

</div>

{{-- Modal Detalhe de Itens da Entrada --}}
<div class="modal fade" id="modalItensEntrada" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Itens da Entrada <span id="mi-title"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="mi-header" class="mb-3 small text-muted"></div>

        <div class="table-responsive">
          <table class="table table-striped table-sm" id="tblItensEntrada">
            <thead>
              <tr>
                <th>#</th>
                <th>ID Produto</th>
                <th>Produto</th>
                <th>NCM</th>
                <th>Qtd</th>
                <th>Vl. Unit</th>
                <th>Vl. Total</th>
                <th>Lote</th>
                <th>Série</th>
                <th>Depósito</th>
                <th>Galpão</th>
                <th>Local</th>
                <th>Observação</th>
              </tr>
            </thead>
            <tbody></tbody>
            <tfoot>
              <tr>
                <th colspan="4" class="text-end">Totais:</th>
                <th id="mi-t-qtd">0</th>
                <th></th>
                <th id="mi-t-vtot">0,00</th>
                <th colspan="6"></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button id="mi-export" class="btn btn-outline-primary btn-sm">Exportar CSV</button>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>
