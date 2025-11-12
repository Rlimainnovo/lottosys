  <div class="container-fluid">
        <div class="page-title">
            <div class="row">
                <div class="col-sm-6">
                    <h3>Default </h3>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('admin.default_dashboard') }}"> <svg class="stroke-icon">
                                    <use href="{{ asset('assets/svg/icon-sprite.svg#stroke-home') }}"></use>
                                </svg></a></li>
                        <li class="breadcrumb-item">Dashboard</li>
                        <li class="breadcrumb-item active">Default </li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="row g-3">
                        <div class="col-md-6 mb-3">
                            <div class="common-flex mix-hover-btn">
                                <h5 class="mb-3">Produtos Disponíveis em Matéria Prima</h5>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">

                                {{-- Galpões cadastrados (CLICÁVEIS para edição) --}}
                                @if (!empty($enderecosPorGalpao) && count($enderecosPorGalpao))
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <div id="wrapGalpoes">
                                            <small class="text-muted d-block mb-1">Galpões cadastrados:</small>
                                            @foreach ($enderecosPorGalpao as $e)
                                                <button type="button"
                                                    class="badge bg-light text-dark me-1 border btn-galpao-edit"
                                                    data-endereco-id="{{ $e->id }}"
                                                    data-galpao="{{ $e->galpao }}" data-rua="{{ $e->rua }}"
                                                    data-local="{{ $e->local }}" title="Editar galpão/rua/local">
                                                    {{ $e->galpao }}
                                                </button>
                                            @endforeach
                                        </div>

                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            id="btnNovoGalpao_cad">
                                            + Novo galpão
                                        </button>
                                    </div>
                                @elseif (!empty($galpoes) && count($galpoes))
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <div id="wrapGalpoes">
                                            <small class="text-muted d-block mb-1">Galpões cadastrados:</small>
                                            @foreach ($galpoes as $g)
                                                <span class="badge bg-light text-dark me-1">{{ $g }}</span>
                                            @endforeach
                                        </div>

                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                            id="btnNovoGalpao_cad">
                                            + Novo galpão
                                        </button>
                                    </div>
                                @endif

                                @if (isset($itensPorEndereco) && $itensPorEndereco->count())
                                    @php
                                        $optsGalpao = collect($enderecosPorGalpao ?? [])
                                            ->sortBy('galpao')
                                            ->values();
                                    @endphp

                                    <table class="table" id="deposito-produtos-report-table">
                                        <thead>
                                            <tr>
                                                <th style="text-align:left;"><span class="c-o-light f-w-600">SKU</span>
                                                </th>
                                                <th style="text-align:left;"><span
                                                        class="c-o-light f-w-600">Produto</span></th>
                                                <th style="text-align:left;"><span
                                                        class="c-o-light f-w-600">Galpão</span></th>
                                                <th style="text-align:left;"><span class="c-o-light f-w-600">Rua</span>
                                                </th>
                                                <th style="text-align:left;"><span
                                                        class="c-o-light f-w-600">Local</span></th>
                                                <th class="text-end"><span class="c-o-light f-w-600">Saldo</span></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($itensPorEndereco as $row)
                                                @php
                                                    $produtoId = $row->id_produto ?? $row->codigo;
                                                    $gAtual = $row->galpao ?? 'DEFAULT';
                                                    $rAtual = $row->rua ?? 'DEFAULT';
                                                    $lAtual = $row->local ?? 'DEFAULT';
                                                @endphp
                                                <tr data-produto-id="{{ $produtoId }}">
                                                    <td>{{ $row->sku }}</td>
                                                    <td>{{ $row->nome }}</td>

                                                    {{-- GALPÃO: select inline (apenas galpão) --}}
                                                    <td style="min-width:160px;">
                                                        <select class="form-select form-select-sm sel-galpao-prod"
                                                            data-produto-id="{{ $produtoId }}">
                                                            @foreach ($optsGalpao as $opt)
                                                                <option value="{{ $opt->galpao }}"
                                                                    data-rua="{{ $opt->rua }}"
                                                                    data-local="{{ $opt->local }}"
                                                                    {{ $gAtual === $opt->galpao ? 'selected' : '' }}>
                                                                    {{ $opt->galpao }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>

                                                    {{-- Rua / Local só exibem; atualizados pelo JS ao trocar o galpão --}}
                                                    <td class="cell-rua">{{ $rAtual }}</td>
                                                    <td class="cell-local">{{ $lAtual }}</td>

                                                    <td class="text-end">{{ $row->saldo }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center">Sem saldo neste depósito.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                @else
                                    {{-- Fallback: tabela simples (sem endereço) --}}
                                    <table class="table" id="deposito-produtos-report-table">
                                        <thead>
                                            <tr>
                                                <th style="text-align:left;"><span class="c-o-light f-w-600">SKU</span>
                                                </th>
                                                <th style="text-align:left;"><span
                                                        class="c-o-light f-w-600">Produto</span></th>
                                                <th class="text-end"><span class="c-o-light f-w-600">Saldo</span></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($itens as $item)
                                                <tr>
                                                    <td>{{ $item->sku }}</td>
                                                    <td>{{ $item->nome }}</td>
                                                    <td class="text-end">{{ $item->saldo }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="3" class="text-center">Sem saldo neste depósito.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                @endif

                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal: criar novo galpão --}}
<div class="modal fade" id="modalNovoGalpao" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Novo galpão do depósito</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning d-none" id="novoGalpaoErro"></div>
        <div class="mb-3">
          <label class="form-label">Galpão</label>
          <input type="text" class="form-control" id="novoGalpaoNome" maxlength="100" placeholder="Ex.: G01">
        </div>
        <div class="mb-3">
          <label class="form-label">Rua</label>
          <input type="text" class="form-control" id="novoGalpaoRua" maxlength="100" placeholder="Ex.: R01">
        </div>
        <div class="mb-3">
          <label class="form-label">Local</label>
          <input type="text" class="form-control" id="novoGalpaoLocal" maxlength="100" placeholder="Ex.: L01">
        </div>
        <small class="text-muted">Será criado em <strong>depósito #{{ $depositoId ?? '—' }}</strong>.</small>
      </div>
      <div class="modal-footer">
        <button id="btnSalvarNovoGalpao" class="btn btn-primary">Salvar</button>
        <button id="btnFecharNovoGalpao" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
      </div>
    </div>
  </div>
</div>

{{-- Modal: editar endereço de um galpão (deposito_enderecos) --}}
<div class="modal fade" id="modalEditarEndereco" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Editar dados do galpão</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="enderecoIdEdit">
                <div class="mb-3">
                    <label class="form-label">Galpão</label>
                    <input type="text" class="form-control" id="inpGalpao" maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label">Rua</label>
                    <input type="text" class="form-control" id="inpRua" maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label">Local</label>
                    <input type="text" class="form-control" id="inpLocal" maxlength="100">
                </div>
            </div>
            <div class="modal-footer">
                <button id="btnSalvarEndereco" class="btn btn-primary">Salvar</button>
                <button id="btnFecharEndereco" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

{{-- JS --}}
<script>
(function () {
  // DataTable
  const colCount = $('#deposito-produtos-report-table thead th').length;
  const noOrderCols = (colCount >= 6) ? [2, 3, 4] : [];
  $("#deposito-produtos-report-table").DataTable({
    columnDefs: [{ targets: noOrderCols, orderable: false }],
    order: [[0,'asc']],
    scrollY: 500, scrollCollapse: true, pageLength: 30, responsive: false, autoWidth: false
  });

  // CSRF global
  $.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
  });

  // Contexto/rotas
  const DEPOSITO_ID   = @json($depositoId ?? null);
  const PATCH_PROD_URL= @json(route('supplychain.lancamentos.atualizar_endereco_produto'));
  const PATCH_END_TPL = @json(route('supplychain.deposito_enderecos', ['id' => 0])); // "/supplychain/deposito_enderecos/0"
  const buildPatchEndUrl = (id) => PATCH_END_TPL.replace(/\/0$/, '/' + id);

  // (Opcional) rota para criar novo galpão se você tiver configurado:
  const POST_GALPAO_URL = (typeof @json(route('supplychain.deposito_enderecos.store')) === 'string')
    ? @json(route('supplychain.deposito_enderecos.store'))
    : null;

  // ===== Troca de galpão (por PRODUTO) =====
  // guarda valor anterior ao focar (para reverter em caso de erro)
  $(document).on('focus', '.sel-galpao-prod', function () {
    const $sel = $(this);
    $sel.data('prev', $sel.val());
    const $opt = $sel.find('option:selected');
    $sel.data('prevRua',   $opt.data('rua')   || '');
    $sel.data('prevLocal', $opt.data('local') || '');
  });

  $(document).on('change', '.sel-galpao-prod', function() {
    const $sel      = $(this);
    const produtoId = $sel.data('produtoId');
    const galpao    = $sel.val();

    if (!DEPOSITO_ID || !produtoId || !galpao) {
      alert('Dados insuficientes.');
      return;
    }

    // Rua/Local do option selecionado
    const $opt  = $sel.find('option:selected');
    const rua   = $opt.data('rua')   || '';
    const local = $opt.data('local') || '';

    // Atualiza a linha atual
    const $row = $sel.closest('tr');
    $row.find('.cell-rua').text(rua);
    $row.find('.cell-local').text(local);

    // (Opcional) sincroniza outras linhas do mesmo produto
    $(`tr[data-produto-id="${produtoId}"] .sel-galpao-prod`).not($sel).val(galpao);
    $(`tr[data-produto-id="${produtoId}"] .cell-rua`).text(rua);
    $(`tr[data-produto-id="${produtoId}"] .cell-local`).text(local);

    // Feedback/lock
    const $status = $('<span class="ms-2 text-muted small">Salvando…</span>');
    $sel.prop('disabled', true).after($status);

    $.ajax({
      type: 'PATCH',
      url: PATCH_PROD_URL,
      dataType: 'json',
      data: {
        deposito_id: DEPOSITO_ID,
        produto_id:  produtoId,
        galpao:      galpao,
        // envie rua/local se o backend ainda validar:
        rua:         rua,
        local:       local,
        apenas_entradas: 1
      },
      success: function(resp) {
        $status.text(resp?.message || 'Atualizado.');
        setTimeout(() => $status.remove(), 1200);
      },
      error: function(xhr) {
        // Reverte seleção e células da linha atual
        const prev      = $sel.data('prev');
        const prevRua   = $sel.data('prevRua')   || '';
        const prevLocal = $sel.data('prevLocal') || '';
        $sel.val(prev);
        $row.find('.cell-rua').text(prevRua);
        $row.find('.cell-local').text(prevLocal);
        // Reverte também outras linhas do produto (se sincronizadas)
        $(`tr[data-produto-id="${produtoId}"] .sel-galpao-prod`).not($sel).val(prev);
        $(`tr[data-produto-id="${produtoId}"] .cell-rua`).text(prevRua);
        $(`tr[data-produto-id="${produtoId}"] .cell-local`).text(prevLocal);

        alert(xhr?.responseJSON?.message || 'Erro ao atualizar galpão.');
        $status.remove();
      },
      complete: function () {
        $sel.prop('disabled', false);
      }
    });
  });

  // ====== Edição dos galpões (badges → modal) ======
  $(document).on('click', '.btn-galpao-edit', function() {
    const $b = $(this);
    $('#enderecoIdEdit').val($b.data('enderecoId'));
    $('#inpGalpao').val($b.data('galpao'));
    $('#inpRua').val($b.data('rua'));
    $('#inpLocal').val($b.data('local'));
    $('#modalEditarEndereco').modal('show');
  });

  $('#btnSalvarEndereco').on('click', function() {
    const id     = $('#enderecoIdEdit').val();
    const galpao = $('#inpGalpao').val().trim();
    const rua    = $('#inpRua').val().trim();
    const local  = $('#inpLocal').val().trim();

    if (!id || !galpao || !rua || !local) {
      alert('Preencha galpão, rua e local.');
      return;
    }

    const url  = buildPatchEndUrl(id);
    const $btn = $(this).prop('disabled', true).text('Salvando…');

    $.ajax({
      type: 'PATCH',
      url: url,
      dataType: 'json',
      data: { galpao, rua, local },
      success: function(resp) {
        // 1) Atualiza badge
        const $badge = $(`.btn-galpao-edit[data-endereco-id="${id}"]`);
        const oldGalpao = $badge.data('galpao');
        $badge.text(galpao)
              .data('galpao', galpao)
              .data('rua', rua)
              .data('local', local);

        // 2) Atualiza TODAS as options do select que tinham o galpão antigo
        $(`select.sel-galpao-prod option[value="${oldGalpao}"]`).each(function() {
          $(this).val(galpao).text(galpao)
                 .attr('data-rua', rua).attr('data-local', local)
                 .data('rua', rua).data('local', local);
        });

        // 3) Se havia linhas selecionadas com o galpão antigo, sincroniza e ajusta células
        $('select.sel-galpao-prod').each(function() {
          const $s = $(this);
          if ($s.val() === oldGalpao) {
            $s.val(galpao);
            const $r = $s.closest('tr');
            $r.find('.cell-rua').text(rua);
            $r.find('.cell-local').text(local);
          }
        });

        $('#modalEditarEndereco').modal('hide');
      },
      error: function(xhr) {
        alert(xhr?.responseJSON?.message || 'Erro ao salvar endereço.');
      },
      complete: function() {
        $btn.prop('disabled', false).text('Salvar');
      }
    });
  });

  // ====== Novo galpão (opcional) ======
  if ($('#btnNovoGalpao_cad').length && $('#modalNovoGalpao').length && POST_GALPAO_URL) {
    $(document).on('click', '#btnNovoGalpao_cad', function () {
      $('#novoGalpaoErro').addClass('d-none').text('');
      $('#novoGalpaoNome').val('');
      $('#novoGalpaoRua').val('');
      $('#novoGalpaoLocal').val('');
      $('#modalNovoGalpao').modal('show');
    });

    $('#btnSalvarNovoGalpao').on('click', function () {
      const galpao = $('#novoGalpaoNome').val().trim();
      const rua    = $('#novoGalpaoRua').val().trim();
      const local  = $('#novoGalpaoLocal').val().trim();

      if (!DEPOSITO_ID) { alert('Depósito inválido.'); return; }
      if (!galpao || !rua || !local) {
        $('#novoGalpaoErro').removeClass('d-none').text('Preencha Galpão, Rua e Local.');
        return;
      }

      const $btn = $(this).prop('disabled', true).text('Salvando…');

      $.ajax({
        type: 'POST',
        url: POST_GALPAO_URL,
        dataType: 'json',
        data: { deposito_id: DEPOSITO_ID, galpao, rua, local },
        success: function (resp) {
          const e = resp?.endereco || resp;
          const id = e?.id;

          // 1) adiciona badge clicável
          if ($('#wrapGalpoes').length) {
            const $badge = $(
              `<button type="button" class="badge bg-light text-dark me-1 border btn-galpao-edit"
                       data-endereco-id="${id || ''}"
                       data-galpao="${galpao}" data-rua="${rua}" data-local="${local}">
                 ${galpao}
               </button>`
            );
            $('#wrapGalpoes').append($badge);
          }

          // 2) adiciona option nas selects (sem duplicar)
          const optHtml = `<option value="${galpao}" data-rua="${rua}" data-local="${local}">${galpao}</option>`;
          $('select.sel-galpao-prod').each(function () {
            const $s = $(this);
            if ($s.find(`option[value="${galpao}"]`).length === 0) {
              $s.append(optHtml);
            }
          });

          $('#modalNovoGalpao').modal('hide');
        },
        error: function (xhr) {
          let msg = 'Erro ao criar galpão.';
          if (xhr?.responseJSON?.message) msg = xhr.responseJSON.message;
          $('#novoGalpaoErro').removeClass('d-none').text(msg);
        },
        complete: function () {
          $btn.prop('disabled', false).text('Salvar');
        }
      });
    });
  }
})();
</script>

