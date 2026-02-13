(function () {
  "use strict";

  const STATE = {
    loadedOnce: false,
    scriptId: "mov-relatorio-script",
    v: window.SC_BUILD || document.querySelector('meta[name="app-version"]')?.content || Date.now()
  };

  const SPINNER_HTML = `
    <div class="d-flex align-items-center justify-content-center py-5">
      <div class="spinner-border me-2" role="status" aria-hidden="true"></div>
      <span>Carregando relatório...</span>
    </div>`;

  const sleep = (ms) => new Promise(r => setTimeout(r, ms));

  async function loadMovimentacao() {
    if (STATE.loadedOnce) return;

    const cont = document.getElementById("retorno_movmerc");
    if (!cont) return;

    cont.innerHTML = SPINNER_HTML;

    try {
      const url = window?.SC_ROUTES?.mov?.index;
      if (!url) throw new Error("SC_ROUTES.mov.index não definido");

      const resp = await fetch(url, { headers: { "X-Requested-With": "XMLHttpRequest" } });
      if (!resp.ok) throw new Error(`Falha ao carregar view (${resp.status})`);
      cont.innerHTML = await resp.text();

      // dá um tick pro DOM assentar
      await sleep(0);

      const js = (window.SC_ASSETS && window.SC_ASSETS.relMovJs) || "/assets/js/rel_movimerc.js";
      await ensureMovJsLoaded(js);

      // tenta inicializar algumas vezes (evita corrida)
      await tryInitMov();

      STATE.loadedOnce = true;
      console.debug("[MOV/loader] Relatório carregado.");
    } catch (e) {
      console.error(e);
      cont.innerHTML = `<div class="alert alert-danger">Não foi possível carregar o relatório.<br><small>${e.message || e}</small></div>`;
    }
  }

  async function tryInitMov(retries = 10, delay = 60) {
    for (let i = 0; i <= retries; i++) {
      if (window.MOV && typeof window.MOV.init === "function") {
        await window.MOV.init();
        return;
      }
      await sleep(delay);
    }
    throw new Error("Módulo MOV não encontrado (timeout).");
  }

  function ensureMovJsLoaded(src) {
    return new Promise((resolve, reject) => {
      const withVer = src + (src.includes("?") ? "&" : "?") + "v=" + STATE.v;

      // remove versão antiga para forçar recarregar (evita cache/DOM antigo)
      const old = document.getElementById(STATE.scriptId);
      if (old) old.remove();

      const s = document.createElement("script");
      s.id = STATE.scriptId;
      s.src = withVer;
      s.async = true;
      s.onload = () => resolve();
      s.onerror = () => reject(new Error("Falha ao carregar rel_movimerc.js"));
      document.body.appendChild(s);
    });
  }

  document.addEventListener("shown.bs.tab", (e) => {
    if (e.target && e.target.id === "rel-movmerc-tab") loadMovimentacao();
  });

  document.addEventListener("DOMContentLoaded", () => {
    const relTab = document.getElementById("rel-movmerc-tab");
    const paneHasContainer = !!document.getElementById("retorno_movmerc");
    const tabIsActive = relTab && relTab.classList.contains("active");
    if (tabIsActive || paneHasContainer) loadMovimentacao();
  });
})();
