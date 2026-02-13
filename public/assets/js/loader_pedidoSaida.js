// assets/js/loader_pedidoSaida.js
(function () {
  'use strict';

  // IDs/seletores da pill/aba e do container onde o conteúdo será injetado
  const TAB_SEL    = '#pedidos-saida-tab';      // <a id="pedidos-saida-tab" data-bs-toggle="pill" href="#pedidos_saida">
  const TARGET_SEL = '#retorno_pedidos_saida';  // <div id="retorno_pedidos_saida"></div>

  // Sempre lê as rotas no momento do uso (evita problemas de ordem de scripts)
  const routes = () => (window.SC_ROUTES && window.SC_ROUTES.pedidosSaida) || {};

  // Spinner reutilizável
  const spinnerHtml = (txt = 'Carregando...') =>
    '<div class="p-3 text-center">' +
      '<div class="spinner-border" role="status"></div>' +
      `<div class="mt-2">${txt}</div>` +
    '</div>';

  // Utilitário genérico para carregar uma URL no TARGET
  function loadIntoTarget(url, label, onDone) {
    const $t = $(TARGET_SEL);
    if (!$t.length) {
      console.warn('[loader_pedidoSaida] alvo não encontrado:', TARGET_SEL);
      return;
    }
    if (!url) {
      const msg = 'URL não configurada.';
      (window.Swal ? Swal.fire('Ops', msg, 'info') : alert(msg));
      return;
    }

    $t.html(spinnerHtml(label));
    $t.load(url, function (_resp, status, xhr) {
      if (status !== 'success') {
        console.error('[loader_pedidoSaida] load falhou:', xhr?.status, xhr?.responseText);
        $t.html('<div class="alert alert-danger m-0">Falha ao carregar o conteúdo.</div>');
        return;
      }
      if (typeof onDone === 'function') onDone();
    });
  }

  // Carrega o Index (lista). Usa data-loaded para não recarregar desnecessariamente.
  function loadIndexOnce() {
    const r = routes();
    const $t = $(TARGET_SEL);
    if (!$t.length) return;
    if ($t.data('loaded')) return;
    if (!r.index) {
      console.warn('[loader_pedidoSaida] rota index não configurada.');
      return;
    }

    loadIntoTarget(r.index, 'Carregando…', function () {
      $t.data('loaded', 1);
      // Dispara o primeiro filtro ("Todos") do index carregado — pedidoSaida.js escuta esse click
      const $first = $('#top-tab a.nav-link[data-id="0"]');
      if ($first.length) $first.trigger('click');
    });
  }

  // Força recarregar o Index (apaga o flag e carrega novamente)
  function reloadIndex() {
    const $t = $(TARGET_SEL);
    $t.removeData('loaded');
    loadIndexOnce();
  }

  // Carrega o Create no TARGET
  function loadCreate() {
    const r = routes();
    if (!r.create) {
      const msg = 'Rota de criação não configurada.';
      return (window.Swal ? Swal.fire('Ops', msg, 'info') : alert(msg));
    }
    loadIntoTarget(r.create, 'Abrindo formulário…');
  }

  // ==================== Expostos em window (botões e navegação) ====================

  // Botão "Incluir Pedido Saída" — por padrão abre dentro do TARGET.
  // Passe true para abrir em nova aba: CadPedidosSaida(true)
  window.CadPedidosSaida = function (openInNewTab = false) {
    const r = routes();
    if (openInNewTab) {
      if (r.create) { window.open(r.create, '_blank'); return; }
      const msg = 'Rota de criação não configurada.';
      return (window.Swal ? Swal.fire('Ops', msg, 'info') : alert(msg));
    }
    loadCreate();
  };

  // Botão "Voltar" do formulário de create/edição — volta para a lista
  window.VoltarPedidoSaida = function () {
    reloadIndex();
  };

  // Recarregar a lista externamente, se precisar
  window.recarregarPedidosSaida = function (force = false) {
    if (force) return reloadIndex();
    loadIndexOnce();
  };

  // =================================================================================

  // Quando a aba/pill for mostrada, carrega o index (uma única vez)
  $(document).on('shown.bs.tab', TAB_SEL, loadIndexOnce);

  // Se a página já vier com hash #pedidos_saida, abre a aba e carrega
  if (location.hash === '#pedidos_saida') {
    const el = document.querySelector(TAB_SEL);
    if (el && window.bootstrap && bootstrap.Tab) {
      bootstrap.Tab.getOrCreateInstance(el).show(); // BS5 sem jQuery plugin
    } else if (window.jQuery && $(TAB_SEL).tab) {
      $(TAB_SEL).tab('show'); // fallback com plugin jQuery
    } else {
      // Último recurso: tenta carregar sem ativar visualmente a aba
      loadIndexOnce();
    }
  }

  // (Opcional) Se você não quiser usar onclick inline no Blade, pode delegar:
  // $(document).on('click', '[data-action="pedidos-saida-create"]', function (e) {
  //   e.preventDefault();
  //   CadPedidosSaida(false);
  // });

})();
