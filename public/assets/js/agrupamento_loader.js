/*!
 * Loader da tela: Agrupamento de Produtos
 * Injeta o HTML dentro de #retorno_agrupamento_prod quando a aba é exibida.
 * Depende de: Bootstrap events (shown.bs.tab), fetch API e window.SC_ROUTES.agrupamentos.index
 */
(function (global) {
  "use strict";

  // ---------- Config padrão ----------
  var CONFIG = {
    tabLinkId: 'ag-prod-tab',                    // <a id="ag-prod-tab" data-bs-toggle="pill">
    paneSelector: '#agrupamento_prod',           // <div id="agrupamento_prod" class="tab-pane ...">
    targetSelector: '#retorno_agrupamento_prod', // onde o HTML da tela será injetado
    routeGetter: function () {
      return (global.SC_ROUTES && global.SC_ROUTES.agrupamentos && global.SC_ROUTES.agrupamentos.index) || null;
    },
    renderLoading: function (targetEl) {
      targetEl.innerHTML =
        '<div class="p-4 text-center text-muted">' +
          '<div class="spinner-border me-2" role="status" aria-hidden="true"></div>' +
          'Carregando Agrupamento de Produtos...' +
        '</div>';
    },
    renderError: function (targetEl, errMsg) {
      targetEl.innerHTML =
        '<div class="alert alert-danger m-3" role="alert">' +
          '<strong>Falha ao carregar Agrupamento de Produtos.</strong>' +
          (errMsg ? ('<small class="d-block mt-1">' + errMsg + '</small>') : '') +
        '</div>';
    },
    afterMount: function (targetEl) {
      if (!targetEl) return;
      targetEl.dataset.agpMounted = "1";
      if (global.AgrupamentoPage && typeof global.AgrupamentoPage.init === 'function') {
        try { global.AgrupamentoPage.init(); }
        catch (e) { console.error('[AGP] AgrupamentoPage.init() falhou:', e); }
      } else {
        console.warn('[AGP] AgrupamentoPage.init() não encontrado. Inclua assets/js/agrupamento.js no layout.');
      }
      try {
        var ev = new CustomEvent('agp:mounted', { bubbles: true });
        targetEl.dispatchEvent(ev);
      } catch (_) {}
    }
  };

  // ---------- Estado ----------
  var state = {
    loadedOnce: false,
    inFlight: false,      // evita múltiplos loads concorrentes
    reqSeq: 0,            // sequência para ignorar respostas antigas
    aborter: null         // AbortController do fetch atual
  };

  // ---------- Helpers ----------
  function getTarget() { return document.querySelector(CONFIG.targetSelector); }
  function getPane()   { return document.querySelector(CONFIG.paneSelector); }

  function fetchHtmlWithRetry(url, opts) {
    var attempts = (opts && opts.attempts) || 3;
    var force    = (opts && opts.force) || false;
    var signal   = (opts && opts.signal) || undefined;

    function withBuster(u) {
      if (!force) return u;
      var sep = u.indexOf('?') >= 0 ? '&' : '?';
      return u + sep + '_ts=' + Date.now();
    }

    function attempt(n) {
      var finalUrl = withBuster(url);
      return fetch(finalUrl, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        signal: signal
      })
      .then(function (resp) {
        if (!resp.ok) throw new Error('HTTP ' + resp.status);
        return resp.text();
      })
      .catch(function (err) {
        // se abortou, propaga direto
        if (err.name === 'AbortError') throw err;
        if (n <= 1) throw err;
        var backoff = (attempts - n + 1) * 250; // 250ms, 500ms, 750ms...
        return new Promise(function (res) { setTimeout(res, backoff); })
          .then(function () { return attempt(n - 1); });
      });
    }

    return attempt(attempts);
  }

  function sanityCheckInjected(targetEl) {
    return !!(targetEl && targetEl.querySelector && targetEl.querySelector('#agp-app'));
  }

  // ---------- Core ----------
  function load(force) {
    if (state.loadedOnce && !force) return Promise.resolve('cached');
    if (state.inFlight)             return Promise.resolve('busy');

    var target = getTarget();
    var url    = CONFIG.routeGetter();

    if (!target) return Promise.reject(new Error('TARGET não encontrado: ' + CONFIG.targetSelector));
    if (!url)    return Promise.reject(new Error('Rota não definida em window.SC_ROUTES.agrupamentos.index'));

    CONFIG.renderLoading(target);
    state.inFlight = true;

    // cancela requisição anterior, se houver
    if (state.aborter) {
      try { state.aborter.abort(); } catch (_) {}
    }
    state.aborter = new AbortController();
    var localSeq = ++state.reqSeq;

    return fetchHtmlWithRetry(url, { force: !!force, attempts: 3, signal: state.aborter.signal })
      .then(function (html) {
        // se outra requisição começou depois desta, ignora resultado
        if (localSeq !== state.reqSeq) return 'stale';

        target.innerHTML = html;

        if (!sanityCheckInjected(target)) {
          throw new Error('HTML inesperado (container #agp-app não encontrado).');
        }

        state.loadedOnce = true;
        CONFIG.afterMount(target);

        try { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (_) {}

        return 'ok';
      })
      .catch(function (err) {
        if (err.name === 'AbortError') return 'aborted';
        CONFIG.renderError(target, (err && err.message) || 'Erro inesperado');
        throw err;
      })
      .finally(function () {
        // somente a última requisição limpa o estado
        if (localSeq === state.reqSeq) {
          state.inFlight = false;
          state.aborter = null;
        }
      });
  }

  function onTabShown(e) {
    if (e && e.target && e.target.id === CONFIG.tabLinkId) {
      load(false);
    }
  }

  function init() {
    document.removeEventListener('shown.bs.tab', onTabShown);
    document.addEventListener('shown.bs.tab', onTabShown);

    var pane = getPane();
    if (pane && pane.classList.contains('show') && pane.classList.contains('active')) {
      load(false);
    }
  }

  // ---------- API pública ----------
  var API = {
    init: init,
    loadOnce: function () { return load(false); },
    reload:   function () { return load(true);  },
    config: function (partial) {
      if (!partial || typeof partial !== 'object') return CONFIG;
      Object.keys(partial).forEach(function (k) { CONFIG[k] = partial[k]; });
      return CONFIG;
    },
    isLoaded: function () { return !!state.loadedOnce; }
  };

  global.AgrupamentoLoader = API;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

})(window);
