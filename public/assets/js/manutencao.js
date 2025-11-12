/*!
 * Manutenção – loader de Chamados e OS + ações
 * Requer: jQuery, SweetAlert2, DataTables, Select2, Bootstrap, window.SC_ROUTES.manut
 */
(function (global, $) {
  "use strict";

  // ========== Estilo rápido ==========
  document.addEventListener('DOMContentLoaded', () => {
    const style = document.createElement('style');
    style.innerHTML = `.link-primary:hover{color:#0a58ca!important}
.badge-ctx{font-size:.72rem;vertical-align:middle}
.select2-container--bootstrap-5 .select2-selection{transition: box-shadow .15s ease, border-color .15s ease;}
.select2-container--bootstrap-5.select2-container--focus .select2-selection{
  border-color: var(--bs-primary,#0d6efd);
  box-shadow: 0 0 0 .25rem rgba(13,110,253,.25);
}
.select2-container--bootstrap-5 .select2-selection.is-invalid{
  border-color:#dc3545; box-shadow:0 0 0 .25rem rgba(220,53,69,.25);
}
.select2-results__option .d-flex input[type="checkbox"]{pointer-events:none;margin:0;}
.mat-prod-wrap{display:grid;gap:.35rem;}
.wrap-col{white-space:normal; word-break:break-word;}`;
    document.head.appendChild(style);
  });

  // ========== Helpers ==========
  const R = (global.SC_ROUTES && global.SC_ROUTES.manut) || {};
  const CSRF = () => $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();

  const el = {
    chamContainer: () => document.getElementById('retorno_chamados'),
    osContainer: () => document.getElementById('retorno_os'),
  };

  const notify = (title, text, icon = 'success') =>
    Swal.fire({ title, text, icon, confirmButtonText: 'OK' });

  const swalConfirm = async (title, text, confirmText = 'Confirmar') => {
    const res = await Swal.fire({
      title, text, icon: 'question', showCancelButton: true,
      confirmButtonText: confirmText, cancelButtonText: 'Cancelar'
    });
    return res.isConfirmed;
  };

  const spin = (node, on = true) => {
    if (!node) return;
    node.classList.toggle('position-relative', on);
    node.style.minHeight = on ? '160px' : '';
    if (on) {
      node.insertAdjacentHTML('beforeend',
        '<div class="position-absolute top-50 start-50 translate-middle text-muted" data-js="spinner">' +
        '<div class="spinner-border" role="status" aria-hidden="true"></div>' +
        '</div>');
    } else {
      const s = node.querySelector('[data-js="spinner"]'); s && s.remove();
    }
  };

  const cleanupBackdrops = () => {
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
    document.body.style.removeProperty('overflow');
  };

  const forceCloseModal = ($modal) => {
    try {
      const inst = bootstrap.Modal.getInstance($modal[0]) || new bootstrap.Modal($modal[0]);
      inst.hide();
    } catch (_) { }
    setTimeout(cleanupBackdrops, 0);
  };

  // ==== Helper de exibição correto (flex/block) ====
  function toggleDisplay(el, on, showAs = 'block') {
    if (!el) return;
    el.classList.remove('d-none');   // previne conflito com util d-none
    el.style.display = on ? showAs : 'none'; // inline vence CSS
  }

  // ====== Funções que o Create usa (ANTES dos loaders) ======

  // grid: skeleton + “vazio”
  function ensureMateriaisTableSkeleton(scope) {
    const $tbl = $(scope).find('.js-grid-materiais');
    if (!$tbl.length) return;
    if (!$tbl.find('tbody').length) $tbl.append('<tbody></tbody>');
    toggleMateriaisEmpty(scope);
  }
  function toggleMateriaisEmpty(scope) {
    const $tb = $(scope).find('.js-grid-materiais tbody');
    if (!$tb.length) return;
    const has = $tb.children('tr').not('.js-empty-row').length > 0;
    if (!has) {
      if (!$tb.find('.js-empty-row').length) {
        $tb.append('<tr class="js-empty-row"><td colspan="4" class="text-center text-muted py-3">Nenhum material adicionado.</td></tr>');
      }
    } else $tb.find('.js-empty-row').remove();
  }

  // normalizar QTD inteira
  function bindQtdInteger(scope) {
    $(scope).off('input.qtd', '.js-qtd-int').on('input.qtd', '.js-qtd-int', function () {
      this.value = this.value.replace(/\D+/g, '');
    });
    $(scope).off('blur.qtd', '.js-qtd-int').on('blur.qtd', '.js-qtd-int', function () {
      const n = parseInt(this.value || '1', 10);
      this.value = Number.isFinite(n) && n > 0 ? String(n) : '1';
    });
  }

  // endereçamento interno
  const UIEnd = {
    dep: s => $(s).find('#deposito_id'),
    gal: s => $(s).find('#galpao_id'),
    loc: s => $(s).find('#local_id'),
  };
  function bindEnderecoInterno(scope) {
    const $dep = UIEnd.dep(scope), $gal = UIEnd.gal(scope), $loc = UIEnd.loc(scope);
    const resetGal = () => { $gal.html('<option value="">Selecione o galpão...</option>').prop('disabled', true); resetLoc(); };
    const resetLoc = () => { $loc.html('<option value="">Selecione o local...</option>').prop('disabled', true); };

    $(scope).off('change.dep', '#deposito_id').on('change.dep', '#deposito_id', async function () {
      const id = $(this).val(); resetGal();
      if (!id || !R.galpoesByDeposito) return;
      try {
        const list = await $.get(R.galpoesByDeposito, { deposito_id: id });
        (list || []).forEach(g => $gal.append(new Option(g.text, g.id)));
        $gal.prop('disabled', false);
      } catch (e) { console.error('[dep->gal] erro', e); }
    });

    $(scope).off('change.gal', '#galpao_id').on('change.gal', '#galpao_id', async function () {
      const id = $(this).val(); resetLoc();
      if (!id || !R.locaisByGalpao) return;
      try {
        const list = await $.get(R.locaisByGalpao, { galpao_id: id });
        (list || []).forEach(l => $loc.append(new Option(l.text, l.id)));
        $loc.prop('disabled', false);
      } catch (e) { console.error('[gal->loc] erro', e); }
    });
  }

  // Select2 Produtos
  const productAjaxFromElem = ($select) => ({
    url: R.sel2Prod,
    dataType: 'json',
    delay: 250,
    data: (p) => ({
      q: p.term || '',
      deposito_id: $select.data('depositoId') || UIEnd.dep($select.closest('form')).val() || null,
      galpao_id: $select.data('galpaoId') || UIEnd.gal($select.closest('form')).val() || null,
      local_id: $select.data('localId') || UIEnd.loc($select.closest('form')).val() || null,
    }),
    processResults: (d) => ({ results: d?.results || d?.items || [] })
  });
  function initProductSelect($select) {
    if (!(window.jQuery?.fn?.select2) || !R.sel2Prod) return;
    const $parentModal = $select.closest('.modal');
    const opts = {
      ajax: productAjaxFromElem($select),
      placeholder: 'Buscar produto...',
      width: '100%',
      allowClear: true,
      minimumInputLength: 0,
      theme: 'bootstrap-5'
    };
    if ($parentModal.length) opts.dropdownParent = $parentModal;
    $select.select2(opts).on('select2:select', function (e) {
      const un = e.params?.data?.unidade || 'UN';
      $(this).closest('tr').find('input[name*="[unidade]"]').val(un);
    });
  }

  // Operador → Locais → Equip
  async function preencherLocaisDoOperador(scope, operId) {
    const $loc = $(scope).find('.js-sel2-local-oper');
    $loc.html('<option value="">Selecione o local...</option>').prop('disabled', true);
    if (!operId || !R.sel2LocaisOper) return;
    try {
      const data = await $.get(R.sel2LocaisOper, { operador_id: operId });
      (data?.results || []).forEach(r => $loc.append(new Option(r.text, r.id)));
      $loc.prop('disabled', false);
    } catch (e) { console.error('[oper->locais] erro', e); }
  }
  function initEquipSelect2($el) {
    if (!window.jQuery?.fn?.select2) return;
    const $parentModal = $el.closest('.modal');
    const opts = {
      multiple: true, closeOnSelect: false, dropdownAutoWidth: true,
      width: '100%', placeholder: 'Selecione equipamentos...', theme: 'bootstrap-5',
      templateResult: (opt) => opt.id ? `<div class="d-flex align-items-center gap-2"><input type="checkbox" ${opt.selected ? 'checked' : ''} tabindex="-1"/><span>${opt.text}</span></div>` : opt.text,
      escapeMarkup: m => m
    };
    if ($parentModal.length) opts.dropdownParent = $parentModal;
    $el.select2(opts)
      .on('change', function () {
        const data = $el.select2('data') || [];
        const $r = $el.siblings('.select2').find('.select2-selection__rendered');
        if (data.length > 2) $r.text(`${data.length} selecionados`);
        else $r.text(data.map(d => d.text).join(', '));
      })
      .trigger('change');
  }
  async function preencherEquipDoLocal(scope, localId) {
    const $eq = $(scope).find('.js-sel2-equip');
    $eq.empty().prop('disabled', true);
    if (!localId || !R.sel2MaqLocal) return;
    try {
      const data = await $.get(R.sel2MaqLocal, { id_local: localId });
      (data?.results || []).forEach(r => $eq.append(new Option(r.text, r.id)));
      $eq.prop('disabled', false);
      initEquipSelect2($eq);
    } catch (e) { console.error('[local->equip] erro', e); }
  }
  function initSelectsAndChains(scope) {
    // Operador
    $(scope).find('.js-sel2-oper').each(function () {
      const $el = $(this);
      if ($el.data('select2') || !window.jQuery?.fn?.select2) return;
      $el.select2({
        ajax: {
          url: R.sel2Oper, dataType: 'json', delay: 250,
          data: p => ({ q: p.term || '' }),
          processResults: d => ({ results: d?.results || d?.items || [] })
        },
        placeholder: $el.data('placeholder') || 'Buscar operador...',
        width: '100%', allowClear: true, theme: 'bootstrap-5'
      })
        .on('select2:select', async function (e) {
          const id = e.params?.data?.id;
          await preencherLocaisDoOperador(scope, id);
          $(scope).find('.js-sel2-equip').empty().prop('disabled', true).trigger('change');
        })
        .on('select2:clear', function () {
          $(scope).find('.js-sel2-local-oper').html('<option value="">Selecione o operador primeiro</option>').prop('disabled', true);
          $(scope).find('.js-sel2-equip').empty().prop('disabled', true).trigger('change');
        });
    });

    // Local → Equip
    $(scope).off('change.loc', '.js-sel2-local-oper').on('change.loc', '.js-sel2-local-oper', async function () {
      await preencherEquipDoLocal(scope, $(this).val());
    });

    // Produtos existentes na grid
    $(scope).find('.js-sel2-prod').each(function () { initProductSelect($(this)); });
  }

  // grid materiais – add/remover + submit do form
  function renderCtxBadge(depText, galText, locText) {
    const parts = [depText, galpText = galText, locText].filter(Boolean);
    return parts.length ? `<span class="badge text-bg-light border badge-ctx" title="Endereço">${parts.join(' / ')}</span>` : '';
  }
  function bindChamadosForm(scope) {
    $(scope).off('click.add', '.js-add-material').on('click.add', '.js-add-material', function (e) {
      e.preventDefault();
      const $tb = $(scope).find('.js-grid-materiais tbody');
      const idx = $tb.find('tr').not('.js-empty-row').length + 1;

      const depId = UIEnd.dep(scope).val() || '';
      const galId = UIEnd.gal(scope).val() || '';
      const locId = UIEnd.loc(scope).val() || '';

      const depTx = UIEnd.dep(scope).find(':selected').text() || '';
      const galTx = UIEnd.gal(scope).find(':selected').text() || '';
      const locTx = UIEnd.loc(scope).find(':selected').text() || '';

      $tb.append(
        `<tr>
          <td>
            <div class="mat-prod-wrap">
              <select name="itens[${idx}][produto_id]" class="form-select js-sel2-prod"
                      data-deposito-id="${depId}" data-galpao-id="${galId}" data-local-id="${locId}"></select>
              ${renderCtxBadge(depTx, galTx, locTx)}
            </div>
            <input type="hidden" name="itens[${idx}][origem_deposito_id]" value="${depId}">
            <input type="hidden" name="itens[${idx}][origem_galpao_id]"   value="${galId}">
            <input type="hidden" name="itens[${idx}][origem_local_id]"    value="${locId}">
          </td>
          <td><input name="itens[${idx}][unidade]" class="form-control" value="UN" placeholder="UN"></td>
          <td><input name="itens[${idx}][qtd]" class="form-control js-qtd-int" inputmode="numeric" pattern="\\d*" value="1"></td>
          <td class="text-end"><button class="btn btn-outline-danger btn-sm js-rem-linha" type="button" aria-label="Remover">&times;</button></td>
        </tr>`
      );
      initProductSelect($tb.find('.js-sel2-prod').last());
      toggleMateriaisEmpty(scope);
    });

    $(scope).off('click.rem', '.js-rem-linha').on('click.rem', '.js-rem-linha', function (e) {
      e.preventDefault();
      $(this).closest('tr').remove();
      toggleMateriaisEmpty(scope);
    });

    $(scope).off('submit.cham', 'form.js-chamado-store').on('submit.cham', 'form.js-chamado-store', async function (e) {
      e.preventDefault();
      const $form = $(this);
      const tipo = ($form.find('.js-ch-tipo').val() || '').toLowerCase();

      const $oper = $form.find('.js-sel2-oper');
      const operId = $oper.val();
      if (!operId) {
        $oper.siblings('.select2').find('.select2-selection').addClass('is-invalid');
        Swal.fire('Atenção', 'Selecione o Operador.', 'warning');
        try { $oper.select2('open'); } catch (_) { }
        return;
      }

      $form.find('.js-qtd-int').each(function () {
        const n = parseInt(this.value || '1', 10);
        this.value = Number.isFinite(n) && n > 0 ? String(n) : '1';
      });

      if (tipo === 'manutencao_com_pecas') {
        const dep = UIEnd.dep(scope).val(), gal = UIEnd.gal(scope).val(), loc = UIEnd.loc(scope).val();
        const hasRow = $form.find('.js-grid-materiais tbody tr').not('.js-empty-row').length > 0;
        if (hasRow && (!dep || !gal || !loc)) {
          Swal.fire('Atenção', 'Preencha Depósito, Galpão e Local.', 'warning');
          return;
        }
      }

      try {
        const url = R.chamadosStore || R.chamadosIndex;
        await $.ajax({ method: 'POST', url, data: $form.serialize(), headers: { 'X-CSRF-TOKEN': CSRF() } });
        Swal.fire('OK', 'Chamado salvo com sucesso.', 'success');
        await loadChamadosIndex();
      } catch (err) {
        console.error('[chamado][store] erro', err);
        Swal.fire('Erro', 'Falha ao salvar chamado.', 'error');
      }
    });
  }

  // ========== DataTable Chamados ==========
  let chamadosDT = null;
  const hasDT = () => !!($.fn && $.fn.DataTable);
  const hasButtons = () => hasDT() && $.fn.DataTable.Buttons;

  function mountChamadosDataTable(scope) {
    if (!hasDT()) return;
    const $t = $(scope).find('#tbl_chamados');
    if (!$t.length) return;

    if ($.fn.DataTable.isDataTable($t)) {
      chamadosDT = $t.DataTable();
      return;
    }

    const exportCols = [];
    $t.find('thead th').each(function (i) {
      if (!$(this).hasClass('no-export')) exportCols.push(i);
    });

    chamadosDT = $t.DataTable({
      columnDefs: [
        { targets: '_all', className: 'text-start' },
        { targets: 0, width: 64 },
        { targets: 1, className: 'wrap-col', width: 180 },
        { targets: 2, className: 'wrap-col', width: 220 },
        { targets: 3, className: 'wrap-col' },
        { targets: 4, className: 'text-nowrap', width: 120 },
        { targets: 5, className: 'text-nowrap', width: 120 },
        { targets: -1, orderable: false, className: 'text-start text-nowrap no-export', width: 160 }
      ],
      order: [[0, 'desc']],
      pageLength: 10,
      responsive: false,
      autoWidth: false,
      lengthMenu: [10, 15, 20, 25, 30, 50, 100],
      language: {
        sEmptyTable: 'Nenhum chamado encontrado.',
        sInfo: 'Mostrando de _START_ até _END_ de _TOTAL_',
        sInfoEmpty: 'Mostrando 0 até 0 de 0',
        sInfoFiltered: '(filtrados de _MAX_)',
        sLengthMenu: '_MENU_',
        sLoadingRecords: 'Carregando...',
        sProcessing: 'Processando...',
        sZeroRecords: 'Nenhum chamado encontrado.',
        sSearch: '',
        searchPlaceholder: 'Buscar...',
        oPaginate: { sNext: 'Próximo', sPrevious: 'Anterior', sFirst: 'Primeiro', sLast: 'Último' },
      },
      deferRender: true,
      scrollCollapse: true,
      layout: hasButtons() ? {
        topStart: {
          buttons: [
            { extend: 'csv', className: 'btn btn-outline-primary', title: 'Relatorio Chamados', exportOptions: { columns: exportCols } },
            { extend: 'excel', className: 'btn btn-outline-primary', title: 'Relatorio Chamados', exportOptions: { columns: exportCols } }
          ]
        },
        topEnd: { search: { placeholder: 'Buscar...' } }
      } : { topEnd: { search: { placeholder: 'Buscar...' } } }
    });
  }
  function destroyChamadosDataTable() {
    if (hasDT() && $.fn.DataTable.isDataTable('#tbl_chamados')) {
      $('#tbl_chamados').DataTable().destroy();
      chamadosDT = null;
    }
  }

  // ========== Loaders Chamados ==========
  const loadChamadosIndex = async () => {
    const container = el.chamContainer(); if (!container) return;
    spin(container, true);
    try {
      const html = await $.get(R.chamadosIndex);
      container.innerHTML = html;
      mountChamadosDataTable(container);
      bindChamadosEvents(container);
    } catch (e) {
      container.innerHTML = '<div class="alert alert-danger">Falha ao carregar Chamados.</div>';
      console.error('[manut] chamados index error', e);
    } finally { spin(container, false); }
  };

  const loadChamadosCreate = async () => {
    const container = el.chamContainer(); if (!container) return;
    spin(container, true);
    try {
      const html = await $.get(R.chamadosCreate);
      container.innerHTML = html;

      ensureMateriaisTableSkeleton(container);
      initSelectsAndChains(container);
      bindEnderecoInterno(container);
      bindChamadosForm(container);
      bindQtdInteger(container);
      toggleMateriaisEmpty(container);

      // ===== Controle de visibilidade por tipo (agora com flex/block corretos) =====
      const tipoSel = container.querySelector('.js-ch-tipo');
      const blocoEnd = container.querySelector('#bloco-endereco');   // row g-3 (display:flex)
      const blocoMat = container.querySelector('#bloco-materiais');  // card (display:block)

      const getTipoValue = () => {
        if (!tipoSel) return '';
        if (window.jQuery?.fn?.select2 && $(tipoSel).data('select2')) {
          const v = $(tipoSel).val();
          return (v || '').toString().toLowerCase();
        }
        return (tipoSel.value || '').toString().toLowerCase();
      };

      const setEnabled = (wrap, enabled) => {
        if (!wrap) return;
        $(wrap).find('input,select,textarea,button').prop('disabled', !enabled);
      };

      const clearMateriais = () => {
        const $tb = $(blocoMat).find('tbody');
        if ($tb.length) $tb.children('tr').not('.js-empty-row').remove();
        toggleMateriaisEmpty(container);
      };

      const applyTipoUI = () => {
        const usa = (getTipoValue() === 'manutencao_com_pecas');

        toggleDisplay(blocoEnd, usa, 'flex');  // .row precisa flex
        toggleDisplay(blocoMat, usa, 'block'); // card é block

        setEnabled(blocoEnd, usa);
        setEnabled(blocoMat, usa);

        if (!usa) clearMateriais();
      };

      if (tipoSel) {
        $(tipoSel).on('change select2:select select2:clear', applyTipoUI);
        // re-aplica em abertura/fechamento do Select2 (valor pode mudar no close)
        $(tipoSel).on('select2:opening select2:closing', () => setTimeout(applyTipoUI, 0));
        // estado inicial
        applyTipoUI();
        // reforço: algumas UIs aplicam Select2 tardiamente
        let tries = 0;
        const tick = setInterval(() => {
          applyTipoUI();
          if (++tries >= 10) clearInterval(tick);
        }, 250);
      }

    } catch (e) {
      container.innerHTML = '<div class="alert alert-danger">Falha ao abrir criação de Chamado.</div>';
      console.error('[manut] chamados create error', e);
    } finally { spin(container, false); }
  };

  // ========== Eventos Chamados ==========
  const bindChamadosEvents = (scope) => {
    $(scope).off('click', '.js-chamado-novo').on('click', '.js-chamado-novo', function (e) {
      e.preventDefault(); loadChamadosCreate();
    });

    $(scope).off('click', '.js-gerar-os').on('click', '.js-gerar-os', async function (e) {
      e.preventDefault();
      const id = $(this).data('id'); if (!id) return;
      if (!(await swalConfirm('Gerar OS', 'Confirma gerar uma OS para este chamado?'))) return;
      try {
        await $.ajax({ method: 'POST', url: (R.chamadosIndex + '/' + id + '/gerar-os'), headers: { 'X-CSRF-TOKEN': CSRF() } });
        notify('OS gerada', 'Ordem criada a partir do chamado.');
        await loadChamadosIndex();
      } catch (err) {
        notify('Erro', 'Não foi possível gerar a OS.', 'error');
        console.error(err);
      }
    });

    $(scope).off('click', '.js-cancelar-chamado').on('click', '.js-cancelar-chamado', async function (e) {
      e.preventDefault();
      const id = $(this).data('id'); if (!id) return;
      if (!(await swalConfirm('Cancelar Chamado', 'Tem certeza que deseja cancelar este chamado?'))) return;
      try {
        await $.ajax({ method: 'POST', url: (R.chamadosIndex + '/' + id + '/cancelar'), headers: { 'X-CSRF-TOKEN': CSRF() } });
        notify('Cancelado', 'Chamado cancelado com sucesso.');
        await loadChamadosIndex();
      } catch (err) {
        notify('Erro', 'Falha ao cancelar chamado.', 'error');
        console.error(err);
      }
    });
  };

  // ========== Bootstrap Init ==========
  $(function () {
    global.MANUT = Object.assign(global.MANUT || {}, {
      loadChamadosIndex, loadChamadosCreate
    });

    // inicial
    loadChamadosIndex();

    // reforço global: ao esconder QUALQUER modal, limpa backdrop residual
    $(document).on('hidden.bs.modal', '.modal', cleanupBackdrops);
  });

})(window, jQuery);
