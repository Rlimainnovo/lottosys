/* global $, window, document, bootstrap, Swal */
; (function () {
  "use strict";

  // ===============================
  // CONFIG (preenchida no Blade)
  // ===============================
  const R = window.SC_ROUTES || {};
  const URL_INDEX = R.entradaIndex || '/supplychain/entrada_mercadorias';
  const URL_CREATE = R.entradaCreate || '/supplychain/entrada_mercadorias/create';
  const URL_PEDIDO_ITENS = R.entradaPedidoItens || null; // '/.../__ID__'
  const URL_GALPOES_DEP = R.galpoesPorDepositoEntrada || null; // '/.../__ID__'
  const URL_LOCAIS_GALP = R.locaisPorGalpaoEntrada || null; // '/.../__ID__'
  const URL_DEPOSITOS_JS = R.depositosJson || null;
  const URL_STORE = R.entradaStore || '/supplychain/entrada_mercadorias/store';
  const URL_APROVAR_TPL = R.entradaAprovar || '/supplychain/entrada_mercadorias/__ID__/aprovar';
  const URL_LOCAL_QUICK = R.localQuickStore || null;
  // Select2 AJAX
  const URL_FORN_SEL2 = R.fornecedoresSelect2 || null; // GET ?q=
  const URL_PROD_SEL2 = R.produtosSelect2 || null;     // GET ?q=  (na tela: rota sem noteiro)
  const URL_SALDO_PROD = R.produtosSaldo || null;      // GET ?produto_id=&deposito_id=&galpao_id=&local_id=

  const CSRF_TOKEN = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  const OUTRO_VAL = '__OUTRO__';

  // ===============================
  // SELECTORS fixos
  // ===============================
  const TAB_BTN_SEL = '#entradas-merc-tab';
  const PANE_SEL = '#entrada_mercadorias';
  const TARGET_SEL = '#retorno_entrada_mercadorias';
  const TABLE_SEL = '#index_entradaMerc';

  const FORM_SEL = '#formEntrada';
  const MODO_SEL = '#entrada_modo';
  const BOX_XML = '#box-xml';

  // seção manual COM pedido
  const SEC_PEDIDO = '#section-manual-pedido';
  const SEL_PEDIDO = '#pedido_compra_id';
  const PED_HEADER = '#pedido_header';
  const BOX_META = '#box-meta';
  const ST_STATUS = '#status_conferencia';
  const INP_USER = '#conferido_por';
  const BOX_RESUMO = '#box-resumo';
  const TBODY_RESUMO = '#tbodyResumo';
  const BOX_ITENS = '#box-itens';
  const TBODY_ITENS = '#tbodyItens';

  // seção manual SEM pedido (cabeçalho)
  const SEC_SEM_PED = '#section-manual-sem-pedido';
  const SP_PROD_SEL = '#sp_produto_sel';
  const SP_QTD_SEL = '#sp_qtd_sel';
  const SP_VLU_SEL = '#sp_vl_sel';
  const SP_VLTOT_SEL = '#sp_vl_total';
  const SP_TBODY = '#sp_tbodyItens';
  const SP_OBS_SEL = '#sp_obs_sel'; // campo observação no cabeçalho

  // cabeçalho endereçamento (sem pedido)
  const SP_DEP_HDR = '#em_dep_sel';
  const SP_GALP_HDR = '#em_galp_sel';
  const SP_LOCAL_HDR = '#em_local_sel';

  // Saldo (sem pedido)
  const SP_SALDO_INP = '#sp_saldo';
  const SP_SALDO_HINT = '#sp_saldo_hint';

  // ===============================
  // STATE
  // ===============================
  let carregadoIndex = false;
  let depsCache = [];
  let regraDepositoInfoShown = false; // mostra aviso das regras uma vez só

  // ===============================
  // HELPERS
  // ===============================
  const scRouteAprovar = (id) => (URL_APROVAR_TPL || '').replace('__ID__', String(id));

  // helper simples pra escapar HTML em observação
  function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function (ch) {
      switch (ch) {
        case '&': return '&amp;';
        case '<': return '&lt;';
        case '>': return '&gt;';
        case '"': return '&quot;';
        case "'": return '&#39;';
      }
      return ch;
    });
  }

  function showLoader() {
    const $t = $(TARGET_SEL);
    if (!$t.find('.sc-loading').length) {
      $t.html(
        '<div class="sc-loading py-5 text-center">' +
        '<div class="spinner-border" role="status"></div>' +
        '<div class="mt-2">Carregando…</div>' +
        '</div>'
      );
    }
  }

  function destroyDataTableIfAny() {
    try {
      if ($.fn.DataTable && $.fn.DataTable.isDataTable(TABLE_SEL)) {
        $(TABLE_SEL).DataTable().destroy();
      }
    } catch (_) { }
  }

  function initDataTable() {
    if (!$(TABLE_SEL).length) return;
    destroyDataTableIfAny();

    $(TABLE_SEL).DataTable({
      columnDefs: [
        { targets: [0, 1, 2, 3, 4, 5, 6, 7], className: 'dt-body-left' }
      ],
      order: [[0, "desc"]],
      scrollY: 500,
      scrollCollapse: true,
      searchable: true,
      pageLength: 30,
      responsive: false,
      lengthMenu: [10, 15, 20, 25, 30, 50],
      layout: {
        topStart: {
          buttons: [
            {
              extend: "csv",
              className: "btn btn-outline-primary",
              title: 'Relatório Entrada de Mercadorias',
              exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
            },
            {
              extend: "excel",
              className: "btn btn-outline-primary",
              title: 'Relatório Entrada de Mercadorias',
              exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
            },
            {
              extend: "print",
              className: "btn btn-outline-primary",
              title: 'Relatório Entrada de Mercadorias'
            }
          ]
        },
        topEnd: {
          search: { placeholder: "Pesquisar..." }
        }
      },
      headerCallback: (thead) => $(thead).find('th').addClass('sc-thead-fix'),
      language: {
        search: "",
        lengthMenu: "_MENU_ por página",
        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
        infoEmpty: "Sem registros",
        zeroRecords: "Nenhum registro encontrado",
        paginate: { previous: "Anterior", next: "Próximo" }
      }
    });
  }

  // === Carregar HTML via AJAX executando scripts do Blade
  function loadIntoTarget(url, onReady) {
    showLoader();
    $.get(url)
      .done(function (html) {
        const $parsed = $('<div>').append($.parseHTML(html, document, true));
        const $scripts = $parsed.find('script');

        $(TARGET_SEL).empty().append(
          $parsed.contents().filter(function () {
            return this.tagName !== 'SCRIPT';
          })
        );

        const promises = [];
        $scripts.each(function () {
          if (this.src) {
            promises.push($.getScript(this.src));
          } else {
            $.globalEval(this.text || this.textContent || this.innerHTML || '');
          }
        });

        $.when.apply($, promises).always(function () {
          if (typeof onReady === 'function') onReady();
        });
      })
      .fail(function () {
        $(TARGET_SEL).html(
          '<div class="alert alert-danger m-3">Não foi possível carregar a página. Tente novamente.</div>'
        );
      });
  }

  function loadEntradaIndex(force = false) {
    if (carregadoIndex && !force) return;
    loadIntoTarget(URL_INDEX, function () {
      initDataTable();
      carregadoIndex = true;
    });
  }

  function loadEntradaCreate() {
    destroyDataTableIfAny();
    carregadoIndex = false;
    loadIntoTarget(URL_CREATE, function () {
      if (typeof window.bootCreatePage === 'function') {
        window.bootCreatePage();
      }
    });
  }

  // EXPOSE navegação
  window.CadEntradaMerc = function () {
    try { localStorage.removeItem('entradaDraft'); } catch (_) { }
    loadEntradaCreate();
  };
  window.VoltarEntradaMerc = function () {
    loadEntradaIndex(true);
  };

  // UX helpers
  function lockBtn(btn, locked = true, txt = 'Processando...') {
    if (!btn) return;
    btn.dataset._oldHtml = btn.dataset._oldHtml || btn.innerHTML;
    btn.disabled = !!locked;
    btn.innerHTML = locked
      ? `<span class="spinner-border spinner-border-sm me-2"></span>${txt}`
      : btn.dataset._oldHtml;
  }

  function clearFieldErrors($form) {
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback.sc').remove();
  }

  function applyFieldErrors($form, errors) {
    Object.keys(errors || {}).forEach(name => {
      const msgs = errors[name];
      let $fields = $form.find(`[name="${name}"]`);

      if (!$fields.length && name.includes('.')) {
        const base = name.split('.')[0];
        $fields = $form.find(`[name^="${base}["]`);
      }
      if (!$fields.length) return;

      $fields.each(function () {
        const $f = $(this);
        $f.addClass('is-invalid');
        const fb = document.createElement('div');
        fb.className = 'invalid-feedback.sc';
        fb.textContent = Array.isArray(msgs) ? msgs[0] : String(msgs);
        if ($f.next('.invalid-feedback.sc').length === 0) {
          $f.after(fb);
        }
      });
    });
  }

  function toastOk(msg = 'Operação realizada com sucesso!') {
    if (window.Swal) {
      Swal.fire({
        icon: 'success',
        title: 'Sucesso',
        text: msg,
        timer: 1800,
        showConfirmButton: false
      });
    } else {
      alert(msg);
    }
  }

  function toastErro(msg = 'Ocorreu um erro.') {
    if (window.Swal) {
      Swal.fire({
        icon: 'error',
        title: 'Erro',
        text: msg
      });
    } else {
      alert(msg);
    }
  }

  // Helpers BR (mantidos caso precise em outra parte)
  function parseBRMoney(txt) {
    return parseFloat(String(txt || '0').replace(/\./g, '').replace(',', '.')) || 0;
  }
  function formatBRMoney(n) {
    return Number(n || 0).toLocaleString('pt-BR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  // ===============================
  // PLACEHOLDER "Sem registros" (sem pedido)
  // ===============================
  function ensureSpEmptyRow() {
    const tbody = document.querySelector(SP_TBODY);
    if (!tbody) return;

    let row = document.getElementById('sp_emptyRow');
    if (!row) {
      row = document.createElement('tr');
      row.id = 'sp_emptyRow';
      row.innerHTML = `
        <td colspan="10" class="text-center text-muted py-4">
          Nenhum item adicionado. Use o formulário acima e clique em <strong>Adicionar</strong>.
        </td>`;
      tbody.appendChild(row);
    }
    updateSpEmptyState();
  }

  function updateSpEmptyState() {
    const hasItems = document.querySelectorAll(`${SP_TBODY} tr[data-row="item"]`).length > 0;
    const empty = document.getElementById('sp_emptyRow');
    if (empty) empty.style.display = hasItems ? 'none' : '';
  }

  window.spRemoveRow = function (btn) {
    const tr = btn.closest('tr');
    if (tr) tr.remove();
    updateSpEmptyState();
    if (window.recalcQtdNotaSemPedido) {
      window.recalcQtdNotaSemPedido();
    }
  };

  // ===============================
  // STORE (Salvar)
  // ===============================
  window.entrada_mercadoriasStore = function (btn) {
    const $form = $(FORM_SEL);
    if (!$form.length) return;

    clearFieldErrors($form);

    const modo = $(MODO_SEL).val();  // manual | manual_sem_pedido | xml
    const pedidoId = $(SEL_PEDIDO).val() || '';

    if (!modo) {
      $(MODO_SEL).addClass('is-invalid').focus();
      toastErro('Selecione o modo de inclusão.');
      return;
    }
    if (modo === 'manual' && !pedidoId) {
      $(SEL_PEDIDO).addClass('is-invalid').focus();
      toastErro('Selecione o Pedido de Compra.');
      return;
    }
    if (modo === 'manual_sem_pedido') {
      if (!document.querySelectorAll(`${SP_TBODY} tr[data-row="item"]`).length) {
        toastErro('Adicione pelo menos um produto.');
        return;
      }
    }

    lockBtn(btn, true, 'Salvando...');

    const formData = new FormData($form[0]);
    formData.set('entrada_modo', modo);

    if (modo === 'manual') {
      formData.set('pedido_compra_id', pedidoId);
    }

    // Para sem pedido, alinhar com a controller: status_conferencia = "completo" por padrão
    if (modo === 'manual_sem_pedido') {
      formData.set('status_conferencia', 'completo');
    }

    formData.set('qtd_nota_manual', String($('#qtd_nota_manual').val() || '0'));

    let fornecedorId = '';
    const fornManual = document.getElementById('fornecedor_id');
    if (fornManual) fornecedorId = fornManual.value || '';
    formData.set('fornecedor_id', fornecedorId);

    fetch(URL_STORE, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': CSRF_TOKEN,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: formData
    })
      .then(async r => {
        if (r.status === 422) {
          const j = await r.json();
          applyFieldErrors($form, j.errors || {});
          throw new Error('Validação');
        }
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(resp => {
        if (resp.ok) {
          toastOk(resp.message || 'Entrada salva!');
          VoltarEntradaMerc();
        } else {
          toastErro(resp.message || 'Erro ao salvar.');
        }
      })
      .catch(err => {
        if (err.message !== 'Validação') toastErro(err.message);
      })
      .finally(() => {
        lockBtn(btn, false);
      });
  };

  // ===============================
  // APROVAR (onclick/AJAX)
  // ===============================
  function updateRowAsApproved(entradaId, message) {
    const hasDT = $.fn.DataTable && $.fn.DataTable.isDataTable(TABLE_SEL);
    if (hasDT) {
      const dt = $(TABLE_SEL).DataTable();
      const row = dt.row('#entrada-row-' + entradaId);
      if (row.node()) {
        const data = row.data();
        if (data[8] !== undefined) {
          data[8] = '<span class="badge bg-success">Aprovado</span>';
        }
        const tmp = document.createElement('div');
        tmp.innerHTML = data[9] || '';
        tmp.querySelectorAll('button').forEach(b => {
          if (/\bAprovar\b/i.test(b.textContent)) b.remove();
        });
        tmp.insertAdjacentHTML(
          'beforeend',
          '<span class="badge bg-success ms-1">Aprovado</span>'
        );
        data[9] = tmp.innerHTML;
        row.data(data).invalidate().draw(false);
        if (message) toastOk(message);
        return true;
      }
    }

    const tr = document.getElementById('entrada-row-' + entradaId);
    if (tr) {
      const tds = tr.querySelectorAll('td');
      if (tds[8]) {
        tds[8].innerHTML = '<span class="badge bg-success">Aprovado</span>';
      }
      if (tds[9]) {
        tds[9].querySelectorAll('button').forEach(b => {
          if (/\bAprovar\b/i.test(b.textContent)) b.remove();
        });
        tds[9].insertAdjacentHTML(
          'beforeend',
          '<span class="badge bg-success ms-1">Aprovado</span>'
        );
      }
      if (message) toastOk(message);
      return true;
    }

    if (message) toastOk(message);
    return false;
  }

  window.aprovarEntrada = function (btn, entradaId) {
    if (!entradaId) return;
    if (!confirm('Confirmar aprovação desta entrada?')) return;

    lockBtn(btn, true, 'Aprovando...');

    fetch(scRouteAprovar(entradaId), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': CSRF_TOKEN,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(async r => {
        let data = null;
        try { data = await r.json(); } catch (_) { }

        if (!r.ok) {
          const msg = (data && (data.message || data.error)) || ('HTTP ' + r.status);
          throw new Error(msg);
        }
        return data || { ok: true, message: 'Entrada aprovada.' };
      })
      .then(data => {
        if (data.ok === false) {
          throw new Error(data.message || 'Falha ao aprovar.');
        }
        const applied = updateRowAsApproved(
          entradaId,
          data.message || 'Entrada aprovada e lançada no estoque.'
        );

        setTimeout(() => {
          destroyDataTableIfAny();
          loadEntradaIndex(true);
        }, applied ? 300 : 0);
      })
      .catch(err => {
        toastErro(err.message || 'Erro ao aprovar.');
      })
      .finally(() => {
        if (btn && document.body.contains(btn)) lockBtn(btn, false);
      });
  };

  // ===============================
  // FUNÇÃO GLOBAL: carregar pedido (COM pedido)
  // ===============================
  window.loadPedidoEntrada = function loadPedidoEntrada(id) {
    $(TBODY_ITENS).empty();
    $(TBODY_RESUMO).empty();
    $(PED_HEADER).hide().empty();
    $(BOX_ITENS).hide();
    $(BOX_RESUMO).hide();
    $(BOX_META).hide();

    if (!id) {
      console.warn('[Entrada] pedido vazio');
      return;
    }

    const urlTpl = (window.SC_ROUTES && window.SC_ROUTES.entradaPedidoItens) || URL_PEDIDO_ITENS;
    if (!urlTpl) {
      console.error('[Entrada] SC_ROUTES.entradaPedidoItens ausente.');
      if (window.Swal) Swal.fire('Erro', 'Rota de itens do pedido não configurada.', 'error');
      return;
    }

    const url = urlTpl.replace('__ID__', id);

    fetch(url, {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
      .then(async r => {
        const txt = await r.text();
        try {
          return JSON.parse(txt);
        } catch (e) {
          throw new Error(
            `[${r.status}] Resposta não-JSON em ${url}:\n${txt.slice(0, 300)}…`
          );
        }
      })
      .then(({ ok, pedido, itens }) => {
        if (!ok) throw new Error('Backend retornou ok=false');

        const SD = window.SC_DATA || {};
        const depsRaw = Array.isArray(SD.depositos) ? SD.depositos : [];
        const deps = depsRaw.filter(d => String(d.id) !== '7');

        const depOptionsHtml = deps
          .map(d => `<option value="${d.id}">${d.nome}</option>`)
          .join('');

        $(PED_HEADER).show().html(
          `<div class="alert alert-light-primary">
            <strong>Pedido #${pedido.id}</strong> — Fornecedor: <strong>${pedido.fornecedor ?? ''}</strong>
          </div>`
        );

        $(BOX_META).show();
        $(ST_STATUS).val('incompleto');

        // Resumo por produto
        const resumoMap = new Map();
        (itens || []).forEach(row => {
          const key = String(row.produto_id);
          if (!resumoMap.has(key)) {
            resumoMap.set(key, {
              produto_id: row.produto_id,
              nome: row.produto ?? '',
              qtdPedidoTotal: 0
            });
          }
          const inc = parseInt(row.qtd_pedido || 1, 10);
          resumoMap.get(key).qtdPedidoTotal += (inc > 1 ? inc : 1);
        });

        resumoMap.forEach(agg => {
          $(TBODY_RESUMO).append(
            `<tr data-prod="${agg.produto_id}">
               <td>${agg.produto_id}</td>
               <td>${agg.nome}</td>
               <td id="resumo-total-${agg.produto_id}">${agg.qtdPedidoTotal}</td>
               <td>
                 <input type="number" step="0.0001" min="0"
                        class="form-control resumo-lancar"
                        name="resumo[qtd_lancar][${agg.produto_id}]" value="">
               </td>
               <td id="resumo-digitado-${agg.produto_id}"></td>
               <td id="resumo-diff-${agg.produto_id}"></td>
               <td>
                 <select class="form-control res-dep-sel" data-prod="${agg.produto_id}">
                   <option value="">Selecione...</option>
                   ${depOptionsHtml}
                 </select>
               </td>
               <td>
                 <select class="form-control res-galp-sel" data-prod="${agg.produto_id}" disabled>
                   <option value="">Selecione...</option>
                 </select>
               </td>
               <td>
                 <select class="form-control res-local-sel" data-prod="${agg.produto_id}" disabled>
                   <option value="">Selecione...</option>
                 </select>
               </td>
             </tr>`
          );
        });

        $(BOX_RESUMO).show();

        // Detalhe (linha a linha)
        let idx = 0;
        (itens || []).forEach(row => {
          const qtd = parseInt(row.qtd_pedido || 1, 10);
          const repeticoes = (qtd > 1 ? qtd : 1);

          for (let n = 1; n <= repeticoes; n++) {
            const legendaQtd = (repeticoes > 1)
              ? `${n}/${repeticoes}`
              : (row.qtd_pedido ?? '1');

            $(TBODY_ITENS).append(
              `<tr data-prod="${row.produto_id}">
                 <td>
                   ${row.produto_id}
                   <input type="hidden" name="itens[produto_id][${idx}]"     value="${row.produto_id}">
                   <input type="hidden" name="itens[pedido_item_id][${idx}]" value="${row.pedido_item_id}">
                   <input type="hidden" name="itens[qtd_pedido][${idx}]"     value="${row.qtd_pedido ?? ''}">
                   <input type="hidden" name="itens[qtd][${idx}]"            value="1">
                   <input type="hidden" name="itens[deposito_id][${idx}]"    class="h-deposito-id" value="">
                   <input type="hidden" name="itens[galpao_id][${idx}]"      class="h-galpao-id"   value="">
                   <input type="hidden" name="itens[local_id][${idx}]"       class="h-local-id"    value="">
                 </td>
                 <td>${row.produto ?? ''}</td>
                 <td>${legendaQtd}</td>
                 <td>
                   <input type="number" step="0.01" min="0"
                          name="itens[valor_unit][${idx}]"
                          class="form-control"
                          value="${row.valor_unit_pedido ?? ''}">
                 </td>
                 <td><input type="text" name="itens[lote][${idx}]"  class="form-control"></td>
                 <td><input type="text" name="itens[serie][${idx}]" class="form-control"></td>
               </tr>`
            );
            idx++;
          }
        });

        function linhasDetalheDoProduto(produtoId) {
          return $(TBODY_ITENS)
            .find(`tr[data-prod="${produtoId}"] input[name^="itens[qtd]"]`)
            .length;
        }

        function calcResumoDiferencas() {
          let temVazio = false;
          let temDivergencia = false;

          $(TBODY_RESUMO).find('tr').each(function () {
            const prod = $(this).data('prod');
            const digitadoTxt = $(this).find('.resumo-lancar').val();
            const digitado = digitadoTxt === ''
              ? null
              : parseFloat(String(digitadoTxt).replace(',', '.'));

            const qtdDetalhe = $(TBODY_ITENS)
              .find(`tr[data-prod="${prod}"] input[name^="itens[qtd]"]`)
              .length;

            if (digitado === null || isNaN(digitado)) {
              temVazio = true;
            } else if (digitado !== qtdDetalhe) {
              temDivergencia = true;
            }
          });

          return { temVazio, temDivergencia };
        }

        function atualizarStatusConferencia() {
          const { temVazio, temDivergencia } = calcResumoDiferencas();
          if (temVazio) {
            $(ST_STATUS).val('incompleto');
          } else if (temDivergencia) {
            $(ST_STATUS).val('divergente');
          } else {
            $(ST_STATUS).val('completo');
          }
        }

        function recomputaLinhaResumo(produtoId) {
          const qtdDetalhe = linhasDetalheDoProduto(produtoId);
          const $inpTotal = $(`tr[data-prod="${produtoId}"] .resumo-lancar`);
          const totalDigitado = parseFloat(
            ($inpTotal.val() || '').toString().replace(',', '.')
          );

          $(`#resumo-digitado-${produtoId}`).text(
            (qtdDetalhe || qtdDetalhe === 0) ? String(qtdDetalhe) : ''
          );
          $(`#resumo-diff-${produtoId}`).text(
            isNaN(totalDigitado)
              ? ''
              : String(totalDigitado - qtdDetalhe)
          );
          atualizarStatusConferencia();
        }

        function setQtdNotaManualTotal($scope) {
          const $resumos = ($scope && $scope.length ? $scope : $(document)).find('.resumo-lancar');
          let totalNota = 0;
          $resumos.each(function () {
            const v = parseFloat(String($(this).val() || '').replace(',', '.'));
            if (!isNaN(v)) totalNota += v;
          });
          $('#qtd_nota_manual').val(String(totalNota));
          return totalNota;
        }

        $(TBODY_RESUMO).find('.resumo-lancar').each(function () {
          const $inp = $(this);
          const prod = $inp.closest('tr').data('prod');
          $inp.off('input.sc').on('input.sc', function () {
            recomputaLinhaResumo(prod);
            setQtdNotaManualTotal($(TBODY_RESUMO));
          });
          recomputaLinhaResumo(prod);
        });

        $(BOX_ITENS).show();
        console.info('[Entrada] Pedido carregado com sucesso:', { id, itens: itens?.length });
      })
      .catch(err => {
        console.error('[Entrada] Falha ao carregar itens do pedido:', err);
        $(PED_HEADER).show().html(
          '<div class="alert alert-danger">Não foi possível carregar os itens do pedido.</div>'
        );
        if (window.Swal) Swal.fire('Erro', String(err.message || err), 'error');
      });
  };

  // ===============================
  // CREATE PAGE (global)
  // ===============================
  window.bootCreatePage = async function bootCreatePage() {
    const $form = $(FORM_SEL);
    if (!$form.length) return;

    // ===== ROTAS EM RUNTIME =====
    const RUNTIME = window.SC_ROUTES || {};
    const URL_FORN_SEL2_RT = RUNTIME.fornecedoresSelect2 || URL_FORN_SEL2;
    const URL_PROD_SEL2_RT = RUNTIME.produtosSelect2 || URL_PROD_SEL2; // aqui vem a rota sem noteiro
    const URL_GALPOES_DEP_RT = RUNTIME.galpoesPorDepositoEntrada || URL_GALPOES_DEP;
    const URL_LOCAIS_GALP_RT = RUNTIME.locaisPorGalpaoEntrada || URL_LOCAIS_GALP;
    const URL_SALDO_PROD_RT = RUNTIME.produtosSaldo || URL_SALDO_PROD;
    const URL_LOCAL_QUICK_RT = RUNTIME.localQuickStore || URL_LOCAL_QUICK;

    // ---------- Select2 AJAX (sem pedido) ----------
    if ($.fn.select2) {
      const select2Ajax = (url) => ({
        url,
        dataType: 'json',
        delay: 250,
        cache: true,
        data: params => {
          const term = (params.term || '').trim();
          return {
            q: term,
            page: params.page || 1
          };
        },
        processResults: (data) => {
          const results = Array.isArray(data) ? data : (data?.results || []);
          const more = !!(data?.pagination?.more);
          return { results, pagination: { more } };
        },
        transport: function (params, success, failure) {
          // NÃO FAZER REQUISIÇÃO quando q estiver vazio ou muito curto
          const q = (params.data && params.data.q ? params.data.q.trim() : '');
          if (!q || q.length < 2) {
            success({ results: [], pagination: { more: false } });
            return null; // evita $.ajax
          }

          params.beforeSend = function (xhr) {
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
          };

          const req = $.ajax(params);
          req.then(success);
          req.fail(failure);
          return req;
        }
      });

      const commonOpts = {
        theme: 'bootstrap-5',
        width: '100%',
        allowClear: true,
        minimumInputLength: 2, // só busca depois de 2 caracteres
        dropdownParent: $(SEC_SEM_PED),
        placeholder: 'Selecione o produto…',
        language: {
          errorLoading: () => 'Não foi possível carregar os resultados.',
          inputTooShort: () => 'Digite pelo menos 2 caracteres',
          loadingMore: () => 'Carregando mais resultados…',
          noResults: () => 'Nenhum resultado encontrado',
          searching: () => 'Buscando…',
          removeAllItems: () => 'Remover todos os itens'
        }
      };

      // helpers de formatação do PRODUTO
      function s2NormProd(item) {
        const clean = (s) => String(s || '').replace(/\s+/g, ' ').trim();

        if (!item || item.id === '' || item.id == null) {
          return { id: '', name: clean(item?.text || '') };
        }

        const t = clean(item.text || '');
        const id = clean(item.codigo ?? item.cod ?? item.id ?? '');
        let name = clean(item.nome ?? item.descricao ?? item.desc ?? '');

        if (!name && t) {
          const m = t.match(/^\s*([^-–—]+)\s*[-–—]\s*(.+)$/);
          if (m) {
            if (!id) {
              return { id: clean(m[1]), name: clean(m[2]) };
            }
            name = clean(m[2]);
          } else {
            name = t;
          }
        }

        if (id) {
          const re = new RegExp(
            '^' + id.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*[-–—]\\s*',
            'i'
          );
          name = name.replace(re, '');
        }

        const parts = name.split(/\s*[-–—]\s*/).filter(Boolean);
        if (
          parts.length >= 2 &&
          parts.every(p => p.toLowerCase() === parts[0].toLowerCase())
        ) {
          name = parts[0];
        }

        return { id: id || '', name };
      }

      function s2TplResult(item) {
        if (item.loading) return item.text;
        const { id, name } = s2NormProd(item);
        const idHtml = id ? `<span class="s2-id">${id}</span>` : '';
        const dashHtml = id && name
          ? `<span class="s2-dash"> — </span>`
          : '';
        const nmHtml = name ? `<span class="s2-name">${name}</span>` : '';
        return `<div class="s2-card">${idHtml}${dashHtml}${nmHtml}</div>`;
      }

      function s2TplSelection(item) {
        if (!item || item.id === '' || item.id == null) {
          return item?.text || '';
        }
        const { id, name } = s2NormProd(item);
        return (id && name)
          ? `${id} — ${name}`
          : (id || name || item.text || '');
      }

      if (URL_PROD_SEL2_RT) {
        $(SP_PROD_SEL)
          .select2({
            ...commonOpts,
            ajax: select2Ajax(URL_PROD_SEL2_RT),
            templateResult: s2TplResult,
            templateSelection: s2TplSelection,
            escapeMarkup: m => m,
            dropdownCssClass: 'select2-prod-dd'
          })
          .on('change', updateSaldoHeader);
      } else {
        $(SP_PROD_SEL).on('change', updateSaldoHeader);
      }

    } else {
      $(SP_PROD_SEL).on('change', updateSaldoHeader);
    }

    // ---------- partes do fluxo COM pedido ----------
    const $modoSel = $(MODO_SEL);
    const $secPedido = $(SEC_PEDIDO);
    const $selPedido = $(SEL_PEDIDO);
    const $pedHeader = $(PED_HEADER);
    const $boxMeta = $(BOX_META);
    const $stStatus = $(ST_STATUS);
    const $inpUser = $(INP_USER);
    const $boxResumo = $(BOX_RESUMO);
    const $tbodyResumo = $(TBODY_RESUMO);
    const $boxItens = $(BOX_ITENS);
    const $tbodyItens = $(TBODY_ITENS);

    // ---------- partes do fluxo SEM pedido ----------
    const $secSemPed = $(SEC_SEM_PED);

    // helper: remove depósito 7 da lista de depósitos (somente entradas)
    function sanitizeDeps(arr) {
      return (Array.isArray(arr) ? arr : []).filter(d => String(d.id) !== '7');
    }

    try {
      const SD = window.SC_DATA || {};
      depsCache = sanitizeDeps(Array.isArray(SD.depositos) ? SD.depositos : []);
      if ($inpUser.length && SD.userName) {
        $inpUser.val(SD.userName);
      }
    } catch (_) {
      depsCache = [];
    }

    if (!depsCache.length && URL_DEPOSITOS_JS) {
      try {
        const j = await fetch(URL_DEPOSITOS_JS, {
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        }).then(r => r.json());
        depsCache = sanitizeDeps(j.depositos || []);
      } catch (_) { }
    }

    const depOptionsHtml = depsCache
      .map(d => `<option value="${d.id}">${d.nome}</option>`)
      .join('');

    // ===== Helpers de fetch robustos =====
    async function fetchJson(url) {
      const r = await fetch(url, {
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    }

    const fetchGalpoes = async (depId) => {
      if (!URL_GALPOES_DEP_RT || !depId) return [];
      const url = URL_GALPOES_DEP_RT.replace('__ID__', depId);
      try {
        const j = await fetchJson(url);
        const arr = Array.isArray(j) ? j : (j.galpoes || j.data || []);
        return (arr || [])
          .map(g => ({
            id: g.id ?? g.galpao_id ?? g.value ?? '',
            nome: g.nome ?? g.descricao ?? g.galpao ?? g.text ?? ''
          }))
          .filter(x => x.id);
      } catch (e) {
        console.warn('Falha ao carregar galpões:', e);
        return [];
      }
    };

    const fetchLocais = async (galpId) => {
      if (!URL_LOCAIS_GALP_RT || !galpId) return [];
      const url = URL_LOCAIS_GALP_RT.replace('__ID__', galpId);
      try {
        const j = await fetchJson(url);
        const arr = Array.isArray(j) ? j : (j.locais || j.data || []);
        return (arr || []).map(l => {
          const id = l.id ?? l.local_id ?? l.value ?? '';
          const loc = l.local ?? l.nome ?? l.descricao ?? l.text ?? '';
          const rua = l.rua ?? '';
          const nome = loc + (rua ? ` — ${rua}` : '');
          return id ? { id, local: loc, rua, nome } : null;
        }).filter(Boolean);
      } catch (e) {
        console.warn('Falha ao carregar locais:', e);
        return [];
      }
    };

    // ===== Quick Local (inline) – SEM PEDIDO =====
    function removeQuickWrap($anchor) {
      if (!$anchor || !$anchor.length) return;
      const $wrap = $anchor.siblings('.local-quick-wrap');
      if ($wrap.length) $wrap.remove();
    }

    function showQuickLocal($select, galpaoId, galpaoNome) {
      if (!URL_LOCAL_QUICK_RT) {
        toastErro('Rota para criar local não configurada.');
        $select.val('').trigger('change');
        return;
      }
      if (!galpaoId) {
        toastErro('Selecione um galpão antes de criar o local.');
        $select.val('').trigger('change');
        return;
      }

      removeQuickWrap($select);

      const wrap = document.createElement('div');
      wrap.className = 'local-quick-wrap mt-2';
      wrap.innerHTML = `
  <div class="input-group">
    <input type="text" class="form-control" placeholder="Nome do novo local"
           aria-label="Nome do novo local" maxlength="100">

    <button id="save-local" type="button" class="btn btn-primary btn-save" title="Salvar">
      <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
      <span class="btn-label-fhd ms-1">Salvar</span>
    </button>

    <button type="button" class="btn btn-light btn-cancel" title="Cancelar">
      <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      <span class="btn-label-fhd ms-1">Cancelar</span>
    </button>
  </div>
  <div class="form-text">Galpão: <strong>${galpaoNome || galpaoId}</strong></div>
`;
      $select.after(wrap);

      const $wrap = $(wrap);
      const $inp = $wrap.find('input');
      const $btnS = $wrap.find('.btn-save');
      const $btnC = $wrap.find('.btn-cancel');

      const lock = (on) => {
        $btnS.prop('disabled', !!on);
        $btnS.html(
          on
            ? '<span class="spinner-border spinner-border-sm me-1"></span><span class="btn-label-fhd">Salvando…</span>'
            : '<i class="bi bi-save"></i><span class="btn-label-fhd ms-1">Salvar</span>'
        );
      };

      $btnC.on('click', () => {
        removeQuickWrap($select);
        $select.val('').trigger('change');
      });

      $btnS.on('click', async () => {
        const nome = ($inp.val() || '').trim();
        if (!nome) {
          $inp.focus();
          return;
        }
        lock(true);
        try {
          const r = await fetch(URL_LOCAL_QUICK_RT, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
              'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ galpao_id: galpaoId, local: nome })
          });
          const j = await r.json().catch(() => ({}));
          if (!r.ok || j.ok === false) {
            throw new Error(j?.message || 'Falha ao criar local.');
          }

          const optOutro = $select.find(`option[value="${OUTRO_VAL}"]`);
          const $newOpt = $('<option>').val(j.id).text(j.nome || nome);
          if (optOutro.length) optOutro.before($newOpt); else $select.append($newOpt);

          $select.val(String(j.id)).trigger('change');
          toastOk('Local criado.');
          removeQuickWrap($select);
        } catch (e) {
          toastErro(e.message || 'Erro ao criar local.');
        } finally {
          lock(false);
        }
      });

      $inp.focus();
    }

    // ===== Saldo Atual (produto/endereço)
    let saldoAbort = null;
    function fmt0(n) {
      return Number(n || 0).toLocaleString('pt-BR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
      });
    }

    async function updateSaldoHeader() {
      const prodId = $(SP_PROD_SEL).val();
      const depId = $(SP_DEP_HDR).val() || '';
      const galpId = $(SP_GALP_HDR).val() || '';
      const locId = $(SP_LOCAL_HDR).val() || '';

      const $saldo = $(SP_SALDO_INP);
      const $hint = $(SP_SALDO_HINT);
      if (!$saldo.length) return;

      if (!prodId || !URL_SALDO_PROD_RT) {
        $saldo.val('0');
        if ($hint.length) $hint.text('').addClass('d-none');
        return;
      }

      $saldo.val('...');
      if ($hint.length) $hint.text('').addClass('d-none');

      try {
        if (saldoAbort) saldoAbort.abort();
        saldoAbort = new AbortController();

        const qs = new URLSearchParams({
          produto_id: prodId,
          deposito_id: depId,
          galpao_id: galpId,
          local_id: locId
        });

        const r = await fetch(`${URL_SALDO_PROD_RT}?${qs.toString()}`, {
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          signal: saldoAbort.signal
        });

        const j = await r.json();
        if (!j || j.ok === false) {
          throw new Error(j?.message || 'Falha ao obter saldo');
        }

        $saldo.val(fmt0(j.saldo_total));
        if ($hint.length) $hint.text('').addClass('d-none');

      } catch (e) {
        if (e.name !== 'AbortError') {
          $saldo.val('0');
          if ($hint.length) $hint.text('').addClass('d-none');
          console.warn('Saldo:', e.message || e);
        }
      }
    }

    // ===== Requireds (sem pedido) – UX
    function addErr($el, msg) {
      $el.addClass('is-invalid');
      if ($el.next('.invalid-feedback.sc').length === 0) {
        $el.after('<div class="invalid-feedback sc"></div>');
      }
      $el.next('.invalid-feedback.sc').text(msg || 'Obrigatório.');
    }

    function clearErr($el) {
      $el.removeClass('is-invalid');
      $el.next('.invalid-feedback.sc').remove();
    }

    function validateSemPedidoRequired() {
      let ok = true;
      const $prod = $(SP_PROD_SEL);
      const $qtd = $(SP_QTD_SEL);
      const $dep = $(SP_DEP_HDR);
      const $galp = $(SP_GALP_HDR);
      const $loc = $(SP_LOCAL_HDR);

      if (!$prod.val()) {
        addErr($prod, 'Informe o produto.');
        ok = false;
      }

      const qtd = parseFloat(($qtd.val() || '').toString().replace(',', '.'));
      if (!(qtd > 0)) {
        addErr($qtd, 'Informe a quantidade (> 0).');
        ok = false;
      }

      // valor unitário agora é OPCIONAL

      if (!$dep.val()) {
        addErr($dep, 'Selecione o depósito.');
      }
      if (!$galp.val()) {
        addErr($galp, 'Selecione o galpão.');
        ok = false;
      }

      const locVal = $loc.val();
      if (!locVal || locVal === OUTRO_VAL) {
        addErr($loc, 'Selecione o local.');
        ok = false;
      }

      return ok;
    }

    $(document).on(
      'input change select2:select select2:clear',
      `${SP_PROD_SEL},${SP_QTD_SEL},${SP_VLU_SEL},${SP_DEP_HDR},${SP_GALP_HDR},${SP_LOCAL_HDR},${SP_OBS_SEL}`,
      function () {
        clearErr($(this));
      }
    );

    function toggleModo() {
      const v = ($modoSel.val() || 'manual');

      $secPedido.toggle(v === 'manual');
      $secSemPed.toggle(v === 'manual_sem_pedido');
      $(BOX_XML).toggle(v === 'xml');

      const reqFields = [
        SP_PROD_SEL,
        SP_QTD_SEL,
        // SP_VLU_SEL, // valor unitário não é mais obrigatório
        SP_DEP_HDR,
        SP_GALP_HDR,
        SP_LOCAL_HDR
      ]; // observação continua opcional

      if (v === 'manual_sem_pedido') {
        reqFields.forEach(s => $(s).attr('required', true));

        if (!regraDepositoInfoShown && window.Swal) {
          Swal.fire({
            icon: 'info',
            title: 'Regras de endereçamento',
            html:
              '<div class="text-start small">' +
              '<p class="mb-1"><strong>• Depósito 7 (Montagem)</strong> é exclusivo para <strong>saídas</strong> — não permite entradas.</p>' +
              '<p class="mb-0"><strong>• Depósito 4 (Manutenção)</strong> aceita entradas apenas no <strong>galpão 9 (Almoxarifado)</strong>.</p>' +
              '</div>'
          });
          regraDepositoInfoShown = true;
        }
      } else {
        reqFields.forEach(s => $(s).removeAttr('required'));
        reqFields.forEach(s => clearErr($(s)));
      }

      if (v !== 'manual') {
        $selPedido.val('').trigger('change');
        $pedHeader.hide().empty();
        $boxMeta.hide();
        $boxResumo.hide(); $tbodyResumo.empty();
        $boxItens.hide(); $tbodyItens.empty();
      }

      if (v !== 'manual_sem_pedido') {
        $(SP_PROD_SEL).val('').trigger('change');
        $(SP_QTD_SEL).val('0');
        $(SP_VLU_SEL).val('');
        $(SP_VLTOT_SEL).val('0,00');
        $(SP_TBODY).empty();
        $(SP_OBS_SEL).val('');
        const $saldo = $(SP_SALDO_INP);
        const $hint = $(SP_SALDO_HINT);
        if ($saldo.length) $saldo.val('0');
        if ($hint && $hint.length) $hint.text('');
        ensureSpEmptyRow();
        if (window.recalcQtdNotaSemPedido) window.recalcQtdNotaSemPedido();
      } else {
        ensureSpEmptyRow();
        recalcHeaderTotal();
        updateSaldoHeader();
        if (window.recalcQtdNotaSemPedido) window.recalcQtdNotaSemPedido();
      }
    }

    $modoSel.off('change.sc').on('change.sc', toggleModo);
    toggleModo();

    // ===== Cabeçalho (sem pedido): Depósito/Galpão/Local =====
    const $hdrDep = $(SP_DEP_HDR);
    const $hdrGalp = $(SP_GALP_HDR);
    const $hdrLoc = $(SP_LOCAL_HDR);

    if ($hdrDep.length) {
      $hdrDep.html('<option value="">Selecione...</option>' + depOptionsHtml);
    }
    $hdrGalp.prop('disabled', true).html('<option value="">Selecione...</option>');
    $hdrLoc.prop('disabled', true).html('<option value="">Selecione...</option>');

    // Depósito -> Galpões
    $hdrDep.off('change.sp.hdr').on('change.sp.hdr', async function () {
      const depId = this.value || '';
      $hdrGalp.prop('disabled', true).html('<option value="">Carregando...</option>');
      $hdrLoc.prop('disabled', true).html('<option value="">Selecione...</option>');
      removeQuickWrap($hdrLoc);

      const galpoes = await fetchGalpoes(depId);

      if (!galpoes.length && depId) {
        if (depId === '7') {
          toastErro('O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas. Selecione outro depósito.');
        } else {
          toastErro('Nenhum galpão disponível para este depósito. Verifique as regras ou a configuração.');
        }
      }

      $hdrGalp.html(
        '<option value="">Selecione...</option>' +
        galpoes.map(g => `<option value="${g.id}">${g.nome}</option>`).join('')
      );
      $hdrGalp.prop('disabled', galpoes.length === 0);
      $hdrGalp.val('').trigger('change');
      $hdrLoc.val('').trigger('change');

      if (!galpoes.length) {
        console.warn('Nenhum galpão retornado para depósito', depId);
      }
      updateSaldoHeader();
    });

    // Galpão -> Locais
    $hdrGalp.off('change.sp.hdr').on('change.sp.hdr', async function () {
      const galpId = this.value || '';
      $hdrLoc.prop('disabled', true).html('<option value="">Carregando...</option>');
      removeQuickWrap($hdrLoc);

      const locais = await fetchLocais(galpId);

      if (!locais.length && galpId) {
        const depId = $hdrDep.val() || '';
        if (depId === '4') {
          toastErro('No depósito 4, apenas o galpão 9 aceita entradas e/ou ainda não há locais cadastrados.');
        } else {
          console.warn('Nenhum local retornado para galpão', galpId);
        }
      }

      $hdrLoc.html(
        '<option value="">Selecione...</option>' +
        locais.map(l => `<option value="${l.id}">${l.nome ?? l.local ?? ''}</option>`).join('') +
        `<option value="${OUTRO_VAL}">Outro…</option>`
      );
      $hdrLoc.prop('disabled', !galpId);
      $hdrLoc.val('').trigger('change');

      updateSaldoHeader();
    });

    // Local (inclui "Outro…")
    $hdrLoc.off('change.sp.hdr2').on('change.sp.hdr2', function () {
      const val = this.value || '';
      if (val === OUTRO_VAL) {
        const galpId = $hdrGalp.val() || '';
        const galpNm = $(`${SP_GALP_HDR} option:selected`).text();
        showQuickLocal($(this), galpId, galpNm);
      } else {
        removeQuickWrap($(this));
      }
      updateSaldoHeader();
    });

    // ===== Handler do select de pedido =====
    $(SEL_PEDIDO).off('change.sc').on('change.sc', function () {
      const id = $(this).val();
      if (window.loadPedidoEntrada) {
        window.loadPedidoEntrada(id);
      }
    });

    // ===== FLUXO SEM PEDIDO =====
    function recalcHeaderTotal() {
      const qtd = parseFloat($(SP_QTD_SEL).val() || '0') || 0;
      const vlu = getValorUnit();
      const tot = qtd * vlu;
      $(SP_VLTOT_SEL).val(
        Number(tot || 0).toLocaleString('pt-BR', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        })
      );
      return tot;
    }

    $(document).on('input change', `${SP_QTD_SEL}, ${SP_VLU_SEL}`, recalcHeaderTotal);
    recalcHeaderTotal();

    function spBuildEnderecoDisplay(idx, depId, depName, galpId, galpName, localId, localName) {
      const parts = [];
      if (depName) parts.push(depName);
      if (galpName) parts.push(galpName);
      if (localName) parts.push(localName);
      const label = parts.join(' / ') || '-';

      return `
        <td style="min-width:220px">
          ${escHtml(label)}
          <input type="hidden" name="itens[deposito_id][${idx}]" value="${depId || ''}">
          <input type="hidden" name="itens[galpao_id][${idx}]"   value="${galpId || ''}">
          <input type="hidden" name="itens[local_id][${idx}]"    value="${localId || ''}">
        </td>`;
    }

    const fmtIntBR = (n) => Number(n || 0).toLocaleString('pt-BR');

    window.recalcQtdNotaSemPedido = function () {
      const rows = document.querySelectorAll(
        `${SP_TBODY} tr[data-row="item"] input[name^="itens[qtd]"]`
      );
      let total = 0;
      rows.forEach(inp => {
        const v = parseFloat(inp.value || '0');
        if (!isNaN(v)) total += v;
      });
      const el = document.getElementById('qtd_nota_manual');
      if (el) el.value = String(total);
      return total;
    };

    window.spAddProduto = function () {
      if (!validateSemPedidoRequired()) {
        toastErro('Preencha os campos obrigatórios.');
        return;
      }

      const $sel = $(SP_PROD_SEL);
      const $qtd = $(SP_QTD_SEL);
      const $vl = $(SP_VLU_SEL);

      const prodId = $sel.val();
      if (!prodId) return;

      const qtdVal = Number($qtd.val() || 0);
      const vlVal = getValorUnit();      // pode ser 0 (opcional)
      const vlTot = qtdVal * vlVal;

      const depHdrId = $(SP_DEP_HDR).val() || '';
      const galpHdrId = $(SP_GALP_HDR).val() || '';
      const localHdrId = $(SP_LOCAL_HDR).val() || '';

      if (localHdrId === OUTRO_VAL) {
        toastErro('Finalize o cadastro do local antes de adicionar o item.');
        return;
      }

      const depName = depHdrId ? $(SP_DEP_HDR + ' option:selected').text() : '';
      const galpName = galpHdrId ? $(SP_GALP_HDR + ' option:selected').text() : '';
      const localName = localHdrId ? $(SP_LOCAL_HDR + ' option:selected').text() : '';

      const idx = document.querySelectorAll(`${SP_TBODY} tr[data-row="item"]`).length;
      const nome = $sel.find('option:selected').text();

      const obsRaw = $(SP_OBS_SEL).val() || '';
      const obsTxt = obsRaw.trim();
      const obsEsc = escHtml(obsTxt);

      const saldoAtualNum = parseFloat(
        String($(SP_SALDO_INP).val() || '0').replace(/\./g, '').replace(',', '.')
      ) || 0;
      const saldoAtualizadoNum = saldoAtualNum + qtdVal;

      const tr = document.createElement('tr');
      tr.setAttribute('data-row', 'item');
      tr.innerHTML = `
  <td style="min-width:80px">
    ${prodId}
    <input type="hidden" name="itens[produto_id][${idx}]" value="${prodId}">
  </td>
  <td>${escHtml(nome)}</td>

  <!-- Saldo Atual -->
  <td style="min-width:120px" class="sc-emph">
    ${fmtIntBR(saldoAtualNum)}
    <input type="hidden" name="itens[saldo_atual][${idx}]" value="${saldoAtualNum}">
  </td>

  <!-- Qtd -->
  <td style="min-width:120px" class="sc-emph">
    ${qtdVal}
    <input type="hidden" name="itens[qtd][${idx}]" value="${qtdVal}">
  </td>

  <!-- Saldo Atualizado -->
  <td style="min-width:140px" class="sc-emph">
    ${fmtIntBR(saldoAtualizadoNum)}
    <input type="hidden" name="itens[saldo_atualizado][${idx}]" value="${saldoAtualizadoNum}">
  </td>

  <td style="min-width:120px">
    ${vlVal.toFixed(2)}
    <input type="hidden" name="itens[valor_unit][${idx}]" value="${vlVal}">
  </td>
  <td style="min-width:120px">
    ${vlTot.toFixed(2)}
    <input type="hidden" name="itens[valor_total][${idx}]" value="${vlTot}">
  </td>

  <!-- Observação -->
  <td style="min-width:200px">
    ${obsEsc}
    <input type="hidden" name="itens[obs][${idx}]" value="${obsTxt}">
  </td>

  ${spBuildEnderecoDisplay(idx, depHdrId, depName, galpHdrId, galpName, localHdrId, localName)}

  <td style="min-width:80px">
    <button type="button" class="btn btn-sm btn-outline-danger" onclick="spRemoveRow(this)">Remover</button>
  </td>
`;
      document.querySelector(SP_TBODY).appendChild(tr);

      [SP_PROD_SEL, SP_QTD_SEL, SP_VLU_SEL, SP_DEP_HDR, SP_GALP_HDR, SP_LOCAL_HDR]
        .forEach(sel => clearErr($(sel)));

      $qtd.val('0');
      $vl.val('');
      $(SP_VLTOT_SEL).val('0,00');
      $(SP_OBS_SEL).val('');

      if ($.fn.select2) {
        $sel.val(null).trigger('change');
      } else {
        $sel.val('');
      }

      updateSpEmptyState();
      updateSaldoHeader();
      window.recalcQtdNotaSemPedido();
    };

    // Eventos que disparam atualização do saldo
    $(SP_PROD_SEL).on('select2:select select2:clear change', updateSaldoHeader);
    $hdrDep.on('change.saldo', updateSaldoHeader);
    $hdrGalp.on('change.saldo', updateSaldoHeader);
    $hdrLoc.on('change.saldo', updateSaldoHeader);

    ensureSpEmptyRow();
    updateSaldoHeader();
    window.recalcQtdNotaSemPedido();
  };

  // ===============================
  // BOOT (Index + gatilhos)
  // ===============================
  $(document).ready(function () {
    $(document).on('click', TAB_BTN_SEL, function () {
      const el = document.querySelector(TAB_BTN_SEL);
      if (window.bootstrap && bootstrap.Tab && el) {
        try { new bootstrap.Tab(el).show(); } catch (_) { }
      }
      loadEntradaIndex();
    });

    const pane = document.querySelector(PANE_SEL);
    if (pane && pane.classList.contains('show') && pane.classList.contains('active')) {
      loadEntradaIndex();
    }

    $('a[data-bs-toggle="pill"][href="' + PANE_SEL + '"]').on('shown.bs.tab', function () {
      loadEntradaIndex();
    });

    if (document.querySelector(FORM_SEL)) {
      setTimeout(() => {
        try {
          if (typeof window.bootCreatePage === 'function') window.bootCreatePage();
        } catch (e) {
          console.error('Falha ao iniciar create:', e);
        }
      }, 0);
    }
  });

  // ===============================
  // UTIL ver itens (modal)
  // ===============================
  function fmtMoney(v) {
    v = Number(v || 0);
    return v.toLocaleString('pt-BR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  function fmtInt(v) {
    return Number(v || 0).toLocaleString('pt-BR');
  }

  window.verItensEntrada = function (entradaId) {
    const url = (window.SC_ROUTES?.itensEntrada || '/entrada_mercadorias/__ID__/itens')
      .replace('__ID__', entradaId);

    const $tblBody = $('#tblItensEntrada tbody');
    $tblBody.html('<tr><td colspan="13" class="text-center py-4">Carregando...</td></tr>');

    fetch(url, { headers: { 'Accept': 'application/json' } })
      .then(r => r.json())
      .then(({ ok, entrada, itens, totais }) => {
        if (!ok) {
          $tblBody.html(
            '<tr><td colspan="13" class="text-center text-danger">Erro ao carregar.</td></tr>'
          );
          return;
        }

        $('#mi-title').text(`#${entrada.id}`);
        $('#mi-header').html(
          `Fornecedor: <strong>${entrada.fornecedor ?? ''}</strong> &nbsp;•&nbsp;
           Pedido: <strong>#${entrada.pedido_compra_id}</strong> &nbsp;•&nbsp;
           NF-e: <strong>${entrada.numero_nfe ?? '-'}</strong> &nbsp;•&nbsp;
           Status: <span class="badge bg-secondary text-uppercase">${entrada.status_conferencia}</span> &nbsp;•&nbsp;
           Entrada: ${entrada.data_entrada}`
        );

        let html = '';
        (itens || []).forEach((r, idx) => {
          const obsTxt = r.obs || '';
          html += `<tr>
            <td>${idx + 1}</td>
            <td>${r.produto_id}</td>
            <td>${r.produto ?? ''}</td>
            <td>${r.ncm_codigo ?? r.ncm_id ?? ''}</td>
            <td>${fmtInt(r.qtd)}</td>
            <td>${fmtMoney(r.valor_unit)}</td>
            <td>${fmtMoney(r.valor_total)}</td>
            <td>${r.lote ?? ''}</td>
            <td>${r.serie ?? ''}</td>
            <td>${r.deposito ?? ''}</td>
            <td>${r.galpao ?? ''}</td>
            <td>${r.local ?? ''}</td>
            <td>${escHtml(obsTxt)}</td>
          </tr>`;
        });

        $tblBody.html(html || '<tr><td colspan="13" class="text-center">Sem itens.</td></tr>');

        $('#mi-t-qtd').text(fmtInt(totais?.qtd || 0));
        $('#mi-t-vtot').text(fmtMoney(totais?.valor_total || 0));

        const m = new bootstrap.Modal(document.getElementById('modalItensEntrada'));
        m.show();

        $('#mi-export').off('click').on('click', function () {
          exportCSV_EntradaItens(entrada, itens);
        });
      })
      .catch(() => {
        $tblBody.html(
          '<tr><td colspan="13" class="text-center text-danger">Erro de comunicação.</td></tr>'
        );
      });
  };

  function exportCSV_EntradaItens(entrada, itens) {
    const head = [
      '#',
      'ID Produto',
      'Produto',
      'NCM',
      'Qtd',
      'Vl Unit',
      'Vl Total',
      'Lote',
      'Série',
      'Depósito',
      'Galpão',
      'Local',
      'Observação'
    ];
    const rows = (itens || []).map((r, i) => [
      i + 1,
      r.produto_id,
      (r.produto || '').replaceAll(';', ','),
      r.ncm_codigo ?? r.ncm_id ?? '',
      r.qtd,
      r.valor_unit,
      (Number(r.qtd || 0) * Number(r.valor_unit || 0)),
      r.lote ?? '',
      r.serie ?? '',
      r.deposito ?? '',
      r.galpao ?? '',
      r.local ?? '',
      (r.obs || '').replaceAll(';', ',')
    ]);

    const csv = [head]
      .concat(rows)
      .map(arr => arr.map(v =>
        `"${String(v ?? '').replace(/"/g, '""')}"`
      ).join(';'))
      .join('\r\n');

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `entrada_${entrada.id}_itens.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  // máscara do campo de valor unitário (digitando)
  document.addEventListener('input', function (e) {
    if (e.target && e.target.id === 'sp_vl_sel') {
      let digits = e.target.value.replace(/\D/g, '');
      if (!digits) {
        e.target.value = '';
        return;
      }
      let v = (parseInt(digits, 10) / 100).toFixed(2);
      v = v
        .replace('.', ',')
        .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
      e.target.value = v;
    }
  });

  function getValorUnit() {
    const raw = document.getElementById('sp_vl_sel')
      ? document.getElementById('sp_vl_sel').value
      : '0';
    return parseFloat((raw || '0').replace(/\./g, '').replace(',', '.')) || 0;
  }

  // Bloquear letras em sp_vl_sel e sp_qtd_sel
  (function () {
    const TARGET_IDS = new Set(['sp_vl_sel', 'sp_qtd_sel']);
    document.addEventListener('keydown', function (e) {
      const id = e.target && e.target.id;
      if (!TARGET_IDS.has(id)) return;
      if (/^[a-zA-Z]$/.test(e.key)) e.preventDefault();
    }, { passive: false });

    const qtd = document.getElementById('sp_qtd_sel');
    if (qtd) {
      qtd.addEventListener('input', function () {
        this.value = String(this.value || '').replace(/[a-zA-Z]/g, '');
      });
    }
  })();

})();
