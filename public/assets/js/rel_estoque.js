// public/assets/js/rel_estoque.js
/* global $, window, document */
;(function ($, window, document) {
  'use strict'

  const NS = '[rel_estoque]'
  const R = (window.SC_ROUTES && window.SC_ROUTES.relEstoque) || {}

  // =========================
  // Filtros (sem Select2)
  // =========================
  function initPosicaoFilters() {
    // tudo padrão, sem Select2
  }

  // =========================
  // Autocomplete Produto (popup)
  // =========================
  function initProdutoAutocomplete(context) {
    const $ctx = context ? $(context) : $(document)
    const $wrap = $ctx.find('#campo-busca-produto-pos')
    const $input = $wrap.find('#busca_produto_pos')
    const $hidden = $wrap.find('#produto_id_pos')

    if (!$wrap.length || !$input.length || !$hidden.length) return

    let timer = null

    $input.off('.relEstoqueProduto')
    $(document).off('click.relEstoqueProduto')

    const $popup = $('<div class="produto-popup d-none"></div>')
    $wrap.find('.produto-popup').remove()
    $wrap.append($popup)

    function hidePopup() {
      $popup.addClass('d-none').empty()
    }

    function selectItem(item) {
      const id = item && item.id ? item.id : ''
      const text = item && item.text ? item.text : ''
      $hidden.val(id)
      $input.val(text)
      hidePopup()
    }

    function processResults(data) {
      if (data && Array.isArray(data.results)) return data.results
      if (Array.isArray(data)) {
        return data.map(function (p) {
          return {
            id: p.id,
            text: p.text || p.nome_descricao || p.sku || String(p.id || ''),
          }
        })
      }
      return []
    }

    function fetchProdutos(query) {
      const urlBase = R && R.buscarProdutos ? R.buscarProdutos : '/estoque/relatorios/buscar-produtos'
      return $.get(urlBase, { q: query })
    }

    function renderPopup(items) {
      hidePopup()
      if (!items || !items.length) return

      items.forEach(function (item) {
        const $btn = $('<button type="button"></button>')
        $btn.text(item.text || '')
        $btn.on('click', function () {
          selectItem(item)
        })
        $popup.append($btn)
      })

      $popup.removeClass('d-none')
    }

    $input.on('input.relEstoqueProduto', function () {
      clearTimeout(timer)
      const q = String(this.value || '').trim()
      $hidden.val('')
      if (!q || q.length < 2) { hidePopup(); return }

      timer = setTimeout(function () {
        fetchProdutos(q)
          .done(function (data) { renderPopup(processResults(data)) })
          .fail(function () { hidePopup() })
      }, 250)
    })

    $input.on('keydown.relEstoqueProduto', function (e) {
      if (e.key !== 'Enter') return
      const $first = $popup.find('button').first()
      if ($first.length) { e.preventDefault(); $first.trigger('click') }
    })

    $(document).on('click.relEstoqueProduto', function (ev) {
      if (!$wrap[0].contains(ev.target)) hidePopup()
    })
  }

  // =========================
  // DATATABLE — Estoque por PRODUTO
  // (espelho exato do de Posição)
  // =========================
  function initTabelaProduto(context) {
    if (!$.fn.DataTable) return

    const $ctx = context ? $(context) : $(document)
    const $table = $ctx.find('#tb-estoque-prod')
    if (!$table.length) return

    if ($.fn.DataTable.isDataTable($table)) {
      $table.DataTable().clear().destroy()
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
          text: '<i class="fa-regular fa-file-excel"></i><span> Excel</span>',
          className: 'btn btn-sm btn-outline-warning',
        },
        {
          extend: 'csvHtml5',
          title: 'Relatorio_Estoque_Por_Produto',
          exportOptions: { columns: ':visible' },
          text: '<i class="fa-solid fa-file-csv"></i><span> CSV</span>',
          className: 'btn btn-sm btn-outline-warning',
        },
      ],
      pageLength: 25,
      lengthMenu: [
        [10, 25, 50, 100, -1],
        [10, 25, 50, 100, 'Todos'],
      ],
      // ordenação padrão: SKU asc
      order: [[0, 'asc']],
      // colunas numéricas (Entradas / Saídas / Disponível) — ordena pelo valor real
      columnDefs: [
        {
          targets: [2, 3, 4],
          type: 'num-fmt',   // interpreta número formatado com ponto/vírgula
          className: 'text-end',
        },
      ],
      language: {
        decimal: ',',
        thousands: '.',
        lengthMenu: 'Mostrar _MENU_ registros',
        emptyTable: 'Nenhum registro encontrado',
        zeroRecords: 'Nenhum registro encontrado',
        info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty: 'Mostrando 0 a 0 de 0 registros',
        infoFiltered: '(filtrado de _MAX_ registros no total)',
        search: 'Buscar:',
        loadingRecords: 'Carregando...',
        processing: 'Processando...',
        paginate: { first: 'Primeiro', last: 'Último', next: 'Próximo', previous: 'Anterior' },
      },
    })

    // injeta botões na toolbar (igual ao de posição)
    const $toolbar = $('#tb-estoque-prod-toolbar')
    if ($toolbar.length) {
      $toolbar.empty()
      dt.buttons().container().appendTo($toolbar)
    }
  }

  // =========================
  // DATATABLE — Estoque por POSIÇÃO
  // =========================
  function initTabelaPosicao(context) {
    if (!$.fn.DataTable) return

    const $ctx = context ? $(context) : $(document)
    const $table = $ctx.find('#tb-estoque-pos')
    if (!$table.length) return

    if ($.fn.DataTable.isDataTable($table)) {
      $table.DataTable().clear().destroy()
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
          className: 'btn btn-sm btn-outline-warning',
        },
        {
          extend: 'csvHtml5',
          title: 'Relatorio_Estoque_Por_Posicao',
          exportOptions: { columns: ':visible' },
          text: '<i class="fa-solid fa-file-csv"></i><span>CSV</span>',
          className: 'btn btn-sm btn-outline-warning',
        },
      ],
      pageLength: 25,
      lengthMenu: [
        [10, 25, 50, 100, -1],
        [10, 25, 50, 100, 'Todos'],
      ],
      order: [
        [0, 'asc'],
        [2, 'asc'],
      ],
      language: {
        decimal: ',',
        thousands: '.',
        lengthMenu: 'Mostrar _MENU_ registros',
        emptyTable: 'Nenhum registro encontrado',
        zeroRecords: 'Nenhum registro encontrado',
        info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
        infoEmpty: 'Mostrando 0 a 0 de 0 registros',
        infoFiltered: '(filtrado de _MAX_ registros no total)',
        search: 'Buscar:',
        loadingRecords: 'Carregando...',
        processing: 'Processando...',
        paginate: { first: 'Primeiro', last: 'Último', next: 'Próximo', previous: 'Anterior' },
      },
    })

    const $toolbar = $('#tb-estoque-pos-toolbar')
    if ($toolbar.length) {
      $toolbar.empty()
      dt.buttons().container().appendTo($toolbar)
    }
  }

// =========================
    // DATATABLE - Estoque por Produto
    // =========================
    function initTabelaProduto(context) {
        // Relatório "Estoque por Produto" usa paginação e exportação no servidor.
        // Mantemos a tabela estática para não conflitar com links de paginação do Laravel.
        return;
    }

  // =========================
  // AJAX filtro Estoque por Posição
  // =========================
  function filtrarEstoquePosicao() {
    const $form = $('#form-filtro-posicao')
    const $target = $('#relatorio-container')

    if (!$form.length || !$target.length) return

    if (!R.estoquePos) {
      console.warn(NS, 'R.estoquePos não definido em SC_ROUTES.relEstoque')
      return
    }

    const data = $form.serialize() + '&partial=1'
    $target.html('<div class="p-3 text-center">Carregando...</div>')

    $.ajax({
      url: R.estoquePos,
      method: 'GET',
      data: data,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      success: function (html) {
        $target.html(html)
        initTabelaPosicao($target)
      },
      error: function () {
        $target.html('<div class="alert alert-danger m-3">Erro ao carregar o relatório.</div>')
      },
    })
  }

  // =========================
  // Limpar filtros — Posição
  // =========================
  function limparEstoquePosicao() {
    const $form = $('#form-filtro-posicao')
    if (!$form.length) return

    $form.find('#busca_produto_pos').val('')
    $form.find('#produto_id_pos').val('')
    $form.find('#filtro-deposito').val('')
    $form.find('#filtro-galpoes option').prop('selected', false)
    $form.find('#filtro-locais option').prop('selected', false)
    $form.find('input[name="inicio"]').val('')
    $form.find('input[name="fim"]').val('')
    $form.find('.produto-popup').addClass('d-none').empty()

    filtrarEstoquePosicao()

    const $table = $('#tb-estoque-pos')
    if ($table.length && $.fn.DataTable && $.fn.DataTable.isDataTable($table)) {
      $table.DataTable().search('').draw()
    }
  }

  // =========================
  // Boot
  // =========================
  function bootRelatoriosEstoque() {
    // submit do filtro — POSIÇÃO (AJAX)
    $(document).off('submit.relEstoquePos', '#form-filtro-posicao')
    $(document).on('submit.relEstoquePos', '#form-filtro-posicao', function (e) {
      e.preventDefault()
      filtrarEstoquePosicao()
    })

    // botão Limpar — POSIÇÃO
    $(document).off('click.relEstoqueClear', '#btn-limpar-posicao')
    $(document).on('click.relEstoqueClear', '#btn-limpar-posicao', function (e) {
      e.preventDefault()
      limparEstoquePosicao()
    })

    if (R.estoquePos) {
      $(document).off('click.relEstoqueClearHref', 'a[href="' + R.estoquePos + '"]')
      $(document).on('click.relEstoqueClearHref', 'a[href="' + R.estoquePos + '"]', function (e) {
        const isInsideForm = $(this).closest('#form-filtro-posicao').length > 0
        const hasXIcon = $(this).find('.bi-x-circle').length > 0
        if (isInsideForm || hasXIcon) {
          e.preventDefault()
          limparEstoquePosicao()
        }
      })
    }

    // init tabela POSIÇÃO se já estiver na página
    if ($('#tb-estoque-pos').length) initTabelaPosicao($(document))

    // ✅ init tabela PRODUTO se já estiver na página
    if ($('#tb-estoque-prod').length) initTabelaProduto($(document))

    // autocomplete
    if ($('#campo-busca-produto-pos').length) {
      initPosicaoFilters()
      initProdutoAutocomplete($(document))
    }
  }

  $(bootRelatoriosEstoque)
})(jQuery, window, document)