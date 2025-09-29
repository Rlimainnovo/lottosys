/* global $, Swal */
/* pedido_saida.js */
;(function () {
  "use strict";

  // ------------------ Config ------------------
  const R    = (window.SC_ROUTES && window.SC_ROUTES.pedidosSaida) || {};
  const rt   = (tpl, id) => String(tpl || '').replace('__ID__', id);
  const csrf = () => $('meta[name="csrf-token"]').attr('content');

  const SELECTORS = {
    TAB_LINKS:       'a[data-bs-toggle="tab"]',
    TAB_ACTIVE:      'a[data-bs-toggle="tab"].active',
    TABLE:           '#pedidoSaida',
    MODAL_ESTOQUE:   '#modalVerificaEstoque',
    MODAL_CHECK:     '#modalChecklistProducao',
    CHECK_TARGET:    '#conteudoChecklistProducao',
    ESTOQUE_TARGET:  '#conteudoModalEstoque',
    BTN_SAVE_CHECK:  '#salvarChecklistProducao',
  };

  // ---- Formatadores ----
  const fmtMoney = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const fmtQty   = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  const m = v => fmtMoney.format(Number(v || 0));
  const q = v => fmtQty.format(Number(v || 0));

  const BADGES = {
    1: { cls: 'status-aberto',     txt: 'Em Aberto' },
    2: { cls: 'status-aprovado',   txt: 'Aprovado' },
    3: { cls: 'status-producao',   txt: 'Produção' },
    4: { cls: 'status-finalizado', txt: 'Produtos Acabados' },
    5: { cls: 'status-faturado',   txt: 'Faturado' },
    6: { cls: 'status-logistica',  txt: 'Logística' },
    7: { cls: 'status-entregue',   txt: 'Entregue' },
    8: { cls: 'status-cancelado',  txt: 'Cancelado' },
    '?':{ cls: 'status-desconhecido', txt: 'Desconhecido' },
  };

  // ------------------ Normalização de Status ------------------
  function stripAccents(s) {
    try { return s.normalize('NFD').replace(/\p{Diacritic}/gu, ''); }
    catch { return s; }
  }

  function normalizeStatusKey(v) {
    if (v === null || v === undefined) return '?';
    if (typeof v === 'number') return Number.isFinite(v) ? v : '?';

    const s = String(v).trim();
    if (/^\d+$/.test(s)) return parseInt(s, 10);

    const U = stripAccents(s).toUpperCase();
    switch (U) {
      case 'EM ABERTO':
      case 'ABERTO':                 return 1;
      case 'APROVADO':               return 2;
      case 'PRODUCAO':
      case 'PRODUÇÃO':               return 3;
      case 'PRODUTOS ACABADOS':
      case 'ACABADOS':
      case 'ACABADO':                return 4;
      case 'FATURADO':               return 5;
      case 'LOGISTICA':
      case 'LOGÍSTICA':              return 6;
      case 'ENTREGUE':               return 7;
      case 'CANCELADO':              return 8;
      default:                       return '?';
    }
  }

  function renderStatusBadge(v) {
    const key = normalizeStatusKey(v);
    const cfg = BADGES[key] || BADGES['?'];
    return `<span class="badge-status ${cfg.cls}">${cfg.txt}</span>`;
  }

  // ------------------ Helpers de navegação ------------------
  function go(tpl, id, newTab = false) {
    const url = rt(tpl, id);
    if (!url) { console.warn('[pedidosSaida] rota não configurada'); return; }
    newTab ? window.open(url, '_blank') : (window.location.href = url);
  }

  window.abrirVisuPedido = function (id) {
    if (R.editTpl)        return go(R.editTpl, id);
    if (R.visualizarTpl)  return go(R.visualizarTpl, id);
    Swal.fire('Ops', 'Rota de visualização/edição não configurada.', 'info');
  };

  window.abrirOrdemPedido = function (id) {
    if (R.ordemServicoTpl) return go(R.ordemServicoTpl, id, true);
    Swal.fire('Ops', 'Rota da Ordem de Serviço não configurada.', 'info');
  };

  // ------------------ DataTable ------------------
  function buildAcoes(row) {
    const id = row.ped_id_saida ?? row.id ?? row.pedido_id ?? '';
    const st = normalizeStatusKey(
      row.ped_status ?? row.status ?? row.pedido_status ?? row.ps_status
    );

    let acoes = `
      <div class="common-align gap-2 justify-content-start">
        <a href="javascript:void(0)" class="link-editar-pedido" data-id="${id}">
          <i class="fa-solid fa-eye" title="Visualizar/Editar" style="font-size:20px;"
             onclick="abrirVisuPedido(${id})"></i>
        </a>
    `;

    if (st === 1) {
      acoes += `
        <a href="javascript:void(0)" class="link-verificar-estoque" data-id="${id}"
           onclick="verificarEstoquePedido(${id})">
          <i class="fa-solid fa-warehouse" title="Verificar Estoque" style="font-size:20px; color:#0d6efd;"></i>
        </a>`;
    } else if (st === 2) {
      acoes += `
        <a href="javascript:void(0)" class="link-checklist-producao" data-id="${id}">
          <i class="fa-solid fa-clipboard-check" title="Enviar para Produção" style="font-size:20px; color:green;"
             onclick="abrirChecklistProducao(${id})"></i>
        </a>`;
    } else if (st === 3) {
      acoes += `
        <a href="javascript:void(0)" class="link-checklist-producao" data-id="${id}">
          <i class="fa-solid fa-industry" title="Produção em Andamento" style="font-size:20px; color:#fd7e14;"
             onclick="abrirChecklistProducao(${id})"></i>
        </a>`;
    } else if (st === 4) {
      acoes += `
        <a href="javascript:void(0)" class="link-checklist-producao" data-id="${id}">
          <i class="fa-solid fa-box-open" title="Produtos Acabados" style="font-size:20px; color:#6610f2;"
             onclick="abrirChecklistProducao(${id})"></i>
        </a>`;
    } else if (st === 5) {
      acoes += `
        <a href="javascript:void(0)" class="link-documento-logistica" data-id="${id}">
          <i class="fa-regular fa-file-lines" title="Ordem de Serviço" style="font-size:20px; color:#0d6efd;"
             onclick="abrirOrdemPedido(${id})"></i>
        </a>`;
    } else if (st === 6) {
      acoes += `
        <a href="javascript:void(0)" class="link-logistica" data-id="${id}">
          <i class="fa-solid fa-truck" title="Logística" style="font-size:20px; color:#9c27b0;"></i>
        </a>`;
    }

    return acoes + `</div>`;
  }

  function initTable(data) {
    if (!$.fn.DataTable) {
      console.error('[pedidoSaida] DataTables não carregado.');
      Swal.fire('Erro', 'Plugin de tabela não carregado.', 'error');
      return;
    }

    const $table = $(SELECTORS.TABLE);

    // Reuso da instância existente
    if ($.fn.DataTable.isDataTable($table)) {
      const dt = $table.DataTable();
      dt.clear();
      dt.rows.add(data || []);
      dt.draw();
      return;
    }

    const groupColumn = 0;

    const dt = $table.DataTable({
      data: data || [],
      destroy: true,
      deferRender: true,
      scrollX: false,
      autoWidth: false,
      pageLength: 30,
      lengthMenu: [10, 15, 20, 25, 50],
      searching: true,
      order: [[groupColumn, "asc"]],
      // coloca Search/Length fora do cabeçalho da tabela
      dom:
        "<'row g-2 align-items-center mb-2'<'col-sm-6 dt-length'l><'col-sm-6 dt-search text-sm-end'f>>" +
        "t" +
        "<'row g-2 align-items-center mt-2'<'col-sm-5'i><'col-sm-7'p>>",
      language: {
        search: "Buscar:",
        lengthMenu: "Mostrar _MENU_",
        info: "Mostrando _START_ a _END_ de _TOTAL_",
        infoEmpty: "Sem registros",
        zeroRecords: "Nada encontrado",
        paginate: { first: "Primeiro", last: "Último", next: "»", previous: "«" }
      },
      columns: [
        { data: "ped_id_saida" },                // 0 -> agrupamento (oculta no header/body)
        { data: "sku" },                         // 1
        { data: "terminal_nome" },               // 2 (Descrição)
        { data: null, defaultContent: '-' },     // 3 (Solicitante)
        { data: "id_centro_custo" },             // 4
        { data: "valor_unidade",        render: v => m(v) }, // 5
        { data: "quantidade_do_pedido", render: v => q(v) }, // 6
        { data: "valor_total_produtos", render: v => m(v) }, // 7
        { data: "ncm" },                         // 8
        { data: "total_tributos",       render: v => m(v) }, // 9
        { data: "total_pedido",         render: v => m(v) }, // 10
        {                                        // 11 -> Status
          data: null,
          render: (_v, _t, row) => renderStatusBadge(
            row.ped_status ?? row.status ?? row.pedido_status ?? row.ps_status
          )
        },
        { data: null, createdCell: (td, cell, row) => $(td).html(buildAcoes(row)) } // 12 -> Ações
      ],
      columnDefs: [
        // Esconde completamente a coluna 0 (header, body, ordenação/Busca)
        { targets: [groupColumn], visible: false, searchable: false, orderable: false }
      ],
      drawCallback: function () {
        // Remove grupos antigos e recria para a página corrente
        $('#pedidoSaida tbody tr.group').remove();

        const api = this.api();
        const rows = api.rows({ page: 'current' }).nodes();
        let last = null;

        // quantidade de colunas visíveis para calcular o colspan corretamente
        const colspan = api.columns(':visible').count();

        api.column(groupColumn, { page: 'current' }).data().each(function (pedido, i) {
          if (last !== pedido) {
            $(rows).eq(i).before(
              `<tr class="group bg-light"><td colspan="${colspan}"><strong>Pedido #${pedido}</strong></td></tr>`
            );
            last = pedido;
          }
        });
      }
    });

    // Toggle de ordenação ao clicar no cabeçalho de grupo
    $table.find('tbody')
      .off('click.group')
      .on('click.group', 'tr.group', function () {
        const current = dt.order()[0];
        dt.order([groupColumn, current[1] === 'asc' ? 'desc' : 'asc']).draw();
      });
  }

  // ------------------ Load por Aba ------------------
  function loadAbaStatus(dataId) {
    if (!R.detalhesTpl) {
      Swal.fire('Erro', 'Rota de detalhes não configurada.', 'error');
      return;
    }
    $.ajax({
      type: 'GET',
      url: R.detalhesTpl,               // GET ?dataId=0..8
      data: { dataId },
      success: function (result) {
        const newData = $.map(result?.pedidos_saida || [], el => el);
        initTable(newData);
      },
      error: function (xhr) {
        const msg = xhr?.responseJSON?.message || 'Erro ao carregar os dados!';
        Swal.fire('Erro', msg, 'error');
      }
    });
  }

  function bindTabs() {
    $(document)
      .off('click.psTabs', '#top-tab a.nav-link[data-id]')
      .on('click.psTabs', '#top-tab a.nav-link[data-id]', function (e) {
        e.preventDefault();
        const $a = $(this);
        $a.closest('#top-tab').find('a.nav-link').removeClass('active');
        $a.addClass('active');
        const dataId = Number($a.data('id')) || 0;
        loadAbaStatus(dataId);
      });
  }

  // ------------------ Verificação de Estoque (modal) ------------------
  window.verificarEstoquePedido = function (pedidoId) {
    if (!R.verificarEstoqueTpl) {
      Swal.fire('Erro', 'Rota de verificação de estoque não configurada.', 'error');
      return;
    }
    $.ajax({
      url: rt(R.verificarEstoqueTpl, pedidoId),
      type: 'GET',
      dataType: 'json',
      success: function (dados) {
        const agrupado = {};
        (dados || []).forEach(item => {
          const key = item.terminal_nome || `Terminal ${item.terminal_id}`;
          if (!agrupado[key]) agrupado[key] = { terminal_id: item.terminal_id, terminal_sku: item.terminal_sku ?? '', componentes: [] };
          agrupado[key].componentes.push(item);
        });

        const terminais = Object.keys(agrupado).map(nome => {
          const grupo = agrupado[nome];
          const comps = grupo.componentes;
          const reservadoTerminal = comps.some(c => Number(c.terminal_reservado || 0) === 1);
          const allOk = !reservadoTerminal && comps.every(c => c.status_estoque === 'OK');
          return { nome, ...grupo, reservadoTerminal, allOk };
        });

        const todosTerminaisOK = terminais.length > 0 && terminais.every(t => t.allOk);

        let navTabs   = `<ul class="nav nav-tabs" role="tablist">`;
        let tabContent= `<div class="tab-content">`;

        terminais.forEach((t, idx) => {
          const tabId = `tab-${t.terminal_id || idx}`;
          navTabs += `
            <li class="nav-item" role="presentation">
              <button class="nav-link ${idx === 0 ? 'active' : ''}" data-bs-toggle="tab" data-bs-target="#${tabId}" type="button" role="tab">
                ${t.nome}${t.terminal_sku ? ` <small class="text-muted">(SKU ${t.terminal_sku})</small>` : ''}
              </button>
            </li>`;

          const comps = [...t.componentes].sort((a, b) => {
            const w = s => (s === 'Falta' ? 0 : 1);
            const dw = w(a.status_estoque) - w(b.status_estoque);
            return dw || String(a.nome_componente).localeCompare(String(b.nome_componente));
          });

          const faltando = t.reservadoTerminal ? 0 : comps.filter(c => c.status_estoque === 'Falta').length;
          const total = comps.length;

          let conteudo = `
            <div class="d-flex align-items-center gap-3 mt-3">
              <h5 class="mb-0">Terminal: <strong>${t.nome}</strong></h5>
              ${t.reservadoTerminal
                ? `<span class="badge bg-warning text-dark">Reservado</span>`
                : (faltando ? `<span class="badge bg-danger">${faltando} componente(s) insuficiente(s)</span>`
                            : `<span class="badge bg-success">Todos OK</span>`)}
              <span class="badge bg-secondary">${total} componente(s)</span>
            </div>

            <div class="table-responsive mt-3">
              <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                  <tr>
                    <th>Componente</th>
                    <th style="width:140px;">SKU</th>
                    <th class="text-end">Necessário</th>
                    <th class="text-end">Estoque (disp.)</th>
                    <th class="text-center">Status</th>
                  </tr>
                </thead>
                <tbody>`;

          comps.forEach(comp => {
            const compSku =
              comp.produto_sku ??
              comp.component_sku ??
              comp.sku ??
              comp.sku_produto ??
              comp.sku_component ??
              '';

            const linhaStatus = t.reservadoTerminal ? 'Reservado' : (comp.status_estoque === 'OK' ? 'OK' : 'Falta');
            const badgeClass  = (linhaStatus === 'Reservado') ? 'bg-warning text-dark' : (linhaStatus === 'OK' ? 'bg-success' : 'bg-danger');
            const estoqueDisp = Number(comp.saldo_disponivel ?? comp.qtd_estoque ?? 0);
            conteudo += `
              <tr>
                <td>${comp.nome_componente}</td>
                <td class="font-monospace">${compSku || '-'}</td>
                <td class="text-end">${q(comp.qtd_necessaria)}</td>
                <td class="text-end">${q(estoqueDisp)}</td>
                <td class="text-center"><span class="badge ${badgeClass}" style="min-width:96px;">${linhaStatus}</span></td>
              </tr>`;
          });

          conteudo += `</tbody></table></div>`;

          if (!todosTerminaisOK && t.allOk && !t.reservadoTerminal) {
            conteudo += `
              <div class="d-flex justify-content-end mt-2">
                <button class="btn btn-success" onclick="aprovarPedido(${pedidoId}, ${t.terminal_id})">
                  ✅ Aprovar Pedido e Reservar Componentes (este terminal)
                </button>
              </div>`;
          }

          tabContent += `<div class="tab-pane fade ${idx === 0 ? 'show active' : ''}" id="${tabId}" role="tabpanel">${conteudo}</div>`;
        });

        navTabs   += `</ul>`;
        tabContent+= `</div>`;

        let footer = '';
        if (todosTerminaisOK) {
          footer = `
            <div class="d-flex justify-content-end mt-3">
              <button id="btn_verificaestoque" class="btn btn-primary" onclick="aprovarPedido(${pedidoId}, null)">
                ✅ Aprovar Pedido e Reservar Componentes (tudo)
              </button>
            </div>`;
        }

        $(SELECTORS.ESTOQUE_TARGET).html(navTabs + tabContent + footer);
        $(SELECTORS.MODAL_ESTOQUE).modal('show');
      },
      error: function (xhr) {
        const msg = xhr?.responseJSON?.message || 'Erro na verificação de estoque.';
        Swal.fire('Erro', msg, 'error');
        console.error(xhr?.responseText);
      }
    });
  };

  window.aprovarPedido = function (pedidoId, terminalId = null) {
    if (!R.aprovarTpl) {
      Swal.fire('Erro', 'Rota de aprovação não configurada.', 'error');
      return;
    }
    Swal.fire({
      title: terminalId ? 'Aprovar este terminal?' : 'Aprovar todo o pedido?',
      icon: 'question',
      showCancelButton: true
    }).then(res => {
      if (!res.isConfirmed) return;
      $.ajax({
        url: rt(R.aprovarTpl, pedidoId),
        method: 'POST',
        data: terminalId ? { terminal_id: terminalId } : {},
        headers: { 'X-CSRF-TOKEN': csrf() },
        success: function (resp) {
          const ok = resp && (resp.ok === true || resp.success === true);
          if (!ok) {
            Swal.fire('Erro', (resp && resp.message) ? resp.message : 'Falha ao aprovar.', 'error');
            return;
          }
          const pedidoAprovado = (resp.pedido_aprovado === undefined) ? true : !!resp.pedido_aprovado;
          if (pedidoAprovado) {
            $(SELECTORS.MODAL_ESTOQUE).modal('hide');
            const $active = $(SELECTORS.TAB_ACTIVE);
            if ($active.length) loadAbaStatus($active.data('id')); else location.reload();
          } else {
            window.verificarEstoquePedido(pedidoId); // parcial -> revalidar
          }
        },
        error: function (xhr) {
          const msg = xhr?.responseJSON?.message || 'Erro ao aprovar.';
          Swal.fire('Erro', msg, 'error');
          console.error(xhr?.responseText || xhr);
        }
      });
    });
  };

  // ------------------ Checklist Produção (modal) ------------------
  window.abrirChecklistProducao = function (pedidoId) {
    if (!R.checklistTpl) {
      Swal.fire('Erro', 'Rota do checklist não configurada.', 'error');
      return;
    }
    window.pedido_id_checklist = pedidoId;
    $('#inputPedidoIdChecklist').val(pedidoId);

    const $target = $(SELECTORS.CHECK_TARGET);
    $(SELECTORS.BTN_SAVE_CHECK).prop('disabled', true);
    $target.html(`
      <div class="text-center p-3">
        <div class="spinner-border" role="status"></div>
        <div class="mt-2">Carregando checklist do pedido ${pedidoId}…</div>
      </div>`);

    $.ajax({
      url: rt(R.checklistTpl, pedidoId),
      type: 'GET',
      dataType: 'json',
      success: function (data) {
        if (!data || !data.checklist || Object.keys(data.checklist).length === 0) {
          $target.html('<div class="alert alert-warning m-0">Checklist vazio ou inválido.</div>');
          return;
        }

        const checklistPorTerminal = data.checklist;
        const status = normalizeStatusKey(data.status);
        const disableSeparado    = (status === 3 || status === 4);
        const disableProduzido   = (status === 2 || status === 4);
        const disableDoubleCheck = (status === 2 || status === 3);

        let navTabs   = `<ul class="nav nav-tabs" role="tablist">`;
        let tabContent= `<div class="tab-content">`;
        let count = 0;

        for (const terminalNome in checklistPorTerminal) {
          const linhas = checklistPorTerminal[terminalNome] || [];
          const tabId = `terminal_${count}`;
          const terminalIdRef = (linhas[0] && Number(linhas[0].terminal_id)) || null;

          navTabs += `
            <li class="nav-item" role="presentation">
              <button class="nav-link ${count === 0 ? 'active' : ''}" data-bs-toggle="tab" data-bs-target="#${tabId}" type="button" role="tab">
                ${terminalNome}
              </button>
            </li>`;

          let htmlTable = `
            <div class="tab-pane fade ${count === 0 ? 'show active' : ''}" id="${tabId}" role="tabpanel" data-terminal-id="${terminalIdRef ?? ''}">
              <div class="table-responsive">
                <table class="table table-sm table-striped align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th style="width:90px;">Código</th>
                      <th style="width:110px;">Terminal ID</th>
                      <th>Material</th>
                      <th class="text-end" style="width:120px;">Esperado</th>
                      <th class="text-center" style="width:80px;">Tipo</th>
                      <th class="text-end" style="width:140px;">Reservado</th>
                      <th class="text-center" style="width:120px;">Separado</th>
                      <th class="text-center" style="width:120px;">Produzido</th>
                      <th class="text-center" style="width:140px;">Double Check</th>
                    </tr>
                  </thead>
                  <tbody>`;

          linhas.forEach(item => {
            const cod  = Number(item.codigo) || '';
            const tId  = Number(item.terminal_id) || terminalIdRef || '';
            const qExp = q(item.qtd_esperada);
            const qCons= q(item.qtd_consumida);
            const tipo = item.tipo ?? 'UN';

            const sepVal = Number(item.separado) === 1;
            const proVal = Number(item.produzido) === 1;
            const dblVal = Number(item.double_check) === 1;

            htmlTable += `
              <tr data-produto-id="${cod}"
                  data-terminal-id="${tId}"
                  data-sep-orig="${sepVal ? 1 : 0}"
                  data-pro-orig="${proVal ? 1 : 0}"
                  data-dbl-orig="${dblVal ? 1 : 0}">
                <td class="text-muted">${cod}</td>
                <td class="text-muted">${tId}</td>
                <td>${item.material ?? ''}</td>
                <td class="text-end">${qExp}</td>
                <td class="text-center">${tipo}</td>
                <td class="text-end">${qCons}</td>
                <td class="text-center"><input type="checkbox" class="form-check-input chk-separado"  ${sepVal ? 'checked' : ''} ${disableSeparado ? 'disabled' : ''}></td>
                <td class="text-center"><input type="checkbox" class="form-check-input chk-produzido" ${proVal ? 'checked' : ''} ${disableProduzido ? 'disabled' : ''}></td>
                <td class="text-center"><input type="checkbox" class="form-check-input chk-double"     ${dblVal ? 'checked' : ''} ${disableDoubleCheck ? 'disabled' : ''}></td>
              </tr>`;
          });

          htmlTable += `</tbody></table></div></div>`;
          tabContent += htmlTable;
          count++;
        }

        navTabs   += `</ul>`;
        tabContent+= `</div>`;

        $(SELECTORS.CHECK_TARGET).html(navTabs + tabContent);
        $(SELECTORS.BTN_SAVE_CHECK).prop('disabled', false);
        $(SELECTORS.MODAL_CHECK).modal('show');

        $(document)
          .off('change.checklist', '.chk-separado, .chk-produzido, .chk-double')
          .on('change.checklist', '.chk-separado, .chk-produzido, .chk-double', function () {
            $(this).closest('tr').attr('data-dirty', '1');
          });
      },
      error: function (xhr) {
        const msg = xhr?.responseJSON?.message || 'Erro ao carregar checklist.';
        $(SELECTORS.CHECK_TARGET).html(`<div class="alert alert-danger m-0">${msg}</div>`);
      }
    });
  };

  window.salvarChecklist = function () {
    if (!R.salvarChecklist) {
      Swal.fire('Erro', 'Rota para salvar checklist não configurada.', 'error');
      return;
    }

    const pedidoId = Number($('#inputPedidoIdChecklist').val() || window.pedido_id_checklist);
    if (!pedidoId) { Swal.fire('Erro', 'Número do pedido não definido.', 'error'); return; }

    const $btn = $(SELECTORS.BTN_SAVE_CHECK);
    const oldHtml = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Salvando...');

    const checklist = [];
    $(SELECTORS.CHECK_TARGET + ' tbody tr[data-produto-id]').each(function () {
      const $tr = $(this);
      const produtoId = Number($tr.data('produtoId'));
      const terminalId = Number($tr.data('terminalId'));

      const sepNow = $tr.find('.chk-separado').is(':checked') ? 1 : 0;
      const proNow = $tr.find('.chk-produzido').is(':checked') ? 1 : 0;
      const dblNow = $tr.find('.chk-double').is(':checked') ? 1 : 0;

      const sepOrig = Number($tr.data('sepOrig'));
      const proOrig = Number($tr.data('proOrig'));
      const dblOrig = Number($tr.data('dblOrig'));

      const changed = {};
      if (sepNow !== sepOrig) changed.separado = sepNow;
      if (proNow !== proOrig) changed.produzido = proNow;
      if (dblNow !== dblOrig) changed.double_check = dblNow;

      if (Object.keys(changed).length > 0) {
        checklist.push({ codigo: produtoId, terminal_id: terminalId, ...changed });
      }
    });

    if (checklist.length === 0) {
      Swal.fire('Aviso', 'Nada para salvar.', 'info');
      $btn.prop('disabled', false).html(oldHtml);
      return;
    }

    $.ajax({
      url: R.salvarChecklist,
      type: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf() },
      contentType: 'application/json; charset=utf-8',
      dataType: 'json',
      data: JSON.stringify({ pedido_id: pedidoId, checklist }),
      success: function (resp) {
        if (resp?.status === 'ok' || resp?.ok === true) {
          Swal.fire('Sucesso', 'Checklist salvo com sucesso!', 'success');
          $(SELECTORS.MODAL_CHECK).modal('hide');
          const $active = $(SELECTORS.TAB_ACTIVE);
          if ($active.length) loadAbaStatus($active.data('id'));
        } else {
          Swal.fire('Erro', resp?.message || 'Resposta inesperada ao salvar.', 'error');
        }
      },
      error: function (xhr) {
        const msg = xhr?.responseJSON?.message || 'Erro ao salvar checklist.';
        Swal.fire('Erro', msg, 'error');
        console.error(xhr?.responseText || xhr);
      },
      complete: function () {
        $btn.prop('disabled', false).html(oldHtml);
      }
    });
  };

  // ------------------ Boot ------------------
  $(document).ready(function () {
    bindTabs(); // a primeira carga é disparada pelo loader (loader_pedidoSaida.js)
  });

})();
