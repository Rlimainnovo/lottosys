/**
 * index_pjax_init.js
 * 
 * Inicializa o carregamento PJAX nas abas do menu horizontal
 * Exemplo implementado para "Bens Imobilizados"
 */

(function () {
  const container = document.querySelector('#retorno_cad_bens');
  if (!container) return;

  const tab = document.querySelector('#inbox-pill-tab'); // aba "Bens Imobilizados"

  /**
   * Função genérica para carregar uma rota dentro do container
   */
  function loadScreen(url, push = true) {
    if (!url) return;
    fetch(url, { headers: { 'X-PJAX': 'true' } })
      .then(r => r.text())
      .then(html => {
        container.innerHTML = html;
        if (push) history.pushState({ pjax: true, url }, '', url);
        // dispara evento para DataTables, máscaras etc. inicializarem
        document.dispatchEvent(new CustomEvent('sc:screen:ready'));
      })
      .catch(err => {
        container.innerHTML = `<div class="alert alert-danger">Erro ao carregar: ${err}</div>`;
      });
  }

  /**
   * Clique na aba "Bens Imobilizados"
   */
  if (tab) {
    tab.addEventListener('click', function (e) {
      e.preventDefault();
      loadScreen(window.SC_ROUTES.bensIndex);
    });
  }

  /**
   * Carregar automaticamente na primeira visita
   */
  window.addEventListener('DOMContentLoaded', function () {
    loadScreen(window.SC_ROUTES.bensIndex, false);
  });

  /**
   * Navegação com botão voltar/avançar do navegador
   */
  window.addEventListener('popstate', function (e) {
    if (e.state && e.state.pjax && e.state.url) {
      loadScreen(e.state.url, false);
    }
  });
})();
