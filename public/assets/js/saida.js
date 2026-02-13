/* global $, window, document, bootstrap, Swal */
/**
 * public/assets/js/saida.js — UNIFICADO (AJUSTADO v6.6)
 *
 * ✅ Mantém a AÇÃO "VLT pronto (API)" (NÃO REMOVE)
 * ✅ Produção fica separada (modal só de componentes) — quando existir
 * ✅ Compatível com 2 cenários (auto-detect):
 *    1) Layout NOVO:
 *       - Modal VLT:      #modalSaidaVltPronto
 *       - Modal Produção: #modalSaidaProducao
 *    2) Layout LEGADO (wizard):
 *       - Modal único:    #modalSaidaVerificaEstoque (step decisão + step VLT + componentes)
 *
 * ✅ VLT (NOVO FLUXO):
 * - NÃO existe mais carrinho GET
 * - Reserva direta:
 *     POST /saida/{id}/vlt/reservar   (saidaVltReservarTpl)
 *   payload: { selecionados: [{jogo_id, id_check_list?, numero_vlt?}, ...] }
 *
 * ✅ Mantém:
 * - openCreate() carrega partial em #retorno_saida (NÃO modal)
 * - submitCreate() volta index + reinicia DT + tab 0
 * - FIX “Adicionar produto” duplicando linha
 */

;(function () {
  "use strict";

  // =========================
  // ROTAS (injetadas no Blade)
  // =========================
  const R = window.SC_ROUTES || {};

  const URL_INDEX        = R.saidaIndex || null;
  const URL_LIST         = R.saidaList  || null;
  const URL_CREATE       = R.saidaCreate || null;
  const URL_STORE        = R.saidaStore || null;
  const URL_DETALHES     = R.saidaDetalhesTpl || null;

  const URL_VER_ESTOQUE  = R.saidaVerificarEstoqueTpl || null;

  const URL_CHECKLIST    = R.saidaChecklistTpl || null;
  const URL_SALVAR_CHECK = R.saidaSalvarChecklist || null;

  const URL_APROVAR_TPL  = R.saidaAprovarTpl || null;
  const URL_APROVAR_DECISAO_TPL = R.saidaAprovarDecisaoTpl || null;

  // ✅ VLT (NOVO FLUXO: só POST reserva)
  const URL_VLT_RESERVAR_TPL = R.saidaVltReservarTpl || null;

  // ✅ PDV via API (preferir rota do backend p/ evitar CORS)
  const URL_PDV_JSON =
    R.saidaPdvsJson ||
    R.pdvsJson ||
    "https://www.geckobrasil.com/api/lottosys/api_pdv.php";

  const URL_PROD_INFO_TPL = R.saidaProdutoInfoTpl || null;

  const CSRF =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") ||
    document.querySelector('input[name="_token"]')?.value ||
    "";

  // =========================
  // SELECTORS (index)
  // =========================
  const SEL_TAB_WRAP   = "#saida-top-tab";
  const SEL_TABLE      = "#index_saida";
  const SEL_RETORNO    = "#retorno_saida";

  // ===== Modais (auto-detect) =====
  // LEGADO (wizard único)
  const SEL_MODAL_WIZARD = "#modalSaidaVerificaEstoque";

  // NOVOS (separados)
  const SEL_MODAL_VLT    = "#modalSaidaVltPronto";
  const SEL_MODAL_PROD   = "#modalSaidaProducao";

  // Checklist
  const SEL_MODAL_CHECKLIST     = "#modalSaidaChecklistProducao";
  const SEL_CONTEUDO_CHECKLIST  = "#conteudoSaidaChecklistProducao";
  const SEL_INPUT_PEDIDO_CHECK  = "#saida_inputPedidoIdChecklist";
  const SEL_BTN_SALVAR_CHECK    = "#saida_btnSalvarChecklist";

  // ===== Wizard steps (apenas se existir no DOM — legado) =====
  const SEL_STEP_DECISAO        = "#saida_step_decisao";
  const SEL_STEP_VLT            = "#saida_step_vlt";
  const SEL_BTN_IR_VLT          = "#saida_btnIrSelecionarVlt";
  const SEL_BTN_VOLTAR_DECISAO  = "#saida_btnVoltarDecisao";
  const SEL_BTN_IR_PRODUCAO     = "#saida_btnIrProducao";

  // ===== Conteúdos (VLT e Produção) =====
  // VLT
  const SEL_CONTEUDO_VLT_API    = "#conteudoModalSaidaVltApi";
  const SEL_VLT_BUSCA           = "#saida_vltBusca";
  const SEL_BADGE_VLT_TOTAL     = "#saida_badgeVltTotal";
  const SEL_BADGE_VLT_SEL       = "#saida_badgeVltSelecionados";
  const SEL_BADGE_VLT_LIMITE    = "#saida_badgeVltLimite";
  const SEL_BTN_VLT_MARCAR_TODOS= "#saida_btnMarcarTodosVlts";
  const SEL_BTN_VLT_LIMPAR      = "#saida_btnDesmarcarTodosVlts";
  const SEL_BTN_RESERVAR_VLTS   = "#btnReservarVlts"; // botão verde do step 2 (legado) ou do modal VLT (novo)

  // Produção (componentes)
  const SEL_CONTEUDO_ESTOQUE_LEGADO = "#conteudoModalSaidaEstoque";      // wizard legado
  const SEL_CONTEUDO_PROD_NOVO      = "#conteudoModalSaidaProducao";     // se você criar no modal novo

  // Hidden pedido_id (tentamos vários ids pra ficar robusto)
  const VLT_PEDIDO_INPUT_CANDIDATES = [
    "#saida_inputPedidoIdVltPronto",     // (se você criar no modal novo)
    "#saida_inputPedidoIdVlt",           // existia no carrinho — pode reaproveitar
    "#saida_inputPedidoIdVerificaEstoque"// legado
  ];

  const PROD_PEDIDO_INPUT_CANDIDATES = [
    "#saida_inputPedidoIdProducao",      // (se você criar no modal novo)
    "#saida_inputPedidoIdVerificaEstoque"// legado
  ];

  // =========================
  // CREATE (partial)
  // =========================
  const SEL_FORM_CREATE         = "#formPedidoSaida";
  const SEL_BTN_SALVAR_CREATE   = "#btn_cadastrar_pedidoSaida";
  const SEL_BTN_VOLTAR_CREATE   = "[data-action='voltar-saida'], .js-voltar-saida";

  const SEL_SELECT_PDV          = "#saida_pdv";
  const SEL_CART_FIELDS         = "#cart_fields";
  const SEL_TPL_OPTS_PRODS      = "#tpl_options_produtos";

  const SEL_BTN_ADD_PROD =
    "#btn_add_produto, [data-action='add-produto'], .js-add-produto, #btn_add_produtos, #btnAddProduto";

  // =========================
  // UI helpers
  // =========================
  function toast(icon, title) {
    if (!window.Swal) return alert(title);
    Swal.fire({
      toast: true,
      position: "top-end",
      icon,
      title,
      showConfirmButton: false,
      timer: 2200,
      timerProgressBar: true,
    });
  }

  function escapeHtml(str) {
    return String(str ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }

  function tpl(urlTpl, id) {
    return String(urlTpl || "").replace("__ID__", String(id));
  }

  function hasEl(sel) {
    return !!document.querySelector(sel);
  }

  function ensureModal(sel) {
    const el = document.querySelector(sel);
    if (!el) return null;
    return bootstrap.Modal.getOrCreateInstance(el);
  }

  function getModalSelForVlt() {
    return hasEl(SEL_MODAL_VLT) ? SEL_MODAL_VLT : SEL_MODAL_WIZARD;
  }

  function getModalSelForProd() {
    return hasEl(SEL_MODAL_PROD) ? SEL_MODAL_PROD : SEL_MODAL_WIZARD;
  }

  function findFirst(selList, scopeEl) {
    const root = scopeEl || document;
    for (const s of selList) {
      const el = root.querySelector(s);
      if (el) return el;
    }
    return null;
  }

  async function fetchJSON(url, opts = {}) {
    const res = await fetch(url, {
      credentials: "same-origin",
      headers: {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        ...(opts.headers || {}),
      },
      ...opts,
    });

    if (!res.ok) {
      let msg = `Erro HTTP ${res.status}`;
      try {
        const j = await res.json();
        msg = j.message || msg;
      } catch {}
      throw new Error(msg);
    }
    return res.json();
  }

  async function fetchAnyJSON(url, opts = {}) {
    const res = await fetch(url, {
      method: opts.method || "GET",
      headers: { Accept: "application/json", ...(opts.headers || {}) },
      mode: "cors",
      credentials: "omit",
    });
    if (!res.ok) throw new Error(`Erro HTTP ${res.status}`);
    return res.json();
  }

  async function fetchHTML(url) {
    const res = await fetch(url, {
      credentials: "same-origin",
      headers: {
        Accept: "text/html",
        "X-Requested-With": "XMLHttpRequest",
      },
    });
    if (!res.ok) throw new Error(`Erro HTTP ${res.status}`);
    return res.text();
  }

  // ✅ extrai apenas o conteúdo do #retorno_saida quando vier uma página inteira
  function extractRetornoInner(html) {
    const s = String(html || "");
    try {
      const parser = new DOMParser();
      const doc = parser.parseFromString(s, "text/html");
      const el = doc.querySelector(SEL_RETORNO);
      if (el) return el.innerHTML;
    } catch {}
    return s;
  }

  // Wizard (legado): alterna steps somente se existirem
  function showStep(stepSel) {
    const s1 = document.querySelector(SEL_STEP_DECISAO);
    const s2 = document.querySelector(SEL_STEP_VLT);
    if (!s1 || !s2) return; // layout novo não tem wizard

    if (stepSel === SEL_STEP_VLT) {
      s1.classList.add("d-none");
      s2.classList.remove("d-none");
    } else {
      s2.classList.add("d-none");
      s1.classList.remove("d-none");
    }
  }

  // =========================
  // PARSE / FORMAT BR
  // =========================
  function parseNumeroBR(str) {
    if (str === null || str === undefined) return 0;
    let s = String(str).trim();
    if (!s) return 0;
    s = s.replace(/[^\d.,-]/g, "");
    if (s.includes(",")) s = s.replace(/\./g, "").replace(",", ".");
    const n = Number(s);
    return Number.isFinite(n) ? n : 0;
  }

  function moneyBR(v) {
    const n = Number(parseNumeroBR(v) || 0);
    return n.toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
  }

  function formatMoneyInputBR(n) {
    const v = Number(n || 0);
    return v.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function formatQtyBR(n) {
    const v = Number(n || 0);
    return v.toLocaleString("pt-BR", { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  }

  function badgeStatus(ped_status) {
    const s = String(ped_status ?? "0");
    const map = {
      "1": { cls: "status-aberto", label: "Em Aberto" },
      "2": { cls: "status-aprovado", label: "Aprovado" },
      "3": { cls: "status-producao", label: "Produção" },
      "4": { cls: "status-finalizado", label: "Produtos Acabados" },
      "5": { cls: "status-faturado", label: "Faturado" },
      "6": { cls: "status-logistica", label: "Logística" },
      "7": { cls: "status-entregue", label: "Entregue" },
      "8": { cls: "status-cancelado", label: "Cancelado" },
      "0": { cls: "status-desconhecido", label: "—" },
    };
    const it = map[s] || map["0"];
    return `<span class="badge-status ${it.cls}">${it.label}</span>`;
  }

  // =========================
  // PDV (API) -> select no create
  // =========================
  function normalizePdvs(payload) {
    const arr = Array.isArray(payload)
      ? payload
      : Array.isArray(payload?.data)
        ? payload.data
        : [];

    const onlyAtivos = arr.filter((x) => {
      const ex = String(x?.excluido ?? "").toLowerCase();
      return ex !== "inativo";
    });

    onlyAtivos.sort((a, b) =>
      String(a?.pdv ?? "").localeCompare(String(b?.pdv ?? ""), "pt-BR")
    );

    return onlyAtivos.map((x) => ({
      id: Number(x?.id_pdv || 0) || 0,
      nome: String(x?.pdv ?? "").trim(),
      raw: x,
    }));
  }

  async function loadPdvsIntoSelect() {
    const sel = document.querySelector(SEL_SELECT_PDV);
    if (!sel) return;

    if (sel.dataset.loaded === "1" && sel.options?.length > 2) return;

    const keep = sel.value;
    sel.innerHTML = `<option value="">Carregando PDVs...</option>`;
    sel.disabled = true;

    try {
      const isExternal =
        /^https?:\/\//i.test(String(URL_PDV_JSON || "")) &&
        !String(URL_PDV_JSON).includes(location.host);

      const payload = isExternal
        ? await fetchAnyJSON(URL_PDV_JSON)
        : await fetchJSON(URL_PDV_JSON);

      const pdvs = normalizePdvs(payload);

      sel.innerHTML =
        `<option value="">Selecione o PDV</option>` +
        pdvs.map((p) => `<option value="${p.id}">${escapeHtml(p.nome)}</option>`).join("");

      sel.disabled = false;
      sel.dataset.loaded = "1";

      if (keep) sel.value = keep;

      if (window.$ && $.fn?.select2) {
        try { $(sel).trigger("change.select2"); } catch {}
      }
    } catch (e) {
      sel.innerHTML = `<option value="">Falha ao carregar PDVs</option>`;
      sel.disabled = false;
      toast("error", e.message || "Falha ao carregar PDVs.");
    }
  }

  // =========================
  // INDEX DATATABLE
  // =========================
  let dt = null;
  let currentTab = 0;

  // ✅ dois botões (VLTs prontos / Produção)
  function actionButtons(row) {
    const id = row.ped_id_saida;
    const st = String(row.ped_status ?? "0");

    const canActions = st === "1"; // Em Aberto
    const canAprovar = st === "1" || st === "2";

    return `
      <div class="d-flex gap-1">
        ${
          canActions
            ? `
              <button class="btn btn-sm btn-outline-primary js-vlt-pronto" data-id="${id}" title="VLTs prontos (API)">
                <i class="fa-solid fa-plug-circle-check"></i>
              </button>
              <button class="btn btn-sm btn-outline-warning js-producao" data-id="${id}" title="Produção (Componentes)">
                <i class="fa-solid fa-industry"></i>
              </button>
            `
            : `
              <button class="btn btn-sm btn-outline-primary" disabled title="Disponível apenas em Em Aberto">
                <i class="fa-solid fa-plug-circle-check"></i>
              </button>
              <button class="btn btn-sm btn-outline-warning" disabled title="Disponível apenas em Em Aberto">
                <i class="fa-solid fa-industry"></i>
              </button>
            `
        }

        <button class="btn btn-sm btn-outline-secondary js-checklist" data-id="${id}" title="Checklist produção">
          <i class="fa-solid fa-list-check"></i>
        </button>

        ${
          canAprovar
            ? `<button class="btn btn-sm btn-outline-success js-aprovar" data-id="${id}" title="Aprovar/Reservar">
                 <i class="fa-solid fa-check"></i>
               </button>`
            : ``
        }
      </div>
    `;
  }

  // ✅ FIX: recria SEMPRE
  function initDT() {
    if (!window.$ || !$.fn?.DataTable) return;
    if (!document.querySelector(SEL_TABLE)) return;

    if ($.fn.DataTable.isDataTable(SEL_TABLE)) {
      try { $(SEL_TABLE).DataTable().clear().destroy(); } catch {}
    }

    dt = $(SEL_TABLE).DataTable({
      responsive: false,
      processing: true,
      searching: true,
      paging: true,
      order: [[0, "desc"]],
      dom: "Bfrtip",
      destroy: true,
      buttons: [
        { extend: "excelHtml5", title: "Saida" },
        { extend: "csvHtml5", title: "Saida" },
        { extend: "print", title: "Saida" },
      ],
      columns: [
        { data: "ped_id_saida" },
        { data: "sku" },
        {
          data: null,
          render: (_d, _t, row) => escapeHtml(row.terminal_nome ?? row.descricao ?? row.nome_descricao ?? "")
        },
        { data: "solicitante" },
        { data: "id_centro_custo" },
        { data: "valor_unidade", render: (d) => moneyBR(d) },
        { data: "quantidade_do_pedido" },
        { data: "valor_total_produtos", render: (d) => moneyBR(d) },
        { data: "ncm" },
        { data: "total_tributos", render: (d) => moneyBR(d) },
        { data: "total_pedido", render: (d) => moneyBR(d) },
        { data: "ped_status", render: (d) => badgeStatus(d) },
        { data: null, orderable: false, searchable: false, render: (_d, _t, row) => actionButtons(row) },
      ],
      language: { url: "//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json" },
    });

    $(SEL_TABLE).off("click", ".js-vlt-pronto").on("click", ".js-vlt-pronto", function () {
      openVltPronto($(this).data("id"));
    });

    $(SEL_TABLE).off("click", ".js-producao").on("click", ".js-producao", function () {
      openProducao($(this).data("id"));
    });

    $(SEL_TABLE).off("click", ".js-checklist").on("click", ".js-checklist", function () {
      openChecklist($(this).data("id"));
    });

    $(SEL_TABLE).off("click", ".js-aprovar").on("click", ".js-aprovar", function () {
      aprovarPedido($(this).data("id"));
    });
  }

  async function loadTab(tabId) {
    currentTab = Number(tabId || 0);

    if (!URL_DETALHES) {
      toast("error", "Rota de detalhes não configurada (saidaDetalhesTpl).");
      return;
    }

    try {
      const url = `${URL_DETALHES}?dataId=${encodeURIComponent(currentTab)}`;
      const data = await fetchJSON(url);
      const rows = Array.isArray(data?.pedidos_saida) ? data.pedidos_saida : [];

      if (!dt && window.$ && $.fn?.DataTable && document.querySelector(SEL_TABLE)) initDT();

      if (dt) {
        dt.clear();
        dt.rows.add(rows);
        dt.draw();
      } else {
        const tbody = document.querySelector(`${SEL_TABLE} tbody`);
        if (!tbody) return;
        tbody.innerHTML = rows
          .map((r) => `
            <tr>
              <td>${r.ped_id_saida ?? ""}</td>
              <td>${escapeHtml(r.sku ?? "")}</td>
              <td>${escapeHtml(r.terminal_nome ?? r.descricao ?? "")}</td>
              <td>${escapeHtml(r.solicitante ?? "")}</td>
              <td>${escapeHtml(r.id_centro_custo ?? "")}</td>
              <td>${moneyBR(r.valor_unidade)}</td>
              <td>${escapeHtml(r.quantidade_do_pedido ?? "")}</td>
              <td>${moneyBR(r.valor_total_produtos)}</td>
              <td>${escapeHtml(r.ncm ?? "")}</td>
              <td>${moneyBR(r.total_tributos)}</td>
              <td>${moneyBR(r.total_pedido)}</td>
              <td>${badgeStatus(r.ped_status)}</td>
              <td>${actionButtons(r)}</td>
            </tr>
          `)
          .join("");
      }
    } catch (e) {
      toast("error", e.message || "Falha ao carregar pedidos.");
    }
  }

  function bindTabs() {
    const wrap = document.querySelector(SEL_TAB_WRAP);
    if (!wrap) return;

    if (wrap.dataset.bound === "1") return;
    wrap.dataset.bound = "1";

    wrap.addEventListener("click", (ev) => {
      const a = ev.target.closest("a.nav-link");
      if (!a) return;
      ev.preventDefault();

      wrap.querySelectorAll("a.nav-link").forEach((x) => x.classList.remove("active"));
      a.classList.add("active");

      const tabId = Number(a.getAttribute("data-id") || 0);
      loadTab(tabId);
    });
  }

  // =========================
  // CREATE partial — MANTÉM
  // =========================
  async function openCreate() {
    if (!URL_CREATE) {
      toast("error", "Rota de create não configurada (saidaCreate).");
      return;
    }

    const target = document.querySelector(SEL_RETORNO);
    if (!target) {
      toast("error", "Container #retorno_saida não encontrado.");
      return;
    }

    target.innerHTML = `<div class="card"><div class="card-body"><div class="text-muted small">Carregando...</div></div></div>`;

    try {
      const html = await fetchHTML(URL_CREATE);
      target.innerHTML = extractRetornoInner(html);

      await loadPdvsIntoSelect();
      window.updateSums?.();

      try { disableInlineAddProdutoHandlers(); } catch {}

      if (location.hash !== "#saida_create") location.hash = "#saida_create";
      try { target.scrollIntoView({ behavior: "smooth", block: "start" }); } catch {}
    } catch (e) {
      toast("error", e.message || "Falha ao abrir o cadastro.");
    }
  }

  async function openIndex(tabToLoad = 0) {
    const target = document.querySelector(SEL_RETORNO);
    if (!target) return;

    const URL_HTML = URL_LIST || URL_INDEX;
    if (!URL_HTML) {
      toast("error", "Rota de index/list não configurada (saidaList/saidaIndex).");
      return;
    }

    target.innerHTML = `<div class="card"><div class="card-body"><div class="text-muted small">Carregando...</div></div></div>`;

    try {
      const html = await fetchHTML(URL_HTML);
      target.innerHTML = extractRetornoInner(html);

      bindTabs();
      bindIncluir();
      bindCreateFormDelegation();
      bindModalActions();
      bindIndexActionsFallback();

      dt = null;
      initDT();
      await loadTab(tabToLoad);

      if (location.hash !== "#saida") location.hash = "#saida";
      try { target.scrollIntoView({ behavior: "smooth", block: "start" }); } catch {}
    } catch (e) {
      toast("error", e.message || "Falha ao abrir a listagem.");
    }
  }

  function bindIncluir() {
    if (document.documentElement.dataset.saidaBindIncluir === "1") return;
    document.documentElement.dataset.saidaBindIncluir = "1";

    document.addEventListener("click", (ev) => {
      const btn =
        ev.target.closest("#btnIncluirSaida") ||
        ev.target.closest("#btn_incluir_saida") ||
        ev.target.closest("[data-action='saida-create']") ||
        ev.target.closest(".js-saida-create");

      if (!btn) return;
      ev.preventDefault();
      openCreate();
    });
  }

  // ==========================================================
  // VLT: helpers / render
  // ==========================================================
  function keyOfVlt(v) {
    const idc = String(
      v?.id_check_list ??
      v?.id_checklist ??
      v?.id_checkList ??
      v?.checklist ??
      v?.idChecklist ??
      ""
    ).trim();

    const num = String(
      v?.numero_vlt ??
      v?.numero ??
      v?.["numero vlt"] ??
      v?.numeroVlt ??
      ""
    ).trim();

    if (idc) return "id:" + idc;
    if (num) return "num:" + num;
    return "";
  }

  function normalizeVltFromApi(v) {
    const id_check_list = String(
      v?.id_check_list ?? v?.id_checklist ?? v?.id_checkList ?? v?.checklist ?? ""
    ).trim();

    const numero_vlt = String(
      v?.numero_vlt ?? v?.numero ?? v?.["numero vlt"] ?? ""
    ).trim();

    const jogo = String(v?.jogo ?? v?.jogo_nome ?? v?.jogoNome ?? "").trim();
    const jogo_id = Number(v?.jogo_id ?? v?.jogoId ?? 0) || 0;

    const tipo_dispositivo = String(v?.tipo_dispositivo ?? v?.tipoDispositivo ?? "").trim();
    const dispo_seguranca = String(v?.dispo_seguranca ?? v?.interface ?? v?.dispositivo_seguranca ?? "").trim();
    const tipo = String(v?.tipo ?? "").trim();
    const fornecedor = String(v?.fornecedor ?? "").trim();
    const id_check_list_num = id_check_list ? Number(id_check_list) : null;

    return {
      jogo_id,
      jogo,
      id_check_list,
      id_check_list_num,
      tipo_dispositivo,
      dispo_seguranca,
      tipo,
      numero_vlt,
      fornecedor,
      raw: v,
    };
  }

  function extractVltFromVerificaPayload(payload) {
    const vlt = payload?.vlt || {};
    const jogos = Array.isArray(vlt?.jogos) ? vlt.jogos : [];
    let vlts = Array.isArray(vlt?.vlts) ? vlt.vlts : [];
    const reservas = Array.isArray(vlt?.reservas_vlt_pedido) ? vlt.reservas_vlt_pedido : [];

    const reservedSet = new Set();
    reservas.forEach((r) => {
      const k = keyOfVlt(r);
      if (k) reservedSet.add(k);
    });

    const resumo = jogos.map((j) => ({
      jogo_id: Number(j?.jogo_id ?? 0) || 0,
      jogo_nome: String(j?.jogo_nome ?? j?.jogo ?? "").trim(),
      qtd_pedido: Number(j?.qtd_pedido ?? 0) || 0,
      qtd_disp_api: Number(j?.qtd_disponivel_api ?? 0) || 0,
      qtd_ja: Number(j?.qtd_ja_reservada_no_pedido ?? 0) || 0,
      qtd_sug: Number(j?.qtd_a_reservar_sugerida ?? 0) || 0,
    }));

    // fallback quando vier “vlts” dentro de jogos
    if (!vlts.length && jogos.length) {
      const flat = [];
      jogos.forEach((j) => {
        const jogoNome = String(j?.jogo_nome ?? j?.jogo ?? "").trim();
        const list = Array.isArray(j?.vlts) ? j.vlts : [];
        list.forEach((vv) => {
          flat.push({
            ...vv,
            jogo: vv?.jogo ?? vv?.jogo_nome ?? jogoNome,
            jogo_nome: vv?.jogo_nome ?? jogoNome,
            jogo_id: vv?.jogo_id ?? j?.jogo_id,
          });
        });
      });
      vlts = flat;
    }

    const rows = vlts.map((v) => {
      const base = normalizeVltFromApi(v);
      const k = keyOfVlt(base);
      return { ...base, reservado: reservedSet.has(k) };
    });

    const limite = resumo.reduce((acc, r) => acc + (Number(r.qtd_sug || 0) || 0), 0);
    return { rows, resumo, reservas, limite };
  }

  function renderResumoVltApi(resumo) {
    if (!Array.isArray(resumo) || !resumo.length) return "";
    return `
      <div class="card mb-2 vlt-card">
        <div class="card-header py-2">
          <strong>Resumo por jogo</strong>
          <div class="small text-muted">pedido × disponível (API) × sugerido</div>
        </div>
        <div class="card-body py-2">
          <div class="table-responsive">
            <table class="table table-sm mb-0 vlt-table">
              <thead class="table-light">
                <tr>
                  <th>Jogo</th>
                  <th class="text-end">Pedido</th>
                  <th class="text-end">Disp. API</th>
                  <th class="text-end">Já reservado</th>
                  <th class="text-end">Sugerido</th>
                </tr>
              </thead>
              <tbody>
                ${resumo.map((r) => `
                  <tr>
                    <td>${escapeHtml(r.jogo_nome)}</td>
                    <td class="text-end">${formatQtyBR(r.qtd_pedido)}</td>
                    <td class="text-end">${formatQtyBR(r.qtd_disp_api)}</td>
                    <td class="text-end">${formatQtyBR(r.qtd_ja)}</td>
                    <td class="text-end"><span class="badge text-bg-primary">${formatQtyBR(r.qtd_sug)}</span></td>
                  </tr>
                `).join("")}
              </tbody>
            </table>
          </div>
        </div>
      </div>
    `;
  }

  function renderVltApiTable(rows, resumo) {
    if (!rows.length) {
      return `<div class="alert alert-warning mb-0">Nenhum VLT disponível retornado pela API.</div>`;
    }

    const body = rows.map((r, i) => {
      const disabled = r.reservado ? "disabled" : "";
      const checked = r.reservado ? "checked" : "";
      const badge = r.reservado ? `<span class="badge text-bg-secondary ms-2">já reservado</span>` : "";
      return `
        <tr data-idx="${i}">
          <td class="text-center">
            <input class="form-check-input js-vltapi-pick" type="checkbox" data-idx="${i}" ${checked} ${disabled}>
          </td>
          <td>${escapeHtml(r.id_check_list)} ${badge}</td>
          <td>${escapeHtml(r.numero_vlt)}</td>
          <td>${escapeHtml(r.tipo_dispositivo)}</td>
          <td>${escapeHtml(r.dispo_seguranca)}</td>
          <td>${escapeHtml(r.tipo)}</td>
          <td>${escapeHtml(r.jogo)}</td>
        </tr>
      `;
    }).join("");

    return `
      ${renderResumoVltApi(resumo)}
      <div class="table-responsive">
        <table class="table table-sm mb-0 vlt-table">
          <thead class="table-light">
            <tr>
              <th class="text-center" style="width:60px;">Sel.</th>
              <th>ID Checklist</th>
              <th>Nº VLT</th>
              <th>Tipo Dispositivo</th>
              <th>Dispo Segurança</th>
              <th>Tipo</th>
              <th>Jogo</th>
            </tr>
          </thead>
          <tbody>${body}</tbody>
        </table>
      </div>
    `;
  }

  // ===== VLT state per-modal =====
  function getVltModalElFromEventTarget(t) {
    return t?.closest(SEL_MODAL_VLT) || t?.closest(SEL_MODAL_WIZARD) || document.querySelector(getModalSelForVlt());
  }

  function getVltRootBox(modalEl) {
    const m = modalEl || document.querySelector(getModalSelForVlt());
    return m?.querySelector(SEL_CONTEUDO_VLT_API) || document.querySelector(SEL_CONTEUDO_VLT_API);
  }

  function getVltLimit(modalEl) {
    const m = modalEl || document.querySelector(getModalSelForVlt());
    return Number(m?.__vltApiLimite || 0) || 0;
  }

  function getSelectedCount(modalEl) {
    const root = getVltRootBox(modalEl);
    if (!root) return 0;
    return Array.from(root.querySelectorAll(".js-vltapi-pick"))
      .filter((c) => c.checked && !c.disabled).length;
  }

  function setTopBadge(modalEl, elSel, text, show = true) {
    const m = modalEl || document;
    const el = m.querySelector(elSel) || document.querySelector(elSel);
    if (!el) return;
    el.textContent = text;
    if (elSel === SEL_BADGE_VLT_LIMITE) el.classList.remove("d-none");
    if (!show) el.classList.add("d-none");
  }

  function refreshVltTopUI(modalEl) {
    const root = getVltRootBox(modalEl);
    const total = root ? root.querySelectorAll(".js-vltapi-pick").length : 0;
    const sel = getSelectedCount(modalEl);
    const lim = getVltLimit(modalEl);

    setTopBadge(modalEl, SEL_BADGE_VLT_TOTAL, `Total: ${total}`);
    setTopBadge(modalEl, SEL_BADGE_VLT_SEL, `Selecionados: ${sel}`);
    setTopBadge(modalEl, SEL_BADGE_VLT_LIMITE, `Limite: ${lim}`, true);

    const btn = (modalEl?.querySelector(SEL_BTN_RESERVAR_VLTS) || document.querySelector(SEL_BTN_RESERVAR_VLTS));
    if (btn) btn.disabled = sel <= 0;
  }

  function enforceLimitOnPick(modalEl, chk) {
    const lim = getVltLimit(modalEl);
    if (!lim) return true;

    if (chk.checked) {
      const sel = getSelectedCount(modalEl);
      if (sel > lim) {
        chk.checked = false;
        toast("info", `Você pode selecionar no máximo ${lim} VLT(s) para este pedido.`);
        return false;
      }
    }
    return true;
  }

  function applyVltApiFilter(modalEl, term) {
    const root = getVltRootBox(modalEl);
    if (!root) return;

    const q = String(term || "").trim().toLowerCase();
    const rows = root.querySelectorAll("tbody tr");
    rows.forEach((tr) => {
      if (!q) { tr.classList.remove("d-none"); return; }
      const text = tr.textContent?.toLowerCase() || "";
      tr.classList.toggle("d-none", !text.includes(q));
    });
  }

  function selectUpToLimitVisible(modalEl) {
    const lim = getVltLimit(modalEl);
    const root = getVltRootBox(modalEl);
    if (!root) return;

    const checks = Array.from(root.querySelectorAll(".js-vltapi-pick"))
      .filter((c) => !c.disabled)
      .filter((c) => !c.closest("tr")?.classList.contains("d-none"));

    checks.forEach((c) => (c.checked = false));

    const max = lim > 0 ? lim : checks.length;
    for (let i = 0; i < checks.length && i < max; i++) {
      checks[i].checked = true;
    }
  }

  function clearAllPicks(modalEl) {
    const root = getVltRootBox(modalEl);
    if (!root) return;
    root.querySelectorAll(".js-vltapi-pick").forEach((c) => { if (!c.disabled) c.checked = false; });
  }

  function getSelecionadosVltApi(modalEl) {
    const m = modalEl || document.querySelector(getModalSelForVlt());
    const rows = m?.__vltApiRows || [];
    const root = getVltRootBox(m);

    if (!root) return [];

    const picks = Array.from(root.querySelectorAll(".js-vltapi-pick"))
      .filter((c) => c.checked && !c.disabled)
      .map((c) => Number(c.getAttribute("data-idx")));

    return picks
      .map((idx) => rows[idx])
      .filter(Boolean)
      .map((r) => ({
        id_check_list: (r.id_check_list || "").toString().trim() || null,
        numero_vlt: (r.numero_vlt || "").toString().trim() || null,
        jogo_id: Number(r.jogo_id || 0) || 0,
        jogo: (r.jogo || "").toString().trim(),
      }))
      .filter((x) => x.jogo_id > 0 && (x.id_check_list || x.numero_vlt));
  }

  function getPedidoIdFromModal(modalEl, candidates) {
    const m = modalEl || document;
    const input = findFirst(candidates, m);
    const v = input?.value ?? "";
    return String(v || "").trim();
  }

  // =========================
  // ✅ RESERVAR VLT DIRETO (sem carrinho)
  // =========================
  async function reservarVltsDireto(pedidoId, selecionados) {
    if (!URL_VLT_RESERVAR_TPL) {
      toast("error", "Rota de reservar VLT não configurada (saidaVltReservarTpl).");
      return;
    }

    const list = Array.isArray(selecionados) ? selecionados : [];
    if (!list.length) {
      toast("info", "Selecione ao menos 1 VLT disponível.");
      return;
    }

    const payload = {
      selecionados: list.map((x) => ({
        jogo_id: Number(x?.jogo_id || 0) || 0,
        id_check_list: x?.id_check_list ? String(x.id_check_list).trim() : null,
        numero_vlt: x?.numero_vlt ? String(x.numero_vlt).trim() : null,
      })).filter((x) => x.jogo_id > 0 && (x.id_check_list || x.numero_vlt))
    };

    if (!payload.selecionados.length) {
      toast("info", "Seleção inválida (faltando jogo_id ou identificador).");
      return;
    }

    try {
      if (window.Swal) {
        const ok = await Swal.fire({
          icon: "question",
          title: "Confirmar reserva de VLTs?",
          html: `Pedido <b>#${escapeHtml(pedidoId)}</b><br>Itens: <b>${payload.selecionados.length}</b>`,
          showCancelButton: true,
          confirmButtonText: "Reservar",
          cancelButtonText: "Cancelar",
        });
        if (!ok.isConfirmed) return;
      }

      const url = tpl(URL_VLT_RESERVAR_TPL, pedidoId);
      await fetchJSON(url, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify(payload),
      });

      toast("success", "VLTs reservados! Pedido movido para Produtos Acabados.");

      // fecha modal VLT (novo) ou wizard (legado)
      ensureModal(getModalSelForVlt())?.hide();

      await loadTab(currentTab);
    } catch (e) {
      toast("error", e.message || "Falha ao reservar VLT.");
    }
  }

  // =========================
  // PRODUÇÃO: render componentes
  // =========================
  function renderComponentesProducao(componentes) {
    if (!Array.isArray(componentes) || !componentes.length) {
      return `<div class="alert alert-info mb-0">Sem componentes para este pedido.</div>`;
    }

    const byTerm = new Map();
    componentes.forEach((r) => {
      const key = String(r.terminal_id ?? "");
      if (!byTerm.has(key)) {
        byTerm.set(key, { terminal_nome: r.terminal_nome, terminal_sku: r.terminal_sku, itens: [] });
      }
      byTerm.get(key).itens.push(r);
    });

    let html = "";
    for (const [, t] of byTerm.entries()) {
      html += `
        <div class="card mb-3">
          <div class="card-header">
            <strong>${escapeHtml(t.terminal_nome || "Terminal")}</strong>
            <div class="small text-muted">SKU: ${escapeHtml(t.terminal_sku || "")}</div>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-sm mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Componente</th>
                    <th>SKU</th>
                    <th class="text-end">Necessário</th>
                    <th class="text-end">Estoque</th>
                    <th class="text-end">Disponível</th>
                    <th>Status</th>
                    <th class="text-end">Falta</th>
                  </tr>
                </thead>
                <tbody>
                  ${t.itens.map((r) => {
                    const ok = String(r.status_estoque || "").toLowerCase() === "ok";
                    return `
                      <tr>
                        <td>${escapeHtml(r.nome_componente || "")}</td>
                        <td>${escapeHtml(r.produto_sku || "")}</td>
                        <td class="text-end">${formatQtyBR(r.qtd_necessaria || 0)}</td>
                        <td class="text-end">${formatQtyBR(r.qtd_estoque || 0)}</td>
                        <td class="text-end">${formatQtyBR(r.saldo_disponivel || 0)}</td>
                        <td>${ok ? '<span class="badge text-bg-success">OK</span>' : '<span class="badge text-bg-danger">Falta</span>'}</td>
                        <td class="text-end">${formatQtyBR(r.falta || 0)}</td>
                      </tr>`;
                  }).join("")}
                </tbody>
              </table>
            </div>
          </div>
        </div>`;
    }

    return html;
  }

  // =========================
  // ABERTURAS: VLT PRONTO / PRODUÇÃO
  // =========================
  async function openVltPronto(pedidoId) {
    if (!URL_VER_ESTOQUE) {
      toast("error", "Rota de verificação de estoque não configurada.");
      return;
    }

    const modalSel = getModalSelForVlt();
    const modal = ensureModal(modalSel);
    const modalEl = document.querySelector(modalSel);

    // grava pedido_id no hidden se existir
    const hid = findFirst(VLT_PEDIDO_INPUT_CANDIDATES, modalEl);
    if (hid) hid.value = String(pedidoId);

    // legado: vai direto pro step VLT
    if (modalSel === SEL_MODAL_WIZARD) {
      showStep(SEL_STEP_VLT);
    }

    const boxVltApi = getVltRootBox(modalEl);
    if (boxVltApi) boxVltApi.innerHTML = `<div class="text-muted p-2">Carregando VLTs (API)...</div>`;

    try {
      const payload = await fetchJSON(tpl(URL_VER_ESTOQUE, pedidoId));

      if (!payload?.vlt) {
        if (boxVltApi) boxVltApi.innerHTML = `<div class="alert alert-info mb-0">Este pedido não possui bloco VLT no retorno.</div>`;
        modal?.show();
        return;
      }

      const { rows, resumo, limite } = extractVltFromVerificaPayload(payload);

      // state no modal
      if (modalEl) {
        modalEl.__vltApiRows = rows;
        modalEl.__vltApiLimite = Number(limite || 0) || 0;
        modalEl.__vltApiPedidoId = Number(pedidoId) || 0;
      }

      if (boxVltApi) boxVltApi.innerHTML = renderVltApiTable(rows, resumo);

      // atualiza UI topbar (se existir)
      refreshVltTopUI(modalEl);
      applyVltApiFilter(modalEl, modalEl?.querySelector(SEL_VLT_BUSCA)?.value || document.querySelector(SEL_VLT_BUSCA)?.value);

      modal?.show();
    } catch (e) {
      if (boxVltApi) boxVltApi.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(e.message || "Erro ao carregar VLTs.")}</div>`;
      modal?.show();
    }
  }

  async function openProducao(pedidoId) {
    if (!URL_VER_ESTOQUE) {
      toast("error", "Rota de verificação de estoque não configurada.");
      return;
    }

    const modalSel = getModalSelForProd();
    const modal = ensureModal(modalSel);
    const modalEl = document.querySelector(modalSel);

    // grava pedido_id no hidden se existir
    const hid = findFirst(PROD_PEDIDO_INPUT_CANDIDATES, modalEl);
    if (hid) hid.value = String(pedidoId);

    // legado: volta pro step decisão (onde fica o accordion dos componentes)
    if (modalSel === SEL_MODAL_WIZARD) {
      showStep(SEL_STEP_DECISAO);
    }

    const boxProd =
      (modalSel === SEL_MODAL_PROD)
        ? (modalEl?.querySelector(SEL_CONTEUDO_PROD_NOVO) || document.querySelector(SEL_CONTEUDO_PROD_NOVO))
        : (modalEl?.querySelector(SEL_CONTEUDO_ESTOQUE_LEGADO) || document.querySelector(SEL_CONTEUDO_ESTOQUE_LEGADO));

    if (boxProd) boxProd.innerHTML = `<div class="text-muted p-2">Carregando componentes...</div>`;

    try {
      const payload = await fetchJSON(tpl(URL_VER_ESTOQUE, pedidoId));
      const componentes = Array.isArray(payload?.componentes)
        ? payload.componentes
        : (Array.isArray(payload) ? payload : []);

      if (boxProd) boxProd.innerHTML = renderComponentesProducao(componentes);

      modal?.show();

      // legado: abre o collapse dos componentes se existir
      if (modalSel === SEL_MODAL_WIZARD) {
        try {
          const collapseEl = modalEl?.querySelector("#collapseComp");
          if (collapseEl) bootstrap.Collapse.getOrCreateInstance(collapseEl).show();
        } catch {}
      }
    } catch (e) {
      if (boxProd) boxProd.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(e.message || "Erro ao carregar componentes.")}</div>`;
      modal?.show();
    }
  }

  // =========================
  // CHECKLIST
  // =========================
  async function openChecklist(pedidoId) {
    if (!URL_CHECKLIST) {
      toast("error", "Rota de checklist não configurada.");
      return;
    }

    const modal = ensureModal(SEL_MODAL_CHECKLIST);
    const box = document.querySelector(SEL_CONTEUDO_CHECKLIST);
    const inputId = document.querySelector(SEL_INPUT_PEDIDO_CHECK);

    if (inputId) inputId.value = String(pedidoId);
    if (box) box.innerHTML = `<div class="text-muted">Carregando...</div>`;

    try {
      const url = tpl(URL_CHECKLIST, pedidoId);
      const data = await fetchJSON(url);

      if (typeof data?.html === "string") {
        if (box) box.innerHTML = data.html;
      } else if (Array.isArray(data?.itens)) {
        const itens = data.itens;
        if (box) {
          box.innerHTML = `
            <div class="table-responsive">
              <table class="table table-sm">
                <thead class="table-light">
                  <tr>
                    <th>SKU</th>
                    <th>Descrição</th>
                    <th class="text-end">Qtd</th>
                    <th class="text-center">OK</th>
                  </tr>
                </thead>
                <tbody>
                  ${itens.map((i) => `
                    <tr>
                      <td>${escapeHtml(i.sku)}</td>
                      <td>${escapeHtml(i.descricao)}</td>
                      <td class="text-end">${formatQtyBR(i.quantidade || 0)}</td>
                      <td class="text-center">
                        <input type="checkbox" value="${escapeHtml(i.item_id)}" data-id="${escapeHtml(i.item_id)}">
                      </td>
                    </tr>
                  `).join("")}
                </tbody>
              </table>
            </div>`;
        }
      } else {
        if (box) {
          box.innerHTML = `
            <div class="alert alert-info">Checklist retornou JSON (formato diferente).</div>
            <pre class="mb-0">${escapeHtml(JSON.stringify(data, null, 2))}</pre>`;
        }
      }

      modal?.show();
    } catch (e) {
      if (box) box.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(e.message || "Erro ao carregar checklist.")}</div>`;
      modal?.show();
    }
  }

  async function salvarChecklist() {
    if (!URL_SALVAR_CHECK) {
      toast("error", "Rota de salvar checklist não configurada.");
      return;
    }

    const pedidoId = document.querySelector(SEL_INPUT_PEDIDO_CHECK)?.value;
    if (!pedidoId) {
      toast("error", "pedido_id ausente.");
      return;
    }

    const checks = Array.from(document.querySelectorAll(`${SEL_CONTEUDO_CHECKLIST} input[type="checkbox"]`)).map((c) => ({
      id: c.value || c.getAttribute("data-id") || null,
      checked: !!c.checked,
      name: c.name || c.className || null,
    }));

    try {
      await fetchJSON(URL_SALVAR_CHECK, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify({ pedido_id: Number(pedidoId), checklist: checks }),
      });

      toast("success", "Checklist salvo!");
      ensureModal(SEL_MODAL_CHECKLIST)?.hide();
      await loadTab(currentTab);
    } catch (e) {
      toast("error", e.message || "Falha ao salvar checklist.");
    }
  }

  // =========================
  // APROVAR / RESERVAR (pedido)
  // =========================
  async function aprovarPedido(pedidoId) {
    const useSmart = !!URL_APROVAR_DECISAO_TPL;

    const url = useSmart
      ? tpl(URL_APROVAR_DECISAO_TPL, pedidoId)
      : tpl(URL_APROVAR_TPL, pedidoId);

    if (!url) {
      toast("error", "Rota de aprovar pedido não configurada.");
      return;
    }

    try {
      if (window.Swal) {
        const ok = await Swal.fire({
          icon: "question",
          title: "Aprovar/Reservar pedido?",
          text: `Pedido #${pedidoId}`,
          showCancelButton: true,
          confirmButtonText: "Confirmar",
          cancelButtonText: "Cancelar",
        });
        if (!ok.isConfirmed) return;
      }

      await fetchJSON(url, { method: "POST", headers: { "X-CSRF-TOKEN": CSRF } });

      toast("success", "Pedido atualizado!");
      await loadTab(currentTab);
    } catch (e) {
      toast("error", e.message || "Falha ao aprovar.");
    }
  }

  // ==========================================================
  // ====== FUNÇÕES DO CREATE (compat com seu Blade) ===========
  // ==========================================================
  function nextCartIndex() {
    const cart = document.querySelector(SEL_CART_FIELDS);
    if (!cart) return 1;
    const items = cart.querySelectorAll("[data-cart-idx]");
    let max = 0;
    items.forEach((el) => {
      const n = Number(el.getAttribute("data-cart-idx") || 0);
      if (n > max) max = n;
    });
    return Math.max(0, max) + 1;
  }

  function getProdutoOptionsHTML() {
    const tplEl = document.querySelector(SEL_TPL_OPTS_PRODS);
    if (tplEl) return tplEl.innerHTML;
    return "";
  }

  function lineHTML(idx) {
    const opts = getProdutoOptionsHTML();
    return `
      <div class="row g-3 align-items-end mt-0" data-cart-idx="${idx}">
        <div class="col-md-3 mb-3">
          <label class="form-label" for="saidaprodutos_${idx}">Produto*</label>
          <select class="form-select" id="saidaprodutos_${idx}" name="saidaprodutos[]" required>
            <option value="">ESCOLHA</option>
            ${opts}
          </select>
          <div class="invalid-feedback">Selecione o Produto</div>
        </div>

        <div class="col-md-1 mb-3">
          <label class="form-label" for="saidaSku_${idx}">SKU</label>
          <input class="form-control" id="saidaSku_${idx}" name="saidaSku[]" type="text" readonly>
        </div>

        <div class="col-md-1 mb-3">
          <label class="form-label" for="saidaunid_${idx}">Unid</label>
          <input class="form-control" id="saidaunid_${idx}" name="saidaunid[]" type="text" readonly>
        </div>

        <div class="col-md-1 mb-3">
          <label class="form-label" for="saidaQuant_${idx}">Qtde</label>
          <input class="form-control" id="saidaQuant_${idx}" name="saidaQuant[]" type="text" required>
        </div>

        <div class="col-md-1 mb-3">
          <label class="form-label" for="saidaVlrUnit_${idx}">Valor Unit</label>
          <div class="input-group">
            <span class="input-group-text">R$</span>
            <input class="form-control" id="saidaVlrUnit_${idx}" name="saidaVlrUnit[]" type="text" required>
          </div>
        </div>

        <div class="col-md-2 mb-3">
          <label class="form-label" for="saidaVlrPRod_${idx}">Valor dos Produtos</label>
          <div class="input-group">
            <span class="input-group-text">R$</span>
            <input class="form-control" id="saidaVlrPRod_${idx}" name="saidaVlrPRod[]" type="text" readonly>
          </div>
        </div>

        <div class="col-md-1 mb-3">
          <button type="button" class="btn btn-outline-primary-2x js-remove-linha" title="Remover">
            <i class="fa-solid fa-trash"></i>
          </button>
        </div>
      </div>`;
  }

  // ✅ lock contra clique duplo / duplicidade
  let __addLockAt = 0;

  function cart_fieldsSaida_impl(evMaybe) {
    try {
      if (evMaybe && typeof evMaybe.preventDefault === "function") evMaybe.preventDefault();
      if (evMaybe && typeof evMaybe.stopPropagation === "function") evMaybe.stopPropagation();
      if (evMaybe && typeof evMaybe.stopImmediatePropagation === "function") evMaybe.stopImmediatePropagation();
    } catch {}

    const now = Date.now();
    if (now - __addLockAt < 500) return false;
    __addLockAt = now;

    const cart = document.querySelector(SEL_CART_FIELDS);
    if (!cart) return false;

    const idx = nextCartIndex();
    cart.insertAdjacentHTML("beforeend", lineHTML(idx));
    return false;
  }

  async function pegaDadosProdSaida_impl(selectEl, idx) {
    try {
      const sel = selectEl;
      const id = parseInt(sel?.value || 0, 10) || 0;

      const skuInput = document.querySelector(`#saidaSku_${idx}`);
      const unidInput = document.querySelector(`#saidaunid_${idx}`);

      if (!id) {
        if (skuInput) skuInput.value = "";
        if (unidInput) unidInput.value = "";
        return;
      }

      if (URL_PROD_INFO_TPL && String(URL_PROD_INFO_TPL).includes("__ID__")) {
        const url = tpl(URL_PROD_INFO_TPL, id);
        const data = await fetchJSON(url);
        if (skuInput) skuInput.value = data?.sku ?? "";
        if (unidInput) unidInput.value = data?.unid ?? data?.unidade ?? "";
        return;
      }

      if (URL_PROD_INFO_TPL && !String(URL_PROD_INFO_TPL).includes("__ID__")) {
        const url = `${URL_PROD_INFO_TPL}?produto_id=${encodeURIComponent(id)}`;
        const data = await fetchJSON(url);
        if (skuInput) skuInput.value = data?.sku ?? data?.produto?.sku ?? "";
        if (unidInput) unidInput.value = data?.unid ?? data?.produto?.unid ?? data?.produto?.unidade ?? "";
        return;
      }

      const txt = sel.options[sel.selectedIndex]?.text || "";
      const sku = txt.includes(" - ") ? txt.split(" - ")[0].trim() : "";
      if (skuInput) skuInput.value = sku;
      if (unidInput) unidInput.value = "";
    } catch {}
  }

  function updateSums_impl() {
    const form = document.querySelector(SEL_FORM_CREATE);
    if (!form) return;

    const selects = form.querySelectorAll('select[name="saidaprodutos[]"]');
    const qts = form.querySelectorAll('input[name="saidaQuant[]"]');
    const vus = form.querySelectorAll('input[name="saidaVlrUnit[]"]');
    const vps = form.querySelectorAll('input[name="saidaVlrPRod[]"]');

    let totalProdutos = 0;

    selects.forEach((_sel, i) => {
      const qtd = parseNumeroBR(qts[i]?.value);
      const vu = parseNumeroBR(vus[i]?.value);

      const linha = (qtd > 0 ? qtd : 0) * (vu > 0 ? vu : 0);
      totalProdutos += linha;

      if (vps[i]) vps[i].value = formatMoneyInputBR(linha);
    });

    const trib = parseNumeroBR(form.querySelector("#saidaimp")?.value);
    const totalPedido = totalProdutos + (trib > 0 ? trib : 0);

    const inpTotProd = form.querySelector("#saidaTotalProds");
    const inpTotPed = form.querySelector("#saidaTotalVenda");

    if (inpTotProd) inpTotProd.value = formatMoneyInputBR(totalProdutos);
    if (inpTotPed) inpTotPed.value = formatMoneyInputBR(totalPedido);
  }

  async function submitCreate(btn) {
    if (!URL_STORE) {
      toast("error", "Rota de store não configurada (saidaStore).");
      return;
    }

    const form = document.querySelector(SEL_FORM_CREATE);
    if (!form) {
      toast("error", "Form de cadastro não encontrado.");
      return;
    }

    updateSums_impl();

    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      return;
    }

    const lock = () => {
      if (!btn) return;
      btn.disabled = true;
      btn.querySelector(".spinner-border")?.classList.remove("d-none");
      btn.querySelector(".label") && (btn.querySelector(".label").textContent = "Salvando...");
    };
    const unlock = () => {
      if (!btn) return;
      btn.disabled = false;
      btn.querySelector(".spinner-border")?.classList.add("d-none");
      btn.querySelector(".label") && (btn.querySelector(".label").textContent = "Salvar");
    };

    const itens = [];
    const sels = form.querySelectorAll('select[name="saidaprodutos[]"]');
    const qts = form.querySelectorAll('input[name="saidaQuant[]"]');
    const vus = form.querySelectorAll('input[name="saidaVlrUnit[]"]');

    sels.forEach((sel, i) => {
      const det_id_produtos = parseInt(sel.value, 10);
      if (!det_id_produtos) return;

      const det_quantidade = parseNumeroBR(qts[i]?.value);
      const det_vlr_uni = (vus[i]?.value ?? "").toString();

      if (det_quantidade > 0) itens.push({ det_id_produtos, det_quantidade, det_vlr_uni });
    });

    if (!itens.length) {
      toast("info", "Informe ao menos 1 produto com quantidade > 0.");
      return;
    }

    const payload = {
      id_centro_custo: parseInt(form.querySelector("#saida_ccagrupado")?.value || 0, 10) || null,
      id_deposito: parseInt(form.querySelector("#saida_depositos")?.value || 0, 10) || null,
      id_pdv: parseInt(form.querySelector("#saida_pdv")?.value || 0, 10) || null,
      id_transportadora: parseInt(form.querySelector("#saida_transp")?.value || 0, 10) || null,
      tipo_op: form.querySelector("#saida_tpoperacao")?.value || null,
      frete: form.querySelector("#saida_frete")?.value || null,
      dt_pedido_saida: form.querySelector("#saida_dtpedido")?.value || null,
      valor_total_produtos: form.querySelector("#saidaTotalProds")?.value || null,
      valor_total_tributos: form.querySelector("#saidaimp")?.value || null,
      valor_total_pedido: form.querySelector("#saidaTotalVenda")?.value || null,
      itens,
    };

    try {
      if (window.Swal) {
        const ok = await Swal.fire({
          title: "Deseja incluir o pedido?",
          icon: "warning",
          showCancelButton: true,
          confirmButtonText: "Salvar",
          cancelButtonText: "Cancelar",
        });
        if (!ok.isConfirmed) return;
      }

      lock();
      const resp = await fetchJSON(URL_STORE, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": CSRF },
        body: JSON.stringify(payload),
      });

      if (resp && (resp.ok || resp.success)) {
        if (window.Swal) await Swal.fire("Sucesso", "Pedido criado com sucesso!", "success");
        await openIndex(0);
      } else {
        toast("error", resp?.message || "Erro ao criar o pedido.");
      }
    } catch (e) {
      toast("error", e.message || "Falha ao criar.");
    } finally {
      unlock();
    }
  }

  // =========================
  // FIX DEFINITIVO: DUPLICAÇÃO "ADICIONAR PRODUTO"
  // =========================
  function disableInlineAddProdutoHandlers() {
    const form = document.querySelector(SEL_FORM_CREATE) || document;
    const btns = Array.from(form.querySelectorAll(SEL_BTN_ADD_PROD));

    btns.forEach((btn) => {
      if (!btn || btn.dataset.saidaAddFixed === "1") return;

      try {
        btn.onclick = null;
        btn.removeAttribute("onclick");
      } catch {}

      btn.dataset.saidaAddFixed = "1";
    });
  }

  function bindCreateFormDelegation() {
    if (document.documentElement.dataset.saidaBindCreate === "1") return;
    document.documentElement.dataset.saidaBindCreate = "1";

    document.addEventListener("click", (ev) => {
      const btn = ev.target.closest(SEL_BTN_SALVAR_CREATE);
      if (!btn) return;
      ev.preventDefault();
      submitCreate(btn);
    });

    document.addEventListener("click", (ev) => {
      const btn = ev.target.closest(SEL_BTN_VOLTAR_CREATE);
      if (!btn) return;
      ev.preventDefault();
      openIndex(currentTab || 0);
    });

    document.addEventListener("click", (ev) => {
      const rm = ev.target.closest(".js-remove-linha");
      if (!rm) return;
      ev.preventDefault();
      const row = rm.closest("[data-cart-idx]");
      if (row) row.remove();
      updateSums_impl();
    });

    document.addEventListener("change", (ev) => {
      const t = ev.target;
      if (!t) return;

      if (t.matches('select[name="saidaprodutos[]"]')) {
        const idAttr = t.id || "";
        const idx = Number(idAttr.split("_")[1] || 0);
        pegaDadosProdSaida_impl(t, idx);
      }

      if (t.matches('input[name="saidaQuant[]"], input[name="saidaVlrUnit[]"], #saidaimp')) {
        updateSums_impl();
      }
    });

    document.addEventListener("input", (ev) => {
      const t = ev.target;
      if (!t) return;
      if (t.matches('input[name="saidaQuant[]"], input[name="saidaVlrUnit[]"], #saidaimp')) {
        updateSums_impl();
      }
    });

    document.addEventListener("click", (ev) => {
      const addBtn = ev.target.closest(SEL_BTN_ADD_PROD);
      if (!addBtn) return;

      const form = document.querySelector(SEL_FORM_CREATE);
      if (!form) return;

      disableInlineAddProdutoHandlers();

      ev.preventDefault();
      ev.stopPropagation();
      try { ev.stopImmediatePropagation(); } catch {}

      if (addBtn.dataset.locked === "1") return;
      addBtn.dataset.locked = "1";
      setTimeout(() => { try { delete addBtn.dataset.locked; } catch {} }, 550);

      cart_fieldsSaida_impl(ev);
    }, true);
  }

  // ==========================================================
  // EXPOR FUNÇÕES GLOBAIS (compat com Blade atual)
  // ==========================================================
  window.cart_fieldsSaida = function (ev) { return cart_fieldsSaida_impl(ev); };
  window.pegaDadosProdSaida = function (el, idx) { return pegaDadosProdSaida_impl(el, idx); };
  window.updateSums = function () { return updateSums_impl(); };
  window.cad_pedidosSaida = function (btn) { return submitCreate(btn); };

  // =========================
  // BINDS EXTRAS (modais + VLT + wizard legado)
  // =========================
  function bindModalActions() {
    if (document.documentElement.dataset.saidaBindModalActions === "1") return;
    document.documentElement.dataset.saidaBindModalActions = "1";

    // Checklist salvar
    document.addEventListener("click", (ev) => {
      const save = ev.target.closest(SEL_BTN_SALVAR_CHECK);
      if (!save) return;
      ev.preventDefault();
      salvarChecklist();
    });

    // Wizard LEGADO: navegação (se existir)
    document.addEventListener("click", (ev) => {
      const go = ev.target.closest(SEL_BTN_IR_VLT);
      if (go) {
        ev.preventDefault();
        showStep(SEL_STEP_VLT);
        const modalEl = document.querySelector(SEL_MODAL_WIZARD);
        refreshVltTopUI(modalEl);
        applyVltApiFilter(modalEl, document.querySelector(SEL_VLT_BUSCA)?.value);
        return;
      }

      const back = ev.target.closest(SEL_BTN_VOLTAR_DECISAO);
      if (back) {
        ev.preventDefault();
        showStep(SEL_STEP_DECISAO);
        return;
      }

      const prod = ev.target.closest(SEL_BTN_IR_PRODUCAO);
      if (prod) {
        ev.preventDefault();
        // no legado, produção é o accordion de componentes (já no modal)
        try {
          const modalEl = document.querySelector(SEL_MODAL_WIZARD);
          const collapseEl = modalEl?.querySelector("#collapseComp");
          if (collapseEl) bootstrap.Collapse.getOrCreateInstance(collapseEl).show();
        } catch {}
        return;
      }
    });

    // VLT: marcar / limpar
    document.addEventListener("click", (ev) => {
      const mkAll = ev.target.closest(SEL_BTN_VLT_MARCAR_TODOS);
      if (mkAll) {
        ev.preventDefault();
        const modalEl = getVltModalElFromEventTarget(mkAll);
        selectUpToLimitVisible(modalEl);
        refreshVltTopUI(modalEl);
        return;
      }

      const clr = ev.target.closest(SEL_BTN_VLT_LIMPAR);
      if (clr) {
        ev.preventDefault();
        const modalEl = getVltModalElFromEventTarget(clr);
        clearAllPicks(modalEl);
        refreshVltTopUI(modalEl);
        return;
      }
    });

    // VLT: reservar direto
    document.addEventListener("click", (ev) => {
      const reservarBtn = ev.target.closest(SEL_BTN_RESERVAR_VLTS);
      if (!reservarBtn) return;

      ev.preventDefault();

      const modalEl = getVltModalElFromEventTarget(reservarBtn);
      const pedidoId =
        getPedidoIdFromModal(modalEl, VLT_PEDIDO_INPUT_CANDIDATES) ||
        String(modalEl?.__vltApiPedidoId || "").trim();

      if (!pedidoId) return toast("error", "Pedido não identificado no modal.");

      const selecionados = getSelecionadosVltApi(modalEl);
      const lim = getVltLimit(modalEl);

      if (!selecionados.length) return toast("info", "Selecione ao menos 1 VLT disponível.");
      if (lim > 0 && selecionados.length > lim) return toast("info", `Selecione no máximo ${lim} VLT(s).`);

      reservarVltsDireto(pedidoId, selecionados);
    });

    // VLT: checkbox change (enforce limite)
    document.addEventListener("change", (ev) => {
      const pick = ev.target.closest(".js-vltapi-pick");
      if (!pick) return;

      const modalEl = getVltModalElFromEventTarget(pick);
      enforceLimitOnPick(modalEl, pick);
      refreshVltTopUI(modalEl);
    });

    // VLT: filtro input
    document.addEventListener("input", (ev) => {
      const inp = ev.target.closest(SEL_VLT_BUSCA);
      if (!inp) return;

      const modalEl = getVltModalElFromEventTarget(inp);
      applyVltApiFilter(modalEl, inp.value);
    });
  }

  // =========================
  // FALLBACK: binds sem DT
  // =========================
  function bindIndexActionsFallback() {
    if (document.documentElement.dataset.saidaBindIndexFallback === "1") return;
    document.documentElement.dataset.saidaBindIndexFallback = "1";

    document.addEventListener("click", (ev) => {
      const vlt = ev.target.closest(".js-vlt-pronto");
      if (vlt) { ev.preventDefault(); openVltPronto(vlt.getAttribute("data-id")); }

      const prod = ev.target.closest(".js-producao");
      if (prod) { ev.preventDefault(); openProducao(prod.getAttribute("data-id")); }

      const chk = ev.target.closest(".js-checklist");
      if (chk) { ev.preventDefault(); openChecklist(chk.getAttribute("data-id")); }

      const apr = ev.target.closest(".js-aprovar");
      if (apr) { ev.preventDefault(); aprovarPedido(apr.getAttribute("data-id")); }
    });
  }

  // =========================
  // BOOT
  // =========================
  function boot() {
    bindTabs();
    bindIncluir();
    bindCreateFormDelegation();
    bindModalActions();
    bindIndexActionsFallback();

    if (location.hash === "#saida_create") {
      openCreate();
    } else {
      initDT();
      loadTab(0);
    }

    loadPdvsIntoSelect();
    try { disableInlineAddProdutoHandlers(); } catch {}
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
