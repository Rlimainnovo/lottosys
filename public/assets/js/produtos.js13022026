/* global $, window, document, location, Swal, bootstrap */
;(function () {
  "use strict";

  // =========================================================
  // Seletores
  // =========================================================
  const CONTAINER_SEL  = "#retorno_produtos";
  const TABLE_SEL      = "#produtos";
  const TOOLBAR_SEL    = "#produtos-dt-toolbar";

  // =========================================================
  // Rotas
  // =========================================================
  const R = window.SC_ROUTES || {};

  const ROUTE_INDEX_RAW   = R.produtosIndex  || "estoque/produtos/produtos_index";
  const ROUTE_CREATE_RAW  = R.produtosCad    || "estoque/produtos/produtos_cad";
  const ROUTE_SAVE_RAW    = R.produtosCreate || "estoque/produtos/create_produtos";

  const ROUTE_VIEW_TPL_RAW      = R.produtosViewTpl      || "/estoque/produtos/__ID__/view";
  const ROUTE_EDIT_TPL_RAW      = R.produtosEditTpl      || "/estoque/produtos/__ID__/edit";
  const ROUTE_UPDATE_TPL_RAW    = R.produtosUpdateTpl    || "/estoque/produtos/__ID__";
  const ROUTE_DESATIVAR_TPL_RAW = R.produtosDesativarTpl || "/estoque/produtos/__ID__/desativar";

  const ROUTE_FORN_FETCH_RAW = R.pegarFornecedor || "/estoque/produtos/pegar_fornecedor";
  const ROUTE_NCM_RAW        = R.ncmList         || "/estoque/produtos/ncm/list";

  const CSRF = document.querySelector('meta[name="csrf-token"]')
    ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    : '';

  // =========================================================
  // Utils
  // =========================================================
  function resolveUrl(u) {
    if (!u) return u;
    const s = String(u);
    if (/^https?:\/\//i.test(s)) return s;
    if (s.startsWith('/')) return location.origin + s;
    return location.origin + '/' + s.replace(/^\/+/, '');
  }

  function replaceId(templateOrUrl, id) {
    const s = String(templateOrUrl || '');
    const withId = s
      .replace(/:id/g, String(id))
      .replace(/__ID__/g, String(id))
      .replace(/{id}/gi, String(id));
    return resolveUrl(withId);
  }

  function withPartial(url) {
    if (!url) return url;
    return url.includes('?') ? (url + '&partial=1') : (url + '?partial=1');
  }

  function logServerError(prefix, xhr) {
    const status = xhr?.status || xhr?.statusCode || '';
    const snippet = (xhr && xhr.responseText) ? String(xhr.responseText).slice(0, 400) : '';
    console.error(prefix, status, xhr?.statusText || '', snippet);
  }

  function toast(type, title, text) {
    if (typeof Swal === 'undefined') return alert(text || title || 'Ação');
    return Swal.fire({ icon: type, title, text });
  }

  const ROUTE_INDEX      = resolveUrl(ROUTE_INDEX_RAW);
  const ROUTE_CREATE     = resolveUrl(ROUTE_CREATE_RAW);
  const ROUTE_SAVE       = resolveUrl(ROUTE_SAVE_RAW);
  const ROUTE_FORN_FETCH = resolveUrl(ROUTE_FORN_FETCH_RAW);
  const ROUTE_NCM        = resolveUrl(ROUTE_NCM_RAW);

  // =========================================================
  // Estado local
  // =========================================================
  let table = null;
  let loadedOnce = false;

  // =========================================================
  // FIX: table-responsive quebra paginação em alguns temas/layouts
  // =========================================================
  function unwrapTableResponsiveIfAny() {
    const $t = $(TABLE_SEL);
    if (!$t.length) return;

    const $wrap = $t.closest('.table-responsive');
    if ($wrap.length) $wrap.replaceWith($t);
  }

  // =========================================================
  // OFFCANVAS
  // =========================================================
  function ensureOffcanvasInBody() {
    const el = document.getElementById('offcanvasProdutoView');
    if (!el) {
      console.warn('[produtos] Offcanvas #offcanvasProdutoView não encontrado no DOM. Confira o Blade.');
      return null;
    }
    if (el.parentElement !== document.body) document.body.appendChild(el);

    // Segurança: se o tema mexe em overflow, mantém o scroll no pv-content
    // (ideal: no Blade você usar data-bs-scroll="false")
    el.setAttribute('data-bs-scroll', 'false');

    // Evita “backdrop fantasma” em reaberturas
    el.addEventListener('hidden.bs.offcanvas', () => {
      document.body.classList.remove('offcanvas-backdrop', 'modal-open');
      // limpa o body do offcanvas pra não acumular eventos de forms/tabs
      const b = document.getElementById('offcanvasProdutoViewBody');
      if (b) b.innerHTML = '<div class="p-3 text-muted small">Carregando…</div>';
    }, { passive: true });

    return el;
  }

  function activateFirstTabIfNeeded(scopeEl) {
    try {
      const root = scopeEl || document;
      const btn = root.querySelector('#pvTabs .nav-link.active');
      if (btn) {
        bootstrap.Tab.getOrCreateInstance(btn).show();
        return;
      }
      const first = root.querySelector('#pvTabs .nav-link');
      if (first) bootstrap.Tab.getOrCreateInstance(first).show();
    } catch (_) {}
  }

  async function openProdViewOffcanvas(id) {
    const el = ensureOffcanvasInBody();
    if (!el) return;

    const $offcanvas = $('#offcanvasProdutoView');
    const $body      = $('#offcanvasProdutoViewBody');

    $offcanvas.data('produto-id', id);

    $body.html(`
      <div class="p-3 d-flex align-items-center gap-2">
        <div class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></div>
        <span>Carregando…</span>
      </div>
    `);

    const url = withPartial(replaceId(ROUTE_VIEW_TPL_RAW, id));

    try {
      const html = await $.get(url);
      $body.html(html);

      // garante tabs funcionando após HTML via AJAX
      activateFirstTabIfNeeded($body.get(0));
    } catch (xhr) {
      logServerError('Falha ao carregar visualização:', xhr);
      $body.html('<div class="p-3 text-danger">Falha ao carregar os dados do produto.</div>');
    }

    const inst = bootstrap.Offcanvas.getOrCreateInstance(el);
    inst.show();
  }

  function hideOffcanvasIfOpen() {
    const el = document.getElementById('offcanvasProdutoView');
    if (!el) return;
    try {
      const inst = bootstrap.Offcanvas.getInstance(el);
      if (inst) inst.hide();
    } catch (_) {}
  }

  // =========================================================
  // DataTable helpers (SEM fallback de paginação)
  // =========================================================
  function computeExportColumns($table) {
    const idx = [];
    $table.find("thead th").each(function (i) {
      if (!$(this).hasClass("no-export")) idx.push(i);
    });
    return idx;
  }

  function forceShowPaginationParents(dt) {
    try {
      const wrapper = dt.table().container();
      if (!wrapper) return;

      let el = wrapper;
      for (let i = 0; i < 7; i++) {
        if (!el) break;
        const cs = window.getComputedStyle(el);

        if (cs.overflow === 'hidden' || cs.overflowX === 'hidden' || cs.overflowY === 'hidden') {
          el.style.overflow  = 'visible';
          el.style.overflowX = 'visible';
          el.style.overflowY = 'visible';
        }
        if (cs.maxHeight && cs.maxHeight !== 'none') el.style.maxHeight = 'none';

        if (cs.height && cs.height !== 'auto') {
          const h = parseFloat(cs.height);
          if (!Number.isNaN(h) && h > 0 && h < 260) el.style.height = 'auto';
        }

        el = el.parentElement;
      }

      const native = wrapper.querySelector('.dataTables_paginate');
      if (native) {
        native.style.display = 'block';
        native.style.visibility = 'visible';
        native.style.opacity = '1';
        native.style.position = 'relative';
        native.style.zIndex = '9999';
      }
    } catch (_) {}
  }

  function destroyDataTableIfAny() {
    if ($.fn.DataTable && $.fn.DataTable.isDataTable(TABLE_SEL)) {
      const dt = $(TABLE_SEL).DataTable();
      dt.clear();
      dt.destroy(true);
    }
    table = null;
  }

  function forcePagingSanity(dt) {
    try {
      if (!dt) return;

      const currentLen = dt.page.len();
      if (currentLen === -1) dt.page.len(25);

      dt.columns.adjust();
      dt.draw(false);

      forceShowPaginationParents(dt);
    } catch (_) {}
  }

  function mountDataTable() {
    const $t = $(TABLE_SEL);
    if (!$t.length || !$.fn.DataTable) return;

    unwrapTableResponsiveIfAny();

    if ($.fn.DataTable.isDataTable(TABLE_SEL)) {
      table = $t.DataTable();
      forcePagingSanity(table);
      return;
    }

    const exportCols = computeExportColumns($t);

    const noOrder = [];
    $t.find("thead th").each(function (i) {
      if ($(this).hasClass("no-export")) noOrder.push(i);
    });
    const columnDefs = noOrder.map(i => ({ targets: i, orderable: false }));

    table = $t.DataTable({
      columnDefs,
      order: [[0, "desc"]],
      autoWidth: false,
      responsive: false,
      scrollCollapse: true,

      searching: true,
      paging: true,
      pageLength: 25,
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      pagingType: "simple_numbers",
      info: true,

      // ✅ paginação ÚNICA
      dom:
        '<"row mb-2 align-items-center"<"col-md-6 dt-top-buttons" B><"col-md-6 dt-top-search" f>>' +
        '<"row"<"col-12" tr>>' +
        '<"row mt-2 align-items-center"<"col-md-5" i><"col-md-7" p>>' +
        '<"row mt-2"<"col-md-6" l>>',

      buttons: [
        {
          extend: "csvHtml5",
          className: "btn btn-outline-primary btn-sm",
          text: '<i class="fa fa-file-csv me-1"></i> CSV',
          title: "Relatorio_Produtos",
          exportOptions: { columns: exportCols }
        },
        {
          extend: "excelHtml5",
          className: "btn btn-outline-primary btn-sm",
          text: '<i class="fa fa-file-excel me-1"></i> Excel',
          title: "Relatorio_Produtos",
          exportOptions: { columns: exportCols }
        },
        {
          extend: "print",
          className: "btn btn-outline-secondary btn-sm",
          text: '<i class="fa fa-print me-1"></i> Imprimir',
          title: "Relatorio_Produtos",
          exportOptions: { columns: exportCols }
        }
      ],

      language: {
        decimal: ",",
        thousands: ".",
        search: "Pesquisar:",
        lengthMenu: "Mostrar _MENU_ registros",
        info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
        infoEmpty: "Mostrando 0 a 0 de 0 registros",
        infoFiltered: "(filtrado de _MAX_ registros no total)",
        paginate: { first: "Primeiro", last: "Último", next: "Próximo", previous: "Anterior" },
        emptyTable: "Nenhum registro encontrado",
        zeroRecords: "Nenhum registro correspondente encontrado",
        loadingRecords: "Carregando...",
        processing: "Processando..."
      },

      initComplete: function () {
        const dt = this.api();

        const $toolbar = $(TOOLBAR_SEL);
        if ($toolbar.length) {
          $toolbar.empty();
          dt.buttons().container().appendTo($toolbar);
        }

        forcePagingSanity(dt);

        dt.on('draw.dt', function () {
          forceShowPaginationParents(dt);
        });
      }
    });

    setTimeout(() => forcePagingSanity(table), 50);
    setTimeout(() => forcePagingSanity(table), 250);
    setTimeout(() => forcePagingSanity(table), 800);
  }

  // =========================================================
  // Loads
  // =========================================================
  function loadIndex(force = false) {
    if (!force && loadedOnce) return;

    const $c = $(CONTAINER_SEL);
    $c.html('<div class="p-3 text-center">Carregando produtos…</div>');

    $.get(withPartial(ROUTE_INDEX))
      .done(html => {
        $c.html(html);

        destroyDataTableIfAny();
        mountDataTable();

        loadedOnce = true;
      })
      .fail(xhr => {
        $c.html('<div class="alert alert-danger m-3">Erro ao carregar a lista de produtos.</div>');
        logServerError("Falha ao carregar index:", xhr);
      });
  }

  function loadPartial(url, afterLoad) {
    const $c = $(CONTAINER_SEL);
    $c.html('<div class="p-3 text-center">Carregando…</div>');

    $.get(withPartial(resolveUrl(url)))
      .done(html => {
        $c.html(html);
        if (typeof afterLoad === 'function') afterLoad();
      })
      .fail(xhr => {
        $c.html('<div class="alert alert-danger m-3">Erro ao carregar conteúdo.</div>');
        logServerError("Falha ao carregar parcial:", xhr);
      });
  }

  // =========================================================
  // Helpers Validação 422
  // =========================================================
  function clearFormValidation($form) {
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('.invalid-feedback.dynamic').remove();
    $form.find('.select2-container .select2-selection.is-invalid').removeClass('is-invalid');
  }

  function applyFormErrors($form, errors) {
    Object.keys(errors).forEach(function (name) {
      const messages = errors[name] || [];
      const $field = $form.find('[name="' + name + '"]');

      if ($field.length) {
        $field.addClass('is-invalid');
        if ($field.hasClass('select2-hidden-accessible')) {
          $field.next('.select2-container').find('.select2-selection').addClass('is-invalid');
        }
        const $feedback = $('<div class="invalid-feedback d-block dynamic"></div>')
          .text(messages[0] || 'Campo inválido.');
        if ($field.closest('.input-group').length) $field.closest('.input-group').after($feedback);
        else $field.after($feedback);
      }
    });
  }

  // =========================================================
  // MÓDULO: até 3 fornecedores
  // =========================================================
  const MAX_FORNECEDORES = 3;

  function initFornecedoresModule() {
    const wrapper = document.getElementById('fornecedoresWrapper');
    const btnAdd  = document.getElementById('btnAddFornecedor');
    const tplEl   = document.getElementById('tplFornecedor');
    if (!wrapper || !btnAdd || !tplEl) return;

    const tpl = tplEl.innerHTML;

    function fetchFornecedorById(id) {
      if (!id) return Promise.resolve(null);
      return $.getJSON(ROUTE_FORN_FETCH, { idforn_prod: id })
        .then(resp => {
          const d = resp?.dadosFornecedor || {};
          return {
            nome: d.nome || '',
            cnpj: d.cnpj || '',
            endereco: d.endereco || '',
            bairro: d.bairro || '',
            telefone: d.telefone || '',
            inscricao_estadual: d.inscricao_estadual || '',
            cep: d.cep || ''
          };
        })
        .catch(() => null);
    }

    function preencherCampos(idx, data) {
      const setVal = (suffix, v) => {
        const el = document.getElementById(`fornecedores_${idx}_${suffix}`);
        if (el) el.value = v ?? '';
      };
      setVal('nome', data?.nome);
      setVal('cnpj', data?.cnpj);
      setVal('endereco', data?.endereco);
      setVal('bairro', data?.bairro);
      setVal('telefone', data?.telefone);
      setVal('inscricao_estadual', data?.inscricao_estadual);
      setVal('cep', data?.cep);
    }

    function bindSelect(selectEl) {
      if (!selectEl) return;
      if (selectEl.dataset.bound === '1') return;
      selectEl.dataset.bound = '1';

      selectEl.addEventListener('change', async () => {
        const m = selectEl.id.match(/fornecedores_(\d+)_fornecedor_id/);
        if (!m) return;
        const idx = m[1];
        const data = await fetchFornecedorById(selectEl.value);
        preencherCampos(idx, data);
      });
    }

    function rebindAllSelects() {
      wrapper.querySelectorAll('.forn-select').forEach(bindSelect);
    }

    function toggleAddBtn() {
      const qtd = wrapper.querySelectorAll('.fornecedor-item').length;
      btnAdd.disabled = (qtd >= MAX_FORNECEDORES);
    }

    function refreshIndices() {
      const items = wrapper.querySelectorAll('.fornecedor-item');
      items.forEach((item, i) => {
        item.dataset.index = i;

        const title = item.querySelector('h6');
        if (title) title.innerHTML = `Fornecedor #${i + 1}${i === 0 ? ' <span class="text-danger">*</span>' : ''}`;

        const btnRemove = item.querySelector('.btnRemoveFornecedor');
        if (btnRemove) {
          if (i === 0) {
            btnRemove.setAttribute('disabled', 'disabled');
            btnRemove.classList.remove('btn-outline-danger');
            btnRemove.classList.add('btn-light');
          } else {
            btnRemove.removeAttribute('disabled');
            btnRemove.classList.add('btn-outline-danger');
            btnRemove.classList.remove('btn-light');
          }
        }

        item.querySelectorAll('[id]').forEach(el => {
          el.id = el.id.replace(/fornecedores_\d+_/g, `fornecedores_${i}_`);
          if (el.classList?.contains('forn-select')) el.dataset.bound = '0';
        });
        item.querySelectorAll('[name]').forEach(el => {
          el.name = el.name.replace(/fornecedores\[\d+\]/g, `fornecedores[${i}]`);
        });
        item.querySelectorAll('label[for]').forEach(lab => {
          lab.htmlFor = lab.htmlFor.replace(/fornecedores_\d+_/g, `fornecedores_${i}_`);
        });

        item.querySelectorAll('.invalid-feedback.dynamic').forEach(n => n.remove());
        item.querySelectorAll('.is-invalid').forEach(n => n.classList.remove('is-invalid'));
      });

      rebindAllSelects();
      toggleAddBtn();

      if (typeof initMascaraNumerica === 'function') initMascaraNumerica();
      if (typeof initMascaraMoeda === 'function')    initMascaraMoeda();
    }

    function addFornecedor() {
      const current = wrapper.querySelectorAll('.fornecedor-item').length;
      if (current >= MAX_FORNECEDORES) return;

      const idx  = current;
      const html = tpl.replaceAll('__IDX__', idx).replaceAll('__HUMAN__', (idx + 1));
      const temp = document.createElement('div');
      temp.innerHTML = html.trim();
      const node = temp.firstElementChild;
      wrapper.appendChild(node);

      const btnRemove = node.querySelector('.btnRemoveFornecedor');
      if (btnRemove) btnRemove.addEventListener('click', () => { node.remove(); refreshIndices(); });

      refreshIndices();
    }

    rebindAllSelects();
    toggleAddBtn();

    if (btnAdd.dataset.bound !== '1') {
      btnAdd.dataset.bound = '1';
      btnAdd.addEventListener('click', addFornecedor);
    }

    if (typeof initMascaraNumerica === 'function') initMascaraNumerica();
    if (typeof initMascaraMoeda === 'function')    initMascaraMoeda();
  }

  // =========================================================
  // Imagens múltiplas: preview + validação (form)
  // =========================================================
  const IMG_ACCEPT  = ['image/jpeg','image/png','image/webp','image/gif'];
  const IMG_MAX_MB  = 4;
  const IMG_MAX_B   = IMG_MAX_MB * 1024 * 1024;
  const IMG_MAX_QTD = 20;

  function humanSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024*1024) return (bytes/1024).toFixed(1) + ' KB';
    return (bytes/1024/1024).toFixed(1) + ' MB';
  }

  function makePreviewGrid($afterEl) {
    let $pv = $afterEl.next('.imagens-preview');
    if (!$pv.length) {
      $pv = $('<div class="imagens-preview mt-2"></div>');
      $afterEl.after($pv);
    }
    return $pv;
  }

  function renderPreviews($input, files) {
    const $pv = makePreviewGrid($input);
    if (!files || !files.length) { $pv.empty(); return; }
    const row = $('<div class="row g-2"></div>');
    Array.from(files).forEach(f => {
      const url = URL.createObjectURL(f);
      const col = $(`
        <div class="col-6 col-md-3">
          <div class="border rounded p-2 h-100 d-flex flex-column">
            <img src="${url}" alt="preview" class="img-fluid rounded mb-2" />
            <small class="text-muted">${f.name} • ${humanSize(f.size)}</small>
          </div>
        </div>`);
      row.append(col);
    });
    $pv.empty().append(row);
  }

  function validateChosenFiles(files) {
    const problems = [];
    if (!files || !files.length) return problems;
    if (files.length > IMG_MAX_QTD) problems.push(`Você selecionou ${files.length} arquivos. Máximo permitido: ${IMG_MAX_QTD}.`);
    Array.from(files).forEach((f, idx) => {
      if (!IMG_ACCEPT.includes(f.type)) problems.push(`Arquivo #${idx+1} "${f.name}": tipo inválido (${f.type}).`);
      if (f.size > IMG_MAX_B) problems.push(`Arquivo #${idx+1} "${f.name}": muito grande (${humanSize(f.size)}). Máximo ${IMG_MAX_MB}MB.`);
    });
    return problems;
  }

  function initImagensMulti() {
    const input = document.getElementById('imagens');
    if (!input) return;
    if (!input.hasAttribute('multiple')) input.setAttribute('multiple', 'multiple');

    if (input.files && input.files.length) renderPreviews($(input), input.files);

    if (input.dataset.bound === '1') return;
    input.dataset.bound = '1';

    input.addEventListener('change', function () {
      const files = this.files;
      const $inp = $(this);
      $inp.removeClass('is-invalid');
      $inp.siblings('.invalid-feedback.dynamic').remove();

      const errors = validateChosenFiles(files);
      if (errors.length) {
        const $fb = $('<div class="invalid-feedback d-block dynamic"></div>');
        $fb.html(errors.map(e => `<div>${e}</div>`).join(''));
        $inp.after($fb);
        makePreviewGrid($inp).empty();
        return;
      }
      renderPreviews($inp, files);
    });
  }

  // =========================================================
  // Ações do OFFCANVAS (Imagens: tornar principal / excluir)
  // (delegado -> funciona com conteúdo AJAX)
  // =========================================================
  function getCurrentOffcanvasProdId() {
    return $('#offcanvasProdutoView').data('produto-id');
  }

  function ajaxJson(url, method) {
    return $.ajax({
      url,
      method,
      headers: {
        'X-CSRF-TOKEN': CSRF,
        'Accept': 'application/json'
      }
    });
  }

  async function handleTornarPrincipal(url, btn) {
    try {
      if (btn) btn.disabled = true;
      await ajaxJson(url, 'POST');
      toast('success', 'Ok', 'Imagem definida como principal.');
      const pid = getCurrentOffcanvasProdId();
      if (pid) openProdViewOffcanvas(pid);
    } catch (xhr) {
      logServerError('Falha ao tornar principal:', xhr);
      toast('error', 'Erro', 'Não foi possível tornar a imagem principal.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  async function handleExcluirImagem(url, btn) {
    const r = await Swal.fire({
      title: 'Excluir imagem?',
      text: 'Esta ação não pode ser desfeita.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Sim, excluir',
      cancelButtonText: 'Cancelar'
    });
    if (!r.isConfirmed) return;

    try {
      if (btn) btn.disabled = true;
      await ajaxJson(url, 'DELETE');
      toast('success', 'Excluída!', 'Imagem removida com sucesso.');
      const pid = getCurrentOffcanvasProdId();
      if (pid) openProdViewOffcanvas(pid);
    } catch (xhr) {
      logServerError('Falha ao excluir imagem:', xhr);
      toast('error', 'Erro', 'Não foi possível excluir a imagem.');
    } finally {
      if (btn) btn.disabled = false;
    }
  }

  // =========================================================
  // Ações públicas
  // =========================================================
  window.CadProdutos = function CadProdutos() {
    destroyDataTableIfAny();
    loadPartial(ROUTE_CREATE, () => {
      initNcmSelect();
      initFornecedoresModule();
      initImagensMulti();
    });
  };

  window.VoltarProd = function VoltarProd() {
    destroyDataTableIfAny();
    $(CONTAINER_SEL).empty();
    loadedOnce = false;
    loadIndex(true);
  };

  // =========================================================
  // Desativar produto (PATCH)
  // =========================================================
  async function desativarProduto(id, btnEl) {
    const url = replaceId(ROUTE_DESATIVAR_TPL_RAW, id);

    const r = await Swal.fire({
      title: "Desativar produto?",
      text: "Esta ação irá tornar o produto inativo.",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Sim, desativar",
      cancelButtonText: "Cancelar"
    });

    if (!r.isConfirmed) return;

    const oldHtml = btnEl ? btnEl.innerHTML : null;
    if (btnEl) {
      btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
      btnEl.classList.add('disabled');
    }

    $.ajax({
      url,
      method: 'PATCH',
      headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
    })
      .done(() => {
        if ($.fn.DataTable.isDataTable(TABLE_SEL)) {
          const dt = $(TABLE_SEL).DataTable();
          const tr = btnEl ? $(btnEl).closest('tr') : null;
          if (tr && tr.length) dt.row(tr).remove().draw(false);
          else dt.draw(false);
          forcePagingSanity(dt);
        } else if (btnEl) {
          const tr = btnEl.closest('tr');
          if (tr) tr.remove();
        }

        Swal.fire({ icon: 'success', title: 'Produto desativado!', timer: 1200, showConfirmButton: false });
      })
      .fail(xhr => {
        Swal.fire({ icon: 'error', title: 'Erro', text: 'Não foi possível desativar o produto.' });
        logServerError('Falha ao desativar produto:', xhr);
      })
      .always(() => {
        if (btnEl) { btnEl.innerHTML = oldHtml; btnEl.classList.remove('disabled'); }
      });
  }

  // =========================================================
  // Handlers delegados
  // =========================================================
  $(document)
    // Abrir offcanvas
    .on("click", ".link-visualizar-prod, .link-view-prod", function (e) {
      e.preventDefault(); e.stopPropagation();
      const id = $(this).data("id");
      if (!id) return;
      openProdViewOffcanvas(id);
    })

    // Editar (fecha offcanvas antes)
    .on("click", ".link-editar-prod", function (e) {
      e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation();

      hideOffcanvasIfOpen();

      const prodId = $(this).data("id");
      const url = replaceId(ROUTE_EDIT_TPL_RAW, prodId);

      destroyDataTableIfAny();
      loadPartial(url, () => {
        const t = document.getElementById('textoTituloProdView');
        if (t) t.textContent = "Editar - Produtos";

        initNcmSelect();
        initFornecedoresModule();
        initImagensMulti();
      });
    })

    // Desativar
    .on("click", ".link-desativar-prod", function (e) {
      e.preventDefault(); e.stopPropagation();
      const id = $(this).data("id");
      if (!id) return;
      desativarProduto(id, this);
    })

    // Offcanvas: tornar principal
    .on('click', '.js-tornar-principal', function (e) {
      e.preventDefault();
      const url = $(this).data('url');
      if (!url) return;
      handleTornarPrincipal(resolveUrl(url), this);
    })

    // Offcanvas: excluir imagem
    .on('click', '.js-excluir-imagem', function (e) {
      e.preventDefault();
      const url = $(this).data('url');
      if (!url) return;
      handleExcluirImagem(resolveUrl(url), this);
    });

  // =========================================================
  // Envio AJAX do formulário
  // =========================================================
  window.cad_produtos = function (btn) {
    const form = document.getElementById('formProdutos');
    if (!form) { console.error('Form #formProdutos não encontrado.'); return; }

    const selectsForn = form.querySelectorAll('select[id^="fornecedores_"][id$="_fornecedor_id"]');
    const algumSelecionado = Array.from(selectsForn).some(s => s.value && String(s.value).trim() !== '');
    if (!algumSelecionado) {
      toast('warning', 'Atenção', 'Selecione pelo menos 1 fornecedor.');
      return;
    }

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Salvando...';

    const url = form.getAttribute('action') || ROUTE_SAVE;
    const fd  = new FormData(form);

    const $errors = $('#form-errors').empty();
    const $form   = $(form);

    clearFormValidation($form);
    $errors.removeClass('alert alert-warning alert-danger').empty();

    $.ajax({
      url: resolveUrl(url),
      method: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      headers: { 'X-CSRF-TOKEN': CSRF }
    })
      .done(function (resp) {
        if (resp && resp.ok) {
          Swal.fire({ icon: 'success', title: 'Sucesso', text: 'Operação realizada com sucesso!' })
            .then(() => window.VoltarProd());
        } else if (resp && resp.redirect) {
          location.href = resp.redirect;
        } else if (resp && resp.message) {
          toast('error', 'Erro', resp.message);
        } else {
          Swal.fire({ icon: 'success', title: 'Sucesso', text: 'Operação realizada.' })
            .then(() => window.VoltarProd());
        }
      })
      .fail(function (xhr) {
        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
          const errs = xhr.responseJSON.errors;
          const ul = $('<ul class="mb-0"></ul>');
          Object.keys(errs).forEach(function (k) {
            (errs[k] || []).forEach(function (msg) { ul.append(`<li>${msg}</li>`); });
          });
          $errors.addClass('alert alert-warning').html('<strong>Verifique os campos:</strong>').append(ul[0]);
          applyFormErrors($form, errs);
          form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
          toast(
            'error',
            'Erro',
            (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Ocorreu um erro ao salvar.'
          );
          logServerError("Falha ao salvar produto:", xhr);
        }
      })
      .always(function () {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
      });
  };

  // limpa erros ao digitar
  $(document).on('input change', '#formProdutos input, #formProdutos select, #formProdutos textarea', function () {
    const $el = $(this);
    $el.removeClass('is-invalid');
    $el.siblings('.invalid-feedback.dynamic').remove();
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.next('.select2-container').find('.select2-selection').removeClass('is-invalid');
    }
  });

  // =========================================================
  // NCM (Select2)
  // =========================================================
  function initNcmSelect() {
    const $el = $('#ncmprod');
    if (!$el.length) return;

    if (!$.fn.select2) {
      console.warn('Select2 não encontrado. Campo NCM ficará normal.');
      return;
    }

    if ($el.data('select2')) $el.select2('destroy');

    $el.select2({
      theme: 'bootstrap-5',
      placeholder: 'Selecione o NCM',
      allowClear: true,
      width: '100%',
      dropdownParent: $('#retorno_produtos').length ? $('#retorno_produtos') : $(document.body),
      ajax: {
        url: ROUTE_NCM,
        dataType: 'json',
        delay: 250,
        data: function (params) { return { q: params.term || '', page: params.page || 1 }; },
        processResults: function (data, params) {
          params.page = params.page || 1;

          const arr = Array.isArray(data) ? data : (data.results || []);
          const results = arr.map(item => ({
            id: item.id,
            text: item.text || (item.codigo + ' - ' + item.descricao)
          }));

          const more = !!(data.more || (data.pagination && data.pagination.more));
          return { results, pagination: { more } };
        },
        cache: true
      },
      minimumInputLength: 1
    });

    const preId   = $el.data('preselect-id');
    const preText = $el.data('preselect-text');
    if (preId && preText && !$el.find('option[value="'+ preId +'"]').length) {
      const opt = new Option(preText, preId, true, true);
      $el.append(opt).trigger('change');
    }

    if ($el.hasClass('is-invalid')) {
      $el.next('.select2-container').find('.select2-selection').addClass('is-invalid');
    }
  }

  // expõe (pro reload do offcanvas)
  window.openProdViewOffcanvas = openProdViewOffcanvas;

  // =========================================================
  // Auto-load
  // =========================================================
  $(function () {
    ensureOffcanvasInBody();

    destroyDataTableIfAny();
    mountDataTable();
    loadedOnce = true;
  });

})();
