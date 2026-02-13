/* global $, window, document, history, location, bootstrap */
; (function () {
    "use strict";

    // --- MAPA: linkId -> container selector -----------------------------------
    const TAB_MAP = {
        // Cadastro
        '#inbox-pill-tab': '#retorno_cad_bens',        // Bens Imobilizados
        '#sent-pill-tab': '#retorno_grupo_bens',
        '#starred-pill-tab': '#retorno_centro_custo',
        '#ponto-pill-tab': '#retorno_ponto_venda',
        '#fornecedores-pill-tab': '#retorno_fornecedores',
        '#transp-pill-tab': '#retorno_transp',
        '#produtos-pill-tab': '#retorno_prods',           // Materiais e Produtos
        '#deposito-pill-tab': '#retorno_deposito',

        // Movimentação
        '#pedidos-compras-tab': '#retorno_pedidos_compras',
        '#entradas-merc-tab': '#retorno_entrada_mercadorias',
        '#pedidos-saida-tab': '#retorno_pedidos_saida',

        // Dashboard
        '#painel-producao-tab': '#retorno_painel_producao',
    };

    // Rotas vindas do Blade (fallback)
    const R = window.SC_ROUTES || {};
    const ROUTE_FALLBACK = {
        '#inbox-pill-tab': R.bensIndex || R.bensBase || '/supplychain/bens-imobilizados',
        '#produtos-pill-tab': R.produtosIndex || '/supplychain/produtos/index',
    };

    const loadedTabs = new Set();

    // --- HELPERS --------------------------------------------------------------
    function getTargetPaneId($link) {
        return $link.attr('data-bs-target') || $link.attr('href'); // '#pane'
    }

    function getUrlForTab(tabId, $link) {
        const href = ($link.attr('href') || '').trim();
        if (href && !href.startsWith('#')) return href;

        const dataUrl = ($link.attr('data-url') || '').trim();
        if (dataUrl) return dataUrl;

        return ROUTE_FALLBACK[tabId] || null;
    }

    // **SEGURANÇA**: injeta HTML sem executar <script>
    function injectHtmlNoScripts(container, html) {
        const $wrap = $('<div>').html(html);
        $wrap.find('script').remove(); // mata scripts embutidos
        $(container).html($wrap.html());
    }

    function pjaxLoad(url, container) {
        // Tenta PJAX com fragment (injeta só o container)
        if ($.pjax) {
            $.pjax({
                url,
                container,
                fragment: container,   // só pega o pedaço
                timeout: 8000,
                scrollTo: false
            }).done(function (_data, _status, xhr) {
                // Alguns backends não respeitam fragment — garante sanear:
                const html = $(container).html();
                injectHtmlNoScripts(container, html);
                document.dispatchEvent(new CustomEvent('sc:screen:ready'));
            }).fail(function () {
                // fallback se pjax falhar
                $.ajax({ url, dataType: 'html' }).done(function (res) {
                    injectHtmlNoScripts(container, res);
                    document.dispatchEvent(new CustomEvent('sc:screen:ready'));
                });
            });
            return;
        }

        // Sem PJAX: usa AJAX e injeta sem scripts
        $.ajax({ url, dataType: 'html' }).done(function (res) {
            injectHtmlNoScripts(container, res);
            document.dispatchEvent(new CustomEvent('sc:screen:ready'));
        });
    }

    function safePushUrl(url) {
        try {
            const u = new URL(url, location.origin);
            const next = u.pathname + u.search;
            const cur = location.pathname + location.search;
            if (cur !== next) history.pushState({ url: next }, '', next);
        } catch (_) { }
    }

    function bindPjaxHistory() {
        if (!$.pjax) return;
        $(document).on('pjax:success', function (_e, _data, _status, _xhr, options) {
            try {
                const u = options && options.url ? new URL(options.url, location.origin) : null;
                if (!u) return;
                const next = u.pathname + u.search;
                const cur = location.pathname + location.search;
                if (cur !== next) history.replaceState(history.state, '', next);
            } catch (_) { }
        });
    }

    function pathStartsWith(url) {
        try {
            const u = new URL(url, location.origin);
            return location.pathname.startsWith(u.pathname);
        } catch { return false; }
    }

    function resolveInitialTab() {
        if (ROUTE_FALLBACK['#produtos-pill-tab'] && pathStartsWith(ROUTE_FALLBACK['#produtos-pill-tab'])) {
            return '#produtos-pill-tab';
        }
        if (ROUTE_FALLBACK['#inbox-pill-tab'] && pathStartsWith(ROUTE_FALLBACK['#inbox-pill-tab'])) {
            return '#inbox-pill-tab';
        }
        const active = Object.keys(TAB_MAP).find((tabId) => {
            const $link = $(tabId);
            const pane = $link.length ? getTargetPaneId($link) : null;
            return pane && $(pane).hasClass('show active');
        });
        return active || '#inbox-pill-tab';
    }

    function showTab(tabId) {
        const el = document.querySelector(tabId);
        if (!el) return;
        const tab = new bootstrap.Tab(el);
        tab.show();
    }

    function loadTab(tabId, push = true) {
        const containerSel = TAB_MAP[tabId];
        if (!containerSel) return;

        const $link = $(tabId);
        if (!$link.length) return;

        // URL alvo desta aba (do href/data-url ou fallback)
        const url = getUrlForTab(tabId, $link);

        // Já tem conteúdo (ex.: injetado no Blade)?
        const hasContent =
            $(containerSel).children().length > 0 ||
            ($(containerSel).text() || '').trim().length > 0;

        // Se JÁ estiver carregada (ou tem HTML inicial), apenas atualiza a URL
        if (hasContent || loadedTabs.has(tabId)) {
            if (push && url) safePushUrl(url);
            // nada de rede; o HTML já está lá
            return;
        }

        // Primeira carga da aba: busca via PJAX/AJAX e atualiza a URL
        loadedTabs.add(tabId);
        pjaxLoad(url, containerSel);
        if (push && url) safePushUrl(url);
    }

    // --- EVENTOS --------------------------------------------------------------
    $(document).on('shown.bs.tab', function (e) {
        const tabId = '#' + e.target.id;
        loadTab(tabId, true);
    });

    document.addEventListener('DOMContentLoaded', function () {
        bindPjaxHistory();

        // Pré-marca como carregadas as abas que já vierem com HTML (evita duplicar)
        Object.entries(TAB_MAP).forEach(([tabId, sel]) => {
            const has = $(sel).children().length > 0 || ($(sel).text() || '').trim().length > 0;
            if (has) loadedTabs.add(tabId);
        });

        const initialTab = resolveInitialTab();
        showTab(initialTab);
        loadTab(initialTab, false);
    });

    window.addEventListener('popstate', function () {
        const tabId = resolveInitialTab();
        showTab(tabId);
        // não força reload; conteúdo já carregado fica
    });
})();
