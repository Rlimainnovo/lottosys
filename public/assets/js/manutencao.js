/*!
 * Manutenção – loader de Chamados e OS + ações
 * Requer: jQuery, SweetAlert2, DataTables, Select2, Bootstrap, window.SC_ROUTES.manut
 */
(function (global, $) {
  "use strict";

  // ===== 0) Estilo rápido =====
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
/* wrapper do produto para não desalinha por causa do badge */
.mat-prod-wrap{display:grid;gap:.35rem;}
`;
    document.head.appendChild(style);
  });

  // ===== 1) Helpers =====
  const R = (global.SC_ROUTES && global.SC_ROUTES.manut) || {};
  const CSRF = () => $('meta[name="csrf-token"]').attr('content') || $('input[name="_token"]').val();

  const getChamadosPaneId = () =>
    document.getElementById('manu_chamados') ? 'manu_chamados' : 'movi_chamados';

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

  // --- semáforo para abertura da modal Finalizar (evita abre–fecha–abre)
  let IS_OPENING_FINALIZAR = false;

  const cleanupBackdrops = () => {
    // remove qualquer backdrop residual e normaliza o body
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

  // ===== DataTables =====
  const initDataTables = (scope) => {
    $(scope).find('table.js-dt').each(function () {
      if ($.fn.DataTable.isDataTable(this)) return;
      $(this).DataTable({
        pageLength: 10,
        responsive: true,
        order: [[0, 'desc']],
        autoWidth: false,
        deferRender: true,
        language: {
          emptyTable: 'Nenhum chamado encontrado.',
          zeroRecords: 'Nenhum chamado encontrado.',
          loadingRecords: 'Carregando...',
          processing: 'Processando...',
          lengthMenu: 'Mostrar _MENU_',
          info: 'Mostrando _START_ a _END_ de _TOTAL_',
          infoEmpty: 'Mostrando 0 a 0 de 0',
          infoFiltered: '(filtrado de _MAX_)',
          search: 'Buscar:',
          paginate: { first: 'Primeiro', last: 'Último', next: 'Próximo', previous: 'Anterior' }
        }
      });
    });
  };

  // ===== rotas auxiliares =====
  const routeOsFinalizar = (id) =>
    (R.osFinalizarTpl && R.osFinalizarTpl.replace('__ID__', id))
    || (R.osIndex ? (R.osIndex + '/' + id + '/finalizar') : '');

  const routeOsRetornoStore = (id) =>
    (R.osRetornoStoreTpl && R.osRetornoStoreTpl.replace('__ID__', id))
    || (R.osIndex ? (R.osIndex + '/' + id + '/retorno') : '');

  const routeOsPendentes = (id) =>
    (R.osDevolvidosPendentesTpl && R.osDevolvidosPendentesTpl.replace('__ID__', id))
    || (R.osPendentesTpl && R.osPendentesTpl.replace('__ID__', id))
    || (R.osIndex ? (R.osIndex + '/' + id + '/devolvidos-pendentes') : '');

  // ===== Reconciliação scroll de modais =====
  const reconcileModalScroll = () => {
    setTimeout(() => {
      const anyOpen = document.querySelector('.modal.show');
      if (!anyOpen) cleanupBackdrops();
    }, 0);
  };
  document.addEventListener('DOMContentLoaded', reconcileModalScroll);
  $(document).on('hidden.bs.modal', '.modal', reconcileModalScroll);

  // ===== Scroll interno nas modais (cálculo dinâmico) =====
  const layoutInternalModal = (modalEl) => {
    if (!modalEl) return;
    const dlg = modalEl.querySelector('.modal-dialog');
    const content = modalEl.querySelector('.modal-content');
    const header = modalEl.querySelector('.modal-header');
    const footer = modalEl.querySelector('.modal-footer');
    const body = modalEl.querySelector('.modal-body');
    if (!dlg || !content || !body) return;

    const cs = getComputedStyle(modalEl);
    const margin = parseFloat(cs.getPropertyValue('--bs-modal-margin')) || 20;
    const vh = Math.max(document.documentElement.clientHeight, window.innerHeight || 0);
    const avail = Math.max(0, vh - (margin * 2));

    dlg.classList.remove('modal-dialog-scrollable');

    dlg.style.height = avail + 'px';
    dlg.style.maxHeight = avail + 'px';

    content.style.maxHeight = '100%';
    content.style.minHeight = '0';
    content.style.overflow = 'hidden';

    const headerH = header ? header.offsetHeight : 0;
    const footerH = footer ? footer.offsetHeight : 0;
    const bodyMax = Math.max(0, avail - headerH - footerH);

    body.style.minHeight = '0';
    body.style.maxHeight = bodyMax + 'px';
    body.style.overflowY = 'auto';
    body.style.webkitOverflowScrolling = 'touch';
  };

  const bindInternalModalLayout = (selector) => {
    const reflow = (m) => layoutInternalModal(m);

    $(document).off('shown.bs.modal.internal', selector)
      .on('shown.bs.modal.internal', selector, function () { reflow(this); });

    let rafId = null;
    const onResize = () => {
      if (rafId) cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(() => {
        const openModal = document.querySelector(`${selector}.show`);
        if (openModal) reflow(openModal);
      });
    };
    window.addEventListener('resize', onResize);

    $(document).on('show.bs.modal', selector, function () {
      $(this).find('.modal-dialog').removeClass('modal-dialog-scrollable');
    });
  };

  bindInternalModalLayout('#modalRetorno');
  bindInternalModalLayout('#modalFinalizar');

  // ===== 1.0) UI helpers =====
  const markInvalidSelect2 = ($select, invalid) => {
    const $sel = $select.siblings('.select2').find('.select2-selection');
    $sel.toggleClass('is-invalid', !!invalid);
    if (invalid) $('html,body').animate({ scrollTop: ($select.offset()?.top || 0) - 120 }, 200);
  };

  const disableBtn = ($btn, on, loadingText) => {
    if (!$btn || !$btn.length) return;
    if (on) {
      $btn.prop('disabled', true).data('txt', $btn.html());
      if (loadingText) $btn.html(loadingText);
    } else {
      $btn.prop('disabled', false).html($btn.data('txt'));
    }
  };

  // ===== 1.1) Endereçamento interno =====
  const ui = {
    dep: scope => $(scope).find('#deposito_id'),
    gal: scope => $(scope).find('#galpao_id'),
    loc: scope => $(scope).find('#local_id'),
  };

  const resetGalpoes = scope => {
    const $gal = ui.gal(scope);
    $gal.empty().append('<option value="">Selecione o galpão...</option>').prop('disabled', true);
    resetLocais(scope);
  };

  const resetLocais = scope => {
    const $loc = ui.loc(scope);
    $loc.empty().append('<option value="">Selecione o Local...</option>').prop('disabled', true);
  };

  const fillGalpoes = async (scope, depositoId) => {
    resetGalpoes(scope);
    if (!depositoId || !R.galpoesByDeposito) return;
    try {
      const list = await $.get(R.galpoesByDeposito, { deposito_id: depositoId });
      const $gal = ui.gal(scope);
      $gal.prop('disabled', false);
      (Array.isArray(list) ? list : []).forEach(g => $gal.append(new Option(g.text, g.id, false, false)));
    } catch (e) {
      notify('Erro', 'Falha ao carregar galpões.', 'error'); console.error('[manut] galpões', e);
    }
  };

  const fillLocais = async (scope, galpaoId) => {
    resetLocais(scope);
    if (!galpaoId || !R.locaisByGalpao) return;
    try {
      const list = await $.get(R.locaisByGalpao, { galpao_id: galpaoId });
      const $loc = ui.loc(scope);
      $loc.prop('disabled', false);
      (Array.isArray(list) ? list : []).forEach(l => $loc.append(new Option(l.text, l.id, false, false)));
    } catch (e) {
      notify('Erro', 'Falha ao carregar locais.', 'error'); console.error('[manut] locais', e);
    }
  };

  // ===== Qtd inteiro (delegado) =====
  const bindQtdInteger = (scope) => {
    $(scope).off('input.qtdint', '.js-qtd-int').on('input.qtdint', '.js-qtd-int', function () {
      this.value = this.value.replace(/\D+/g, '');
    });
    $(scope).off('paste.qtdint', '.js-qtd-int').on('paste.qtdint', '.js-qtd-int', function (e) {
      e.preventDefault();
      const text = (e.originalEvent || e).clipboardData.getData('text') || '';
      const onlyDigits = String(text).replace(/\D+/g, '');
      document.execCommand('insertText', false, onlyDigits);
    });
    $(scope).off('blur.qtdint', '.js-qtd-int').on('blur.qtdint', '.js-qtd-int', function () {
      const n = parseInt(String(this.value).replace(/\D+/g, ''), 10);
      this.value = (Number.isFinite(n) && n > 0) ? String(n) : '1';
    });
  };

  const bindEnderecoInterno = (scope) => {
    $(scope).off('change.dep', '#deposito_id').on('change.dep', '#deposito_id', function () {
      const depId = $(this).val(); fillGalpoes(scope, depId);
    });
    $(scope).off('change.gal', '#galpao_id').on('change.gal', '#galpao_id', function () {
      const galId = $(this).val(); fillLocais(scope, galId);
    });
  };

  // ===== util: hidden no form =====
  const ensureHidden = ($form, name) => {
    let $h = $form.find(`input[name="${name}"]`);
    if (!$h.length) $h = $(`<input type="hidden" name="${name}">`).appendTo($form);
    return $h;
  };

  // ===== 1.2) Selects (Produtos) =====
  const productAjaxFromElem = ($select) => ({
    url: R.sel2Prod,
    dataType: 'json',
    delay: 250,
    data: (params) => ({
      q: params.term || '',
      deposito_id: $select.data('depositoId') || null,
      galpao_id: $select.data('galpaoId') || null,
      local_id: $select.data('localId') || null,
    }),
    processResults: (d) => ({ results: d?.results || d?.items || [] })
  });

  const initProductSelect = ($select) => {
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
  };

  // ===== 1.2.b) Select2 múltiplo (equipamentos) =====
  const fmtEquipOption = (opt) => {
    if (!opt.id) return opt.text;
    const isSel = !!opt.selected;
    return `
    <div class="d-flex align-items-center gap-2">
      <input type="checkbox" ${isSel ? 'checked' : ''} tabindex="-1" />
      <span>${opt.text}</span>
    </div>`;
  };

  const updateEquipSelectionSummary = ($el) => {
    const data = $el.select2('data') || [];
    if (data.length === 0) return;
    const $render = $el.siblings('.select2').find('.select2-selection__rendered');
    if (data.length > 2) $render.text(`${data.length} selecionados`);
    else $render.text(data.map(d => d.text).join(', '));
  };

  const refreshEquipCheckboxes = ($el) => {
    const ids = ($el.val() || []);
    const s2 = $el.data('select2');
    const $rows = (s2 && s2.$results) ? s2.$results.find('.select2-results__option')
      : $('.select2-results__option');
    $rows.each(function () {
      const value = $(this).attr('id')?.split('-').pop();
      const chk = $(this).find('input[type="checkbox"]')[0];
      if (chk && value) chk.checked = ids.includes(value);
    });
  };

  const initEquipSelect2 = ($el) => {
    if (!window.jQuery?.fn?.select2) return;
    if ($el.data('select2')) $el.select2('destroy');

    const $parentModal = $el.closest('.modal');
    const opts = {
      multiple: true,
      closeOnSelect: false,
      dropdownAutoWidth: true,
      width: '100%',
      placeholder: 'Selecione equipamentos...',
      theme: 'bootstrap-5',
      templateResult: fmtEquipOption,
      escapeMarkup: m => m
    };
    if ($parentModal.length) opts.dropdownParent = $parentModal;

    $el.select2(opts)
      .on('change', function () { updateEquipSelectionSummary($(this)); })
      .on('select2:open', function () { refreshEquipCheckboxes($(this)); })
      .on('select2:select select2:unselect', function () { refreshEquipCheckboxes($(this)); });
  };

  const renderCtxBadge = (depText, galText, locText) => {
    const parts = [];
    if (depText) parts.push(depText);
    if (galText) parts.push(galText);
    if (locText) parts.push(locText);
    const txt = parts.join(' / ');
    return txt ? `<span class="badge text-bg-light border badge-ctx" title="Endereço do item">${txt}</span>` : '';
  };

  // ===== Materiais: estado "vazio" =====
  const toggleMateriaisEmpty = (scope) => {
    const $tb = $(scope).find('table.js-grid-materiais tbody');
    const hasRows = $tb.children('tr').not('.js-empty-row').length > 0;

    if (!hasRows) {
      if (!$tb.find('.js-empty-row').length) {
        $tb.append(`
          <tr class="js-empty-row">
            <td colspan="4" class="text-center text-muted py-4">
              Nenhum material adicionado.<br>
              Clique em <strong>Adicionar</strong> para incluir um produto.
            </td>
          </tr>
        `);
      }
    } else {
      $tb.find('.js-empty-row').remove();
    }
  };

  // ===== garante colgroup/thead corretos =====
  const ensureMateriaisTableSkeleton = (scope) => {
    const $tbl = $(scope).find('table.js-grid-materiais').first();
    if (!$tbl.length) return;

    // corrige <colgroup>
    let $cg = $tbl.children('colgroup');
    if (!$cg.length) {
      $cg = $(`
        <colgroup>
          <col class="col-prod">
          <col class="col-un">
          <col class="col-qtd">
          <col class="col-acoes">
        </colgroup>`).prependTo($tbl);
    } else {
      if ($cg.find('th').length) {
        $cg.replaceWith(`
          <colgroup>
            <col class="col-prod">
            <col class="col-un">
            <col class="col-qtd">
            <col class="col-acoes">
          </colgroup>`);
      }
    }

    if (!$tbl.children('thead').length) {
      $(`
        <thead>
          <tr>
            <th class="col-prod">Produto</th>
            <th class="col-un">Unidade</th>
            <th class="col-qtd">Qtd</th>
            <th class="col-acoes">Ações</th>
          </tr>
        </thead>`).appendTo($tbl);
    }

    if (!$tbl.children('tbody').length) {
      $('<tbody></tbody>').appendTo($tbl);
    }
  };

  const initSelectsAndChains = (scope) => {
    // Operador
    $(scope).find('.js-sel2-oper').each(function () {
      const $oper = $(this);
      if ($oper.data('select2') || !window.jQuery?.fn?.select2) return;

      $oper.select2({
        ajax: {
          url: R.sel2Oper, dataType: 'json', delay: 250, data: p => ({ q: (p.term || '') }),
          processResults: d => ({ results: d?.results || d?.items || [] })
        },
        placeholder: $oper.data('placeholder') || 'Buscar operador...',
        width: '100%', allowClear: true, theme: 'bootstrap-5'
      })
        .on('select2:select', async function (e) {
          const opId = e.params?.data?.id;
          const $form = $oper.closest('form.js-chamado-store');
          if ($form.length) ensureHidden($form, 'operador_id').val(opId);
          markInvalidSelect2($oper, false);
          await preencherLocaisSimples(scope, opId);
          limparEquip(scope);
        })
        .on('select2:clear', function () {
          const $form = $(this).closest('form.js-chamado-store');
          if ($form.length) ensureHidden($form, 'operador_id').val('');
          markInvalidSelect2($(this), true);
          limparLocais(scope);
          limparEquip(scope);
        });
    });

    // Locais/Equip
    $(scope).find('.js-sel2-local-oper').prop('disabled', true);
    $(scope).find('.js-sel2-equip').prop('disabled', true);

    $(scope).off('change.fill-equip', '.js-sel2-local-oper')
      .on('change.fill-equip', '.js-sel2-local-oper', async function () {
        const localId = $(this).val();
        const nome = $(this).find('option:selected').text() || '';
        const $form = $(this).closest('form.js-chamado-store');
        if ($form.length) ensureHidden($form, 'local_operador_nome').val(nome);
        else $(scope).find('input.js-local-oper-nome').val(nome);
        await preencherEquipPorLocal(scope, localId);
      });

    // Produtos (existentes no HTML)
    $(scope).find('.js-sel2-prod').each(function () {
      initProductSelect($(this));
    });
  };

  // ===== Helpers de preenchimento =====
  const limparLocais = (scope) => {
    const $loc = $(scope).find('.js-sel2-local-oper');
    $loc.empty().append('<option value="">Selecione o operador primeiro</option>').prop('disabled', true);
  };
  const limparEquip = (scope) => {
    const $eq = $(scope).find('.js-sel2-equip');
    $eq.empty().prop('disabled', true).trigger('change');
  };

  const preencherLocaisSimples = async (scope, operadorId) => {
    const $loc = $(scope).find('.js-sel2-local-oper');
    limparLocais(scope);
    if (!operadorId) return;

    try {
      const data = await $.get(R.sel2LocaisOper, { operador_id: operadorId });
      const rows = Array.isArray(data?.results) ? data.results : [];
      $loc.empty().append('<option value="">Selecione o local...</option>');
      rows.forEach(r => $loc.append(new Option(r.text, r.id, false, false)));
      $loc.prop('disabled', false);
    } catch (err) {
      console.error('[manut] locais do operador', err);
      notify('Erro', 'Falha ao carregar locais do operador.', 'error');
    }
  };

  const preencherEquipPorLocal = async (scope, localId) => {
    const $eq = $(scope).find('.js-sel2-equip');
    limparEquip(scope);
    if (!localId || !R.sel2MaqLocal) return;

    try {
      const data = await $.get(R.sel2MaqLocal, { id_local: localId });
      const rows = Array.isArray(data?.results) ? data.results : [];
      $eq.empty();
      rows.forEach(r => $eq.append(new Option(r.text, r.id, false, false)));
      $eq.prop('disabled', false);
      initEquipSelect2($eq);
    } catch (err) {
      console.error('[manut] máquinas por local', err);
      notify('Erro', 'Falha ao carregar equipamentos do local.', 'error');
    }
  };

  // ===== 1.3) Form =====
  const bindChamadosForm = (scope) => {
    $(scope).off('submit', 'form.js-chamado-store')
      .on('submit', 'form.js-chamado-store', async function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('#Salvar_Chamado');

        // Operador obrigatório
        const $selOper = $form.find('.js-sel2-oper');
        const operadorId = $selOper.val() || $form.find('input[name="operador_id"]').val();
        const isNum = (v) => /^\d+$/.test(String(v || '').trim());
        if (!operadorId || !isNum(operadorId)) {
          markInvalidSelect2($selOper, true);
          notify('Atenção', 'Selecione o Operador antes de salvar.', 'warning');
          try { $selOper.select2('open'); } catch (e) { }
          return;
        }
        markInvalidSelect2($selOper, false);
        ensureHidden($form, 'operador_id').val(String(operadorId).trim());

        // Normaliza todas as QTD inteiras
        $form.find('.js-qtd-int').each(function () {
          const n = parseInt(String(this.value).replace(/\D+/g, ''), 10);
          this.value = (Number.isFinite(n) && n > 0) ? String(n) : '1';
        });

        disableBtn($btn, true, '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Salvando...');

        const url = R.chamadosStore || (R.chamadosIndex);
        try {
          const resp = await $.ajax({
            method: 'POST',
            url,
            data: $form.serialize(),
            headers: { 'X-CSRF-TOKEN': CSRF() }
          });

          const numero = resp?.numero || $(scope).find('.js-numero-chamado').val() || '';
          notify('Chamado criado', numero ? `Chamado ${numero} salvo com sucesso.` : 'Chamado salvo com sucesso.');
          await loadChamadosIndex();
        } catch (err) {
          notify('Erro', 'Falha ao salvar chamado.', 'error');
          console.error('[manut] store chamado error', err);
        } finally {
          disableBtn($btn, false);
        }
      });

    // Grid de materiais – adicionar/remover
    $(scope).off('click', '.js-add-material').on('click', '.js-add-material', function (e) {
      e.preventDefault();

      const depId = ui.dep(scope).val() || '';
      const galId = ui.gal(scope).val() || '';
      const locId = ui.loc(scope).val() || '';

      const depText = ui.dep(scope).find(':selected').text() || '';
      const galText = ui.gal(scope).find(':selected').text() || '';
      const locText = ui.loc(scope).find(':selected').text() || '';

      const tbody = $(scope).find('table.js-grid-materiais tbody');

      tbody.find('.js-empty-row').remove();

      const idx = tbody.find('tr').not('.js-empty-row').length + 1;

      tbody.append(
        `<tr>
          <td>
            <div class="mat-prod-wrap">
              <select name="itens[${idx}][produto_id]"
                      class="form-select js-sel2-prod"
                      data-deposito-id="${depId}"
                      data-galpao-id="${galId}"
                      data-local-id="${locId}"></select>
              ${renderCtxBadge(depText, galText, locText)}
            </div>
            <input type="hidden" name="itens[${idx}][origem_deposito_id]" value="${depId}">
            <input type="hidden" name="itens[${idx}][origem_galpao_id]"   value="${galId}">
            <input type="hidden" name="itens[${idx}][origem_local_id]"    value="${locId}">
          </td>
          <td>
            <input name="itens[${idx}][unidade]" class="form-control input-un" placeholder="UN" value="UN">
          </td>
          <td>
            <input name="itens[${idx}][qtd]" class="form-control input-qtd js-qtd-int"
                   inputmode="numeric" pattern="\\d*" value="1" autocomplete="off">
          </td>
          <td class="text-end">
            <button class="btn btn-outline-danger btn-sm btn-del js-rem-linha" type="button" aria-label="Remover">&times;</button>
          </td>
        </tr>`
      );

      const $last = tbody.find('.js-sel2-prod').last();
      initProductSelect($last);

      toggleMateriaisEmpty(scope);
    });

    $(scope).off('click', '.js-rem-linha').on('click', '.js-rem-linha', function (e) {
      e.preventDefault();
      $(this).closest('tr').remove();
      toggleMateriaisEmpty(scope);
    });
  };

  // ===== 2) Loaders =====
  const loadChamadosIndex = async () => {
    const container = el.chamContainer(); if (!container) return;
    spin(container, true);
    try {
      const html = await $.get(R.chamadosIndex);
      container.innerHTML = html;
      initDataTables(container);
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
    } catch (e) {
      container.innerHTML = '<div class="alert alert-danger">Falha ao abrir criação de Chamado.</div>';
      console.error('[manut] chamados create error', e);
    } finally { spin(container, false); }
  };

  const loadOSIndex = async () => {
    const container = el.osContainer(); if (!container) return;
    spin(container, true);
    try {
      const html = await $.get(R.osIndex);
      container.innerHTML = html;
      initDataTables(container);
      bindOSEvents(container);
    } catch (e) {
      container.innerHTML = '<div class="alert alert-danger">Falha ao carregar Ordens de Serviço.</div>';
      console.error('[manut] os index error', e);
    } finally { spin(container, false); }
  };

  const loadOSShow = async (id) => {
    const container = el.osContainer(); if (!container) return;
    spin(container, true);
    try {
      const url = (R.osShowTpl || '').replace('__ID__', id);
      const html = await $.get(url);
      container.innerHTML = html;

      initSelectsAndChains(container);
      bindOSEvents(container);
      bindRetornoModal(container);

      const $modal = $(container).find('#modalRetorno');
      if ($modal.length) {
        const ck = $modal.find('#ckCobranca').prop('checked');
        $modal.find('#blocoCobranca').toggleClass('d-none', !ck);
      }
    } catch (e) {
      container.innerHTML = '<div class="alert alert-danger">Falha ao abrir OS.</div>';
      console.error('[manut] os show error', e);
    } finally { spin(container, false); }
  };

  // ===== 3) Bind – Chamados =====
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
        await loadChamadosIndex(); await loadOSIndex();
      } catch (err) {
        notify('Erro', 'Não foi possível gerar a OS.', 'error'); console.error(err);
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
        notify('Erro', 'Falha ao cancelar chamado.', 'error'); console.error(err);
      }
    });
  };

  // ===== 4) Checklist de Retorno =====
  const bindRetornoModal = (scope) => {
    const $modal = $(scope).find('#modalRetorno');
    if (!$modal.length) return;

    try { new bootstrap.Modal($modal[0]); } catch (_) { }

    $(document).off('change.retorno', '#modalRetorno #ckCobranca')
      .on('change.retorno', '#modalRetorno #ckCobranca', function () {
        const $m = $('#modalRetorno');
        const checked = $(this).prop('checked');
        $m.find('#blocoCobranca').toggleClass('d-none', !checked);
      });

    $(document).off('shown.bs.modal.retorno', '#modalRetorno')
      .on('shown.bs.modal.retorno', '#modalRetorno', function () {
        const ck = $(this).find('#ckCobranca').prop('checked');
        $(this).find('#blocoCobranca').toggleClass('d-none', !ck);
        layoutInternalModal(this);
      });

    const LUC_DEP = 4, LUC_GAL = 14, LUC_LOC = 46;

    const addLinhaOutroProduto = () => {
      const $tb = $('#modalRetorno #tblOutrosProdutos tbody');
      if (!$tb.length) return;

      const html = `
        <tr>
          <td>
            <select class="form-select form-select-sm js-outro-prod"
                    data-deposito-id="${LUC_DEP}"
                    data-galpao-id="${LUC_GAL}"
                    data-local-id="${LUC_LOC}"></select>
          </td>
          <td><input type="text" class="form-control form-control-sm js-outro-un" placeholder="UN" value="UN"></td>
          <td class="text-end">
            <input type="text" class="form-control form-control-sm text-end js-outro-qtd js-qtd-int"
                   inputmode="numeric" pattern="\\d*" placeholder="1" value="1">
          </td>
          <td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm js-outro-rem" aria-label="Remover">&times;</button></td>
        </tr>`;
      $tb.append(html);

      const $sel = $tb.find('tr:last .js-outro-prod');

      if (window.jQuery?.fn?.select2 && R.sel2Prod) {
        $sel.select2({
          ajax: {
            url: R.sel2Prod, dataType: 'json', delay: 250,
            data: params => ({
              q: params.term || '',
              deposito_id: LUC_DEP, galpao_id: LUC_GAL, local_id: LUC_LOC
            }),
            processResults: d => ({ results: d?.results || d?.items || [] })
          },
          placeholder: 'Buscar produto...',
          width: '100%', allowClear: true, minimumInputLength: 0, theme: 'bootstrap-5',
          dropdownParent: $('#modalRetorno')
        }).on('select2:select', function (e) {
          const un = e.params?.data?.unidade || 'UN';
          $(this).closest('tr').find('.js-outro-un').val(un);
        });
      } else {
        $sel.on('change', function () {
          $(this).closest('tr').find('.js-outro-un').val('UN');
        });
      }

      const bodyEl = document.querySelector('#modalRetorno .modal-body');
      if (bodyEl) bodyEl.scrollTop = bodyEl.scrollHeight;
    };

    $(document).off('click.retAdd', '#modalRetorno .js-ret-add-prod')
      .on('click.retAdd', '#modalRetorno .js-ret-add-prod', function (e) {
        e.preventDefault(); addLinhaOutroProduto();
      });

    $(document).off('click.retRem', '#modalRetorno .js-outro-rem')
      .on('click.retRem', '#modalRetorno .js-outro-rem', function (e) {
        e.preventDefault(); $(this).closest('tr').remove();
      });

    // Inteiros na "Qtd. devolvida" e nos "Outros produtos"
    bindQtdInteger('#modalRetorno');

    // SUBMIT via AJAX
    $(document).off('submit.retornoAjax', '#modalRetorno #formRetorno')
      .on('submit.retornoAjax', '#modalRetorno #formRetorno', async function (e) {
        e.preventDefault();

        const $form = $(this);
        const id = Number($form.data('os-id'));
        const url = routeOsRetornoStore(id);

        if (!url) {
          Swal.fire('Erro', 'Rota de salvar retorno não configurada.', 'error');
          return;
        }

        // motivo cobrança -> descrição
        const ck = $form.find('#ckCobranca').prop('checked');
        const sel = $form.find('.js-motivo-cobranca')[0];
        if (ck && sel && sel.value) {
          const $desc = $form.find('textarea[name="descricao"]');
          const txt = sel.options[sel.selectedIndex].text;
          $desc.val((($desc.val() || '').trim() ? $desc.val().trim() + ' | ' : '') + 'Motivo da cobrança: ' + txt);
        }

        // retorno_itens_json — INTEIRO
        const map = {};
        $form.find('.js-qtd-dev').each(function () {
          const idItem = this.getAttribute('data-item-id');
          const num = parseInt(String(this.value || '').replace(/\D+/g, ''), 10);
          if (idItem && Number.isFinite(num) && num > 0) map[idItem] = num;
        });
        ensureHidden($form, 'retorno_itens_json').val(JSON.stringify(map));

        // outros_itens_json — INTEIRO
        const LUC = { dep: LUC_DEP, gal: LUC_GAL, loc: LUC_LOC };
        const extras = [];
        $form.find('#tblOutrosProdutos tbody tr').each(function () {
          const prod = $(this).find('.js-outro-prod').val();
          const un = ($(this).find('.js-outro-un').val() || 'UN').trim();
          const qtd = parseInt(String($(this).find('.js-outro-qtd').val() || '').replace(/\D+/g, ''), 10);
          if (prod && Number.isFinite(qtd) && qtd > 0) {
            extras.push({
              produto_id: parseInt(prod, 10),
              unidade: un || 'UN',
              qtd: qtd,
              origem_deposito_id: LUC.dep,
              origem_galpao_id: LUC.gal,
              origem_local_id: LUC.loc
            });
          }
        });
        ensureHidden($form, 'outros_itens_json').val(extras.length ? JSON.stringify(extras) : '');

        // Enviar
        const $btn = $form.find('#retorno_salvar');
        disableBtn($btn, true, '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Salvando...');

        try {
          const fd = new FormData($form[0]);
          fd.append('_token', CSRF() || '');

          const resp = await fetch(url, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          });

          if (!resp.ok) {
            if (resp.status === 422) {
              const j = await resp.json().catch(() => ({}));
              const msgs = j?.errors ? Object.values(j.errors).flat().join('\n') : 'Verifique os campos obrigatórios.';
              throw new Error(msgs);
            }
            throw new Error('Falha ao salvar o retorno.');
          }

          await Swal.fire('OK', 'Retorno salvo com sucesso.', 'success');

          try { bootstrap.Modal.getInstance(document.getElementById('modalRetorno'))?.hide(); } catch (_) { }
          await loadOSShow(id);
        } catch (err) {
          console.error('[retorno][save] erro', err);
          Swal.fire('Erro', String(err?.message || err || 'Falha ao salvar retorno.'), 'error');
        } finally {
          disableBtn($btn, false);
        }
      });

    const ckInit = $modal.find('#ckCobranca').prop('checked');
    $modal.find('#blocoCobranca').toggleClass('d-none', !ckInit);
  };

  // ===== 4.b) Revisão de devoluções (Finalizar) =====
  const preencherTabelaPendentes = (wrap, itens) => {
    const $wrap = $(wrap);
    const $tbody = $wrap.find('#rev_tbody');
    const $loading = $wrap.find('#rev_loading');
    const $tableBox = $wrap.find('#rev_table_box');
    const $empty = $wrap.find('#rev_empty');

    $loading.addClass('d-none');
    $tbody.empty();

    if (!itens || !itens.length) {
      $tableBox.addClass('d-none');
      $empty.removeClass('d-none');
      return;
    }

    $empty.addClass('d-none');
    $tableBox.removeClass('d-none');

    itens.forEach(it => {
      const end = [it.deposito, it.galpao, it.local].filter(v => v && v !== '-').join(' › ') || '—';
      $tbody.append(`
        <tr>
          <td>${it.sku}</td>
          <td>${it.produto}</td>
          <td>${end}</td>
          <td class="text-end">${Number(it.qtd || 0).toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 0 })}</td>
          <td>
            <div class="btn-group btn-group-sm" role="group" aria-label="decisão">
              <input type="radio" class="btn-check" name="dec_${it.lanc_id}" id="dec_${it.lanc_id}_sim" autocomplete="off" checked>
              <label class="btn btn-outline-success" for="dec_${it.lanc_id}_sim">Sim</label>
              <input type="radio" class="btn-check" name="dec_${it.lanc_id}" id="dec_${it.lanc_id}_nao" autocomplete="off">
              <label class="btn btn-outline-danger" for="dec_${it.lanc_id}_nao">Não</label>
            </div>
          </td>
          <td>
            <input type="text" class="form-control form-control-sm" placeholder="Obrigatório se 'Não'">
          </td>
        </tr>
      `);
    });
  };

  // ===== 4.b) Revisão de devoluções (Finalizar) =====
  // ===== 4.b) Revisão de devoluções (Finalizar) =====
  const abrirModalFinalizar = async (osId) => {
    if (IS_OPENING_FINALIZAR) return false;
    IS_OPENING_FINALIZAR = true;

    // fecha qualquer outra modal aberta e limpa backdrops
    document.querySelectorAll('.modal.show').forEach(m => {
      try { bootstrap.Modal.getInstance(m)?.hide(); } catch (_) { }
    });
    cleanupBackdrops();

    const url = routeOsPendentes(osId);
    if (!url) { IS_OPENING_FINALIZAR = false; return false; }

    // se houver mais de uma #modalFinalizar, mantenha só a última
    let $all = $('#modalFinalizar');
    if ($all.length > 1) $all.slice(0, -1).remove();
    const $modal = $('#modalFinalizar');
    if (!$modal.length) { IS_OPENING_FINALIZAR = false; return false; }

    // estado inicial
    $modal.find('#rev_loading').removeClass('d-none');
    $modal.find('#rev_table_box, #rev_empty').addClass('d-none');
    $modal.find('#rev_tbody').empty();

    try {
      const j = await $.getJSON(url);
      preencherTabelaPendentes($modal, j?.itens || []);
    } catch (e) {
      console.error('[finalizar] pendentes erro', e);
      $modal.find('#rev_loading').addClass('d-none');
      $modal.find('#rev_empty').removeClass('d-none').text('Falha ao carregar devoluções pendentes.');
    }

    // instancia com backdrop estático e sem ESC
    let bs;
    try { bs = new bootstrap.Modal($modal[0], { backdrop: 'static', keyboard: false, focus: true }); } catch (_) { }

    return await new Promise((resolve) => {
      const ns = '.finalizarFlow';
      let guardTimer = null;

      const teardown = () => {
        clearTimeout(guardTimer);
        $modal.off(ns);
        // remove o guard de hide
        $modal.off('hide.bs.modal' + ns);
        setTimeout(() => {
          cleanupBackdrops();
          IS_OPENING_FINALIZAR = false;
        }, 0);
      };

      // 🚫 guarda contra "auto-hide" nos primeiros ~600ms
      const armEarlyHideGuard = () => {
        const openedAt = Date.now();
        $modal.on('hide.bs.modal' + ns, (ev) => {
          // se tentar fechar muito cedo, cancelamos
          if (Date.now() - openedAt < 600) {
            ev.preventDefault();
            // opcional: console.warn('Fechamento precoce prevenido');
          }
        });
        // depois disso liberamos o hide normal
        guardTimer = setTimeout(() => {
          $modal.off('hide.bs.modal' + ns);
        }, 800);
      };

      const bindAfterShown = () => {
        armEarlyHideGuard();

        // submit "Concluir OS"
        const onSubmit = async (ev) => {
          ev.preventDefault();

          let invalido = false;
          $modal.find('#rev_tbody tr').each(function () {
            const $tr = $(this);
            const nao = $tr.find('input[id$="_nao"]').is(':checked');
            const obs = ($tr.find('input.form-control').val() || '').trim();
            if (nao && !obs) {
              invalido = true;
              $tr.find('input.form-control').addClass('is-invalid').focus();
            } else {
              $tr.find('input.form-control').removeClass('is-invalid');
            }
          });
          if (invalido) return;

          try { bs?.hide(); } catch (_) { }
          resolve(true);
          teardown();
        };

        // Cancelar / X
        const onDismissClick = (ev) => {
          ev.preventDefault();
          try { bs?.hide(); } catch (_) { }
          resolve(false);
          teardown();
        };

        const onHidden = () => {
          resolve(false);
          teardown();
        };

        $modal.on('submit' + ns, '#formFinalizar', onSubmit);
        $modal.on('click' + ns, '[data-bs-dismiss="modal"]', onDismissClick);
        $modal.on('hidden.bs.modal' + ns, onHidden);
      };

      $modal.one('shown.bs.modal' + ns, bindAfterShown);

      // pequeno defer evita "pisca" quando o DOM acabou de ser injetado
      setTimeout(() => { bs?.show(); }, 10);
    });
  };



  // === garante mesma experiência do SHOW ao finalizar a partir do INDEX
  const ensureFinalizarFlow = async (id) => {
    // Se a modal já está no DOM, só usar
    if (document.getElementById('modalFinalizar')) {
      return await abrirModalFinalizar(id);
    }
    // Carrega o SHOW (injeta modal no DOM)
    try { await loadOSShow(id); } catch (_) { }
    if (document.getElementById('modalFinalizar')) {
      return await abrirModalFinalizar(id);
    }
    // Fallback: confirmação simples
    return await swalConfirm(
      'Finalizar OS',
      'Deseja finalizar esta OS? Itens devolvidos (salvos no checklist) serão processados no estoque.',
      'Finalizar'
    );
  };

  const bindOSEvents = (scope) => {
    $(scope).off('click', '.js-os-open').on('click', '.js-os-open', function (e) {
      e.preventDefault(); const id = $(this).data('id'); if (id) loadOSShow(id);
    });

    $(scope).off('click', '.js-os-iniciar').on('click', '.js-os-iniciar', async function (e) {
      e.preventDefault(); const id = $(this).data('id'); if (!id) return;
      if (!(await swalConfirm('Iniciar OS', 'Deseja iniciar a execução desta OS?'))) return;
      try {
        const res = await $.ajax({
          method: 'POST',
          url: (R.osIndex + '/' + id + '/iniciar'),
          headers: { 'X-CSRF-TOKEN': CSRF() }
        });

        notify('OS iniciada', 'Execução iniciada.');

        let printUrl = res?.print_url;
        if (!printUrl) {
          if (R.osPrintTpl) printUrl = R.osPrintTpl.replace('__ID__', id);
          else printUrl = (R.osIndex + '/' + id + '/imprimir');
        }
        window.open(printUrl, '_blank', 'noopener');

        await loadOSShow(id);
      } catch (err) {
        notify('Erro', 'Falha ao iniciar OS.', 'error'); console.error(err);
      }
    });

    $(scope).off('click.osRet', '.js-os-qa').on('click.osRet', '.js-os-qa', async function (e) {
      e.preventDefault();
      e.stopImmediatePropagation();

      const id = $(this).data('id'); if (!id) return;

      const abrirModalRetorno = () => {
        const $modal = $('#modalRetorno');
        if ($modal.length) {
          try {
            const bs = new bootstrap.Modal($modal[0]);
            bs.show();
          } catch (_) {
            $modal[0]?.dispatchEvent(new Event('shown.bs.modal'));
          }
          return true;
        }
        return false;
      };

      if (abrirModalRetorno()) return;

      const container = el.osContainer(); if (!container) return;
      spin(container, true);
      try {
        const url = (R.osShowTpl || '').replace('__ID__', id);
        const html = await $.get(url);
        container.innerHTML = html;

        bindOSEvents(container);
        bindRetornoModal(container);

        if (!abrirModalRetorno()) {
          Swal.fire('Atenção', 'Não encontrei a modal de retorno no SHOW.', 'warning');
        }
      } catch (err) {
        console.error('[manut] abrir SHOW para modal de retorno', err);
        container.innerHTML = '<div class="alert alert-danger">Falha ao abrir a OS.</div>';
      } finally {
        spin(container, false);
      }
    });

    // === usa ensureFinalizarFlow para replicar ação do SHOW e evitar "pisca"
    // === usa ensureFinalizarFlow para replicar ação do SHOW e evitar "pisca"
    $(scope).off('click', '.js-os-finalizar').on('click', '.js-os-finalizar', async function (e) {
      e.preventDefault();
      e.stopImmediatePropagation(); // bloqueia outros handlers no mesmo elemento
      e.stopPropagation();          // bloqueia bubbling para <tr>/contêiner/DataTables>

      const id = $(this).data('id');
      if (!id) return;

      const seguir = await ensureFinalizarFlow(id);
      if (!seguir) return;

      try {
        const finUrl = routeOsFinalizar(id);
        if (!finUrl) throw new Error('Rota de finalização não encontrada.');
        const fd = new FormData(); fd.append('_token', CSRF());
        const r = await fetch(finUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!r.ok) throw new Error('Falha ao finalizar OS');

        await notify('OS finalizada', 'Operação concluída.');
        await loadOSShow(id);
        // ou: await loadOSIndex();
      } catch (err) {
        console.error(err);
        Swal.fire({ icon: 'error', title: 'Erro', text: err?.message || 'Não foi possível finalizar.' });
      }
    });


    bindRetornoModal(scope);
  };

  // ===== 5) Tabs =====
  const initTabBindings = () => {
    const chamTab = document.querySelector('#rel-chamados-tab');
    const osTab = document.querySelector('#rel-os-tab');

    chamTab && chamTab.addEventListener('click', () => {
      chamTab.setAttribute('href', '#' + getChamadosPaneId());
      loadChamadosIndex();
    });
    osTab && osTab.addEventListener('click', () => loadOSIndex());

    const activePane = document.querySelector('.tab-pane.active.show');
    if (activePane && (activePane.id === getChamadosPaneId())) loadChamadosIndex();
    else if (activePane && activePane.id === 'manu_os') loadOSIndex();
  };

  // ===== 6) Bootstrap =====
  $(function () {
    global.MANUT = Object.assign(global.MANUT || {}, {
      loadChamadosIndex, loadChamadosCreate, loadOSIndex, loadOSShow
    });

    initTabBindings();

    // garante funcionamento quando SHOW vier por rota completa
    bindOSEvents(document);
    bindRetornoModal(document);

    // reforço global: ao esconder QUALQUER modal, limpa backdrop residual
    $(document).on('hidden.bs.modal', '.modal', cleanupBackdrops);
  });

  $(document).on('click', '#tblOS .btn, #tblOS .dropdown-toggle, #tblOS [data-bs-toggle="modal"]', function (e) {
    e.stopImmediatePropagation();
    e.stopPropagation();
  });

})(window, jQuery);
