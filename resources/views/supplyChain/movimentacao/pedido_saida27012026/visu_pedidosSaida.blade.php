<div class="container-xxl py-4">

  <!-- Header -->
  <div class="d-flex align-items-start justify-content-between gap-3 mb-4">
    <div>
      <!--<a href="" class="btn btn-link px-0 text-decoration-none">
        <i class="fa-solid fa-arrow-left-long me-2"></i>Voltar
      </a>-->
      <h2 class="fw-semibold mb-1">Pedido de Saída #{{ $pedido->ped_id_saida }}</h2>
      <div class="d-flex align-items-center gap-2">
        <span class="chip chip-{{ $pedido->status }}"> 
          {{ ['','EM ABERTO','APROVADO','PRODUÇÃO','PRODUTOS ACABADOS','FATURADO','LOGÍSTICA','ENTREGUE','CANCELADO'][$pedido->status] ?? '—' }}
        </span>
        <span class="text-muted small">Criado em {{ \Carbon\Carbon::parse($pedido->data_pedido)->format('d/m/Y') }}</span>
      </div>
    </div>
    <div class="d-flex gap-2">
      <button class="btn btn-primary" onclick="VoltarPedidoSaida();" id="btn_cadastrar_pedidoSaida">Voltar</button>
    </div>
  </div>

  <!-- Dados do Pedido -->
  <section class="card-modern mb-4">
    <h6 class="section-title"><i class="fa-solid fa-receipt me-2"></i>Dados do Pedido</h6>
    <div class="row g-3">
      <x-info label="Data do Pedido"  :value="$pedido->data_pedido ? \Carbon\Carbon::parse($pedido->data_pedido)->format('d/m/Y') : '—'"  />
      <x-info label="Solicitante" :value="$pedido->solicitante ?? '—'" />
      <x-info label="C.C. Agrupado" :value="$pedido->cc_nome ?? '—'" />
      <x-info label="Depósito" :value="$pedido->deposito ?? '—'" />
      <x-info label="Tipo de Operação" :value="$pedido->saida_tpoperacao ?? '—'" />
      <x-info label="Frete" :value="$pedido->saida_frete ?? '—'" />
    </div>
  </section>

  <!-- PDV / Cliente -->
  <section class="card-modern mb-4">
    <h6 class="section-title"><i class="fa-solid fa-store me-2"></i>PDV / Cliente (Destinatário)</h6>
    <div class="row g-3">
      <x-info label="Nome" :value="$pedido->pdv_nome ?? '—'" />
      <x-info label="CNPJ" :value="$pedido->pdv_cnpj ?? '—'" />
      <x-info label="Tipo PDV" :value="$pedido->pdv_tipo ?? '—'" />
      <x-info label="Telefone" :value="$pedido->pdv_telefone ?? '—'" />
      <x-info label="Endereço" :value="($pedido->pdv_endereco ?? '—').', '.($pedido->pdv_numero ?? '').' – '.($pedido->pdv_bairro ?? '')" />
      <x-info label="Cidade/UF" :value="($pedido->pdv_cidade ?? '—').' / '.($pedido->pdv_uf ?? '')" />
      <x-info label="CEP" :value="$pedido->pdv_cep ?? '—'" />
    </div>
  </section>

  <!-- Fornecedor -->
  <section class="card-modern mb-4">
    <h6 class="section-title"><i class="fa-solid fa-truck-field me-2"></i>Fornecedor</h6>
    <div class="row g-3">
      <x-info label="Nome / Fantasia" :value="$fornecedor->nome_fantasia ?? '—'" />
      <x-info label="CNPJ/CPF" :value="$fornecedor->cnpj ?? '—'" />
      <x-info label="Telefone" :value="$fornecedor->telefone ?? '—'" />
      <x-info label="Endereço" :value="($fornecedor->endereco ?? '—').', '.($fornecedor->numero ?? '').' – '.($pefornecedordido->bairro ?? '')" />
      <x-info label="Cidade/UF" :value="($fornecedor->cidade ?? '—').' / '.($fornecedor->uf ?? '')" />
      <x-info label="CEP" :value="$fornecedor->cep ?? '—'" />
    </div>
  </section>

  <!-- Itens do Pedido -->
  <section class="card-modern mb-4">
    <div class="d-flex align-items-center justify-content-between">
      <h6 class="section-title mb-0"><i class="fa-solid fa-boxes-stacked me-2"></i>Itens do Pedido</h6>
      <span class="text-muted small">Total de itens: {{ count($itens ?? []) }}</span>
    </div>

    <div class="table-responsive mt-3">
      <table class="table table-modern align-middle mb-0">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Produto</th>
            <th class="text-end">Qtde</th>
            <th class="text-end">Valor Unit.</th>
            <th class="text-end">Valor Produtos</th>
            <th class="text-center">NCM</th>
          </tr>
        </thead>
        <tbody>
          @forelse($itens as $i)
            <tr>
              <td class="fw-semibold">{{ $i['sku'] }}</td>
              <td>{{ $i['descricao'] }}</td>
              <td class="text-end">{{ number_format($i['quantidade'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-end">R$ {{ number_format($i['valor_unidade'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-end fw-semibold">R$ {{ number_format($i['valor_total_produto'] ?? 0, 2, ',', '.') }}</td>
              <td class="text-center">{{ $i['ncm'] ?: '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Nenhum item encontrado.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <!-- Totais -->
  <section class="card-modern totals-bar">
    <div class="row g-3 align-items-center">
      <div class="col-12 col-md">
        <div class="totals-pill">
          <span class="label">Valor Total dos Tributos</span>
          <span class="value">R$ {{ number_format($pedido->total_tributos ?? 0, 2, ',', '.') }}</span>
        </div>
      </div>
      <div class="col-12 col-md">
        <div class="totals-pill">
          <span class="label">Valor Total de Produtos</span>
          <span class="value">R$ {{ number_format($pedido->total_produtos ?? 0, 2, ',', '.') }}</span>
        </div>
      </div>
      <div class="col-12 col-md">
        <div class="totals-pill highlight">
          <span class="label">Valor Total do Pedido</span>
          <span class="value">R$ {{ number_format($pedido->total_pedido ?? 0, 2, ',', '.') }}</span>
        </div>
      </div>
    </div>
  </section>

</div>

<style>
  .card-modern{
    background:#fff; border:1px solid rgba(0,0,0,.06); border-radius:16px; padding:18px 18px 14px;
    box-shadow:0 6px 24px rgba(16,24,40,.06);
  }
  .section-title{
    font-weight:700; letter-spacing:.2px; text-transform:uppercase; font-size:.78rem; color:#667085;
    margin-bottom:14px; padding-bottom:10px; border-bottom:1px dashed #eef0f3;
  }
  .info-pair{display:flex; flex-direction:column; gap:4px; padding:10px 12px; background:#fafbfc; border:1px solid #f0f2f5; border-radius:12px;}
  .info-label{font-size:.72rem; color:#98a2b3; text-transform:uppercase; letter-spacing:.4px}
  .info-value{font-weight:600; color:#334155}

  .chip{padding:4px 10px; border-radius:999px; font-weight:600; font-size:.75rem; border:1px solid transparent}
  .chip-1{color:#6c757d; background:#f8f9fa; border-color:#edf0f2}         /* Em aberto */
  .chip-2{color:#0f5132; background:#e6f9ec; border-color:#b7f0c7}         /* Aprovado */
  .chip-3{color:#b54708; background:#fff4e6; border-color:#ffd9a8}         /* Produção */
  .chip-4{color:#2d31a6; background:#eef2ff; border-color:#c7d2fe}         /* Produtos Acabados */
  .chip-5{color:#055160; background:#e6f7fb; border-color:#b6e6f2}         /* Faturado */
  .chip-6{color:#7a1fa2; background:#f6eafd; border-color:#e3c8f6}         /* Logística */
  .chip-7{color:#166534; background:#e8f5e9; border-color:#c9eecd}         /* Entregue */
  .chip-8{color:#b42318; background:#fee4e2; border-color:#ffcdc6}         /* Cancelado */

  .table-modern { --bs-table-bg:transparent; }
  .table-modern thead th{
    position:sticky; top:0; z-index:1; background:#fff; border-bottom:1px solid #eef0f3;
    font-size:.75rem; color:#667085; text-transform:uppercase; letter-spacing:.3px;
  }
  .table-modern tbody td{border-color:#f2f3f5;}
  .table-modern tbody tr:hover{background:#fafafa;}

  .totals-bar{position:sticky; bottom:0; background:#fff; z-index:2}
  .totals-pill{
    display:flex; align-items:center; justify-content:space-between; gap:12px;
    border:1px solid #eef0f3; border-radius:14px; padding:12px 14px; background:#fafbfc;
  }
  .totals-pill .label{color:#667085; font-weight:600; font-size:.8rem}
  .totals-pill .value{font-weight:800; font-size:1rem; color:#101828}
  .totals-pill.highlight{background:#f7faff; border-color:#dbeafe}
  .totals-pill.highlight .value{color:#1d4ed8}
</style>