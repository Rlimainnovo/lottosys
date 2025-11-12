(function () {
  'use strict';

  const R = (window.SC_ROUTES && window.SC_ROUTES.chamadoShow) || {};
  if (!R || !R.id) return;

  // ====== helpers base ======
  const $  = (s, root) => (root || document).querySelector(s);
  const $$ = (s, root) => Array.from((root || document).querySelectorAll(s));
  const IS_TECH = !!R.isTech;
  const CSRF =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
    document.querySelector('input[name="_token"]')?.value || '';

  function openOSPrint(url) {
    try {
      const w = window.open(url, '_blank', 'noopener,noreferrer');
      if (!w) alert('Popup bloqueado. Permita popups para imprimir a OS.');
    } catch {
      alert('Não foi possível abrir a impressão da OS.');
    }
  }

  let ITEMS_CACHE = [];
  let selectedProduto = null;
  let saldoAtual = 0;

  const CART = new Map();

  const BUSCA_MIN = 2;
  let suggestBox, lastQuery = '', debounceTimer = null;

  const fmtDT = (v) => {
    if (!v) return '-';
    const d = new Date(v);
    if (Number.isNaN(+d)) return String(v);
    try {
      return new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(d);
    } catch {
      return d.toLocaleString();
    }
  };

  async function guardedFetch(url, opts = {}, onForbidden) {
    const isForm = (opts.body instanceof FormData);
    const init = {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(isForm ? {} : { 'Content-Type': 'application/json' }),
        ...(CSRF ? { 'X-CSRF-TOKEN': CSRF } : {})
      },
      credentials: 'same-origin',
      ...opts
    };
    const resp = await fetch(url, init);
    if (resp.status === 401 || resp.status === 403) {
      onForbidden?.();
      const j = await resp.json().catch(() => null);
      const msg = j?.message || j?.error || 'Sem permissão para executar esta ação.';
      throw new Error(msg);
    }
    return resp;
  }

  function disableAll(els) {
    els.forEach((el) => {
      if (!el) return;
      el.disabled = true;
      el.classList.add('disabled');
      el.setAttribute('aria-disabled', 'true');
    });
  }

  // ====== localização (fixa 4/1 se não houver selects) ======
  const getDepositoId = () => {
    const el = $('#dep_id');
    return Number((el && el.value) ? el.value : '4');
  };
  const getGalpaoId   = () => {
    const el = $('#galp_id');
    return Number((el && el.value) ? el.value : '1');
  };
  const getLocalId    = () => Number($('#loc_id')?.value || '0');

  // ====== permissões no front ======
  if (!IS_TECH) {
    disableAll($$('.js-status'));
    disableAll([$('#btn-finalizar')]);
    $('#frm-item')?.addEventListener('submit', (e) => {
      e.preventDefault();
      alert('Somente técnicos podem adicionar materiais.');
    });
    $('#frm-anexo')?.addEventListener('submit', (e) => {
      e.preventDefault();
      alert('Somente técnicos podem anexar arquivos.');
    });
  }

  // ====== STATUS / FINALIZAR ======
  function bindStatusButtons() {
    $$('.js-status').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const status = btn.dataset.status;
        const obs = prompt(`Observação para mudar status para "${status.replaceAll('_', ' ')}" (opcional):`) || '';
        const fd = new FormData();
        fd.append('status', status);
        if (obs) fd.append('obs', obs);

        try {
          const resp = await guardedFetch(R.status, { method: 'POST', body: fd }, () => disableAll($$('.js-status')));
          const j = await resp.json().catch(() => null);
          if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao mudar status.');
          $('#show-status') && ($('#show-status').textContent = status.replaceAll('_', ' '));
          $('#resumo-status') && ($('#resumo-status').textContent = status.replaceAll('_', ' '));
          alert('Status atualizado!');
        } catch (e) {
          alert(e.message || 'Erro ao mudar status.');
        }
      });
    });

    $('#btn-finalizar')?.addEventListener('click', async () => {
      const obs = prompt('Observação de finalização (opcional):') || '';
      const fd = new FormData();
      if (obs) fd.append('obs', obs);
      try {
        const resp = await guardedFetch(R.finalizar, { method: 'POST', body: fd }, () => disableAll([$('#btn-finalizar')]));
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao finalizar.');
        $('#show-status') && ($('#show-status').textContent = 'finalizado');
        $('#resumo-status') && ($('#resumo-status').textContent = 'finalizado');
        alert('Chamado finalizado!');
      } catch (e) {
        alert(e.message || 'Erro ao finalizar.');
      }
    });
  }

  // ====== COMENTÁRIOS ======
  async function loadComentarios() {
    const ul = $('#lista-comentarios');
    if (!ul) return;
    ul.innerHTML = '<li class="list-group-item text-muted text-center">Carregando…</li>';
    try {
      const resp = await fetch(R.comentarios, { headers: { Accept: 'application/json' } });
      const j = await resp.json();
      const rows = Array.isArray(j?.data) ? j.data : [];
      if (!rows.length) {
        ul.innerHTML = '<li class="list-group-item text-muted text-center">Nenhum comentário.</li>';
        return;
      }
      ul.innerHTML = rows.map((c) => `
        <li class="list-group-item">
          <div class="d-flex justify-content-between">
            <strong>${c.autor || 'Usuário'}</strong>
            <small class="text-muted">${fmtDT(c.created_at)}</small>
          </div>
          <div class="mt-1">${String(c.comentario || '').replace(/\n/g, '<br>')}</div>
          ${c.visivel_cliente ? '<span class="badge bg-info mt-2">Visível ao cliente</span>' : ''}
        </li>
      `).join('');
    } catch {
      ul.innerHTML = '<li class="list-group-item text-danger text-center">Erro ao carregar.</li>';
    }
  }

  function bindComentar() {
    const form = $('#frm-comentario');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(form);
      try {
        const resp = await guardedFetch(R.comentar, { method: 'POST', body: fd }, () => {
          const btn = form.querySelector('button[type="submit"]');
          if (btn) { btn.disabled = true; btn.classList.add('disabled'); }
          form.querySelectorAll('textarea,input,select').forEach(el => el.disabled = true);
        });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao comentar.');
        form.reset();
        await loadComentarios();
      } catch (err) {
        alert(err.message || 'Erro ao comentar.');
      }
    });
  }

  // ====== ITENS / MATERIAIS: lista ======
  async function loadItens() {
    const tbody = $('#tbody-itens');
    if (!tbody) return;
    const COLS = (tbody.closest('table')?.querySelectorAll('thead th').length) || 8;
    tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-muted">Carregando…</td></tr>`;
    try {
      const resp = await fetch(R.itens, { headers: { Accept: 'application/json' } });
      const j = await resp.json();
      const rows = Array.isArray(j?.data) ? j.data : [];
      ITEMS_CACHE = rows;

      if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-muted">Nenhum item.</td></tr>`;
        return;
      }

      tbody.innerHTML = rows.map((x, i) => {
        const lancado = !!x.lancamento_id;
        const canDel  = !!R.itemDel && !lancado;
        const delUrl  = R.itemDel ? R.itemDel.replace('__ITEM_ID__', x.id) : null;

        return `
          <tr data-id="${x.id}" data-lanc="${lancado ? 1 : 0}">
            <td>${i + 1}</td>
            <td>${x.sku ?? '-'}</td>
            <td>${x.produto_nome ?? '-'}</td>
            <td class="text-end">${x.qtd ?? '-'}</td>
            <td>
              ${x.tipo_lancamento ?? '-'}
              ${lancado ? '<span class="badge bg-success ms-1">Lançado</span>' : ''}
            </td>
            <td>${x.observacao ?? '-'}</td>
            <td><small class="text-muted">${fmtDT(x.created_at)}</small></td>
            <td class="text-nowrap">
              ${
                R.itemDel
                  ? `<button type="button" class="btn btn-sm btn-outline-danger btn-del-item"
                             data-url="${delUrl || '#'}" ${canDel ? '' : 'disabled'}>
                       <i class="fa fa-trash"></i>
                     </button>`
                  : '-'
              }
            </td>
          </tr>
        `;
      }).join('');
    } catch {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Erro ao carregar.</td></tr>';
    }
  }

  function bindRemoverItem() {
    const tbody = $('#tbody-itens');
    if (!tbody) return;
    tbody.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-del-item');
      if (!btn) return;

      if (!IS_TECH) { alert('Somente técnicos podem remover materiais.'); return; }

      const tr = btn.closest('tr');
      const lancado = tr?.dataset.lanc === '1';
      if (lancado) { alert('Este item já foi lançado no estoque e não pode ser removido.'); return; }

      const url = btn.dataset.url;
      if (!url || url === '#') { alert('Rota de remoção indisponível.'); return; }

      if (!confirm('Remover este item?')) return;

      try {
        const resp = await guardedFetch(url, { method: 'DELETE' });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || 'Falha ao remover item.');
        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      } catch (err) {
        alert(err.message || 'Erro ao remover item.');
      }
    });
  }

  // ====== Pré-visualização (saldo e “indisponível”) ======
  function ensureIndispPreview() {
    const box = $('#preview_prod');
    if (!box) return;
    if (!$('#prev_indisp')) {
      const row = document.createElement('div');
      row.className = 'd-flex justify-content-between mt-1';
      row.innerHTML = `
        <div class="label">Saldo indisponível</div>
        <div id="prev_indisp" class="saldo-zerado">0</div>
      `;
      box.appendChild(row);
    }
  }

  function renderPreviewClear() {
    selectedProduto = null;
    saldoAtual = 0;
    CART.clear();
    $('#produto_id') && ($('#produto_id').value = '');
    $('#produto_sku') && ($('#produto_sku').value = '');
    $('#prev_sku') && ($('#prev_sku').textContent = '-');
    $('#prev_nome') && ($('#prev_nome').textContent = '-');
    const saldoEl = $('#prev_saldo');
    if (saldoEl) {
      saldoEl.textContent = '0';
      saldoEl.classList.remove('saldo-ok');
      saldoEl.classList.add('saldo-zerado');
    }
    const ind = $('#prev_indisp');
    if (ind) ind.textContent = '0';
    $('#preview_prod') && ($('#preview_prod').hidden = true);
    const ui = $('#box_locais');
    if (ui) ui.remove();
  }

  function updateSaldoVisual(v) {
    const saldoEl = $('#prev_saldo');
    if (!saldoEl) return;
    saldoEl.textContent = String(v);
    saldoEl.classList.toggle('saldo-ok', v > 0);
    saldoEl.classList.toggle('saldo-zerado', !(v > 0));
  }

  function updateIndisponivel() {
    ensureIndispPreview();
    const tipo = $('#tipo_lanc')?.value || 'S';
    const totalSelecionado = Array.from(CART.values()).reduce((acc, it) => acc + (Number(it.qty) || 0), 0);
    const indEl = $('#prev_indisp');
    if (!indEl) return;

    const sumSel = $('#sum_sel');
    if (sumSel) sumSel.textContent = String(totalSelecionado);

    if (tipo !== 'S') {
      indEl.textContent = '0';
      indEl.classList.add('saldo-ok');
      indEl.classList.remove('saldo-zerado');
      const sumFalta = $('#sum_falta');
      if (sumFalta) sumFalta.textContent = '0';
      return;
    }

    const falta = Math.max(0, totalSelecionado - (saldoAtual || 0));
    indEl.textContent = String(falta);
    const sumFalta = $('#sum_falta');
    if (sumFalta) sumFalta.textContent = String(falta);

    if (falta === 0) {
      indEl.classList.add('saldo-ok');
      indEl.classList.remove('saldo-zerado');
    } else {
      indEl.classList.remove('saldo-ok');
      indEl.classList.add('saldo-zerado');
    }

    const totalSpan = $('#loc_total_sel');
    if (totalSpan) totalSpan.textContent = String(totalSelecionado);
  }

  // ====== UI dos LOCAIS (carrinho) ======
  function ensureLocaisUI() {
    if ($('#box_locais')) return $('#box_locais');

    const form = $('#frm-item');
    if (!form) return null;

    const wrap = document.createElement('div');
    wrap.id = 'box_locais';
    wrap.className = 'mb-3';

    wrap.innerHTML = `
      <div class="prod-preview">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="label">Distribuir quantidade por LOCAL (Dep. ${getDepositoId()} · Galpão ${getGalpaoId()})</div>
          <small class="text-muted">Use os botões para ajustar as quantidades</small>
        </div>
        <div id="lista_locais_saldo" class="list-group mb-2"></div>
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <strong>Total selecionado:</strong> <span id="loc_total_sel">0</span>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-light" id="btn_loc_limpar">Limpar</button>
          </div>
        </div>
      </div>
    `;

    const preview = $('#preview_prod');
    if (preview?.parentElement) {
      preview.parentElement.insertBefore(wrap, preview.nextSibling);
    } else {
      form.prepend(wrap);
    }
    bindLocaisUIHandlers();
    return wrap;
  }

  function bindLocaisUIHandlers() {
    $('#btn_loc_limpar')?.addEventListener('click', () => {
      CART.clear();
      $$('#lista_locais_saldo .loc-row input[type="number"]').forEach(inp => inp.value = '0');
      $$('#lista_locais_saldo .loc-row .ck-loc').forEach(ck => (ck.checked = false));
      updateIndisponivel();
    });
  }

  function renderLocaisList(locais) {
    ensureLocaisUI();
    const box = $('#lista_locais_saldo');
    if (!box) return;

    if (!Array.isArray(locais) || !locais.length) {
      box.innerHTML = '<div class="text-muted small">Sem locais com saldo.</div>';
      return;
    }

    box.innerHTML = locais.map(l => {
      const id = Number(l.id);
      const saldo = Number(l.saldo || 0);
      const text = (l.text || `Local ${id}`).replace(/</g,'&lt;').replace(/>/g,'&gt;');
      const checked = CART.has(id) ? 'checked' : '';
      const val = CART.get(id)?.qty ?? 0;
      const okTag = saldo > 0 ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-secondary">0</span>';

      return `
        <div class="list-group-item loc-row d-flex align-items-center justify-content-between" data-id="${id}" data-saldo="${saldo}">
          <div class="d-flex align-items-center gap-2">
            <input class="form-check-input ck-loc" type="checkbox" ${checked} />
            <div>
              <div class="fw-semibold">${text}</div>
              <small class="text-muted">Saldo: ${saldo}</small>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            ${okTag}
            <button type="button" class="btn btn-sm btn-outline-secondary btn-dec" title="Diminuir">−</button>
            <input type="number" class="form-control form-control-sm qty" min="0" step="0.0001" value="${val}" style="width:90px">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-inc" title="Aumentar">+</button>
          </div>
        </div>
      `;
    }).join('');

    $$('.loc-row', box).forEach(row => {
      const id = Number(row.dataset.id);
      const saldo = Number(row.dataset.saldo || '0');
      const ck = $('.ck-loc', row);
      const qty = $('.qty', row);
      const btnInc = $('.btn-inc', row);
      const btnDec = $('.btn-dec', row);

      function sync(emitUpdate = true) {
        const v = Math.max(0, Number(qty.value || '0'));
        qty.value = String(v);
        if (v > 0) {
          ck.checked = true;
          CART.set(id, { id, text: row.querySelector('.fw-semibold')?.textContent || `Local ${id}`, saldo, qty: v });
        } else {
          if (!ck.checked) CART.delete(id);
          else CART.set(id, { id, text: row.querySelector('.fw-semibold')?.textContent || `Local ${id}`, saldo, qty: v });
        }
        if (emitUpdate) updateIndisponivel();
      }

      ck.addEventListener('change', () => {
        if (ck.checked && Number(qty.value || '0') === 0) {
          qty.value = '1';
        }
        sync(true);
      });

      qty.addEventListener('input', () => {
        let v = Number(qty.value || '0');
        if (v > saldo) v = saldo;
        if (v < 0) v = 0;
        qty.value = String(v);
        sync(true);
      });

      btnInc.addEventListener('click', () => {
        let v = Number(qty.value || '0');
        if (v < saldo) v += 1;
        qty.value = String(v);
        sync(true);
      });

      btnDec.addEventListener('click', () => {
        let v = Number(qty.value || '0');
        v = Math.max(0, v - 1);
        qty.value = String(v);
        sync(true);
      });
    });

    updateIndisponivel();
  }

  // ====== carregar saldo + locais ======
  async function carregarSaldoProduto(produtoId, skuOpt) {
    try {
      const url = new URL(R.produtoDisponivel, window.location.origin);
      if (produtoId) url.searchParams.set('produto_id', produtoId);
      else if (skuOpt) url.searchParams.set('sku', skuOpt);

      const dep = getDepositoId();
      const gal = getGalpaoId();
      const loc = getLocalId();
      if (dep) url.searchParams.set('deposito_id', String(dep));
      if (gal) url.searchParams.set('galpao_id', String(gal));
      if (loc) url.searchParams.set('local_id', String(loc));
      url.searchParams.set('include_locais', '1');

      const resp = await guardedFetch(url.toString(), { method: 'GET' });
      const j = await resp.json();
      if (!resp.ok || j?.ok === false) throw new Error(j?.error || 'Falha ao obter saldo.');

      saldoAtual = Number(j.saldo_disponivel || 0);
      updateSaldoVisual(saldoAtual);
      $('#preview_prod') && ($('#preview_prod').hidden = false);
      ensureIndispPreview();

      ensureLocaisUI();
      const locais = Array.isArray(j.locais)
        ? j.locais.map(l => ({ id: l.id, text: l.text, saldo: Number(l.saldo || 0) }))
        : [];

      const keep = new Map();
      locais.forEach(l => {
        const prev = CART.get(Number(l.id));
        keep.set(Number(l.id), { id: Number(l.id), text: l.text, saldo: l.saldo, qty: prev ? prev.qty : 0 });
      });
      CART.clear();
      keep.forEach(v => { if (v.qty > 0) CART.set(v.id, v); });

      renderLocaisList(locais);
      updateIndisponivel();
      return saldoAtual;
    } catch (e) {
      saldoAtual = 0;
      updateSaldoVisual(0);
      ensureIndispPreview();
      updateIndisponivel();
      const ui = $('#box_locais');
      if (ui) ui.remove();
      console.warn(e);
      return 0;
    }
  }

  // ====== Busca de produtos ======
  function ensureSuggestBox() {
    if (suggestBox) return suggestBox;
    suggestBox = document.createElement('div');
    suggestBox.className = 'list-group';
    suggestBox.style.position = 'absolute';
    suggestBox.style.zIndex = '1050';
    suggestBox.style.width = '100%';
    suggestBox.style.maxHeight = '220px';
    suggestBox.style.overflowY = 'auto';
    suggestBox.hidden = true;
    const input = $('#busca_prod');
    input.parentElement.style.position = 'relative';
    input.parentElement.appendChild(suggestBox);

    function closeBox() { suggestBox.hidden = true; }
    document.addEventListener('click', (e) => {
      if (!suggestBox.contains(e.target) && e.target !== input) closeBox();
    });
    input.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeBox(); });

    return suggestBox;
  }

  function bindBuscaProduto() {
    const input = $('#busca_prod');
    if (!input || !R.produtosSelect2 || !R.produtoDisponivel) return;
    const box = ensureSuggestBox();

    input.addEventListener('input', () => {
      const q = input.value.trim();
      if (q.length < BUSCA_MIN) { box.hidden = true; return; }
      if (q === lastQuery) return;
      lastQuery = q;
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(async () => {
        try {
          const url = new URL(R.produtosSelect2, window.location.origin);
          url.searchParams.set('q', q);
          url.searchParams.set('page', '1');
          const resp = await fetch(url, { headers: { Accept: 'application/json' } });
          const j = await resp.json();
          const items = Array.isArray(j?.results) ? j.results : [];
          if (!items.length) {
            box.innerHTML = `<div class="list-group-item text-muted">Nenhum produto encontrado.</div>`;
            box.hidden = false;
            return;
          }
          box.innerHTML = items.map((it) => `
            <button type="button" class="list-group-item list-group-item-action"
                    data-id="${it.id}" data-text="${String(it.text).replace(/"/g,'&quot;')}">
              ${it.text}
            </button>
          `).join('');
          box.hidden = false;

          $$('.list-group-item', box).forEach((btn) => {
            btn.addEventListener('click', async () => {
              const id = Number(btn.getAttribute('data-id') || '0');
              const text = btn.getAttribute('data-text') || '';
              const firstToken = text.split(' - ')[0] || '';
              const skuMaybe = firstToken.trim();

              selectedProduto = { id, sku: skuMaybe, text };
              $('#produto_id') && ($('#produto_id').value = String(id));
              $('#produto_sku') && ($('#produto_sku').value = skuMaybe || '');
              $('#prev_sku') && ($('#prev_sku').textContent = skuMaybe || '-');
              $('#prev_nome') && ($('#prev_nome').textContent = text.replace(/^([^-\s]+)\s*-\s*/, '') || text);

              input.value = text;
              box.hidden = true;

              await carregarSaldoProduto(id, skuMaybe);
            });
          });
        } catch {
          box.innerHTML = `<div class="list-group-item text-danger">Erro ao buscar.</div>`;
          box.hidden = false;
        }
      }, 300);
    });

    $('#btn_limpar_busca')?.addEventListener('click', () => {
      input.value = '';
      lastQuery = '';
      box.hidden = true;
      renderPreviewClear();
    });
  }

  // ====== Cascata Depósito → Galpão → Local (opcional) ======
  async function carregarGalpoes(depositoId) {
    const sel = $('#galp_id');
    const selLoc = $('#loc_id');
    if (!sel || !R.galpoesByDeposito) return;
    sel.innerHTML = '<option value="">Carregando…</option>';
    selLoc && (selLoc.innerHTML = '<option value="">—</option>');
    try {
      const url = R.galpoesByDeposito.replace('__ID__', String(depositoId || 0));
      const resp = await guardedFetch(url, { method: 'GET' });
      const j = await resp.json();
      const list = Array.isArray(j?.results) ? j.results : [];
      if (!list.length) {
        sel.innerHTML = '<option value="">—</option>';
        return;
      }
      sel.innerHTML = list.map(g => `<option value="${g.id}">${g.text}</option>`).join('');
      const first = Number(sel.value || list[0].id || 0);
      if (first) await carregarLocais(first);
    } catch {
      sel.innerHTML = '<option value="">—</option>';
    }
  }

  async function carregarLocais(galpaoId) {
    const sel = $('#loc_id');
    if (!sel || !R.locaisByGalpao) return;
    sel.innerHTML = '<option value="">Carregando…</option>';
    try {
      const url = R.locaisByGalpao.replace('__ID__', String(galpaoId || 0));
      const resp = await guardedFetch(url, { method: 'GET' });
      const j = await resp.json();
      const list = Array.isArray(j?.results) ? j.results : [];
      if (!list.length) {
        sel.innerHTML = '<option value="">—</option>';
        return;
      }
      sel.innerHTML = list.map(l => `<option value="${l.id}">${l.text}</option>`).join('');
    } catch {
      sel.innerHTML = '<option value="">—</option>';
    }
  }

  function bindCascataLocalizacao() {
    const dep = $('#dep_id');
    const gal = $('#galp_id');
    const loc = $('#loc_id');

    if (dep) dep.addEventListener('change', async () => {
      await carregarGalpoes(getDepositoId());
      if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      updateIndisponivel();
    });
    if (gal) gal.addEventListener('change', async () => {
      await carregarLocais(getGalpaoId());
      if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      updateIndisponivel();
    });
    if (loc) loc.addEventListener('change', async () => {
      if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      updateIndisponivel();
    });
  }

  // ====== Botão "Adicionar selecionados" ======
  function bindAdicionarSelecionados() {
    const btn = $('#btn-add-selecionados');
    if (!btn) return;

    btn.addEventListener('click', async () => {
      if (!IS_TECH) { alert('Somente técnicos podem adicionar materiais.'); return; }
      if (!selectedProduto?.id) { alert('Selecione um produto primeiro.'); return; }

      const itens = Array.from(CART.values())
        .filter(x => Number(x.qty) > 0)
        .map(x => ({ local_id: Number(x.id), qtd: Number(x.qty) }));

      if (!itens.length) { alert('Selecione alguma quantidade em pelo menos um local.'); return; }

      for (const it of itens) {
        const ref = CART.get(it.local_id);
        if (ref && it.qtd > (Number(ref.saldo) || 0)) {
          alert(`Quantidade no local ${it.local_id} excede o saldo (${ref.saldo}).`);
          return;
        }
      }

      const payload = {
        produto_id: selectedProduto.id,
        sku: selectedProduto.sku || undefined,
        tipo: ($('#tipo_lanc')?.value || 'S').toUpperCase(),
        deposito_id: getDepositoId(),
        galpao_id: getGalpaoId(),
        autoriza: $('#autoriza')?.checked ? 1 : 0,
        observacao: ($('input[name="observacao"]')?.value || '').trim(),
        locais: itens
      };

      const oldHTML = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processando...';

      try {
        const resp = await guardedFetch(R.itemAdd, {
          method: 'POST',
          body: JSON.stringify(payload)
        });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao adicionar materiais.');

        alert(`Itens adicionados: ${Array.isArray(j?.itens) ? j.itens.length : itens.length}`);
        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);

        CART.clear();
        $$('#lista_locais_saldo .loc-row input.qty').forEach(inp => inp.value = '0');
        $$('#lista_locais_saldo .loc-row .ck-loc').forEach(ck => (ck.checked = false));
        updateIndisponivel();
      } catch (e) {
        alert(e.message || 'Erro ao adicionar materiais.');
      } finally {
        btn.disabled = false;
        btn.innerHTML = oldHTML;
      }
    });
  }

  // ====== Fallback (submit do form) ======
  function bindAddItem() {
    const form = $('#frm-item');
    if (!form) return;

    function validaQtdVSSaldoFallback() {
      const tipo = $('#tipo_lanc')?.value || 'S';
      const qtd  = Number($('#qtd_lanc')?.value || '0');
      const totalCarrinho = Array.from(CART.values()).reduce((acc, it) => acc + (Number(it.qty) || 0), 0);
      const efetivo = totalCarrinho > 0 ? totalCarrinho : qtd;
      if (tipo === 'S' && selectedProduto && efetivo > saldoAtual + 1e-9) {
        alert(`Quantidade solicitada (${efetivo}) excede o disponível (${saldoAtual}) no Depósito ${getDepositoId()}.`);
        return false;
      }
      return true;
    }

    function exigeLocalParaSaidaFallback() {
      const temCarrinho = Array.from(CART.values()).some(x => Number(x.qty) > 0);
      if (temCarrinho) return true;
      const tipo = $('#tipo_lanc')?.value || 'S';
      if (tipo !== 'S') return true;
      const loc = getLocalId();
      if (!loc) {
        alert('Para lançar Saída (S), selecione um Local.');
        return false;
      }
      return true;
    }

    $('#tipo_lanc')?.addEventListener('change', () => { updateIndisponivel(); });
    $('#qtd_lanc')?.addEventListener('input', updateIndisponivel);
    $('#dep_id')?.addEventListener('change', updateIndisponivel);
    $('#galp_id')?.addEventListener('change', updateIndisponivel);
    $('#loc_id')?.addEventListener('change', updateIndisponivel);

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!IS_TECH) { alert('Somente técnicos podem adicionar materiais.'); return; }
      if (!selectedProduto?.id) { alert('Selecione um produto na busca antes de lançar.'); return; }
      if (!validaQtdVSSaldoFallback() || !exigeLocalParaSaidaFallback()) return;

      const tipo = ($('#tipo_lanc')?.value || 'S').toUpperCase();
      const dep = getDepositoId();
      const gal = getGalpaoId();
      const loc = getLocalId() || 0;

      const fd = new FormData(form);
      fd.set('produto_id', String(selectedProduto.id));
      fd.set('tipo_lancamento', tipo);
      fd.set('deposito_id', String(dep));
      fd.set('galpao_id', String(gal));
      if (loc) fd.set('local_id', String(loc));

      try {
        const resp = await guardedFetch(R.itemAdd, { method: 'POST', body: fd }, () => {
          disableAll([form.querySelector('button[type="submit"]')]);
          form.querySelectorAll('input,select,textarea').forEach((el) => (el.disabled = true));
        });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao adicionar item.');
        form.reset();
        $('#busca_prod') && $('#busca_prod').focus();
        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
        updateIndisponivel();
      } catch (err) {
        alert(err.message || 'Erro ao adicionar item.');
      }
    });
  }

  // ====== LANÇAR ESTOQUE ======
  function bindLancarEstoque() {
    const btn = $('#btn-lancar-estoque');
    if (!btn || !R.itemLancar) return;
    btn.addEventListener('click', async () => {
      if (!IS_TECH) { alert('Somente técnicos podem lançar no estoque.'); return; }

      let ids = $$('.ck-item:checked').map(el => Number(el.dataset.id));
      if (!ids.length) {
        ids = ITEMS_CACHE.filter(x => !x.lancamento_id && String(x.autoriza) === '1').map(x => Number(x.id));
      }
      if (!ids.length) { alert('Nenhum item pendente/autorizado para lançar.'); return; }
      if (!confirm(`Lançar no estoque ${ids.length} item(ns)?`)) return;

      const fd = new FormData();
      ids.forEach(id => fd.append('item_ids[]', id));

      try {
        const resp = await guardedFetch(R.itemLancar, { method: 'POST', body: fd });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) {
          const msg = j?.error || j?.message || 'Falha ao lançar no estoque.';
          throw new Error(msg);
        }
        const okCount  = Array.isArray(j?.lançados) ? j.lançados.length : (Array.isArray(j?.lancados) ? j.lancados.length : 0);
        const errCount = Array.isArray(j?.erros) ? j.erros.length : 0;
        alert(`Lançados: ${okCount}` + (errCount ? ` | Erros: ${errCount}` : ''));
        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      } catch (e) {
        alert(e.message || 'Erro ao lançar no estoque.');
      }
    });
  }

  // ====== ANEXOS ======
  async function loadAnexos() {
    const ul = $('#lista-anexos');
    if (!ul) return;
    ul.innerHTML = '<li class="list-group-item text-muted text-center">Carregando…</li>';

    try {
      const resp = await guardedFetch(R.anexos, { method: 'GET' });
      const j = await resp.json().catch(() => ({}));
      const raw = (j && j.data) ?? [];
      const rows = Array.isArray(raw) ? raw : Object.values(raw);

      if (!rows.length) {
        ul.innerHTML = '<li class="list-group-item text-muted text-center">Nenhum anexo.</li>';
        return;
      }

      const html = rows.map(a => {
        const tipo = (a.tipo || 'ARQ').toString().toUpperCase();
        const desc = a.descricao || 'Sem descrição';
        let arq  = (a.arquivo || '').toString().trim();
        if (arq) arq = arq.replace(/^public\//, 'storage/').replace(/^\/+/, '');
        const href = arq ? `/<span class="__fix__"></span>${arq}`.replace('/<span class="__fix__"></span>', '/') : '';

        return `
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div><strong>${tipo}</strong> — ${desc}</div>
              <small class="text-muted">${fmtDT(a.created_at)}</small>
            </div>
            ${arq ? `<a class="btn btn-sm btn-outline-secondary" href="${href}" target="_blank" rel="noopener">
                       <i class="fa fa-download"></i> Abrir
                     </a>` : ''}
          </li>
        `;
      }).join('');

      ul.innerHTML = html;
    } catch (e) {
      console.error('[ANEXOS] erro:', e);
      ul.innerHTML = '<li class="list-group-item text-danger text-center">Erro ao carregar.</li>';
    }
  }

  function bindAddAnexo() {
    const form = $('#frm-anexo');
    if (!form) return;
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!IS_TECH) { alert('Somente técnicos podem anexar arquivos.'); return; }
      const fd = new FormData(form);
      try {
        const resp = await guardedFetch(R.anexar, { method: 'POST', body: fd }, () => {
          disableAll([form.querySelector('button[type="submit"]')]);
          form.querySelectorAll('input,select').forEach((el) => (el.disabled = true));
        });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao anexar.');
        form.reset();
        await loadAnexos();
      } catch (err) {
        alert(err.message || 'Erro ao anexar.');
      }
    });
  }

  // ====== GERAR OS (com impressão imediata) ======
  function bindGerarOS() {
    const btn = document.querySelector('.js-gerar-os');
    if (!btn || !R.gerarOS) return;

    const osActions = document.getElementById('os-actions');

    btn.addEventListener('click', async () => {
      if (!IS_TECH) { alert('Somente técnicos podem gerar OS.'); return; }

      const obs = prompt('Observação para a OS (opcional):') || '';
      const fd = new FormData();
      if (obs) fd.append('obs', obs);

      const old = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Gerando...';

      try {
        const resp = await guardedFetch(R.gerarOS, { method: 'POST', body: fd }, () => { btn.disabled = true; });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao gerar OS.');

        // Atualiza status visual
        const statusTxt = 'convertido';
        const badge = document.getElementById('show-status');
        const resumo = document.getElementById('resumo-status');
        if (badge)  badge.textContent  = statusTxt.replaceAll('_', ' ');
        if (resumo) resumo.textContent = statusTxt.replaceAll('_', ' ');

        // Mostra info
        const osInfo = document.getElementById('os-info');
        if (osInfo) {
          osInfo.style.display = '';
          osInfo.innerHTML = j.already
            ? `<span class="text-warning"><i class="fa fa-info-circle"></i> OS já existia.</span> ${j.os_numero ? `Nº <strong>${j.os_numero}</strong>` : ''}`
            : `<span class="text-success"><i class="fa fa-check-circle"></i> OS gerada!</span> ${j.os_numero ? `Nº <strong>${j.os_numero}</strong>` : ''}`;
        }

        // URL de impressão: j.print_url OU template local (R.printTmpl + j.os_id)
        const printUrl =
          j.print_url ||
          (R.printTmpl && j.os_id ? String(R.printTmpl).replace('__ID__', j.os_id) : '');

        // Troca botão por "Imprimir OS"
        if (osActions && printUrl) {
          const btnPrint = document.createElement('a');
          btnPrint.className = 'btn btn-sm btn-outline-primary';
          btnPrint.href = printUrl;
          btnPrint.target = '_blank';
          btnPrint.rel = 'noopener';
          btnPrint.innerHTML = `<i class="fa fa-print"></i> Imprimir OS ${j.os_numero ? `<span class="text-monospace">(${j.os_numero})</span>` : ''}`;
          btn.replaceWith(btnPrint);
        } else {
          // desabilita botão original para evitar duplicatas
          btn.classList.remove('btn-outline-warning');
          btn.classList.add('btn-outline-secondary');
          btn.innerHTML = j.os_numero
            ? `<i class="fa fa-file-invoice"></i> OS gerada (${j.os_numero})`
            : `<i class="fa fa-file-invoice"></i> OS gerada`;
          btn.disabled = true;
        }

        // Abre a impressão automaticamente (quando houver URL)
        if (printUrl) {
          openOSPrint(printUrl);
        } else {
          alert('OS gerada, mas o link de impressão não foi informado.');
        }

        alert(j.already ? 'Já havia uma OS para este chamado.' : 'OS gerada com sucesso!');
      } catch (e) {
        alert(e.message || 'Erro ao gerar OS.');
        btn.disabled = false;
        btn.innerHTML = old;
      }
    });
  }

  // ====== boot ======
  document.addEventListener('DOMContentLoaded', async () => {
    bindStatusButtons();

    if (typeof bindComentar === 'function') bindComentar();
    await loadComentarios();

    bindCascataLocalizacao();
    const depIni = $('#dep_id') ? getDepositoId() : 4;
    if ($('#dep_id') && depIni) {
      await carregarGalpoes(depIni);
    }

    bindBuscaProduto();

    bindAdicionarSelecionados();
    bindAddItem();               // fallback
    await loadItens();
    bindRemoverItem();

    bindLancarEstoque();

    bindAddAnexo();
    await loadAnexos();

    // gerar OS + impressão
    bindGerarOS();
  });
})();
