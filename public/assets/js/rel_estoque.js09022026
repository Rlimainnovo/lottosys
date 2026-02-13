// public/assets/js/rel_estoque.js
/* global $, window, document */
;(function ($, window, document) {
    "use strict";

    const R = (window.SC_ROUTES && window.SC_ROUTES.relEstoque) || {};

    // =========================
    // NÃO usamos mais Select2 nos filtros
    // (mantive a função só para compatibilidade, mas ela não faz nada)
    // =========================
    function initPosicaoFilters(context) {
        // tudo padrão, sem Select2
        return;
    }

    // =========================
    // Busca de produto (autocomplete tipo transferência)
    // =========================
    function initProdutoAutocomplete(context) {
        const $ctx    = context ? $(context) : $(document);
        const $wrap   = $ctx.find('#campo-busca-produto-pos');
        const $input  = $wrap.find('#busca_produto_pos');
        const $hidden = $wrap.find('#produto_id_pos');

        if (!$wrap.length || !$input.length) return;

        let timer = null;

        // cria popup de sugestão
        const $popup = $('<div class="produto-popup d-none"></div>');
        $wrap.find('.produto-popup').remove();
        $wrap.append($popup);

        function hidePopup() {
            $popup.addClass('d-none').empty();
        }

        function selectItem(item) {
            const id   = item.id || '';
            const text = item.text || '';

            $hidden.val(id);
            $input.val(text);
            hidePopup();
        }

        function processResults(data) {
            // nosso endpoint retorna: { results: [{id, text}] }
            if (data && Array.isArray(data.results)) {
                return data.results;
            }

            // fallback se no futuro voltar um array simples
            if (Array.isArray(data)) {
                return data.map(function (p) {
                    return {
                        id: p.id,
                        text: p.text || p.nome_descricao || p.sku || (p.id + '')
                    };
                });
            }

            return [];
        }

        function fetchProdutos(query) {
            // usa a rota configurada no SC_ROUTES ou cai no /buscar-produtos
            const urlBase = (R && R.buscarProdutos) ? R.buscarProdutos : '/buscar-produtos';
            return $.get(urlBase, { q: query });
        }

        function renderPopup(items) {
            hidePopup();
            if (!items.length) return;

            items.forEach(function (item) {
                const $btn = $('<button type="button"></button>');
                $btn.text(item.text || '');
                $btn.on('click', function () {
                    selectItem(item);
                });
                $popup.append($btn);
            });

            $popup.removeClass('d-none');
        }

        $input.on('input.relEstoqueProduto', function () {
            clearTimeout(timer);
            const q = this.value.trim();

            // se o usuário alterou o texto manualmente, limpamos o ID
            $hidden.val('');

            if (!q || q.length < 2) {
                hidePopup();
                return;
            }

            timer = setTimeout(function () {
                fetchProdutos(q)
                    .done(function (data) {
                        const items = processResults(data);
                        if (!items.length) {
                            hidePopup();
                            return;
                        }
                        renderPopup(items);
                    })
                    .fail(function () {
                        hidePopup();
                    });
            }, 250);
        });

        // ENTER -> escolhe a primeira opção do popup, se existir
        $input.on('keydown.relEstoqueProduto', function (e) {
            if (e.key !== 'Enter') return;

            const $first = $popup.find('button').first();
            if ($first.length) {
                e.preventDefault();
                $first.trigger('click');
            }
        });

        // clique fora do campo esconde popup
        $(document).off('click.relEstoqueProduto').on('click.relEstoqueProduto', function (ev) {
            if (!$wrap[0].contains(ev.target)) {
                hidePopup();
            }
        });
    }

    // =========================
    // DATATABLE - Estoque por Posição
    // =========================
    function initTabelaPosicao(context) {
        if (!$.fn.DataTable) return;

        const $ctx   = context ? $(context) : $(document);
        const $table = $ctx.find('#tb-estoque-pos');

        if (!$table.length) return;

        if ($.fn.DataTable.isDataTable($table)) {
            $table.DataTable().destroy();
        }

        const dt = $table.DataTable({
            dom:
                "<'row mb-2'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

            buttons: [
                {
                    extend: 'excelHtml5',
                    title: 'Relatorio_Estoque_Por_Posicao',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-regular fa-file-excel"></i><span>Excel</span>',
                    className: 'btn btn-sm btn-outline-warning'
                },
                {
                    extend: 'csvHtml5',
                    title: 'Relatorio_Estoque_Por_Posicao',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-solid fa-file-csv"></i><span>CSV</span>',
                    className: 'btn btn-sm btn-outline-warning'
                }
            ],

            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[0, 'asc'], [4, 'asc']],

            // tudo alinhado à esquerda
            columnDefs: [],

            language: {
                decimal: ",",
                thousands: ".",
                lengthMenu: "Mostrar _MENU_ registros",
                zeroRecords: "Nenhum registro encontrado",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros no total)",
                search: "Buscar:",
                loadingRecords: "Carregando...",
                processing: "Processando...",
                paginate: {
                    first: "Primeiro",
                    last: "Último",
                    next: "Próximo",
                    previous: "Anterior"
                }
            }
        });

        const $toolbar = $('#tb-estoque-pos-toolbar');
        if ($toolbar.length) {
            dt.buttons().container().appendTo($toolbar);
        }
    }

    // =========================
    // DATATABLE - Estoque por Produto
    // =========================
    function initTabelaProduto(context) {
        if (!$.fn.DataTable) return;

        const $ctx   = context ? $(context) : $(document);
        const $table = $ctx.find('#tb-estoque-prod');

        if (!$table.length) return;

        if ($.fn.DataTable.isDataTable($table)) {
            $table.DataTable().destroy();
        }

        const dt = $table.DataTable({
            dom:
                "<'row mb-2'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

            buttons: [
                {
                    extend: 'excelHtml5',
                    title: 'Relatorio_Estoque_Por_Produto',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-regular fa-file-excel"></i><span>Excel</span>',
                    className: 'btn btn-sm btn-outline-warning'
                },
                {
                    extend: 'csvHtml5',
                    title: 'Relatorio_Estoque_Por_Produto',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-solid fa-file-csv"></i><span>CSV</span>',
                    className: 'btn btn-sm btn-outline-warning'
                }
            ],

            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[0, 'asc']],

            // tudo alinhado à esquerda
            columnDefs: [],

            language: {
                decimal: ",",
                thousands: ".",
                lengthMenu: "Mostrar _MENU_ registros",
                zeroRecords: "Nenhum registro encontrado",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros no total)",
                search: "Buscar:",
                loadingRecords: "Carregando...",
                processing: "Processando...",
                paginate: {
                    first: "Primeiro",
                    last: "Último",
                    next: "Próximo",
                    previous: "Anterior"
                }
            }
        });

        const $toolbar = $('#tb-estoque-prod-toolbar');
        if ($toolbar.length) {
            dt.buttons().container().appendTo($toolbar);
        }
    }

    // =========================
    // DATATABLE - Noteiros
    // =========================
    function initTabelaNoteiros(context) {
        if (!$.fn.DataTable) return;

        const $ctx   = context ? $(context) : $(document);
        const $table = $ctx.find('#tb-noteiros');

        if (!$table.length) return;

        if ($.fn.DataTable.isDataTable($table)) {
            $table.DataTable().destroy();
        }

        const dt = $table.DataTable({
            dom:
                "<'row mb-2'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row mt-2'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

            buttons: [
                {
                    extend: 'excelHtml5',
                    title: 'Relatorio_Noteiros',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-regular fa-file-excel"></i><span>Excel</span>',
                    className: 'btn btn-sm btn-outline-warning'
                },
                {
                    extend: 'csvHtml5',
                    title: 'Relatorio_Noteiros',
                    exportOptions: { columns: ':visible' },
                    text: '<i class="fa-solid fa-file-csv"></i><span>CSV</span>',
                    className: 'btn btn-sm btn-outline-warning'
                }
            ],

            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[0, 'asc'], [2, 'asc']],

            // já estava sem alinhamento especial: tudo à esquerda
            columnDefs: [],

            language: {
                decimal: ",",
                thousands: ".",
                lengthMenu: "Mostrar _MENU_ registros",
                zeroRecords: "Nenhum registro encontrado",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros no total)",
                search: "Buscar:",
                loadingRecords: "Carregando...",
                processing: "Processando...",
                paginate: {
                    first: "Primeiro",
                    last: "Último",
                    next: "Próximo",
                    previous: "Anterior"
                }
            }
        });

        const $toolbar = $('#tb-noteiros-toolbar');
        if ($toolbar.length) {
            dt.buttons().container().appendTo($toolbar);
        }
    }

    // =========================
    // Helper loadOnce (tabs)
    // =========================
    function loadOnce($target, url) {
        if (!url) return;
        if (!$target.length) return;
        if ($target.data('loaded')) return;

        $target.html('<div class="text-center p-3">Carregando relatório...</div>');

        $.get(url)
            .done(function (html) {
                $target.html(html);
                $target.data('loaded', true);

                // filtros + autocomplete dentro do conteúdo carregado via AJAX
                initPosicaoFilters($target);
                initProdutoAutocomplete($target);

                if ($target.find('#tb-estoque-pos').length) {
                    initTabelaPosicao($target);
                }
                if ($target.find('#tb-estoque-prod').length) {
                    initTabelaProduto($target);
                }
                if ($target.find('#tb-noteiros').length) {
                    initTabelaNoteiros($target);
                }
            })
            .fail(function () {
                $target.html(
                    '<div class="alert alert-danger m-3">Erro ao carregar o relatório.</div>'
                );
            });
    }

    // =========================
    // Filtro Estoque por Posição (AJAX)
    // =========================
    function filtrarEstoquePosicao() {
        const $form   = $('#form-filtro-posicao');
        const $target = $('#resultado_posicao');

        if (!$form.length || !$target.length) return;
        if (!R.estoquePos) {
            console.warn('[rel_estoque] R.estoquePos não definido em SC_ROUTES.relEstoque');
            return;
        }

        const data = $form.serialize() + '&partial=1';

        $target.html('<div class="p-3 text-center">Carregando...</div>');

        $.ajax({
            url: R.estoquePos,
            method: 'GET',
            data: data,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function (html) {
                $target.html(html);
                initTabelaPosicao($target);
                initProdutoAutocomplete($target);
            },
            error: function () {
                $target.html(
                    '<div class="alert alert-danger m-3">Erro ao carregar o relatório.</div>'
                );
            }
        });
    }

    // =========================
    // Filtro Noteiros (AJAX)
    // =========================
    function filtrarNoteiros() {
        const $form   = $('#form-filtro-noteiros');
        const $target = $('#resultado_noteiros');

        if (!$form.length || !$target.length) return;
        if (!R.noteiros) {
            console.warn('[rel_estoque] R.noteiros não definido em SC_ROUTES.relEstoque');
            return;
        }

        const data = $form.serialize() + '&partial=1';

        $target.html('<div class="p-3 text-center">Carregando...</div>');

        $.ajax({
            url: R.noteiros,
            method: 'GET',
            data: data,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function (html) {
                $target.html(html);
                initTabelaNoteiros($target);
                initProdutoAutocomplete($target); // autocomplete também no relatório de noteiros
            },
            error: function () {
                $target.html(
                    '<div class="alert alert-danger m-3">Erro ao carregar o relatório de noteiros.</div>'
                );
            }
        });
    }

    // =========================
    // Boot geral dos relatórios
    // =========================
    function bootRelatoriosEstoque() {
        // Tabs
        $(document).on('shown.bs.tab', '#rel-estoque-prod-tab', function () {
            loadOnce($('#retorno_rel_estoque_prod'), R.estoqueProd);
        });

        $(document).on('shown.bs.tab', '#rel-estoque-pos-tab', function () {
            loadOnce($('#retorno_rel_estoque_pos'), R.estoquePos);
        });

        $(document).on('shown.bs.tab', '#rel-movprod-tab', function () {
            loadOnce($('#retorno_rel_mov_prod'), R.movProd);
        });

        $(document).on('shown.bs.tab', '#rel-noteiros-tab', function () {
            loadOnce($('#retorno_rel_noteiros'), R.noteiros);
        });
        $(document).on('shown.bs.tab', 'a[href="#rel_noteiros"]', function () {
            loadOnce($('#retorno_rel_noteiros'), R.noteiros);
        });

        // Filtro Estoque por Posição
        $(document).on('click', '#btn-filtrar-posicao', function (e) {
            e.preventDefault();
            filtrarEstoquePosicao();
        });

        $(document).on('submit', '#form-filtro-posicao', function (e) {
            e.preventDefault();
            filtrarEstoquePosicao();
        });

        // Filtro Noteiros
        $(document).on('click', '#btn-filtrar-noteiros', function (e) {
            e.preventDefault();
            filtrarNoteiros();
        });

        $(document).on('submit', '#form-filtro-noteiros', function (e) {
            e.preventDefault();
            filtrarNoteiros();
        });

        // Páginas carregadas diretamente (sem tabs/AJAX)
        if ($('#tb-estoque-pos').length) {
            initTabelaPosicao();
        }
        if ($('#tb-estoque-prod').length) {
            initTabelaProduto();
        }
        if ($('#tb-noteiros').length) {
            initTabelaNoteiros();
        }

        // Autocomplete de produto nas páginas carregadas direto
        if ($('#form-filtro-posicao').length || $('#form-filtro-noteiros').length) {
            initPosicaoFilters();
            initProdutoAutocomplete(); // busca de produto estilo transferência
        }
    }

    $(bootRelatoriosEstoque);

})(jQuery, window, document);
