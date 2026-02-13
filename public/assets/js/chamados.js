/* global $, bootstrap, window, document */
(function () {
  "use strict";

  // =========================
  // ROTAS / CONFIG
  // =========================
  const R = (window.SC_ROUTES && window.SC_ROUTES.chamados) || {};

  // elementos que podem existir só dentro da modal/página
  const elOp = document.getElementById('f_operador_id');
  const elLoc = document.getElementById('f_operador_local_id');
  const elMaq = document.getElementById('f_equipamentos');

  const RS = {
    index: R.index || '',
    lista: R.lista || '',
    show: R.show || '',
    store: R.store || '',

    // data-driven
    tiposCategorias: R.tiposCategorias || '',
    tiposListar: R.tiposListar || '',

    // APIs Gecko
    s2Operadores: R.s2Operadores || (elOp && elOp.dataset ? elOp.dataset.url : ''),
    s2Locais: R.s2Locais || (elLoc && elLoc.dataset ? elLoc.dataset.url : ''),
    s2Maquinas: R.s2Maquinas || (elMaq && elMaq.dataset ? elMaq.dataset.url : ''),

    // encadeamentos (estoque)
    galpoesByDeposito: R.galpoesByDeposito || '',
    locaisByGalpao: R.locaisByGalpao || '',
  };

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  // =========================
  // HELPERS
  // =========================
  const fmtDateTime = (v) => {
    if (!v) return '';
    const d = new Date(v);
    if (Number.isNaN(+d)) return '';
    try {
      return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short'
      }).format(d);
    } catch {
      return d.toLocaleString();
    }
  };

  function ensureSelect2(sel, opts, $parent) {
    if (!window.jQuery || !$.fn || !$.fn.select2) return false;
    const base = Object.assign({
      width: '100%',
      theme: 'bootstrap-5',
      allowClear: true,
      minimumInputLength: 0,
      placeholder: '— selecione —',
      dropdownParent: $parent && $parent.length ? $parent : $(document.body),
      language: {
        inputTooShort: () => 'Digite para pesquisar',
        noResults: () => 'Sem resultados'
      }
    }, opts || {});
    const $el = $(sel);
    if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
    $el.select2(base);
    return true;
  }

  // força a 1ª busca vazia quando o dropdown do Select2 abre
  function primeOnOpen($sel) {
    $sel.off('select2:open.prime').on('select2:open.prime', function () {
      const $inp = $('.select2-container--open .select2-search__field');
      $inp.trigger('input').focus();
    });
  }

  async function fetchJSON(url, init = {}) {
    const headers = Object.assign({
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    }, (init.headers || {}));
    // só seta Content-Type JSON se estiver mandando body explícito
    if (init.body && !headers['Content-Type']) {
      headers['Content-Type'] = 'application/json';
    }
    if (CSRF) headers['X-CSRF-TOKEN'] = CSRF;

    const resp = await fetch(url, Object.assign({}, init, { headers }));
    let json = null;
    try { json = await resp.json(); } catch (_) { }
    if (!resp.ok) {
      const msg = (json && (json.error || json.message)) || `HTTP ${resp.status}`;
      throw new Error(msg);
    }
    return json ?? {};
  }
  
  function showSuccessAlert(message) {
    const text = message || 'Criado com sucesso.';
    if (window.Swal && typeof window.Swal.fire === 'function') {
      window.Swal.fire({
        icon: 'success',
        title: text,
        timer: 2200,
        showConfirmButton: false
      });
      return;
    }
    if (typeof window.swal === 'function') {
      window.swal(text, '', 'success');
      return;
    }
    alert(text);
  }
  

  async function fillSelectPlain(el, url, params = {}) {
    if (!el || !url) return;
    try {
      const qs = new URLSearchParams(params);
      const full = url + (qs.toString() ? ('?' + qs.toString()) : '');
      const json = await fetchJSON(full, { method: 'GET' });
      const list = Array.isArray(json) ? json : (json.results || []);
      const options = list.map(r => {
        const id = r.id ?? r.value ?? r.key ?? '';
        const text = r.text ?? r.nome ?? r.label ?? String(id);
        const extra = r.extra ? ` data-extra="${encodeURIComponent(JSON.stringify(r.extra))}"` : '';
        return id ? `<option value="${id}"${extra}>${text}</option>` : '';
      }).join('');
      el.innerHTML = `<option value="">— selecione —</option>` + options;
      el.disabled = false;
    } catch (e) {
      console.warn('[Chamados] Falha ao carregar', url, e);
      el.innerHTML = `<option value="">—</option>`;
      el.disabled = true;
    }
  }

  // ===========================================================
  // LISTA (index)
  // ===========================================================
  let DT = null;

  function bootLista() {
    if (!window.jQuery || !$.fn.DataTable) return;
    if (!$('#tb-chamados').length || !RS.lista) return;

    function params() {
      return {
        status: $('#f-status').val() || '',
        prioridade: $('#f-prioridade').val() || '',
        tipo: $('#f-tipo').val() || '',
        q: $('#f-q').val() || ''
      };
    }

    const STATUS_BADGE = {
      aberto: 'primary',
      em_andamento: 'info',
      aguardando_peca: 'warning',
      aguardando_aprovacao: 'info',
      qa: 'secondary',
      convertido: 'secondary',
      finalizado: 'success',
      cancelado: 'danger',
    };
    const STATUS_LABEL = {
      aberto: 'Aberto',
      em_andamento: 'Em andamento',
      aguardando_peca: 'Aguard. peça',
      aguardando_aprovacao: 'Aguard. aprovação',
      qa: 'QA',
      convertido: 'Convertido',
      finalizado: 'Finalizado',
      cancelado: 'Cancelado',
    };

    DT = $('#tb-chamados').DataTable({
      ajax: { url: RS.lista, data: (d) => Object.assign(d, params()) },
      serverSide: false,
      processing: true,
      searching: false,
      // back-end já ordena por created_at DESC + id DESC, mas deixei aqui
      order: [[0, 'desc']], // coluna do número do chamado
      pageLength: 25,
      columns: [
        {
          data: 'numero_chamado',
          render: (v, _, row) => {
            const href = RS.show ? RS.show.replace('__ID__', row.id) : `${location.origin}/supplychain/chamados/${row.id}`;
            return `<a href="${href}" class="js-load">${v || '-'}</a>`;
          }
        },
        // categoria e tipo já vêm normalizados no controller em $r['categoria'] e $r['tipo']
        { data: 'categoria', defaultContent: '-' },
        { data: 'tipo', defaultContent: '-' },
        { data: 'operador_nome', defaultContent: '-' },
        { data: 'operador_local_nome', defaultContent: '-' },
        // no PHP o campo se chama "equipamento"
        { data: 'equipamento', defaultContent: '-' },
        {
          data: 'data_abertura',
          render: (v, _, row) => {
            // se a controller mandar já formatado (abertura_dt), prioriza
            if (row.abertura_dt) return row.abertura_dt;
            return fmtDateTime(v || row.created_at);
          },
          defaultContent: '-'
        },
        {
          data: 'status',
          render: (val) => {
            if (!val) return '-';
            const cls = STATUS_BADGE[val] || 'secondary';
            const txt = STATUS_LABEL[val] || val;
            if (val === 'em_andamento') {
              return `<span class="badge badge-status is-em-andamento bg-${cls}">${txt}</span>`;
            }
            return `<span class="badge badge-status rounded-pill bg-${cls}">${txt}</span>`;
          },
          defaultContent: '-'
        },
        {
          data: null,
          orderable: false,
          searchable: false,
          render: (_, __, row) => {
            const hrefBase = RS.show
              ? RS.show.replace('__ID__', row.id)
              : `${location.origin}/supplychain/chamados/${row.id}`;

            const hrefComentarios = `${hrefBase}#tab-comentarios`;

            // quantidade de comentários novos p/ o usuário logado
            const unread = row.comentarios_unread || 0;
            const badge = unread > 0
              ? `<span class="badge rounded-pill bg-danger ms-1" title="${unread} comentário(s) novo(s)">
           ${unread}
         </span>`
              : '';

            return `<div class="btn-group btn-group-sm">
              <a class="btn btn-outline-primary" href="${hrefBase}" title="Ver chamado">
                <i class="fa fa-eye"></i>
              </a>
              <a class="btn btn-outline-secondary" href="${hrefComentarios}" title="Comentários">
                <i class="fa fa-comments"></i>${badge}
              </a>
            </div>`;
          }
        }
      ],
      dom: 'Bfrtip',
      buttons: ($.fn.dataTable.Buttons
        ? [
          { extend: 'excel', title: 'Chamados' },
          { extend: 'csv', title: 'Chamados' },
          { extend: 'print', title: 'Chamados' }
        ]
        : []),
      language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json' }
    });

    //['#f-status', '#f-tipo'].forEach(sel => {
    ['#f-status', '#f-prioridade', '#f-tipo'].forEach(sel => {
      $(sel).on('change', () => DT.ajax.reload());
    });
    //$('#f-q').on('keyup', (e) => { if (e.key === 'Enter') DT.ajax.reload(); });
    $('#f-q').on('input', () => DT.ajax.reload());

    window.addEventListener('resize', () => {
      try { DT.columns.adjust(); } catch (_) { }
    }, { passive: true });
  }

  // ===========================================================
  // CREATE (modal / página) — DATA-DRIVEN
  // ===========================================================
  function bootCreateModal() {
    // funciona tanto com modal quanto com página normal
    const mdl = document.getElementById('mdlChamado') || document.body;
    if (!$('#frm-chamado').length) return;

    const $mdl = $(mdl);
    const form = $('#frm-chamado');

    let currentFlags = { exige_pecas: false, exige_operador: false, exige_local: false, exige_equipamentos: false };
    let submitting = false;
    let autoSetLocal = false; // flag para não disparar limpeza de equipamentos em mudanças automáticas

    // refs
    const catSel = document.getElementById('f_categoria');
    const tipoSel = document.getElementById('f_tipo');
    const boxExt = document.getElementById('box-ext');
    const boxEnd = document.getElementById('box-endereco');
    const boxMat = document.getElementById('box-materiais');
    const depSel = document.getElementById('f_dep');
    const galpSel = document.getElementById('f_galp');
    const localSel = document.getElementById('f_local');

    // Materiais (linhas dinâmicas)
    const tbody = $('#tblItens tbody');
    function ensureEmptyRow() {
      if (!tbody.find('tr[data-row]').length) $('#rowEmpty').show();
      else $('#rowEmpty').hide();
    }
    ensureEmptyRow();
    
    function normalizeCategory(value) {
      return (value || '')
        .toString()
        .normalize('NFD')
        .replace(/\p{Diacritic}/gu, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
    }

    function isOperationalCategory(value) {
      return normalizeCategory(value) === 'operacional';
    }

    function updateDepositoState() {
      const canUse = isOperationalCategory(catSel?.value);
      if (!depSel) return;

      depSel.disabled = !canUse;

      if (!canUse) {
        depSel.value = '';
        if (galpSel) {
          galpSel.innerHTML = `<option value="">— selecione —</option>`;
          galpSel.disabled = true;
        }
        if (localSel) {
          localSel.innerHTML = `<option value="">— selecione —</option>`;
          localSel.disabled = true;
        }
      }
    }
    

    function applyFlagsUI() {
      // Sempre mostrar Operador / Local / Equipamentos
      if (boxExt) boxExt.style.display = '';

      // NUNCA obrigar esses campos (OPCIONAIS para todos os tipos)
      $('#f_operador_id').prop('required', false);
      $('#f_operador_local_id').prop('required', false);
      $('#f_equipamentos').prop('required', false);

      // Usa apenas exige_pecas para Endereçamento / Materiais
      const onPecas = !!currentFlags.exige_pecas;
      if (boxEnd) boxEnd.style.display = onPecas ? '' : 'none';
      if (boxMat) boxMat.style.display = onPecas ? '' : 'none';

      if (!onPecas) {
        if (depSel) depSel.value = '';
        if (galpSel) {
          galpSel.innerHTML = `<option value="">— selecione —</option>`;
          galpSel.disabled = true;
        }
        if (localSel) {
          localSel.innerHTML = `<option value="">— selecione —</option>`;
          localSel.disabled = true;
        }
      }
      
       updateDepositoState();
       
    }

    // ===== reset completo do formulário de novo chamado =====
    function resetChamadoForm() {
      // reset HTML padrão
      if (form && form[0]) {
        form[0].reset();
      }

      // limpa selects Select2
      $('#f_operador_id').val(null).trigger('change');
      $('#f_operador_local_id').val(null).trigger('change');
      $('#f_operador_local_nome').val('');
      $('#f_equipamentos').val(null).trigger('change');

      // limpa categoria/tipo
      if (catSel) catSel.value = '';
      if (tipoSel) {
        tipoSel.innerHTML = '<option value="">— selecione —</option>';
      }

      // limpa Depósito / Galpão / Local
      if (depSel) depSel.value = '';
      if (galpSel) {
        galpSel.innerHTML = `<option value="">— selecione —</option>`;
        galpSel.disabled = true;
      }
      if (localSel) {
        localSel.innerHTML = `<option value="">— selecione —</option>`;
        localSel.disabled = true;
      }

      // zera flags e reaplica UI
      currentFlags = {
        exige_pecas: false,
        exige_operador: false,
        exige_local: false,
        exige_equipamentos: false,
      };
      applyFlagsUI();

      // limpa itens de materiais da tabela
      if (tbody && tbody.length) {
        tbody.find('tr[data-row]').remove();
        ensureEmptyRow();
      }
    }

    // init básico (tanto em modal aberto quanto em página carregada)
    async function initOnce() {
      // categorias
      if (RS.tiposCategorias && catSel && !catSel.dataset.loaded) {
        catSel.dataset.loaded = '1';
        await fillSelectPlain(catSel, RS.tiposCategorias);
      }

      // -------- Operador --------
      ensureSelect2('#f_operador_id', {
        ajax: {
          url: RS.s2Operadores,
          dataType: 'json',
          delay: 300,
          data: p => ({ q: p.term || '' }),
          processResults: d => ({ results: d.results || [] })
        }
      }, $mdl);
      primeOnOpen($('#f_operador_id'));

      // -------- Local do Operador --------
      ensureSelect2('#f_operador_local_id', {
        ajax: {
          delay: 300,
          cache: false,
          transport: function (params, success, failure) {
            const term = params?.data?.term || '';
            const opId = $('#f_operador_id').val();
            const data = { q: term, _: Date.now() };
            if (opId) data.operador_id = opId;
            $.ajax({ url: RS.s2Locais, dataType: 'json', data, success, error: failure });
          },
          processResults: data => ({ results: data.results || [] })
        }
      }, $mdl);
      primeOnOpen($('#f_operador_local_id'));

      // guardar nome do local selecionado no hidden
      $('#f_operador_local_id')
        .off('select2:select.setname')
        .on('select2:select.setname', function (e) {
          const nome = (e.params && e.params.data && e.params.data.text) ? e.params.data.text : '';
          $('#f_operador_local_nome').val(nome);
        })
        .off('change.s2equip')
        .on('change.s2equip', function () {
          // se foi alteração programática (vinda do equipamento), não faz nada
          if (autoSetLocal) return;

          // se o usuário limpou o local, limpamos nome e equipamentos
          const val = $(this).val();
          if (!val) {
            $('#f_operador_local_nome').val('');
            $('#f_equipamentos').val(null).trigger('change');
          }
        });

      // -------- Equipamentos --------
      if (RS.s2Maquinas) {
        const $eq = $('#f_equipamentos');
        if ($eq.hasClass('select2-hidden-accessible')) $eq.select2('destroy');

        $eq.select2({
          theme: 'bootstrap-5',
          width: '100%',
          multiple: true,
          closeOnSelect: false,
          allowClear: true,
          placeholder: '— selecione —',
          minimumInputLength: 0,
          dropdownParent: $mdl,
          language: {
            inputTooShort: () => 'Digite para pesquisar',
            noResults: () => 'Sem resultados',
            searching: () => 'Buscando…'
          },
          ajax: {
            delay: 300,
            cache: false,
            transport: function (params, success, failure) {
              const term = params?.data?.term || '';
              const idLocal = $('#f_operador_local_id').val();
              const data = { q: term, _: Date.now() };
              if (idLocal) data.id_local = idLocal;
              $.ajax({ url: RS.s2Maquinas, dataType: 'json', data, success, error: failure });
            },
            processResults: (data) => {
              const list = Array.isArray(data) ? data : (data?.results || []);
              return {
                results: list.map(r => ({
                  id: String(r.id ?? r.value ?? r.numero ?? ''),
                  text: String(r.text ?? r.nome ?? r.descricao ?? ''),
                  extra: r.extra || null
                })).filter(r => r.id)
              };
            }
          },
          templateResult: (i) => i.text,
          templateSelection: (i) => i.text?.length > 60 ? (i.text.slice(0, 60) + '…') : i.text,
          escapeMarkup: (m) => m
        });
        primeOnOpen($eq);

        // Auto-preencher OPERADOR + LOCAL ao selecionar equipamento
        $eq.off('select2:select.autofill').on('select2:select.autofill', function (e) {
          const data = e.params && e.params.data ? e.params.data : null;
          if (!data || !data.extra) return;

          const extra = data.extra;
          const opId = extra.operador_id || '';
          const opNome = extra.operador_nome || '';
          const idLocal = extra.id_local || '';
          const $op = $('#f_operador_id');
          const $loc = $('#f_operador_local_id');

          // 1) Preencher OPERADOR (sem mexer em equipamentos)
          if (opId) {
            let found = false;
            $op.find('option').each(function () {
              if (String($(this).val()) === String(opId)) {
                found = true;
                return false;
              }
            });

            if (!found) {
              const opt = new Option(opNome || `Operador #${opId}`, opId, false, false);
              $op.append(opt);
            }

            $op.val(String(opId)).trigger('change.select2');
          }

          // 2) Preencher LOCAL do operador
          if (opId && idLocal && RS.s2Locais) {
            $.ajax({
              url: RS.s2Locais,
              dataType: 'json',
              data: { operador_id: opId, q: '' },
              success: function (resp) {
                const lista = Array.isArray(resp) ? resp : (resp.results || []);
                $loc.empty().append('<option value=""></option>');

                let selectedText = '';

                lista.forEach(r => {
                  const lid = r.id ?? r.value ?? r.id_local;
                  const ltext = r.text ?? r.nome ?? r.nome_local ?? '';
                  if (!lid) return;

                  const isSel = String(lid) === String(idLocal);
                  const opt = new Option(ltext, lid, isSel, isSel);
                  $loc.append(opt);

                  if (isSel) selectedText = ltext;
                });

                // marcar local sem disparar limpeza de equipamentos
                autoSetLocal = true;
                $loc.val(String(idLocal)).trigger('change.select2');
                autoSetLocal = false;

                if (selectedText) {
                  $('#f_operador_local_nome').val(selectedText);
                }
              },
              error: function () {
                console.warn('[Chamados] Não foi possível carregar locais para operador', opId);
              }
            });
          }
        });
      }

      // mudou o OPERADOR → limpa local (mas não mexe em equipamentos)
      $('#f_operador_id')
        .off('change.s2loc')
        .on('change.s2loc', function () {
          $('#f_operador_local_id').val(null).trigger('change.select2');
          $('#f_operador_local_nome').val('');
        });
    }

    // se for modal, inicializa ao abrir; se for página, ao carregar
    if (mdl !== document.body) {
      mdl.addEventListener('shown.bs.modal', initOnce, { once: true });
      // sempre que FECHAR a modal, limpa o formulário
      mdl.addEventListener('hidden.bs.modal', function () {
        resetChamadoForm();
      });
    } else {
      initOnce();
    }

        applyFlagsUI();
        
    // ===== eventos de UI/flags =====
    catSel?.addEventListener('change', async function () {
      const categoria = this.value || '';
      await fillSelectPlain(tipoSel, RS.tiposListar, categoria ? { categoria } : {});
      currentFlags.exige_pecas = false;
      applyFlagsUI();
    });

    tipoSel?.addEventListener('change', function () {
      const opt = this.options[this.selectedIndex];
      let extra = {};
      try {
        extra = (opt && opt.dataset && opt.dataset.extra)
          ? JSON.parse(decodeURIComponent(opt.dataset.extra))
          : {};
      } catch (e) { console.warn('[Chamados] extra inválido:', e); }
      currentFlags = {
        exige_pecas: !!extra.exige_pecas,
        exige_operador: !!extra.exige_operador,
        exige_local: !!extra.exige_local,
        exige_equipamentos: !!extra.exige_equipamentos,
      };
      applyFlagsUI();
    });

    // (estoque) Encadeamento Depósito→Galpão→Local
    $('#f_dep').on('change', async function () {
      const id = this.value || '';
      if (!RS.galpoesByDeposito || !galpSel || !localSel) return;
      galpSel.disabled = true; galpSel.innerHTML = `<option value="">Carregando…</option>`;
      localSel.disabled = true; localSel.innerHTML = `<option value="">— selecione —</option>`;
      if (!id) {
        galpSel.disabled = true;
        galpSel.innerHTML = `<option value="">— selecione —</option>`;
        return;
      }
      try {
        const url = RS.galpoesByDeposito.replace('__ID__', id);
        const arr = await fetchJSON(url, { method: 'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">— selecione —</option>']
          .concat((list || []).map(g => `<option value="${g.id}">${g.text || g.nome || g.descricao || g.galpao}</option>`))
          .join('');
        galpSel.disabled = false;
        galpSel.innerHTML = opts;
      } catch (_) {
        galpSel.disabled = true;
        galpSel.innerHTML = `<option value="">— selecione —</option>`;
      }
    });

    $('#f_galp').on('change', async function () {
      const id = this.value || '';
      if (!RS.locaisByGalpao || !localSel) return;
      localSel.disabled = true;
      localSel.innerHTML = `<option value="">Carregando…</option>`;
      if (!id) {
        localSel.disabled = true;
        localSel.innerHTML = `<option value="">— selecione —</option>`;
        return;
      }
      try {
        const url = RS.locaisByGalpao.replace('__ID__', id);
        const arr = await fetchJSON(url, { method: 'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">— selecione —</option>']
          .concat((list || []).map(l => `<option value="${l.id}">${l.text || (l.local ?? '')}</option>`))
          .join('');
        localSel.disabled = false;
        localSel.innerHTML = opts;
      } catch (_) {
        localSel.disabled = true;
        localSel.innerHTML = `<option value="">— selecione —</option>`;
      }
    });

    $('#btnAddItem').on('click', function () {
      const idx = tbody.find('tr[data-row]').length;
      const optsDepositos = (depSel
        ? Array.from(depSel.options).map(o => o.value ? `<option value="${o.value}">${o.text}</option>` : '').join('')
        : '');
      const row = `
      <tr data-row>
        <td><input type="number" min="1" class="form-control form-control-sm" name="itens[${idx}][produto_id]" required></td>
        <td><input type="text" class="form-control form-control-sm" name="itens[${idx}][unidade]" placeholder="UN" maxlength="10"></td>
        <td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" name="itens[${idx}][qtd]" required></td>
        <td><select class="form-select form-select-sm i-dep"  name="itens[${idx}][origem_deposito_id]"><option value="">—</option>${optsDepositos}</select></td>
        <td><select class="form-select form-select-sm i-galp" name="itens[${idx}][origem_galpao_id]" disabled><option value="">—</option></select></td>
        <td><select class="form-select form-select-sm i-local" name="itens[${idx}][origem_local_id]"  disabled><option value="">—</option></select></td>
        <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger btnDel"><i class="fa fa-trash"></i></button></td>
      </tr>`;
      tbody.append(row);
      ensureEmptyRow();
    });

    tbody.on('change', '.i-dep', async function () {
      const $tr = $(this).closest('tr');
      const dep = this.value || '';
      const $g = $tr.find('.i-galp');
      const $l = $tr.find('.i-local');
      $g.prop('disabled', true).html('<option value="">Carregando…</option>');
      $l.prop('disabled', true).html('<option value="">—</option>');
      if (!dep || !RS.galpoesByDeposito) {
        $g.prop('disabled', true).html('<option value="">—</option>');
        return;
      }
      try {
        const url = RS.galpoesByDeposito.replace('__ID__', dep);
        const arr = await fetchJSON(url, { method: 'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">—</option>']
          .concat((list || []).map(g => `<option value="${g.id}">${g.text || g.nome || g.descricao || g.galpao}</option>`))
          .join('');
        $g.prop('disabled', false).html(opts);
      } catch (_) {
        $g.prop('disabled', true).html('<option value="">—</option>');
      }
    });

    tbody.on('change', '.i-galp', async function () {
      const $tr = $(this).closest('tr');
      const galp = this.value || '';
      const $l = $tr.find('.i-local');
      $l.prop('disabled', true).html('<option value="">Carregando…</option>');
      if (!galp || !RS.locaisByGalpao) {
        $l.prop('disabled', true).html('<option value="">—</option>');
        return;
      }
      try {
        const url = RS.locaisByGalpao.replace('__ID__', galp);
        const arr = await fetchJSON(url, { method: 'GET' });
        const list = Array.isArray(arr) ? arr : (arr.results || []);
        const opts = ['<option value="">—</option>']
          .concat((list || []).map(l => `<option value="${l.id}">${l.text || (l.local ?? '')}</option>`))
          .join('');
        $l.prop('disabled', false).html(opts);
      } catch (_) {
        $l.prop('disabled', true).html('<option value="">—</option>');
      }
    });

    tbody.on('click', '.btnDel', function () {
      $(this).closest('tr').remove();
      ensureEmptyRow();
    });

    // Submit
    form.on('submit', async (e) => {
      e.preventDefault();
      if (submitting) return;
      submitting = true;

      // Operador / Local / Equipamentos são sempre OPCIONAIS agora

      //if (currentFlags.exige_pecas && !$('#f_dep').val()) {
      if (currentFlags.exige_pecas && depSel && !depSel.disabled && !$('#f_dep').val()) {
        submitting = false;
        alert('Selecione o Depósito.');
        return;
      }
      if (currentFlags.exige_pecas && !$('#tblItens tbody tr[data-row]').length) {
        if (!confirm('Nenhum material foi adicionado. Continuar mesmo assim?')) {
          submitting = false;
          return;
        }
      }

      const fd = new FormData(form[0]);
      // envia equipamentos[] conforme controller espera
      ($('#f_equipamentos').val() || []).forEach(v => fd.append('equipamentos[]', v));

      try {
        const resp = await fetch(RS.store, {
          method: 'POST',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF || ''
          },
          body: fd
        });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || (j && j.ok === false)) {
          throw new Error(j?.error || j?.message || 'Erro ao salvar.');
        }

        // limpa o form ANTES de fechar a modal
        resetChamadoForm();

        const modalEl = document.getElementById('mdlChamado');
        if (modalEl) {
          const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
          bsModal.hide();
        }
        showSuccessAlert('Chamado criado com sucesso.');
        if (DT) DT.ajax.reload(null, false);
      } catch (err) {
        alert(err.message || 'Falha na comunicação.');
      } finally {
        submitting = false;
      }
    });
  }

  // =========================
  // BOOT
  // =========================
  document.addEventListener('DOMContentLoaded', function () {
    try { bootLista(); } catch (e) { console.warn('[Chamados] bootLista:', e); }
    try { bootCreateModal(); } catch (e) { console.warn('[Chamados] bootCreateModal:', e); }
  });
})();
