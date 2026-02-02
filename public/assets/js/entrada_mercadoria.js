/* global $, window, document, bootstrap, Swal */
;(function () {
  "use strict";

  // ==========================================================
  // ENTRADA DE MERCADORIAS — JS UNIFICADO (AJUSTADO)
  // - inclui FIX: esconder/mostrar coluna Pedido de Compra (#col-pedido-compra)
  //   e controlar required/limpeza do select quando não estiver em "manual"
  // ==========================================================

  // ===============================
  // SELECTORS fixos
  // ===============================
  const TAB_BTN_SEL  = "#entradas-merc-tab";
  const PANE_SEL     = "#entrada_mercadorias";
  const TARGET_SEL   = "#retorno_entrada_mercadorias";
  const TABLE_SEL    = "#index_entradaMerc";
  const TOOLBAR_SEL  = "#entrada-dt-toolbar";

  const FORM_SEL     = "#formEntrada";
  const MODO_SEL     = "#entrada_modo";
  const BOX_XML      = "#box-xml";

  // seção manual COM pedido
  const SEC_PEDIDO    = "#section-manual-pedido";
  const SEL_PEDIDO    = "#pedido_compra_id";
  const PED_HEADER    = "#pedido_header";
  const BOX_META      = "#box-meta";
  const ST_STATUS     = "#status_conferencia";
  const INP_USER      = "#conferido_por";
  const BOX_RESUMO    = "#box-resumo";
  const TBODY_RESUMO  = "#tbodyResumo";
  const BOX_ITENS     = "#box-itens";
  const TBODY_ITENS   = "#tbodyItens";

  // coluna (wrapper) do Pedido de Compra (no seu blade)
  const COL_PEDIDO_WRAPPER = "#col-pedido-compra";

  // seção manual SEM pedido
  const SEC_SEM_PED   = "#section-manual-sem-pedido";
  const SP_PROD_SEL   = "#sp_produto_sel";
  const SP_QTD_SEL    = "#sp_qtd_sel";
  const SP_VLU_SEL    = "#sp_vl_sel";
  const SP_VLTOT_SEL  = "#sp_vl_total";
  const SP_TBODY      = "#sp_tbodyItens";
  const SP_OBS_SEL    = "#sp_obs_sel";
  const SP_DATA_ENT   = "#sp_data_entrada";

  // cabeçalho endereçamento (sem pedido)
  const SP_DEP_HDR    = "#em_dep_sel";
  const SP_GALP_HDR   = "#em_galp_sel";
  const SP_LOCAL_HDR  = "#em_local_sel";

  // Saldo (sem pedido)
  const SP_SALDO_INP  = "#sp_saldo";
  const SP_SALDO_HINT = "#sp_saldo_hint";

  // ===============================
  // CONFIG / ROUTES
  // ===============================
  const CSRF_TOKEN = (document.querySelector("meta[name='csrf-token']") || {}).content || "";
  const OUTRO_VAL  = "__OUTRO__";

  function getRoutes(strict = true) {
    const R = window.SC_ROUTES || {};
    const RT = {
      index:        R.entradaIndex,
      create:       R.entradaCreate,
      store:        R.entradaStore,

      aprovarTpl:            R.entradaAprovar,
      pedidoItensTpl:        R.entradaPedidoItens,
      galpoesPorDepositoTpl: R.galpoesPorDepositoEntrada,
      locaisPorGalpaoTpl:    R.locaisPorGalpaoEntrada,
      depositosJson:         R.depositosJson,

      fornecedoresSelect2:   R.fornecedoresSelect2,
      produtosSelect2:       R.produtosSelect2,
      produtosSaldo:         R.produtosSaldo,

      itensEntradaTpl:       R.itensEntrada,
      localQuickStore:       R.localQuickStore
    };

    if (!strict) return RT;

    const missing = [];
    if (!RT.index)  missing.push("entradaIndex");
    if (!RT.create) missing.push("entradaCreate");
    if (!RT.store)  missing.push("entradaStore");
    if (missing.length) console.error("[Entrada] SC_ROUTES incompleto. Faltando:", missing, window.SC_ROUTES);
    return RT;
  }

  function escHtml(str) {
    return String(str || "").replace(/[&<>"']/g, function (ch) {
      switch (ch) {
        case "&": return "&amp;";
        case "<": return "&lt;";
        case ">": return "&gt;";
        case '"': return "&quot;";
        case "'": return "&#39;";
      }
      return ch;
    });
  }

  function hasSwal2() {
    return !!(window.Swal && typeof Swal.fire === "function");
  }

  function toastOk(msg = "Operação realizada com sucesso!") {
    if (hasSwal2()) {
      Swal.fire({
        icon: "success",
        title: "Tudo certo!",
        text: msg,
        timer: 1800,
        showConfirmButton: false,
        toast: true,
        position: "top-end"
      });
    } else {
      alert(msg);
    }
  }

  function toastErro(msg = "Ocorreu um erro.") {
    if (hasSwal2()) {
      Swal.fire({
        icon: "error",
        title: "Ops!",
        text: msg,
        confirmButtonText: "Ok"
      });
    } else {
      alert(msg);
    }
  }

  function assertRoute(url, keyName) {
    if (!url) {
      toastErro(`Rota não configurada: ${keyName}. Verifique SC_ROUTES.`);
      throw new Error(`Rota ausente: ${keyName}`);
    }
    return url;
  }

  function tpl(urlTpl, id) {
    return String(urlTpl || "").replace("__ID__", String(id)).replace("__ID__", String(id));
  }

  function scRouteAprovar(id) {
    const { aprovarTpl } = getRoutes(true);
    return tpl(assertRoute(aprovarTpl, "entradaAprovar"), id);
  }

  async function confirmSwal(title, text) {
    if (!hasSwal2()) return window.confirm(text || title);
    const r = await Swal.fire({
      icon: "question",
      title: title || "Confirmar?",
      text: text || "",
      showCancelButton: true,
      confirmButtonText: "Sim",
      cancelButtonText: "Cancelar"
    });
    return !!r.isConfirmed;
  }

  function showLoader() {
    const $t = $(TARGET_SEL);
    $t.html(
      '<div class="sc-loading py-5 text-center">' +
        '<div class="spinner-border" role="status"></div>' +
        '<div class="mt-2">Carregando…</div>' +
      "</div>"
    );
  }

  function lockBtn(btn, locked = true, txt = "Processando...") {
    if (!btn) return;
    btn.dataset._oldHtml = btn.dataset._oldHtml || btn.innerHTML;
    btn.disabled = !!locked;
    btn.innerHTML = locked
      ? `<span class="spinner-border spinner-border-sm me-2"></span>${txt}`
      : btn.dataset._oldHtml;
  }

  function clearFieldErrors($form) {
    $form.find(".is-invalid").removeClass("is-invalid");
    $form.find(".invalid-feedback.sc").remove();
  }

  function applyFieldErrors($form, errors) {
    Object.keys(errors || {}).forEach((name) => {
      const msgs = errors[name];
      let $fields = $form.find(`[name="${name}"]`);

      if (!$fields.length && name.includes(".")) {
        const base = name.split(".")[0];
        $fields = $form.find(`[name^="${base}["]`);
      }
      if (!$fields.length) return;

      $fields.each(function () {
        const $f = $(this);
        $f.addClass("is-invalid");
        const fb = document.createElement("div");
        fb.className = "invalid-feedback sc";
        fb.textContent = Array.isArray(msgs) ? msgs[0] : String(msgs);
        if ($f.next(".invalid-feedback.sc").length === 0) $f.after(fb);
      });
    });
  }

  // Helpers BR
  function parseBRMoney(txt) {
    const s = String(txt || "0").trim();
    if (!s) return 0;
    const normalized = s.replace(/\./g, "").replace(",", ".");
    return parseFloat(normalized) || 0;
  }
  function formatBRMoney(n) {
    return Number(n || 0).toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function fmtInt(v) { return Number(v || 0).toLocaleString("pt-BR"); }

  // ===============================
  // STATE
  // ===============================
  let carregadoIndex = false;
  let depsCache = [];
  let regraDepositoInfoShown = false;
  let BOOTED_CREATE = false;

  // ===============================
  // DATATABLES (safe) — COMPAT DT v1
  // ===============================
  function destroyDataTableIfAny() {
    try {
      if ($.fn.DataTable && $.fn.DataTable.isDataTable(TABLE_SEL)) {
        $(TABLE_SEL).DataTable().destroy();
      }
    } catch (_) {}
  }

  function initDataTable() {
    if (!window.jQuery || !$.fn || !$.fn.DataTable) return;
    if (!$(TABLE_SEL).length) return;

    destroyDataTableIfAny();

    if ($(TOOLBAR_SEL).length) $(TOOLBAR_SEL).empty();

    const hasButtons = !!($.fn.dataTable && $.fn.dataTable.Buttons);

    try {
      const dt = $(TABLE_SEL).DataTable({
        order: [[0, "desc"]],
        pageLength: 30,
        lengthMenu: [10, 15, 20, 25, 30, 50],
        scrollY: 500,
        scrollCollapse: true,
        responsive: false,

        dom:
          "<'row align-items-center mb-2'<'col-md-6'B><'col-md-6'f>>" +
          "<'row'<'col-12'tr>>" +
          "<'row mt-2'<'col-md-6'i><'col-md-6'p>>",

        buttons: hasButtons
          ? [
              {
                extend: "csv",
                className: "btn btn-outline-primary btn-sm",
                title: "Relatório Entrada de Mercadorias",
                exportOptions: { columns: [0,1,2,3,4,5,6,7] }
              },
              {
                extend: "excel",
                className: "btn btn-outline-primary btn-sm",
                title: "Relatório Entrada de Mercadorias",
                exportOptions: { columns: [0,1,2,3,4,5,6,7] }
              },
              {
                extend: "print",
                className: "btn btn-outline-primary btn-sm",
                title: "Relatório Entrada de Mercadorias"
              }
            ]
          : [],

        language: {
          search: "",
          searchPlaceholder: "Pesquisar...",
          lengthMenu: "_MENU_ por página",
          info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
          infoEmpty: "Sem registros",
          zeroRecords: "Nenhum registro encontrado",
          paginate: { previous: "Anterior", next: "Próximo" }
        },

        initComplete: function () {
          if ($(TOOLBAR_SEL).length && hasButtons) {
            const $btns = $(this.api().buttons().container());
            $(TOOLBAR_SEL).append($btns);
          }
        },

        headerCallback: (thead) => $(thead).find("th").addClass("sc-thead-fix")
      });

      return dt;
    } catch (e) {
      console.error("[Entrada] DataTable init falhou:", e);
    }
  }

  // ===============================
  // AJAX loader (SEM EXECUTAR SCRIPTS)
  // ===============================
  function withPartial(url) {
    if (!url) return url;
    return url.includes("?") ? (url + "&partial=1") : (url + "?partial=1");
  }

  function mergeRoutesAndDataFromWrap($wrap) {
    const $routesA = $wrap.find('#sc_routes_entrada_json[type="application/json"]').first();
    const $dataA   = $wrap.find('#sc_data_entrada_json[type="application/json"]').first();
    const $routesB = $wrap.find('#sc_routes_entrada_root[type="application/json"]').first();
    const $dataB   = $wrap.find('#sc_data_entrada_root[type="application/json"]').first();

    const $routes = $routesA.length ? $routesA : $routesB;
    const $data   = $dataA.length   ? $dataA   : $dataB;

    let mergedAny = false;

    try {
      if ($routes.length) {
        const routes = JSON.parse($routes.text() || "{}");
        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, routes);
        mergedAny = true;
      }
    } catch (e) {
      console.error("[Entrada] Falha ao parsear rotas JSON:", e);
    }

    try {
      if ($data.length) {
        const data = JSON.parse($data.text() || "{}");
        window.SC_DATA = Object.assign({}, window.SC_DATA || {}, data);
        mergedAny = true;
      }
    } catch (e) {
      console.error("[Entrada] Falha ao parsear data JSON:", e);
    }

    return mergedAny;
  }

  function looksLikeHtmlNotFound(html) {
    const s = String(html || "");
    return /<title>\s*not found\s*<\/title>/i.test(s) || /404\s*not\s*found/i.test(s);
  }

  function loadIntoTarget(url, onReady) {
    try {
      assertRoute(url, "url");
    } catch (_) {
      $(TARGET_SEL).html('<div class="alert alert-danger m-3">Rotas não configuradas. Verifique SC_ROUTES.</div>');
      return;
    }

    showLoader();

    $.ajax({
      url: withPartial(url),
      method: "GET",
      dataType: "html",
      headers: { "X-Requested-With": "XMLHttpRequest" }
    })
      .done(function (html) {
        if (looksLikeHtmlNotFound(html)) {
          console.error("[Entrada] HTML Not Found recebido de:", url);
          $(TARGET_SEL).html(
            '<div class="alert alert-danger m-3">' +
              "<strong>Não encontrado (404)</strong><br>" +
              "Verifique se a rota existe e se o prefixo está correto." +
            "</div>"
          );
          return;
        }

        const $wrap = $("<div>").append($.parseHTML(html, document, true));
        mergeRoutesAndDataFromWrap($wrap);
        $wrap.find("script").remove(); // NÃO confia em script do partial

        $(TARGET_SEL).empty().append($wrap.contents());

        // se carregou FORM (create), sinaliza pra re-boot
        if (document.querySelector(FORM_SEL)) {
          try {
            document.dispatchEvent(new CustomEvent("sc:entrada:create:ready"));
          } catch (_) {
            if (typeof window.bootCreatePage === "function") {
              BOOTED_CREATE = false;
              window.bootCreatePage();
            }
          }
        }

        if (typeof onReady === "function") onReady();
      })
      .fail(function (xhr) {
        const snippet = (xhr.responseText || "").slice(0, 400);
        console.error("[Entrada] loadIntoTarget FAIL:", xhr.status, snippet);

        const msg =
          xhr.status === 404
            ? "Rota não encontrada (404). Confirme o prefixo/rotas."
            : "Não foi possível carregar a página. Tente novamente.";

        $(TARGET_SEL).html(`<div class="alert alert-danger m-3">${escHtml(msg)}</div>`);
      });
  }

  function loadEntradaIndex(force = false) {
    if ($(TABLE_SEL).length && !force) {
      initDataTable();
      carregadoIndex = true;
      return;
    }

    const { index } = getRoutes(true);
    if (carregadoIndex && !force) return;

    loadIntoTarget(index, function () {
      initDataTable();
      carregadoIndex = true;
    });
  }

  function loadEntradaCreate() {
    const { create } = getRoutes(true);

    destroyDataTableIfAny();
    carregadoIndex = false;

    BOOTED_CREATE = false; // reset

    loadIntoTarget(create, function () {
      setTimeout(() => {
        if (document.querySelector(FORM_SEL) && typeof window.bootCreatePage === "function") {
          BOOTED_CREATE = false;
          window.bootCreatePage();
        }
      }, 0);
    });
  }

  // EXPOSE navegação
  window.CadEntradaMerc = function () {
    try { localStorage.removeItem("entradaDraft"); } catch (_) {}
    loadEntradaCreate();
  };

  window.VoltarEntradaMerc = function () {
    loadEntradaIndex(true);
  };

  // ===============================
  // PLACEHOLDER "Sem registros" (sem pedido)
  // ===============================
  function ensureSpEmptyRow() {
    const tbody = document.querySelector(SP_TBODY);
    if (!tbody) return;

    let row = document.getElementById("sp_emptyRow");
    if (!row) {
      row = document.createElement("tr");
      row.id = "sp_emptyRow";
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
    const empty = document.getElementById("sp_emptyRow");
    if (empty) empty.style.display = hasItems ? "none" : "";
  }

  window.spRemoveRow = function (btn) {
    const tr = btn.closest("tr");
    if (tr) tr.remove();
    updateSpEmptyState();
    if (window.recalcQtdNotaSemPedido) window.recalcQtdNotaSemPedido();
  };

  // ===============================
  // STORE (Salvar)
  // ===============================
  window.entrada_mercadoriasStore = function (btn) {
    const $form = $(FORM_SEL);
    if (!$form.length) return;

    clearFieldErrors($form);

    const { store } = getRoutes(true);
    assertRoute(store, "entradaStore");

    const modo = $(MODO_SEL).val();
    const pedidoId = $(SEL_PEDIDO).val() || "";

    if (!modo) {
      $(MODO_SEL).addClass("is-invalid").focus();
      toastErro("Selecione o modo de inclusão.");
      return;
    }
    if (modo === "manual" && !pedidoId) {
      $(SEL_PEDIDO).addClass("is-invalid").focus();
      toastErro("Selecione o Pedido de Compra.");
      return;
    }
    if (modo === "manual_sem_pedido") {
      const dataEntrada = $(SP_DATA_ENT).val();
      if (!dataEntrada) {
        addErr($(SP_DATA_ENT), "Informe a data da entrada.");
        toastErro("Informe a data da entrada.");
        return;
      }
      if (!document.querySelectorAll(`${SP_TBODY} tr[data-row="item"]`).length) {
        toastErro("Adicione pelo menos um produto.");
        return;
      }
    }

    lockBtn(btn, true, "Salvando...");

    const formData = new FormData($form[0]);
    formData.set("entrada_modo", modo);

    if (modo === "manual") formData.set("pedido_compra_id", pedidoId);
    if (modo === "manual_sem_pedido") formData.set("status_conferencia", "completo");

    formData.set("qtd_nota_manual", String($("#qtd_nota_manual").val() || "0"));

    const fornManual = document.getElementById("fornecedor_id");
    if (fornManual) formData.set("fornecedor_id", fornManual.value || "");

    fetch(store, {
      method: "POST",
      headers: {
        "X-CSRF-TOKEN": CSRF_TOKEN,
        "Accept": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      body: formData
    })
      .then(async (r) => {
        if (r.status === 422) {
          const j = await r.json();
          applyFieldErrors($form, j.errors || {});
          throw new Error("Validação");
        }
        if (!r.ok) {
          const txt = await r.text().catch(() => "");
          throw new Error(txt || ("HTTP " + r.status));
        }
        return r.json();
      })
      .then((resp) => {
        if (resp.ok) {
          toastOk(resp.message || "Entrada salva!");
          window.VoltarEntradaMerc();
        } else {
          toastErro(resp.message || "Erro ao salvar.");
        }
      })
      .catch((err) => {
        if (err.message !== "Validação") toastErro(err.message || "Erro ao salvar.");
      })
      .finally(() => lockBtn(btn, false));
  };

  // ===============================
  // APROVAR
  // ===============================
  function getStatusColIndexFallback() {
    const sd = window.SC_DATA || {};
    const v = parseInt(sd.entradaStatusCol, 10);
    return Number.isFinite(v) ? v : 14;
  }

  function updateRowAsApproved(entradaId, message) {
    const hasDT = $.fn.DataTable && $.fn.DataTable.isDataTable(TABLE_SEL);
    const STATUS_IDX = getStatusColIndexFallback();

    if (hasDT) {
      const dt = $(TABLE_SEL).DataTable();
      const row = dt.row("#entrada-row-" + entradaId);
      if (row.node()) {
        const data = row.data() || [];
        if (data[STATUS_IDX] !== undefined) data[STATUS_IDX] = '<span class="badge bg-success">Aprovado</span>';
        row.data(data).invalidate().draw(false);
        if (message) toastOk(message);
        return true;
      }
    }

    const tr = document.getElementById("entrada-row-" + entradaId);
    if (tr) {
      const tds = tr.querySelectorAll("td");
      if (tds[STATUS_IDX]) tds[STATUS_IDX].innerHTML = '<span class="badge bg-success">Aprovado</span>';
      if (message) toastOk(message);
      return true;
    }

    if (message) toastOk(message);
    return false;
  }

  window.aprovarEntrada = async function (btn, entradaId) {
    if (!entradaId) return;

    const ok = await confirmSwal("Confirmar aprovação?", "Deseja aprovar esta entrada e lançar no estoque?");
    if (!ok) return;

    lockBtn(btn, true, "Aprovando...");

    fetch(scRouteAprovar(entradaId), {
      method: "POST",
      headers: {
        "X-CSRF-TOKEN": CSRF_TOKEN,
        "Accept": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      }
    })
      .then(async (r) => {
        const data = await r.json().catch(() => null);
        if (!r.ok) {
          const msg = (data && (data.message || data.error)) || ("HTTP " + r.status);
          throw new Error(msg);
        }
        return data || { ok: true, message: "Entrada aprovada." };
      })
      .then((data) => {
        if (data.ok === false) throw new Error(data.message || "Falha ao aprovar.");
        updateRowAsApproved(entradaId, data.message || "Entrada aprovada e lançada no estoque.");

        setTimeout(() => {
          destroyDataTableIfAny();
          loadEntradaIndex(true);
        }, 200);
      })
      .catch((err) => toastErro(err.message || "Erro ao aprovar."))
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

    if (!id) return;

    const { pedidoItensTpl } = getRoutes(false);
    const urlTpl = pedidoItensTpl || (window.SC_ROUTES && window.SC_ROUTES.entradaPedidoItens);
    if (!urlTpl) {
      console.error("[Entrada] SC_ROUTES.entradaPedidoItens ausente.");
      toastErro("Rota de itens do pedido não configurada.");
      return;
    }

    const url = tpl(urlTpl, id);

    fetch(url, {
      headers: {
        "Accept": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      }
    })
      .then(async (r) => {
        const txt = await r.text();
        try { return JSON.parse(txt); }
        catch (e) { throw new Error(`[${r.status}] Resposta não-JSON em ${url}:\n${txt.slice(0, 300)}…`); }
      })
      .then(({ ok, pedido, itens }) => {
        if (!ok) throw new Error("Backend retornou ok=false");

        const SD = window.SC_DATA || {};
        const depsRaw = Array.isArray(SD.depositos) ? SD.depositos : [];
        const deps = depsRaw.filter(d => String(d.id) !== "7");
        const depOptionsHtml = deps.map(d => `<option value="${d.id}">${escHtml(d.nome)}</option>`).join("");

        $(PED_HEADER).show().html(
          `<div class="alert alert-light-primary">
            <strong>Pedido #${pedido.id}</strong> — Fornecedor: <strong>${escHtml(pedido.fornecedor ?? "")}</strong>
          </div>`
        );

        $(BOX_META).show();
        $(ST_STATUS).val("incompleto");

        // Resumo por produto
        const resumoMap = new Map();
        (itens || []).forEach(row => {
          const key = String(row.produto_id);
          if (!resumoMap.has(key)) resumoMap.set(key, { produto_id: row.produto_id, nome: row.produto ?? "", qtdPedidoTotal: 0 });
          const inc = parseInt(row.qtd_pedido || 1, 10);
          resumoMap.get(key).qtdPedidoTotal += (inc > 1 ? inc : 1);
        });

        resumoMap.forEach(agg => {
          $(TBODY_RESUMO).append(
            `<tr data-prod="${agg.produto_id}">
               <td>${agg.produto_id}</td>
               <td>${escHtml(agg.nome)}</td>
               <td id="resumo-total-${agg.produto_id}">${agg.qtdPedidoTotal}</td>
               <td>
                 <input type="number" step="0.0001" min="0" class="form-control resumo-lancar"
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
            const legendaQtd = (repeticoes > 1) ? `${n}/${repeticoes}` : (row.qtd_pedido ?? "1");

            $(TBODY_ITENS).append(
              `<tr data-prod="${row.produto_id}">
                 <td>
                   ${row.produto_id}
                   <input type="hidden" name="itens[produto_id][${idx}]"     value="${row.produto_id}">
                   <input type="hidden" name="itens[pedido_item_id][${idx}]" value="${row.pedido_item_id}">
                   <input type="hidden" name="itens[qtd_pedido][${idx}]"     value="${row.qtd_pedido ?? ""}">
                   <input type="hidden" name="itens[qtd][${idx}]"            value="1">
                   <input type="hidden" name="itens[deposito_id][${idx}]"    class="h-deposito-id" value="">
                   <input type="hidden" name="itens[galpao_id][${idx}]"      class="h-galpao-id"   value="">
                   <input type="hidden" name="itens[local_id][${idx}]"       class="h-local-id"    value="">
                 </td>
                 <td>${escHtml(row.produto ?? "")}</td>
                 <td>${escHtml(legendaQtd)}</td>
                 <td>
                   <input type="number" step="0.01" min="0"
                          name="itens[valor_unit][${idx}]"
                          class="form-control"
                          value="${row.valor_unit_pedido ?? ""}">
                 </td>
                 <td><input type="text" name="itens[lote][${idx}]"  class="form-control"></td>
                 <td><input type="text" name="itens[serie][${idx}]" class="form-control"></td>
               </tr>`
            );
            idx++;
          }
        });

        function linhasDetalheDoProduto(produtoId) {
          return $(TBODY_ITENS).find(`tr[data-prod="${produtoId}"] input[name^="itens[qtd]"]`).length;
        }

        function calcResumoDiferencas() {
          let temVazio = false;
          let temDivergencia = false;

          $(TBODY_RESUMO).find("tr").each(function () {
            const prod = $(this).data("prod");
            const digitadoTxt = $(this).find(".resumo-lancar").val();
            const digitado = digitadoTxt === "" ? null : parseFloat(String(digitadoTxt).replace(",", "."));
            const qtdDetalhe = $(TBODY_ITENS).find(`tr[data-prod="${prod}"] input[name^="itens[qtd]"]`).length;

            if (digitado === null || isNaN(digitado)) temVazio = true;
            else if (digitado !== qtdDetalhe) temDivergencia = true;
          });

          return { temVazio, temDivergencia };
        }

        function atualizarStatusConferencia() {
          const { temVazio, temDivergencia } = calcResumoDiferencas();
          if (temVazio) $(ST_STATUS).val("incompleto");
          else if (temDivergencia) $(ST_STATUS).val("divergente");
          else $(ST_STATUS).val("completo");
        }

        function recomputaLinhaResumo(produtoId) {
          const qtdDetalhe = linhasDetalheDoProduto(produtoId);
          const $inpTotal = $(`tr[data-prod="${produtoId}"] .resumo-lancar`);
          const totalDigitado = parseFloat(($inpTotal.val() || "").toString().replace(",", "."));

          $(`#resumo-digitado-${produtoId}`).text((qtdDetalhe || qtdDetalhe === 0) ? String(qtdDetalhe) : "");
          $(`#resumo-diff-${produtoId}`).text(isNaN(totalDigitado) ? "" : String(totalDigitado - qtdDetalhe));
          atualizarStatusConferencia();
        }

        function setQtdNotaManualTotal($scope) {
          const $resumos = ($scope && $scope.length ? $scope : $(document)).find(".resumo-lancar");
          let totalNota = 0;
          $resumos.each(function () {
            const v = parseFloat(String($(this).val() || "").replace(",", "."));
            if (!isNaN(v)) totalNota += v;
          });
          $("#qtd_nota_manual").val(String(totalNota));
          return totalNota;
        }

        $(TBODY_RESUMO).find(".resumo-lancar").each(function () {
          const $inp = $(this);
          const prod = $inp.closest("tr").data("prod");
          $inp.off("input.sc").on("input.sc", function () {
            recomputaLinhaResumo(prod);
            setQtdNotaManualTotal($(TBODY_RESUMO));
          });
          recomputaLinhaResumo(prod);
        });

        $(BOX_ITENS).show();
      })
      .catch(err => {
        console.error("[Entrada] Falha ao carregar itens do pedido:", err);
        $(PED_HEADER).show().html('<div class="alert alert-danger">Não foi possível carregar os itens do pedido.</div>');
        toastErro(String(err.message || err));
      });
  };

  // ===============================
  // UTIL ver itens (modal) + export CSV
  // ===============================
  window.verItensEntrada = function (entradaId) {
    const { itensEntradaTpl } = getRoutes(false);
    const url = tpl(itensEntradaTpl || "/entrada_mercadorias/__ID__/itens", entradaId);

    const $tblBody = $("#tblItensEntrada tbody");
    $tblBody.html('<tr><td colspan="13" class="text-center py-4">Carregando...</td></tr>');

    fetch(url, { headers: { "Accept": "application/json" } })
      .then(r => r.json())
      .then(({ ok, entrada, itens, totais }) => {
        if (!ok) {
          $tblBody.html('<tr><td colspan="13" class="text-center text-danger">Erro ao carregar.</td></tr>');
          return;
        }

        $("#mi-title").text(`#${entrada.id}`);
        $("#mi-header").html(
          `Fornecedor: <strong>${escHtml(entrada.fornecedor ?? "")}</strong> &nbsp;•&nbsp;
           Pedido: <strong>#${escHtml(entrada.pedido_compra_id ?? "")}</strong> &nbsp;•&nbsp;
           NF-e: <strong>${escHtml(entrada.numero_nfe ?? "-")}</strong> &nbsp;•&nbsp;
           Status: <span class="badge bg-secondary text-uppercase">${escHtml(entrada.status_conferencia ?? "")}</span> &nbsp;•&nbsp;
           Entrada: ${escHtml(entrada.data_entrada ?? "")}`
        );

        let html = "";
        (itens || []).forEach((r, idx) => {
          const obsTxt = r.obs || "";
          html += `<tr>
            <td>${idx + 1}</td>
            <td>${escHtml(r.produto_id)}</td>
            <td>${escHtml(r.produto ?? "")}</td>
            <td>${escHtml(r.ncm_codigo ?? r.ncm_id ?? "")}</td>
            <td>${fmtInt(r.qtd)}</td>
            <td>${formatBRMoney(r.valor_unit)}</td>
            <td>${formatBRMoney(r.valor_total)}</td>
            <td>${escHtml(r.lote ?? "")}</td>
            <td>${escHtml(r.serie ?? "")}</td>
            <td>${escHtml(r.deposito ?? "")}</td>
            <td>${escHtml(r.galpao ?? "")}</td>
            <td>${escHtml(r.local ?? "")}</td>
            <td>${escHtml(obsTxt)}</td>
          </tr>`;
        });

        $tblBody.html(html || '<tr><td colspan="13" class="text-center">Sem itens.</td></tr>');

        $("#mi-t-qtd").text(fmtInt(totais?.qtd || 0));
        $("#mi-t-vtot").text(formatBRMoney(totais?.valor_total || 0));

        const m = new bootstrap.Modal(document.getElementById("modalItensEntrada"));
        m.show();

        $("#mi-export").off("click").on("click", function () {
          exportCSV_EntradaItens(entrada, itens);
        });
      })
      .catch(() => {
        $tblBody.html('<tr><td colspan="13" class="text-center text-danger">Erro de comunicação.</td></tr>');
      });
  };

  function exportCSV_EntradaItens(entrada, itens) {
    const head = ["#", "ID Produto", "Produto", "NCM", "Qtd", "Vl Unit", "Vl Total", "Lote", "Série", "Depósito", "Galpão", "Local", "Observação"];

    const rows = (itens || []).map((r, i) => [
      i + 1,
      r.produto_id,
      String(r.produto || "").replaceAll(";", ","),
      r.ncm_codigo ?? r.ncm_id ?? "",
      r.qtd,
      r.valor_unit,
      (Number(r.qtd || 0) * Number(r.valor_unit || 0)),
      r.lote ?? "",
      r.serie ?? "",
      r.deposito ?? "",
      r.galpao ?? "",
      r.local ?? "",
      String(r.obs || "").replaceAll(";", ",")
    ]);

    const csv = [head].concat(rows)
      .map(arr => arr.map(v => `"${String(v ?? "").replace(/"/g, '""')}"`).join(";"))
      .join("\r\n");

    const blob = new Blob([csv], { type: "text/csv;charset=utf-8;" });
    const a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = `entrada_${entrada.id}_itens.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  // ===============================
  // bootCreatePage (global) — COMPLETO
  // ===============================
  function getValorUnit() {
    const el = document.getElementById("sp_vl_sel");
    const raw = el ? el.value : "0";
    return parseBRMoney(raw);
  }

  async function fetchDepositosFallback() {
    const RT = getRoutes(false);
    if (!RT.depositosJson) return [];
    try {
      const r = await fetch(RT.depositosJson, { headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" } });
      if (!r.ok) return [];
      const j = await r.json().catch(() => ({}));
      const list = Array.isArray(j) ? j : (j.depositos || j.data || []);
      return Array.isArray(list) ? list : [];
    } catch (_) {
      return [];
    }
  }

  window.bootCreatePage = async function bootCreatePage() {
    const $form = $(FORM_SEL);
    if (!$form.length) return;

    if (BOOTED_CREATE) return;
    BOOTED_CREATE = true;

    const RT = getRoutes(false);
    const URL_PROD_SEL2_RT    = RT.produtosSelect2;
    const URL_GALPOES_DEP_RT  = RT.galpoesPorDepositoTpl;
    const URL_LOCAIS_GALP_RT  = RT.locaisPorGalpaoTpl;
    const URL_SALDO_PROD_RT   = RT.produtosSaldo;
    const URL_LOCAL_QUICK_RT  = RT.localQuickStore;

    const $modoSel    = $(MODO_SEL);
    const $secPedido  = $(SEC_PEDIDO);
    const $selPedido  = $(SEL_PEDIDO);
    const $colPedido  = $(COL_PEDIDO_WRAPPER); // ✅ FIX: coluna do pedido
    const $pedHeader  = $(PED_HEADER);
    const $boxMeta    = $(BOX_META);
    const $inpUser    = $(INP_USER);
    const $boxResumo  = $(BOX_RESUMO);
    const $tbodyResumo= $(TBODY_RESUMO);
    const $boxItens   = $(BOX_ITENS);
    const $tbodyItens = $(TBODY_ITENS);
    const $secSemPed  = $(SEC_SEM_PED);

    function sanitizeDeps(arr) {
      return (Array.isArray(arr) ? arr : []).filter(d => String(d.id) !== "7");
    }

    const SD = window.SC_DATA || {};
    depsCache = sanitizeDeps(Array.isArray(SD.depositos) ? SD.depositos : []);

    if (!depsCache.length) {
      const depNet = await fetchDepositosFallback();
      depsCache = sanitizeDeps(depNet);
    }

    const depOptionsHtml = depsCache.map(d => `<option value="${d.id}">${escHtml(d.nome)}</option>`).join("");

    if ($inpUser.length && SD.userName) $inpUser.val(SD.userName);

    async function fetchJson(url) {
      const r = await fetch(url, { headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" } });
      if (!r.ok) throw new Error("HTTP " + r.status);
      return r.json();
    }

    const fetchGalpoes = async (depId) => {
      if (!URL_GALPOES_DEP_RT || !depId) return [];
      const url = tpl(URL_GALPOES_DEP_RT, depId);
      try {
        const j = await fetchJson(url);
        const arr = Array.isArray(j) ? j : (j.galpoes || j.data || []);
        return (arr || []).map(g => ({
          id: g.id ?? g.galpao_id ?? g.value ?? "",
          nome: g.nome ?? g.descricao ?? g.galpao ?? g.text ?? ""
        })).filter(x => x.id);
      } catch (e) {
        console.warn("Falha ao carregar galpões:", e);
        return [];
      }
    };

    const fetchLocais = async (galpId) => {
      if (!URL_LOCAIS_GALP_RT || !galpId) return [];
      const url = tpl(URL_LOCAIS_GALP_RT, galpId);
      try {
        const j = await fetchJson(url);
        const arr = Array.isArray(j) ? j : (j.locais || j.data || []);
        return (arr || []).map(l => {
          const id = l.id ?? l.local_id ?? l.value ?? "";
          const loc = l.local ?? l.nome ?? l.descricao ?? l.text ?? "";
          const rua = l.rua ?? "";
          const nome = loc + (rua ? ` — ${rua}` : "");
          return id ? { id, local: loc, rua, nome } : null;
        }).filter(Boolean);
      } catch (e) {
        console.warn("Falha ao carregar locais:", e);
        return [];
      }
    };

    // ===== Quick Local – SEM PEDIDO =====
    function removeQuickWrap($anchor) {
      if (!$anchor || !$anchor.length) return;
      const $wrap = $anchor.siblings(".local-quick-wrap");
      if ($wrap.length) $wrap.remove();
    }

    function showQuickLocal($select, galpaoId, galpaoNome) {
      if (!URL_LOCAL_QUICK_RT) {
        toastErro("Rota para criar local não configurada.");
        $select.val("").trigger("change");
        return;
      }
      if (!galpaoId) {
        toastErro("Selecione um galpão antes de criar o local.");
        $select.val("").trigger("change");
        return;
      }

      removeQuickWrap($select);

      const wrap = document.createElement("div");
      wrap.className = "local-quick-wrap mt-2";
      wrap.innerHTML = `
        <div class="input-group">
          <input type="text" class="form-control" placeholder="Nome do novo local" aria-label="Nome do novo local" maxlength="100">
          <button type="button" class="btn btn-primary btn-save" title="Salvar">
            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
            <span class="btn-label-fhd ms-1">Salvar</span>
          </button>
          <button type="button" class="btn btn-light btn-cancel" title="Cancelar">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            <span class="btn-label-fhd ms-1">Cancelar</span>
          </button>
        </div>
        <div class="form-text">Galpão: <strong>${escHtml(galpaoNome || galpaoId)}</strong></div>
      `;
      $select.after(wrap);

      const $wrap = $(wrap);
      const $inp = $wrap.find("input");
      const $btnS = $wrap.find(".btn-save");
      const $btnC = $wrap.find(".btn-cancel");

      const lock = (on) => {
        $btnS.prop("disabled", !!on);
        $btnS.html(
          on
            ? '<span class="spinner-border spinner-border-sm me-1"></span><span class="btn-label-fhd">Salvando…</span>'
            : '<i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span class="btn-label-fhd ms-1">Salvar</span>'
        );
      };

      $btnC.on("click", () => {
        removeQuickWrap($select);
        $select.val("").trigger("change");
      });

      $btnS.on("click", async () => {
        const nome = ($inp.val() || "").trim();
        if (!nome) { $inp.focus(); return; }

        lock(true);
        try {
          const r = await fetch(URL_LOCAL_QUICK_RT, {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "Accept": "application/json",
              "X-Requested-With": "XMLHttpRequest",
              "X-CSRF-TOKEN": CSRF_TOKEN
            },
            body: JSON.stringify({ galpao_id: galpaoId, local: nome })
          });

          const j = await r.json().catch(() => ({}));
          if (!r.ok || j.ok === false) throw new Error(j?.message || "Falha ao criar local.");

          const optOutro = $select.find(`option[value="${OUTRO_VAL}"]`);
          const $newOpt = $("<option>").val(j.id).text(j.nome || nome);
          if (optOutro.length) optOutro.before($newOpt);
          else $select.append($newOpt);

          $select.val(String(j.id)).trigger("change");
          toastOk("Local criado.");
          removeQuickWrap($select);
        } catch (e) {
          toastErro(e.message || "Erro ao criar local.");
        } finally {
          lock(false);
        }
      });

      $inp.focus();
    }

    // ===== Saldo Atual (produto/endereço)
    let saldoAbort = null;

    function fmt0(n) {
      return Number(n || 0).toLocaleString("pt-BR", { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    async function updateSaldoHeader() {
      const prodId = $(SP_PROD_SEL).val();
      const depId  = $(SP_DEP_HDR).val() || "";
      const galpId = $(SP_GALP_HDR).val() || "";
      const locId  = $(SP_LOCAL_HDR).val() || "";

      const $saldo = $(SP_SALDO_INP);
      const $hint  = $(SP_SALDO_HINT);
      if (!$saldo.length) return;

      if (!prodId || !URL_SALDO_PROD_RT) {
        $saldo.val("0");
        if ($hint.length) $hint.text("").addClass("d-none");
        return;
      }

      $saldo.val("...");
      if ($hint.length) $hint.text("").addClass("d-none");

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
          headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
          signal: saldoAbort.signal
        });

        const j = await r.json();
        if (!j || j.ok === false) throw new Error(j?.message || "Falha ao obter saldo");

        $saldo.val(fmt0(j.saldo_total));
        if ($hint.length) $hint.text("").addClass("d-none");
      } catch (e) {
        if (e.name !== "AbortError") {
          $saldo.val("0");
          if ($hint.length) $hint.text("").addClass("d-none");
          console.warn("Saldo:", e.message || e);
        }
      }
    }

    // ===== Requireds (sem pedido)
    function addErr($el, msg) {
      $el.addClass("is-invalid");
      if ($el.next(".invalid-feedback.sc").length === 0) $el.after('<div class="invalid-feedback sc"></div>');
      $el.next(".invalid-feedback.sc").text(msg || "Obrigatório.");
    }

    function clearErr($el) {
      $el.removeClass("is-invalid");
      $el.next(".invalid-feedback.sc").remove();
    }

    function validateSemPedidoRequired() {
      let ok = true;
      const $prod = $(SP_PROD_SEL);
      const $qtd  = $(SP_QTD_SEL);
      const $dep  = $(SP_DEP_HDR);
      const $galp = $(SP_GALP_HDR);
      const $loc  = $(SP_LOCAL_HDR);

      if (!$prod.val()) { addErr($prod, "Informe o produto."); ok = false; }

      const qtd = parseFloat(($qtd.val() || "").toString().replace(",", "."));
      if (!(qtd > 0)) { addErr($qtd, "Informe a quantidade (> 0)."); ok = false; }

      if (!$dep.val())  { addErr($dep,  "Selecione o depósito."); ok = false; }
      if (!$galp.val()) { addErr($galp, "Selecione o galpão."); ok = false; }

      const locVal = $loc.val();
      if (!locVal || locVal === OUTRO_VAL) { addErr($loc, "Selecione o local."); ok = false; }

      return ok;
    }

    $(document)
      .off(
        "input.sc_req change.sc_req select2:select.sc_req select2:clear.sc_req",
        `${SP_PROD_SEL},${SP_QTD_SEL},${SP_VLU_SEL},${SP_DEP_HDR},${SP_GALP_HDR},${SP_LOCAL_HDR},${SP_OBS_SEL},${SP_DATA_ENT}`
      )
      .on(
        "input.sc_req change.sc_req select2:select.sc_req select2:clear.sc_req",
        `${SP_PROD_SEL},${SP_QTD_SEL},${SP_VLU_SEL},${SP_DEP_HDR},${SP_GALP_HDR},${SP_LOCAL_HDR},${SP_OBS_SEL},${SP_DATA_ENT}`,
        function () { clearErr($(this)); }
      );

    // ✅ FIX COMPLETO: toggleModo agora controla coluna do pedido + required + limpeza
    function toggleModo() {
      const v = ($modoSel.val() || "manual");
      const isManualComPedido = (v === "manual");

      // coluna do Pedido de Compra (label + select)
      if ($colPedido && $colPedido.length) $colPedido.toggle(isManualComPedido);

      // required dinâmico (evita validação fantasma quando oculto)
      $selPedido.prop("required", isManualComPedido);

      // se sair do manual com pedido, limpa pedido
      if (!isManualComPedido) $selPedido.val("").trigger("change");

      // seções
      $secPedido.toggle(isManualComPedido);
      $secSemPed.toggle(v === "manual_sem_pedido");
      $(BOX_XML).toggle(v === "xml");

      const reqFields = [SP_PROD_SEL, SP_QTD_SEL, SP_DEP_HDR, SP_GALP_HDR, SP_LOCAL_HDR, SP_DATA_ENT];

      if (v === "manual_sem_pedido") {
        reqFields.forEach(s => $(s).attr("required", true));
        if (!regraDepositoInfoShown) {
          if (hasSwal2()) {
            Swal.fire({
              icon: "info",
              title: "Regras de endereçamento",
              html:
                '<div class="text-start small">' +
                '<p class="mb-1"><strong>• Depósito 7 (Montagem)</strong> é exclusivo para <strong>saídas</strong> — não permite entradas.</p>' +
                '<p class="mb-0"><strong>• Depósito 4 (Manutenção)</strong> aceita entradas apenas no <strong>galpão 9 (Almoxarifado)</strong>.</p>' +
                "</div>"
            });
          }
          regraDepositoInfoShown = true;
        }
      } else {
        reqFields.forEach(s => $(s).removeAttr("required"));
        reqFields.forEach(s => clearErr($(s)));
      }

      if (v !== "manual") {
        $selPedido.val("").trigger("change");
        $pedHeader.hide().empty();
        $boxMeta.hide();
        $boxResumo.hide(); $tbodyResumo.empty();
        $boxItens.hide();  $tbodyItens.empty();
      }

      if (v !== "manual_sem_pedido") {
        if ($.fn.select2 && $(SP_PROD_SEL).data("select2")) $(SP_PROD_SEL).val(null).trigger("change");
        else $(SP_PROD_SEL).val("");

        $(SP_QTD_SEL).val("");
        $(SP_VLU_SEL).val("");
        $(SP_VLTOT_SEL).val("0,00");
        $(SP_OBS_SEL).val("");

        $(SP_DEP_HDR).val("");
        $(SP_GALP_HDR).val("").prop("disabled", true).html('<option value="">Selecione...</option>');
        $(SP_LOCAL_HDR).val("").prop("disabled", true).html('<option value="">Selecione...</option>');

        $(SP_TBODY).empty();
        ensureSpEmptyRow();

        const $saldo = $(SP_SALDO_INP);
        const $hint  = $(SP_SALDO_HINT);
        if ($saldo.length) $saldo.val("0");
        if ($hint && $hint.length) $hint.text("").addClass("d-none");

        if (window.recalcQtdNotaSemPedido) window.recalcQtdNotaSemPedido();
      } else {
        ensureSpEmptyRow();
        recalcHeaderTotal();
        updateSaldoHeader();
        if (window.recalcQtdNotaSemPedido) window.recalcQtdNotaSemPedido();
      }
    }

    $modoSel.off("change.sc").on("change.sc", toggleModo);

    // ===== Cabeçalho (sem pedido): Depósito/Galpão/Local =====
    const $hdrDep  = $(SP_DEP_HDR);
    const $hdrGalp = $(SP_GALP_HDR);
    const $hdrLoc  = $(SP_LOCAL_HDR);

    if ($hdrDep.length) {
      $hdrDep.html('<option value="">Selecione...</option>' + depOptionsHtml);
      if (!depsCache.length) console.warn("[Entrada] depsCache vazio. Verifique SC_DATA.depositos ou endpoint depositosJson.");
    }

    $hdrGalp.prop("disabled", true).html('<option value="">Selecione...</option>');
    $hdrLoc.prop("disabled", true).html('<option value="">Selecione...</option>');

    $hdrDep.off("change.sp.hdr").on("change.sp.hdr", async function () {
      const depId = this.value || "";
      $hdrGalp.prop("disabled", true).html('<option value="">Carregando...</option>');
      $hdrLoc.prop("disabled", true).html('<option value="">Selecione...</option>');
      removeQuickWrap($hdrLoc);

      const galpoes = await fetchGalpoes(depId);

      if (!galpoes.length && depId) {
        if (depId === "7") toastErro("O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas. Selecione outro depósito.");
        else toastErro("Nenhum galpão disponível para este depósito. Verifique as regras ou a configuração.");
      }

      $hdrGalp.html('<option value="">Selecione...</option>' + galpoes.map(g => `<option value="${g.id}">${escHtml(g.nome)}</option>`).join(""));
      $hdrGalp.prop("disabled", galpoes.length === 0);
      $hdrGalp.val("").trigger("change");
      $hdrLoc.val("").trigger("change");

      updateSaldoHeader();
    });

    $hdrGalp.off("change.sp.hdr").on("change.sp.hdr", async function () {
      const galpId = this.value || "";
      $hdrLoc.prop("disabled", true).html('<option value="">Carregando...</option>');
      removeQuickWrap($hdrLoc);

      const locais = await fetchLocais(galpId);

      if (!locais.length && galpId) {
        const depId = $hdrDep.val() || "";
        if (depId === "4") toastErro("No depósito 4, apenas o galpão 9 aceita entradas e/ou ainda não há locais cadastrados.");
      }

      $hdrLoc.html(
        '<option value="">Selecione...</option>' +
        locais.map(l => `<option value="${l.id}">${escHtml(l.nome ?? l.local ?? "")}</option>`).join("") +
        `<option value="${OUTRO_VAL}">Outro…</option>`
      );
      $hdrLoc.prop("disabled", !galpId);
      $hdrLoc.val("").trigger("change");

      updateSaldoHeader();
    });

    $hdrLoc.off("change.sp.hdr2").on("change.sp.hdr2", function () {
      const val = this.value || "";
      if (val === OUTRO_VAL) {
        const galpId = $hdrGalp.val() || "";
        const galpNm = $(`${SP_GALP_HDR} option:selected`).text();
        showQuickLocal($(this), galpId, galpNm);
      } else {
        removeQuickWrap($(this));
      }
      updateSaldoHeader();
    });

    // ===== Handler do select de pedido =====
    $(SEL_PEDIDO).off("change.sc").on("change.sc", function () {
      const id = $(this).val();
      if (window.loadPedidoEntrada) window.loadPedidoEntrada(id);
    });

    // ===== Select2 (sem pedido) =====
    if ($.fn.select2) {
      const select2Ajax = (url) => ({
        url,
        dataType: "json",
        delay: 250,
        cache: true,
        data: (params) => ({ q: (params.term || "").trim(), page: params.page || 1 }),
        processResults: (data) => {
          const results = Array.isArray(data) ? data : (data?.results || []);
          const more = !!(data?.pagination?.more);
          return { results, pagination: { more } };
        },
        transport: function (params, success, failure) {
          const q = (params.data && params.data.q ? params.data.q.trim() : "");
          if (!q || q.length < 2) {
            success({ results: [], pagination: { more: false } });
            return null;
          }
          params.beforeSend = function (xhr) {
            xhr.setRequestHeader("Accept", "application/json");
            xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
          };
          const req = $.ajax(params);
          req.then(success);
          req.fail(failure);
          return req;
        }
      });

      const commonOpts = {
        theme: "bootstrap-5",
        width: "100%",
        allowClear: true,
        minimumInputLength: 2,
        dropdownParent: $(SEC_SEM_PED),
        placeholder: "Selecione o produto…",
        language: {
          errorLoading: () => "Não foi possível carregar os resultados.",
          inputTooShort: () => "Digite pelo menos 2 caracteres",
          loadingMore: () => "Carregando mais resultados…",
          noResults: () => "Nenhum resultado encontrado",
          searching: () => "Buscando…",
          removeAllItems: () => "Remover todos os itens"
        }
      };

      function s2NormProd(item) {
        const clean = (s) => String(s || "").replace(/\s+/g, " ").trim();
        if (!item || item.id === "" || item.id == null) return { id: "", name: clean(item?.text || "") };

        const t = clean(item.text || "");
        const id = clean(item.codigo ?? item.cod ?? item.id ?? "");
        let name = clean(item.nome ?? item.descricao ?? item.desc ?? "");

        if (!name && t) {
          const m = t.match(/^\s*([^-–—]+)\s*[-–—]\s*(.+)$/);
          if (m) {
            if (!id) return { id: clean(m[1]), name: clean(m[2]) };
            name = clean(m[2]);
          } else name = t;
        }

        if (id) {
          const re = new RegExp("^" + id.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + "\\s*[-–—]\\s*", "i");
          name = name.replace(re, "");
        }

        const parts = name.split(/\s*[-–—]\s*/).filter(Boolean);
        if (parts.length >= 2 && parts.every(p => p.toLowerCase() === parts[0].toLowerCase())) name = parts[0];

        return { id: id || "", name };
      }

      function s2TplResult(item) {
        if (item.loading) return item.text;
        const { id, name } = s2NormProd(item);
        const idHtml = id ? `<span class="s2-id">${escHtml(id)}</span>` : "";
        const dashHtml = id && name ? `<span class="s2-dash"> — </span>` : "";
        const nmHtml = name ? `<span class="s2-name">${escHtml(name)}</span>` : "";
        return `<div class="s2-card">${idHtml}${dashHtml}${nmHtml}</div>`;
      }

      function s2TplSelection(item) {
        if (!item || item.id === "" || item.id == null) return item?.text || "";
        const { id, name } = s2NormProd(item);
        return (id && name) ? `${id} — ${name}` : (id || name || item.text || "");
      }

      if ($(SP_PROD_SEL).length) {
        if ($(SP_PROD_SEL).data("select2")) $(SP_PROD_SEL).select2("destroy");

        if (URL_PROD_SEL2_RT) {
          $(SP_PROD_SEL).select2({
            ...commonOpts,
            ajax: select2Ajax(URL_PROD_SEL2_RT),
            templateResult: s2TplResult,
            templateSelection: s2TplSelection,
            escapeMarkup: m => m,
            dropdownCssClass: "select2-prod-dd"
          });
        } else {
          $(SP_PROD_SEL).select2({ ...commonOpts });
        }
      }
    }

    // ===== FLUXO SEM PEDIDO =====
    function recalcHeaderTotal() {
      const qtd = parseFloat($(SP_QTD_SEL).val() || "0") || 0;
      const vlu = getValorUnit();
      const tot = qtd * vlu;
      $(SP_VLTOT_SEL).val(formatBRMoney(tot || 0));
      return tot;
    }

    $(document).off("input.spTot change.spTot", `${SP_QTD_SEL}, ${SP_VLU_SEL}`)
      .on("input.spTot change.spTot", `${SP_QTD_SEL}, ${SP_VLU_SEL}`, recalcHeaderTotal);

    function spBuildEnderecoDisplay(idx, depId, depName, galpId, galpName, localId, localName) {
      const parts = [];
      if (depName) parts.push(depName);
      if (galpName) parts.push(galpName);
      if (localName) parts.push(localName);
      const label = parts.join(" / ") || "-";

      return `
        <td style="min-width:220px">
          ${escHtml(label)}
          <input type="hidden" name="itens[deposito_id][${idx}]" value="${depId || ""}">
          <input type="hidden" name="itens[galpao_id][${idx}]"   value="${galpId || ""}">
          <input type="hidden" name="itens[local_id][${idx}]"    value="${localId || ""}">
        </td>`;
    }

    window.recalcQtdNotaSemPedido = function () {
      const rows = document.querySelectorAll(`${SP_TBODY} tr[data-row="item"] input[name^="itens[qtd]"]`);
      let total = 0;
      rows.forEach(inp => {
        const v = parseFloat(inp.value || "0");
        if (!isNaN(v)) total += v;
      });
      const el = document.getElementById("qtd_nota_manual");
      if (el) el.value = String(total);
      return total;
    };

    window.spAddProduto = function () {
      if (!validateSemPedidoRequired()) {
        toastErro("Preencha os campos obrigatórios.");
        return;
      }

      const $sel = $(SP_PROD_SEL);
      const $qtd = $(SP_QTD_SEL);

      const prodId = $sel.val();
      if (!prodId) return;

      const qtdVal = Number($qtd.val() || 0);
      const vlVal  = getValorUnit();
      const vlTot  = qtdVal * vlVal;

      const depHdrId   = $(SP_DEP_HDR).val() || "";
      const galpHdrId  = $(SP_GALP_HDR).val() || "";
      const localHdrId = $(SP_LOCAL_HDR).val() || "";

      if (localHdrId === OUTRO_VAL) {
        toastErro("Finalize o cadastro do local antes de adicionar o item.");
        return;
      }

      const depName   = depHdrId   ? $(SP_DEP_HDR + " option:selected").text() : "";
      const galpName  = galpHdrId  ? $(SP_GALP_HDR + " option:selected").text() : "";
      const localName = localHdrId ? $(SP_LOCAL_HDR + " option:selected").text() : "";

      const idx = document.querySelectorAll(`${SP_TBODY} tr[data-row="item"]`).length;
      const nome = $sel.find("option:selected").text();

      const obsTxt = String($(SP_OBS_SEL).val() || "").trim();

      const saldoAtualNum = parseBRMoney($(SP_SALDO_INP).val() || "0");
      const saldoAtualizadoNum = saldoAtualNum + qtdVal;

      const tr = document.createElement("tr");
      tr.setAttribute("data-row", "item");
      tr.innerHTML = `
        <td style="min-width:80px">
          ${escHtml(prodId)}
          <input type="hidden" name="itens[produto_id][${idx}]" value="${prodId}">
        </td>
        <td>${escHtml(nome)}</td>

        <td style="min-width:120px" class="sc-emph">
          ${fmtInt(saldoAtualNum)}
          <input type="hidden" name="itens[saldo_atual][${idx}]" value="${saldoAtualNum}">
        </td>

        <td style="min-width:120px" class="sc-emph">
          ${qtdVal}
          <input type="hidden" name="itens[qtd][${idx}]" value="${qtdVal}">
        </td>

        <td style="min-width:140px" class="sc-emph">
          ${fmtInt(saldoAtualizadoNum)}
          <input type="hidden" name="itens[saldo_atualizado][${idx}]" value="${saldoAtualizadoNum}">
        </td>

        <td style="min-width:120px">
          ${formatBRMoney(vlVal)}
          <input type="hidden" name="itens[valor_unit][${idx}]" value="${vlVal}">
        </td>
        <td style="min-width:120px">
          ${formatBRMoney(vlTot)}
          <input type="hidden" name="itens[valor_total][${idx}]" value="${vlTot}">
        </td>

        <td style="min-width:200px">
          ${escHtml(obsTxt)}
          <input type="hidden" name="itens[obs][${idx}]" value="${obsTxt}">
        </td>

        ${spBuildEnderecoDisplay(idx, depHdrId, depName, galpHdrId, galpName, localHdrId, localName)}

        <td style="min-width:80px">
          <button type="button" class="btn btn-sm btn-outline-danger" onclick="spRemoveRow(this)">Remover</button>
        </td>
      `;
      document.querySelector(SP_TBODY).appendChild(tr);

      [SP_PROD_SEL, SP_QTD_SEL, SP_VLU_SEL, SP_DEP_HDR, SP_GALP_HDR, SP_LOCAL_HDR].forEach(sel => clearErr($(sel)));

      $(SP_QTD_SEL).val("");
      $(SP_VLU_SEL).val("");
      $(SP_VLTOT_SEL).val("0,00");
      $(SP_OBS_SEL).val("");

      if ($.fn.select2 && $sel.data("select2")) $sel.val(null).trigger("change");
      else $sel.val("");

      updateSpEmptyState();
      updateSaldoHeader();
      window.recalcQtdNotaSemPedido();
    };

    // Eventos que disparam atualização do saldo
    $(SP_PROD_SEL).off("select2:select.saldo select2:clear.saldo change.saldo")
      .on("select2:select.saldo select2:clear.saldo change.saldo", updateSaldoHeader);
    $hdrDep.off("change.saldo").on("change.saldo", updateSaldoHeader);
    $hdrGalp.off("change.saldo").on("change.saldo", updateSaldoHeader);
    $hdrLoc.off("change.saldo").on("change.saldo", updateSaldoHeader);

    ensureSpEmptyRow();
    recalcHeaderTotal();
    updateSaldoHeader();
    window.recalcQtdNotaSemPedido();

    toggleModo();
  };

  // ===============================
  // EVENTO: PARTIAL CREATE READY
  // ===============================
  document.addEventListener("sc:entrada:create:ready", function () {
    try {
      BOOTED_CREATE = false;
      if (typeof window.bootCreatePage === "function") window.bootCreatePage();
    } catch (e) {
      console.error("[Entrada] bootCreatePage falhou:", e);
    }
  });

  // ===============================
  // BOOT (Index + gatilhos)
  // ===============================
  $(document).ready(function () {
    if ($(TABLE_SEL).length) {
      initDataTable();
      carregadoIndex = true;
    }

    $(document).off("click.sc_ent", TAB_BTN_SEL).on("click.sc_ent", TAB_BTN_SEL, function () {
      const el = document.querySelector(TAB_BTN_SEL);
      if (window.bootstrap && bootstrap.Tab && el) {
        try { new bootstrap.Tab(el).show(); } catch (_) {}
      }
      loadEntradaIndex();
    });

    const pane = document.querySelector(PANE_SEL);
    if (pane && pane.classList.contains("show") && pane.classList.contains("active")) loadEntradaIndex();

    $('a[data-bs-toggle="pill"][href="' + PANE_SEL + '"]')
      .off("shown.bs.tab.sc_ent")
      .on("shown.bs.tab.sc_ent", function () { loadEntradaIndex(); });

    if (document.querySelector(FORM_SEL)) {
      setTimeout(() => {
        try {
          if (typeof window.bootCreatePage === "function") {
            BOOTED_CREATE = false;
            window.bootCreatePage();
          }
        } catch (e) { console.error("[Entrada] Falha ao iniciar create:", e); }
      }, 0);
    }
  });

  // ===============================
  // máscara do campo de valor unitário (digitando)
  // ===============================
  document.addEventListener("input", function (e) {
    if (e.target && e.target.id === "sp_vl_sel") {
      let digits = String(e.target.value || "").replace(/\D/g, "");
      if (!digits) { e.target.value = ""; return; }
      let v = (parseInt(digits, 10) / 100).toFixed(2);
      v = v.replace(".", ",").replace(/\B(?=(\d{3})+(?!\d))/g, ".");
      e.target.value = v;
    }
  });

  // Bloquear letras em sp_vl_sel e sp_qtd_sel
  (function () {
    const TARGET_IDS = new Set(["sp_vl_sel", "sp_qtd_sel"]);

    document.addEventListener("keydown", function (e) {
      const id = e.target && e.target.id;
      if (!TARGET_IDS.has(id)) return;
      if (/^[a-zA-Z]$/.test(e.key)) e.preventDefault();
    }, { passive: false });

    document.addEventListener("input", function (e) {
      const id = e.target && e.target.id;
      if (id !== "sp_qtd_sel") return;
      e.target.value = String(e.target.value || "").replace(/[a-zA-Z]/g, "");
    });
  })();

})();
