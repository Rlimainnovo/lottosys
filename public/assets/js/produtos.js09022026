/* global $, window, document, location, Swal, bootstrap */
;(function () {
  "use strict";

  // ---------- Seletores & Rotas ----------
  const CONTAINER_SEL = "#retorno_prods";
  const TAB_BTN_SEL   = "#produtos-pill-tab";
  const TABLE_SEL     = "#produtos";

  // Rotas vindas do Blade (aninhadas em window.SC_ROUTES.produtos)
  const R  = window.SC_ROUTES || {};
  const RP = (R && R.produtos) || {};

  // Mapeamento com fallback para chaves antigas (não quebra projetos legados)
  const ROUTE_INDEX_RAW   = RP.index      || R.produtosIndex  || "supplychain/produtos_index";
  const ROUTE_CREATE_RAW  = RP.create     || R.produtosCreate || "supplychain/produtos_cad";
  const ROUTE_STATUS_RAW  = RP.status     || R.produtosStatus || "supplychain/delete_produtos"; // (legado - toggle)
  const ROUTE_VIEW_RAW    = RP.viewTpl    || window.routeViewProd   || (R.produtosView || "/supplychain/produtos/__ID__/view");
  const ROUTE_EDIT_RAW    = RP.editarTpl  || window.routeEditarProd || (R.produtosEdit || "/supplychain/produtos/__ID__/edit");
  const ROUTE_DESATIVAR_RAW = RP.desativarTpl || R.produtosDesativar || "/supplychain/produtos/__ID__/desativar";

  // (opcional) disponível, caso precise em outro lugar do app
  const ROUTE_FORN_FETCH_RAW = "/supplychain/pegar_fornecedor";

  const CSRF = document.querySelector('meta[name="csrf-token"]')
    ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    : '';

  // ---------- Utils ----------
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

  function logServerError(prefix, xhr) {
    const snippet = (xhr && xhr.responseText) ? String(xhr.responseText).slice(0, 400) : '';
    console.error(prefix, xhr?.status, xhr?.statusText, snippet);
  }

  const ROUTE_INDEX      = resolveUrl(ROUTE_INDEX_RAW);
  const ROUTE_CREATE     = resolveUrl(ROUTE_CREATE_RAW);
  const ROUTE_STATUS     = resolveUrl(ROUTE_STATUS_RAW);
  const ROUTE_FORN_FETCH = resolveUrl(ROUTE_FORN_FETCH_RAW);
  const ROUTE_DESATIVAR  = resolveUrl(ROUTE_DESATIVAR_RAW);

  // ---------- Estado local ----------
  let table = null;
  let loadedOnce = false;

  // ---------- OFFCANVAS ----------
  function ensureOffcanvas() {
    let el = document.getElementById('offcanvasProdView');
    if (el) {
      if (el.parentElement !== document.body) document.body.appendChild(el);
      return;
    }
    const html = `
      <div class="offcanvas offcanvas-end" id="offcanvasProdView" tabindex="-1"
           aria-labelledby="offcanvasProdLabel" data-bs-scroll="true" data-bs-backdrop="true">
        <div class="offcanvas-header">
          <h5 class="offcanvas-title" id="offcanvasProdLabel">Detalhes do Produto</h5>
          <button class="btn-close" type="button" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body custom-input custom-scrollbar" id="offcanvasProdBody">
          <div class="p-3 text-muted">Selecione um produto…</div>
        </div>
      </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
  }

  async function openProdViewOffcanvas(id) {
    ensureOffcanvas();
    const $body = $('#offcanvasProdBody');
    $body.html(`
      <div class="p-3 d-flex align-items-center gap-2">
        <div class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></div>
        <span>Carregando…</span>
      </div>`);
    const base = replaceId(ROUTE_VIEW_RAW, id);
    const finalUrl = base.includes('?') ? (base + '&partial=1') : (base + '?partial=1');
    try {
      const html = await $.get(finalUrl);
      $body.html(html);
    } catch (err) {
      logServerError('Falha ao carregar visualização:', err);
      $body.html('<div class="p-3 text-danger">Falha ao carregar os dados do produto.</div>');
    }
    const el = document.getElementById('offcanvasProdView');
    bootstrap.Offcanvas.getOrCreateInstance(el).show();
  }

  // ---------- DataTable helpers ----------
  function computeExportColumns($table) {
    const idx = [];
    $table.find("thead th").each(function (i) {
      if (!$(this).hasClass("no-export")) idx.push(i);
    });
    return idx;
  }

  function mountDataTable() {
    const $t = $(TABLE_SEL);
    if (!$t.length) return;
    if ($.fn.DataTable.isDataTable(TABLE_SEL)) {
      table = $t.DataTable();
      return;
    }

    const exportCols = computeExportColumns($t);
    const actionsIdx = $t.find("thead th.no-export").index();

    const columnDefs = [{ targets: [0, 1, 2, 3, 4], className: "text-start" }];
    if (actionsIdx >= 0) columnDefs.push({ targets: actionsIdx, orderable: false });

    table = $t.DataTable({
      columnDefs,
      order: [[0, "desc"]],
      scrollCollapse: true,
      searching: true,
      pageLength: 30,
      responsive: false,
      lengthMenu: [10, 20, 30, 50, 100],
      autoWidth: false,
      layout: {
        topStart: {
          buttons: [
            { extend: "csv",   className: "btn btn-outline-primary", title: "Relatorio Produtos", exportOptions: { columns: exportCols } },
            { extend: "excel", className: "btn btn-outline-primary", title: "Relatorio Produtos", exportOptions: { columns: exportCols } }
          ]
        },
        topEnd: { search: { placeholder: "Pesquisar..." } }
      }
    });
  }

  // ---------- Loads ----------
  function loadIndex(force = false) {
    if (!force && loadedOnce) return;
    const $c = $(CONTAINER_SEL);
    $c.html('<div class="p-3 text-center">Carregando produtos…</div>');
    $.get(ROUTE_INDEX)
      .done(html => {
        $c.html(html);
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
    $.get(url)
      .done(html => {
        $c.html(html);
        if (typeof afterLoad === 'function') afterLoad();
      })
      .fail(xhr => {
        $c.html('<div class="alert alert-danger m-3">Erro ao carregar conteúdo.</div>');
        logServerError("Falha ao carregar parcial:", xhr);
      });
  }

  // ---------- Helpers de Validação (AJAX 422) ----------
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
        const $feedback = $('<div class="invalid-feedback d-block dynamic"></div>').text(messages[0] || 'Campo inválido.');
        if ($field.closest('.input-group').length) $field.closest('.input-group').after($feedback);
        else $field.after($feedback);
      }
    });
  }

  // ---------- MÓDULO: até 3 fornecedores ----------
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
            nome: d.nome || '', cnpj: d.cnpj || '', endereco: d.endereco || '',
            bairro: d.bairro || '', telefone: d.telefone || ''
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
    }

    function bindSelect(selectEl) {
      if (!selectEl) return;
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

        item.querySelectorAll('[id]').forEach(el => { el.id = el.id.replace(/fornecedores_\d+_/g, `fornecedores_${i}_`); });
        item.querySelectorAll('[name]').forEach(el => { el.name = el.name.replace(/fornecedores\[\d+\]/g, `fornecedores[${i}]`); });
        item.querySelectorAll('label[for]').forEach(lab => { lab.htmlFor = lab.htmlFor.replace(/fornecedores_\d+_/g, `fornecedores_${i}_`); });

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
      if (btnRemove) {
        btnRemove.addEventListener('click', () => { node.remove(); refreshIndices(); });
      }

      rebindAllSelects();
      refreshIndices();
    }

    rebindAllSelects();
    toggleAddBtn();
    btnAdd.addEventListener('click', addFornecedor);

    if (typeof initMascaraNumerica === 'function') initMascaraNumerica();
    if (typeof initMascaraMoeda === 'function')    initMascaraMoeda();
  }

  // ---------- Imagens múltiplas: preview + validação ----------
  const IMG_ACCEPT = ['image/jpeg','image/png','image/webp','image/gif'];
  const IMG_MAX_MB = 4;
  const IMG_MAX_B  = IMG_MAX_MB * 1024 * 1024;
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
    const input = document.getElementById('imagens'); // name="imagens[]"
    if (!input) return;
    if (!input.hasAttribute('multiple')) input.setAttribute('multiple', 'multiple');

    if (input.files && input.files.length) renderPreviews($(input), input.files);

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

  // ---------- Ações públicas ----------
  window.CadProdutos = function CadProdutos() {
    loadPartial(ROUTE_CREATE, () => {
      initNcmSelect();
      initFornecedoresModule();
      initImagensMulti();
    });
  };

  window.VoltarProd = function VoltarProd() {
    if ($.fn.DataTable.isDataTable(TABLE_SEL)) $(TABLE_SEL).DataTable().destroy();
    $(CONTAINER_SEL).empty();
    loadedOnce = false;
    loadIndex(true);
  };

  // ---------- Desativar produto (apenas inativar e remover da tabela) ----------
  async function desativarProduto(id, btnEl) {
    const url = replaceId(ROUTE_DESATIVAR, id);

    // Confirmação
    const r = await Swal.fire({
      title: "Desativar produto?",
      text: "Esta ação irá tornar o produto inativo (não aparecerá mais na lista).",
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#d33",
      cancelButtonColor: "#3085d6",
      confirmButtonText: "Sim, desativar",
      cancelButtonText: "Cancelar"
    });

    if (!r.isConfirmed) return;

    // Loading no ícone (opcional)
    const oldHtml = btnEl ? btnEl.innerHTML : null;
    if (btnEl) { btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>'; btnEl.classList.add('disabled'); }

    $.ajax({
      url,
      method: 'PATCH',
      headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }
    })
      .done(() => {
        // Remove linha da tabela
        if ($.fn.DataTable.isDataTable(TABLE_SEL)) {
          const dt = $(TABLE_SEL).DataTable();
          const tr = btnEl ? $(btnEl).closest('tr') : null;
          if (tr && tr.length) dt.row(tr).remove().draw(false);
          else dt.draw(false);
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

  // ---------- Handlers delegados ----------
  $(document)
    .on("click", TAB_BTN_SEL, function () { loadIndex(); })

    // VISUALIZAR
    .on("click", ".link-visualizar-prod, .link-view-prod", function (e) {
      e.preventDefault(); e.stopPropagation();
      const id = $(this).data("id");
      if (!id) return;
      openProdViewOffcanvas(id);
    })

    // EDITAR
    .on("click", ".link-editar-prod", function (e) {
      e.preventDefault(); e.stopPropagation(); e.stopImmediatePropagation();

      // Fecha + remove o offcanvas, se existir
      const ocEl = document.getElementById('offcanvasProdView');
      if (ocEl) {
        try {
          const inst = bootstrap.Offcanvas.getInstance(ocEl) || bootstrap.Offcanvas.getOrCreateInstance(ocEl);
          inst.hide();
        } catch (_) {}
        if (ocEl.classList.contains('show')) ocEl.addEventListener('hidden.bs.offcanvas', () => ocEl.remove(), { once: true });
        else ocEl.remove();
      }

      // Carrega a tela de edição
      const prodId = $(this).data("id");
      const url = replaceId(ROUTE_EDIT_RAW, prodId);
      loadPartial(url, () => {
        $("#textoTituloProdView").text("Editar - Produtos");
        initNcmSelect();
        initFornecedoresModule();
        initImagensMulti();
      });
    })

    // DESATIVAR (ícone de lixeira)
    .on("click", ".link-desativar-prod", function (e) {
      e.preventDefault(); e.stopPropagation();
      const id = $(this).data("id");
      if (!id) return;
      desativarProduto(id, this);
    })

    // (LEGADO) toggle via switch — se ainda existir no HTML
    .on("click", ".toggle-status-prod", function () {
      const el = this;
      const id = $(el).data("id");
      const ativo = el.checked ? 1 : 2;
      const texto = el.checked ? "Ativo" : "Inativo";

      Swal.fire({
        title: "Você tem certeza?",
        text: `Este Produto ficará ${texto}.`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#16C7F9",
        cancelButtonColor: "#FC4438",
        confirmButtonText: `Sim, ${texto}`
      }).then((result) => {
        if (!result.isConfirmed) { el.checked = !el.checked; return; }
        $.ajax({
          type: "GET",
          url: ROUTE_STATUS,
          data: { id, status: ativo },
          headers: { "X-CSRF-TOKEN": CSRF }
        })
          .done(() => {
            Swal.fire({ title: "Sucesso!", icon: "success", timer: 1000, showConfirmButton: false });
          })
          .fail((xhr) => {
            el.checked = !el.checked;
            Swal.fire({ title: "Erro!", text: "Ocorreu um erro ao salvar os dados.", icon: "error", showConfirmButton: true });
            logServerError("Falha toggle status:", xhr);
          });
      });
    });

  // ---------- Envio AJAX do formulário ----------
  window.cad_produtos = function (btn) {
    const form = document.getElementById('formProdutos');
    if (!form) { console.error('Form #formProdutos não encontrado.'); return; }

    // pelo menos 1 fornecedor selecionado
    const selectsForn = form.querySelectorAll('select[id^="fornecedores_"][id$="_fornecedor_id"]');
    const algumSelecionado = Array.from(selectsForn).some(s => s.value && String(s.value).trim() !== '');
    if (!algumSelecionado) {
      Swal.fire({ icon: 'warning', title: 'Atenção', text: 'Selecione pelo menos 1 fornecedor.' });
      return;
    }

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = 'Salvando...';

    const url = form.getAttribute('action') || '/supplychain/create_produtos';
    const fd  = new FormData(form);

    const $errors = $('#form-errors').empty();
    const $form   = $(form);

    clearFormValidation($form);
    $errors.removeClass('alert alert-warning alert-danger').empty();

    $.ajax({
      url: url,
      method: 'POST', // PUT vai via _method no FormData (Laravel spoofing)
      data: fd,
      processData: false,
      contentType: false,
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || '' }
    })
      .done(function (resp) {
        if (resp && resp.ok) {
          Swal.fire({ icon: 'success', title: 'Sucesso', text: 'Operação realizada com sucesso!' })
            .then(() => VoltarProd());
        } else if (resp && resp.redirect) {
          location.href = resp.redirect;
        } else if (resp && resp.message) {
          Swal.fire({ icon: 'error', title: 'Erro', text: resp.message });
        } else {
          Swal.fire({ icon: 'success', title: 'Sucesso', text: 'Operação realizada.' })
            .then(() => VoltarProd());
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
          Swal.fire({
            icon: 'error',
            title: 'Erro',
            text: (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Ocorreu um erro ao salvar.'
          });
          logServerError("Falha ao salvar produto:", xhr);
        }
      })
      .always(function () {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
      });
  };

  // remove marcação quando o usuário altera o campo (inclui Select2)
  $(document).on('input change', '#formProdutos input, #formProdutos select, #formProdutos textarea', function () {
    const $el = $(this);
    $el.removeClass('is-invalid');
    $el.siblings('.invalid-feedback.dynamic').remove();
    if ($el.hasClass('select2-hidden-accessible')) {
      $el.next('.select2-container').find('.select2-selection').removeClass('is-invalid');
    }
  });

  // ---------- NCM (Select2) ----------
  function initNcmSelect() {
    const $el = $('#ncmprod');
    if (!$el.length) return;

    if (!$.fn.select2) {
      console.warn('Select2 não encontrado. O campo NCM funcionará como <select> normal.');
      return;
    }

    if ($el.data('select2')) $el.select2('destroy');

    const NCM_URL = (window.SC_ROUTES && window.SC_ROUTES.ncmSearch) || '/supplychain/ncm/list';

    $el.select2({
      theme: 'bootstrap-5',
      placeholder: 'Selecione o NCM',
      allowClear: true,
      width: '100%',
      ajax: {
        url: NCM_URL,
        dataType: 'json',
        delay: 250,
        data: function (params) { return { q: params.term || '', page: params.page || 1 }; },
        processResults: function (data, params) {
          params.page = params.page || 1;
          const results = Array.isArray(data)
            ? data.map(item => ({ id: item.id, text: (item.text || (item.codigo + ' - ' + item.descricao)) }))
            : (data.results || []).map(item => ({ id: item.id, text: item.text || (item.codigo + ' - ' + item.descricao) }));
          const more = !!(data.more || (data.pagination && data.pagination.more));
          return { results, pagination: { more } };
        },
        cache: true
      },
      minimumInputLength: 1
    });

    if ($el.hasClass('is-invalid')) {
      $el.next('.select2-container').find('.select2-selection').addClass('is-invalid');
    }

    const preId   = $el.data('preselect-id');
    const preText = $el.data('preselect-text');
    if (preId && preText && !$el.find('option[value="'+ preId +'"]').length) {
      const opt = new Option(preText, preId, true, true);
      $el.append(opt).trigger('change');
    }

    const pre = (window.__NCM_PRESELECT__ || null);
    if (pre && pre.id && pre.text && !$el.find('option[value="'+ pre.id +'"]').length) {
      const opt = new Option(pre.text, pre.id, true, true);
      $el.append(opt).trigger('change');
    }
  }

  // expõe para uso externo se precisar
  window.openProdViewOffcanvas = openProdViewOffcanvas;

})();
