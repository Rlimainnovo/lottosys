(function () {
  'use strict';

  const R = (window.SC_ROUTES && window.SC_ROUTES.chamadoShow) || {};
  if (!R || !R.id) return;

  // ====== helpers base ======
  const $ = (s, root) => (root || document).querySelector(s);
  const $$ = (s, root) => Array.from((root || document).querySelectorAll(s));

  const IS_TECH = !!R.isTech;
  const CSRF =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
    document.querySelector('input[name="_token"]')?.value ||
    '';

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function openOSPrint(url) {
    try {
      const w = window.open(url, '_blank', 'noopener,noreferrer');
      if (!w) alert('Popup bloqueado. Permita popups para imprimir a OS.');
    } catch {
      alert('Não foi possível abrir a impressão da OS.');
    }
  }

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
    const isForm = opts.body instanceof FormData;

    const init = {
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(isForm ? {} : { 'Content-Type': 'application/json' }),
        ...(CSRF ? { 'X-CSRF-TOKEN': CSRF } : {}),
      },
      credentials: 'same-origin',
      ...opts,
    };

    const resp = await fetch(url, init);

    if (resp.status === 401 || resp.status === 403) {
      onForbidden?.();

      let msg = 'Sem permissão para executar esta ação.';
      const ct = resp.headers.get('content-type') || '';
      if (ct.includes('application/json')) {
        const j = await resp.json().catch(() => null);
        msg = j?.message || j?.error || msg;
      } else {
        const t = await resp.text().catch(() => '');
        if (t && t.length < 200) msg = t;
      }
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

  // ===========================================================
  // GETTERS (compatível com seu show.blade)
  // ===========================================================
  function getHiddenVal(name) {
    return document.querySelector(`input[name="${name}"]`)?.value || '';
  }

  // ✅ Lê primeiro do SELECT, depois hidden, depois R.*
  function getDepositoId() {
    const sel = $('#sel_deposito');
    const vSel = sel ? String(sel.value || '').trim() : '';
    if (vSel) return Number(vSel);

    const v = getHiddenVal('deposito_id');
    if (v) return Number(v);

    if (R.depositoId) return Number(R.depositoId);
    return 1;
  }

  function getGalpaoId() {
    const sel = $('#sel_galpao');
    const vSel = sel ? String(sel.value || '').trim() : '';
    if (vSel) return Number(vSel);

    const v = getHiddenVal('galpao_id');
    if (v) return Number(v);

    if (R.galpaoId) return Number(R.galpaoId);
    return 1;
  }

  const getTipoLanc = () => {
    const v = (getHiddenVal('tipo_lancamento') || 'S').toUpperCase();
    return v || 'S';
  };

  // ===========================================================
  // ESTADOS / CACHE
  // ===========================================================
  let ITEMS_CACHE = [];
  let selectedProduto = null;
  let saldoAtual = 0;

  // Carrinho de locais: Map<local_id, {id, text, saldo, qty}>
  const CART = new Map();

  // Cache de noteiros (IDs únicos)
  let NOTEIROS_CACHE = [];

  // IDs únicos que já foram usados em itens do chamado
  const USED_NOTEIROS = new Set();

  const BUSCA_MIN = 2;
  let suggestBox = null;
  let lastQuery = '';
  let debounceTimer = null;

  // ===========================================================
  // ✅ CARREGAR DEPÓSITOS E GALPÕES DINAMICAMENTE
  // ===========================================================

  /**
   * Carrega lista de depósitos do backend
   */
  async function carregarDepositos() {
    const selDeposito = $('#sel_deposito');
    if (!selDeposito) return;

    try {
      const url = R.depositos;
      if (!url) {
        console.error('Rota de depósitos não configurada');
        selDeposito.innerHTML = '<option value="">Rota não configurada</option>';
        return;
      }

      const resp = await guardedFetch(url);
      const data = await resp.json();

      if (!data.ok || !data.depositos) {
        console.error('Erro ao carregar depósitos:', data);
        selDeposito.innerHTML = '<option value="">Erro ao carregar</option>';
        return;
      }

      // Limpa e popula o select
      selDeposito.innerHTML = '';
      
      if (data.depositos.length === 0) {
        selDeposito.innerHTML = '<option value="">Nenhum depósito disponível</option>';
        return;
      }

      // Adiciona opções
      data.depositos.forEach(dep => {
        const option = document.createElement('option');
        option.value = dep.id;
        option.textContent = dep.nome;
        selDeposito.appendChild(option);
      });

      // Seleciona o primeiro por padrão
      if (data.depositos.length > 0) {
        selDeposito.value = data.depositos[0].id;
        // Dispara o evento change para carregar os galpões
        selDeposito.dispatchEvent(new Event('change'));
      }

    } catch (err) {
      console.error('Erro ao buscar depósitos:', err);
      selDeposito.innerHTML = '<option value="">Erro ao carregar depósitos</option>';
    }
  }

  /**
   * Carrega lista de galpões filtrados por depósito
   */
  async function carregarGalpoes(depositoId) {
    const selGalpao = $('#sel_galpao');
    if (!selGalpao) return;

    // Limpa o select
    selGalpao.innerHTML = '<option value="">Carregando...</option>';
    selGalpao.disabled = true;

    if (!depositoId) {
      selGalpao.innerHTML = '<option value="">Selecione um depósito</option>';
      selGalpao.disabled = false;
      return;
    }

    try {
      const url = R.galpoes + '?deposito_id=' + depositoId;
      if (!url) {
        console.error('Rota de galpões não configurada');
        selGalpao.innerHTML = '<option value="">Rota não configurada</option>';
        selGalpao.disabled = false;
        return;
      }

      const resp = await guardedFetch(url);
      const data = await resp.json();

      if (!data.ok || !data.galpoes) {
        console.error('Erro ao carregar galpões:', data);
        selGalpao.innerHTML = '<option value="">Erro ao carregar galpões</option>';
        selGalpao.disabled = false;
        return;
      }

      // Limpa e popula
      selGalpao.innerHTML = '';

      if (data.galpoes.length === 0) {
        selGalpao.innerHTML = '<option value="">Nenhum galpão neste depósito</option>';
        selGalpao.disabled = false;
        return;
      }

      // Adiciona opções
      data.galpoes.forEach(gal => {
        const option = document.createElement('option');
        option.value = gal.id;
        option.textContent = gal.nome;
        selGalpao.appendChild(option);
      });

      // Seleciona o primeiro
      if (data.galpoes.length > 0) {
        selGalpao.value = data.galpoes[0].id;
        selGalpao.dispatchEvent(new Event('change'));
      }

      selGalpao.disabled = false;

    } catch (err) {
      console.error('Erro ao buscar galpões:', err);
      selGalpao.innerHTML = '<option value="">Erro ao carregar galpões</option>';
      selGalpao.disabled = false;
    }
  }

  // ===========================================================
  // ✅ SINCRONIZAÇÃO Depósito/Galpão + hidden inputs
  // ===========================================================
  function setHiddenDepGal(dep, gal) {
    const depHidden = $('#deposito_id');
    const galHidden = $('#galpao_id');
    if (depHidden) depHidden.value = String(dep);
    if (galHidden) galHidden.value = String(gal);
  }

  function syncDepositoGalpaoUI() {
    const depSel = $('#sel_deposito');
    const galSel = $('#sel_galpao');
    
    if (!depSel || !galSel) return;

    // Quando o depósito mudar, carrega os galpões
    depSel.addEventListener('change', function() {
      const depositoId = Number(this.value || 0);
      
      if (!depositoId) {
        galSel.innerHTML = '<option value="">Selecione um depósito</option>';
        galSel.disabled = true;
        return;
      }

      // Carrega galpões do depósito selecionado
      carregarGalpoes(depositoId);
    });

    // Quando o galpão mudar, atualiza tudo
    galSel.addEventListener('change', function() {
      const depositoId = Number(depSel.value || 0);
      const galpaoId = Number(this.value || 0);

      if (!depositoId || !galpaoId) return;

      // Atualiza hidden inputs
      setHiddenDepGal(depositoId, galpaoId);

      // Atualiza rota runtime
      if (window.SC_ROUTES?.chamadoShow) {
        window.SC_ROUTES.chamadoShow.depositoId = depositoId;
        window.SC_ROUTES.chamadoShow.galpaoId = galpaoId;
      }

      // Se já tem produto selecionado, recarrega o saldo
      if (selectedProduto?.id) {
        CART.clear();
        clearLocaisUI();
        clearNoteirosUI();
        carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      } else {
        updateIndisponivel();
      }
    });

    // Carrega depósitos na inicialização
    carregarDepositos();
  }

  // ===========================================================
  // PERMISSÕES
  // ===========================================================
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

  // ===========================================================
  // STATUS UI
  // ===========================================================
  const STATUS_BADGE = {
    aguardando_peca: 'warning',
    aguardando_aprovacao: 'info',
    em_andamento: 'info',
    finalizado: 'success',
    cancelado: 'danger',
    aberto: 'primary',
  };
  const STATUS_LABEL = {
    aberto: 'Aberto',
    em_andamento: 'Em andamento',
    aguardando_peca: 'Aguard. peça',
    aguardando_aprovacao: 'Aguard. aprovação',
    finalizado: 'Finalizado',
    cancelado: 'Cancelado',
  };

  function prettify(s) {
    return STATUS_LABEL[s] || String(s || '').replaceAll('_', ' ');
  }

  function removeStartButton() {
    const btnStart = document.querySelector('.js-status[data-status="em_andamento"]');
    if (btnStart) btnStart.remove();
  }

  function hideAllStatusButtons() {
    const header = document.querySelector('.card.mb-3 .card-body');
    const group = header ? header.querySelector('.btn-group') : null;
    if (group) group.remove();
  }

  function applyBadge(el, status) {
    if (!el) return;
    const cls = STATUS_BADGE[status] || 'secondary';
    el.className = 'badge badge-status rounded-pill';
    el.classList.add(`bg-${cls}`);
    if (status === 'em_andamento') el.classList.add('is-em-andamento');
    el.textContent = prettify(status);
  }

  function setStatusUI(status) {
    applyBadge($('#show-status'), status);
    const resumo = $('#resumo-status');
    if (resumo) resumo.textContent = prettify(status);

    if (status === 'em_andamento') removeStartButton();
    if (status === 'finalizado' || status === 'cancelado') hideAllStatusButtons();
  }

  function bindStatusButtons() {
    $$('.js-status').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const status = btn.dataset.status;
        const obs = prompt(`Observação para mudar status para "${prettify(status)}" (opcional):`) || '';

        const fd = new FormData();
        fd.append('status', status);
        if (obs) fd.append('obs', obs);

        try {
          if (!R.status) throw new Error('Rota de status não configurada.');
          const resp = await guardedFetch(
            R.status,
            { method: 'POST', body: fd },
            () => disableAll($$('.js-status')),
          );

          const j = await resp.json().catch(() => null);
          if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao mudar status.');

          setStatusUI(status);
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
        if (!R.finalizar) throw new Error('Rota de finalizar não configurada.');

        const resp = await guardedFetch(
          R.finalizar,
          { method: 'POST', body: fd },
          () => disableAll([$('#btn-finalizar')]),
        );

        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao finalizar.');

        setStatusUI('finalizado');
      } catch (e) {
        alert(e.message || 'Erro ao finalizar.');
      }
    });
  }

  // ===========================================================
  // CLIENTE: Operador / Local / Equipamento
  // ===========================================================
  async function bootClienteDetalhes() {
    const meta = document.getElementById('cliente-extra');
    if (!meta) return;

    const opId = Number(meta.dataset.opId || '0');
    const locId = Number(meta.dataset.opLocalId || '0');
    const eqId = Number(meta.dataset.equipId || '0');

    const s2Operadores = R.s2Operadores || '';
    const s2Locais = R.s2Locais || '';
    const s2Maquinas = R.s2Maquinas || '';

    const setText = (id, value) => {
      if (value === undefined || value === null || value === '') return;
      const el = document.getElementById(id);
      if (!el) return;
      el.textContent = String(value);
    };

    // OPERADOR
    if (opId && s2Operadores) {
      try {
        const url = new URL(s2Operadores, window.location.origin);
        url.searchParams.set('id', String(opId));
        url.searchParams.set('id_operador', String(opId));
        url.searchParams.set('q', String(opId));

        const resp = await guardedFetch(url.toString(), { method: 'GET' });
        const j = await resp.json().catch(() => ({}));

        let lista = [];
        if (Array.isArray(j.operadores)) lista = j.operadores;
        else if (Array.isArray(j.results)) lista = j.results;
        else if (Array.isArray(j)) lista = j;

        const op = lista.find((o) => Number(o.id) === opId) || lista[0];

        if (op) {
          const nome = op.nome || op.text || op.nome_operador;
          const email = op.email || op.email_operador || (op.extra && (op.extra.email || op.extra.email_operador));
          setText('cli-op-nome', nome);
          setText('cli-op-email', email);
        }
      } catch (e) {
        console.warn('[Cliente] erro carregando operador:', e);
      }
    }

    // LOCAL
    if (locId && s2Locais && opId) {
      try {
        const url = new URL(s2Locais, window.location.origin);
        url.searchParams.set('id_operador', String(opId));
        url.searchParams.set('operador_id', String(opId));

        const resp = await guardedFetch(url.toString(), { method: 'GET' });
        const j = await resp.json().catch(() => ({}));

        let lista = [];
        if (Array.isArray(j.locais)) lista = j.locais;
        else if (Array.isArray(j.results)) lista = j.results;
        else if (Array.isArray(j)) lista = j;

        const loc = lista.find((l) => Number(l.id_local ?? l.id ?? l.value) === locId) || lista[0];

        if (loc) {
          const nome = loc.nome || loc.text;
          const estab = loc.estabelecimento || '';
          const business = loc.business || '';

          const tipoEnd = loc.tipo_end ? loc.tipo_end + ' ' : '';
          const endBase = loc.endereco || '';
          const numero = loc.numero ? `, ${loc.numero}` : '';
          const complemento = loc.complemento ? ` ${loc.complemento}` : '';
          const bairro = loc.bairro ? ` - ${loc.bairro}` : '';
          const distrito = loc.distrito ? ` - ${loc.distrito}` : '';
          const cep = loc.cep ? ` - CEP ${loc.cep}` : '';
          const ref = loc.ponto_referencia ? ` (${loc.ponto_referencia})` : '';

          const enderecoFull = `${tipoEnd}${endBase}${numero}${complemento}${bairro}${distrito}${cep}${ref}`.trim();

          setText('cli-loc-nome', nome);
          setText('cli-loc-estab', estab);
          setText('cli-loc-business', business);
          setText('cli-loc-endereco', enderecoFull || undefined);
          setText('cli-loc-responsavel', loc.responsavel || loc.responsavel_pdv);
          setText('cli-loc-contato', loc.contato || loc.contato_pdv);
        }
      } catch (e) {
        console.warn('[Cliente] erro carregando local:', e);
      }
    }

    // EQUIPAMENTO
    if (eqId && s2Maquinas && locId) {
      try {
        const url = new URL(s2Maquinas, window.location.origin);
        url.searchParams.set('id_local', String(locId));
        url.searchParams.set('local_id', String(locId));
        url.searchParams.set('numero', String(eqId));
        url.searchParams.set('q', String(eqId));

        const resp = await guardedFetch(url.toString(), { method: 'GET' });
        const j = await resp.json().catch(() => []);
        let lista = [];
        if (Array.isArray(j)) lista = j;
        else if (Array.isArray(j.results)) lista = j.results;

        const eq = lista.find((m) => Number(m.numero ?? m.id ?? m.value) === eqId) || lista[0];

        if (eq) {
          setText('cli-eq-tipo', eq.tipo || eq.id_tipo_maquina);
          setText('cli-eq-descricao', eq.descricao || eq.nome || eq.jogo);
          setText('cli-eq-interface', eq.interface || eq.id_interface);
        }
      } catch (e) {
        console.warn('[Cliente] erro carregando equipamento:', e);
      }
    }
  }

  // ===========================================================
  // COMENTÁRIOS
  // ===========================================================
  async function loadComentarios() {
    const ul = $('#lista-comentarios');
    if (!ul) return;

    if (!R.comentarios) {
      ul.innerHTML = '<li class="list-group-item text-muted text-center">Rota de comentários não configurada.</li>';
      return;
    }

    ul.innerHTML = '<li class="list-group-item text-muted text-center">Carregando…</li>';

    try {
      const resp = await guardedFetch(R.comentarios, { method: 'GET' });
      const j = await resp.json().catch(() => ({}));
      const rows = Array.isArray(j?.data) ? j.data : (Array.isArray(j) ? j : []);

      if (!rows.length) {
        ul.innerHTML = '<li class="list-group-item text-muted text-center">Nenhum comentário.</li>';
        return;
      }

      ul.innerHTML = rows
        .map((c) => {
          const autor = escapeHtml(c.autor || 'Usuário');
          const dt = fmtDT(c.created_at);
          const txt = escapeHtml(String(c.comentario || '')).replace(/\n/g, '<br>');
          const badge = c.visivel_cliente ? '<span class="badge bg-info mt-2">Visível ao cliente</span>' : '';
          return `
          <li class="list-group-item">
            <div class="d-flex justify-content-between">
              <strong>${autor}</strong>
              <small class="text-muted">${dt}</small>
            </div>
            <div class="mt-1">${txt}</div>
            ${badge}
          </li>
        `;
        })
        .join('');
    } catch {
      ul.innerHTML = '<li class="list-group-item text-danger text-center">Erro ao carregar.</li>';
    }
  }

  function bindComentar() {
    const form = $('#frm-comentario');
    if (!form || !R.comentar) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const fd = new FormData(form);

      try {
        const resp = await guardedFetch(
          R.comentar,
          { method: 'POST', body: fd },
          () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) { btn.disabled = true; btn.classList.add('disabled'); }
            form.querySelectorAll('textarea,input,select').forEach((el) => (el.disabled = true));
          },
        );

        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao comentar.');

        form.reset();
        await loadComentarios();
      } catch (err) {
        alert(err.message || 'Erro ao comentar.');
      }
    });
  }

  // ===========================================================
  // ITENS / MATERIAIS
  // ===========================================================
  async function loadItens() {
    const tbody = $('#tbody-itens');
    if (!tbody || !R.itens) return;

    const COLS = tbody.closest('table')?.querySelectorAll('thead th').length || 9;
    tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-muted">Carregando…</td></tr>`;

    try {
      const resp = await guardedFetch(R.itens, { method: 'GET' });
      const j = await resp.json().catch(() => ({}));
      const rows = Array.isArray(j?.data) ? j.data : (Array.isArray(j) ? j : []);
      ITEMS_CACHE = rows;

      USED_NOTEIROS.clear();

      if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-muted">Nenhum item.</td></tr>`;
        if (NOTEIROS_CACHE.length) renderNoteirosUI(NOTEIROS_CACHE);
        return;
      }

      tbody.innerHTML = rows
        .map((x, i) => {
          const lancado = !!x.lancamento_id;
          const canDel = !!R.itemDel && !lancado;
          const delUrl = R.itemDel ? String(R.itemDel).replace('__ITEM_ID__', x.id) : null;

          const idUnicoRaw = x.id_unico || x.ids_unicos || x.ids_noteiros || x.noteiros || x.noteiros_str || '';
          const idUnicoStr = String(idUnicoRaw || '').trim();

          if (idUnicoStr) {
            const matches = idUnicoStr.match(/\d+/g);
            if (matches) matches.forEach((n) => n && USED_NOTEIROS.add(String(n)));
          }

          return `
          <tr data-id="${Number(x.id)}" data-lanc="${lancado ? 1 : 0}">
            <td>${i + 1}</td>
            <td>${escapeHtml(x.sku ?? '-')}</td>
            <td>${escapeHtml(x.produto_nome ?? '-')}</td>
            <td>${escapeHtml(idUnicoStr || '-')}</td>
            <td class="text-end">${escapeHtml(x.qtd ?? '-')}</td>
            <td>
              ${escapeHtml(x.tipo_lancamento ?? '-')}
              ${lancado ? '<span class="badge bg-success ms-1">Lançado</span>' : ''}
            </td>
            <td>${escapeHtml(x.observacao ?? '-')}</td>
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
        })
        .join('');

      if (NOTEIROS_CACHE.length) renderNoteirosUI(NOTEIROS_CACHE);
    } catch {
      tbody.innerHTML = `<tr><td colspan="${COLS}" class="text-center text-danger">Erro ao carregar.</td></tr>`;
    }
  }

  function bindRemoverItem() {
    const tbody = $('#tbody-itens');
    if (!tbody) return;

    tbody.addEventListener('click', async (e) => {
      const btn = e.target.closest('.btn-del-item');
      if (!btn) return;

      if (!IS_TECH) return alert('Somente técnicos podem remover materiais.');

      const tr = btn.closest('tr');
      const lancado = tr?.dataset.lanc === '1';
      if (lancado) return alert('Este item já foi lançado no estoque e não pode ser removido.');

      const url = btn.dataset.url;
      if (!url || url === '#') return alert('Rota de remoção indisponível.');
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

  // ===========================================================
  // PREVIEW / INDISPONÍVEL
  // ===========================================================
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

  function updateSaldoVisual(v) {
    const saldoEl = $('#prev_saldo');
    if (!saldoEl) return;
    saldoEl.textContent = String(v);
    saldoEl.classList.toggle('saldo-ok', v > 0);
    saldoEl.classList.toggle('saldo-zerado', !(v > 0));
  }

  function updateFooterAndButtonState(totalSelecionado, falta) {
    const footer = $('#box_footer_add');
    const btnAdd = $('#btn-add-selecionados');

    if (!selectedProduto?.id) {
      if (footer) footer.style.display = 'none';
      if (btnAdd) btnAdd.disabled = true;
      return;
    }

    if (footer) footer.style.display = '';

    const tipo = getTipoLanc();
    const okSaldo = tipo !== 'S' ? true : falta === 0;
    const canClick = IS_TECH && totalSelecionado > 0 && okSaldo;

    if (btnAdd) btnAdd.disabled = !canClick;
  }

  function updateIndisponivel() {
    ensureIndispPreview();

    const tipo = getTipoLanc();

    const totalLocais = Array.from(CART.values()).reduce((acc, it) => acc + (Number(it.qty) || 0), 0);
    const totalNoteiros = $$('.ck-noteiro:checked:not([data-used="1"])').length;
    const totalSelecionado = totalLocais + totalNoteiros;

    if ($('#sum_sel')) $('#sum_sel').textContent = String(totalSelecionado);

    const indEl = $('#prev_indisp');
    const sumFalta = $('#sum_falta');

    const falta = tipo === 'S' ? Math.max(0, totalSelecionado - (saldoAtual || 0)) : 0;

    if (indEl) {
      indEl.textContent = String(falta);
      indEl.classList.toggle('saldo-ok', falta === 0);
      indEl.classList.toggle('saldo-zerado', falta !== 0);
    }

    if (sumFalta) sumFalta.textContent = String(falta);

    const totalSpan = $('#loc_total_sel');
    if (totalSpan) totalSpan.textContent = String(totalLocais);

    updateFooterAndButtonState(totalSelecionado, falta);
  }

  // ===========================================================
  // LOCAIS UI
  // ===========================================================
  function clearLocaisUI() {
    const mount = $('#box_locais_mount');
    if (!mount) { CART.clear(); return; }

    const box = $('#box_locais', mount);
    if (!box) { CART.clear(); return; }

    box.style.display = 'none';
    const list = $('#lista_locais_saldo', box);
    if (list) list.innerHTML = '';
    CART.clear();
  }

  function ensureLocaisUI() {
    const mount = $('#box_locais_mount');
    if (!mount) return null;

    let existing = $('#box_locais', mount);
    if (existing) {
      existing.style.display = '';
      return existing;
    }

    const wrap = document.createElement('div');
    wrap.id = 'box_locais';
    wrap.className = 'mb-3';
    wrap.innerHTML = `
      <div class="prod-preview">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="label">
            Distribuir quantidade por LOCAL
            <span class="text-muted small">
              (Dep. ${getDepositoId()} · Galpão ${getGalpaoId()})
            </span>
          </div>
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

    mount.appendChild(wrap);

    $('#btn_loc_limpar')?.addEventListener('click', () => {
      CART.clear();
      $$('#lista_locais_saldo .loc-row input.qty').forEach((inp) => (inp.value = '0'));
      $$('#lista_locais_saldo .loc-row .ck-loc').forEach((ck) => (ck.checked = false));
      updateIndisponivel();
    });

    return wrap;
  }

  function renderLocaisList(locais) {
    const container = ensureLocaisUI();
    if (container) container.style.display = '';

    const box = $('#lista_locais_saldo');
    if (!box) return;

    if (!Array.isArray(locais) || !locais.length) {
      box.innerHTML = '<div class="text-muted small">Sem locais com saldo.</div>';
      return;
    }

    box.innerHTML = locais
      .map((l) => {
        const id = Number(l.id);
        const saldo = Number(l.saldo || 0);
        const text = escapeHtml(l.text || `Local ${id}`);

        const checked = CART.has(id) ? 'checked' : '';
        const val = CART.get(id)?.qty ?? 0;

        const okTag = saldo > 0 ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-secondary">0</span>';

        return `
        <div class="list-group-item loc-row d-flex align-items-center justify-content-between"
             data-id="${id}" data-saldo="${saldo}">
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
            <input type="number" class="form-control form-control-sm qty"
                   min="0" step="0.0001" value="${val}" style="width:90px">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-inc" title="Aumentar">+</button>
          </div>
        </div>
      `;
      })
      .join('');

    $$('.loc-row', box).forEach((row) => {
      const id = Number(row.dataset.id);
      const saldo = Number(row.dataset.saldo || '0');
      const ck = $('.ck-loc', row);
      const qty = $('.qty', row);
      const btnInc = $('.btn-inc', row);
      const btnDec = $('.btn-dec', row);

      function sync(emitUpdate = true) {
        const vRaw = Number(qty.value || '0');
        const v = vRaw < 0 ? 0 : vRaw > saldo ? saldo : vRaw;
        qty.value = String(v);

        const label = row.querySelector('.fw-semibold')?.textContent || `Local ${id}`;

        if (v > 0) {
          ck.checked = true;
          CART.set(id, { id, text: label, saldo, qty: v });
        } else {
          if (!ck.checked) CART.delete(id);
          else CART.set(id, { id, text: label, saldo, qty: v });
        }

        if (emitUpdate) updateIndisponivel();
      }

      ck.addEventListener('change', () => {
        if (ck.checked && Number(qty.value || '0') === 0) qty.value = '1';
        sync(true);
      });

      qty.addEventListener('input', () => sync(true));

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

  // ===========================================================
  // NOTEIROS UI
  // ===========================================================
  function clearNoteirosUI() {
    NOTEIROS_CACHE = [];
    const box = $('#box_noteiros');
    const list = $('#noteiros_list');
    if (box) box.style.display = 'none';
    if (list) list.innerHTML = '';
    const search = $('#busca_noteiro');
    if (search) search.value = '';
  }

  function renderNoteirosUI(noteiros) {
    const box = $('#box_noteiros');
    const list = $('#noteiros_list');
    if (!box || !list) return;

    if (!Array.isArray(noteiros) || !noteiros.length) {
      clearNoteirosUI();
      return;
    }

    NOTEIROS_CACHE = noteiros;
    clearLocaisUI();
    box.style.display = '';

    list.innerHTML =
      noteiros
        .map((n) => {
          const id = String(n.id || n.id_noteiro || n.value || n.noteiro_id || n.identificador);
          const isUsed = USED_NOTEIROS.has(id);

          const usedAttr = isUsed ? 'data-used="1"' : '';
          const disabledAttr = isUsed ? 'disabled' : '';

          const label = escapeHtml(n.label || n.text || id);
          const localNome = escapeHtml(n.local_nome || n.local || n.rua || '');
          const usedBadge = isUsed ? '<span class="badge bg-secondary ms-2">Em uso</span>' : '';

          const searchText = [id, n.label || n.text || '', n.local_nome || n.local || n.rua || '']
            .filter(Boolean)
            .join(' ')
            .toLowerCase();

          return `
          <label class="list-group-item d-flex align-items-center gap-2 noteiro-row"
                 data-search="${escapeHtml(searchText)}">
            <input type="checkbox" class="form-check-input ck-noteiro"
                   data-id="${escapeHtml(id)}" ${usedAttr} ${disabledAttr}>
            <div>
              <div>${label} ${usedBadge}</div>
              ${localNome ? `<small class="text-muted">${localNome}</small>` : ''}
            </div>
          </label>
        `;
        })
        .join('') +
      `
        <div id="noteiros_empty" class="list-group-item text-muted small d-none">
          Nenhum ID corresponde ao filtro.
        </div>
      `;

    $$('.ck-noteiro', list).forEach((ck) => {
      if (ck.dataset.used === '1') return;
      ck.addEventListener('change', updateIndisponivel);
    });

    updateIndisponivel();
  }

  function applyNoteirosFilter() {
    const input = $('#busca_noteiro');
    if (!input) return;

    const term = input.value.trim().toLowerCase();
    const list = $('#noteiros_list');
    if (!list) return;

    const items = $$('.noteiro-row', list);
    const emptyMsg = $('#noteiros_empty');

    if (!term) {
      items.forEach((row) => row.classList.remove('d-none'));
      if (emptyMsg) emptyMsg.classList.add('d-none');
      return;
    }

    let visiveis = 0;
    items.forEach((row) => {
      const search = (row.dataset.search || '').toLowerCase();
      if (!search || search.includes(term)) {
        row.classList.remove('d-none');
        visiveis++;
      } else {
        row.classList.add('d-none');
      }
    });

    if (emptyMsg) emptyMsg.classList.toggle('d-none', visiveis > 0);
  }

  function bindBuscaNoteiros() {
    const input = $('#busca_noteiro');
    if (!input) return;
    input.addEventListener('input', applyNoteirosFilter);
  }

  // ===========================================================
  // SALDO / LOCAIS / NOTEIROS (API)
  // ===========================================================
  async function carregarSaldoProduto(produtoId, skuOpt) {
    if (!R.produtoDisponivel) return 0;

    try {
      const url = new URL(R.produtoDisponivel, window.location.origin);
      if (produtoId) url.searchParams.set('produto_id', produtoId);
      else if (skuOpt) url.searchParams.set('sku', skuOpt);

      const dep = getDepositoId();
      const gal = getGalpaoId();
      if (dep) url.searchParams.set('deposito_id', String(dep));
      if (gal) url.searchParams.set('galpao_id', String(gal));

      url.searchParams.set('include_locais', '1');

      const resp = await guardedFetch(url.toString(), { method: 'GET' });
      const j = await resp.json().catch(() => ({}));
      if (!resp.ok || j?.ok === false) throw new Error(j?.error || 'Falha ao obter saldo.');

      const rawNoteiros = Array.isArray(j.noteiros)
        ? j.noteiros
        : Array.isArray(j.data_noteiros)
          ? j.data_noteiros
          : [];

      const noteiros = rawNoteiros.map((n) => ({
        id: n.id_noteiro || n.id || n.value || n.noteiro_id || n.identificador,
        label: n.label || n.text || n.descricao || n.id_noteiro || `ID ${n.id_noteiro || n.id}`,
        local_nome: n.local_nome || n.local || n.rua || '',
      }));

      const locais = Array.isArray(j.locais)
        ? j.locais.map((l) => ({ id: l.id, text: l.text, saldo: Number(l.saldo || 0) }))
        : [];

      let saldoApi = j.saldo_disponivel ?? j.saldo ?? 0;
      if (!Number(saldoApi)) {
        if (noteiros.length) saldoApi = noteiros.length;
        else if (locais.length) saldoApi = locais.reduce((acc, l) => acc + (Number(l.saldo) || 0), 0);
        else saldoApi = 0;
      }

      saldoAtual = Number(saldoApi || 0);
      updateSaldoVisual(saldoAtual);

      if ($('#preview_prod')) $('#preview_prod').hidden = false;
      ensureIndispPreview();

      if (noteiros.length) {
        NOTEIROS_CACHE = noteiros;
        renderNoteirosUI(noteiros);
      } else {
        clearNoteirosUI();

        // mantém qty anterior se o local ainda existir
        const keep = new Map();
        locais.forEach((l) => {
          const pid = Number(l.id);
          const prev = CART.get(pid);
          keep.set(pid, { id: pid, text: l.text, saldo: l.saldo, qty: prev ? prev.qty : 0 });
        });

        CART.clear();
        keep.forEach((v) => {
          if (Number(v.qty) > 0) CART.set(v.id, v);
        });

        renderLocaisList(locais);
      }

      updateIndisponivel();
      return saldoAtual;
    } catch (e) {
      saldoAtual = 0;
      updateSaldoVisual(0);
      ensureIndispPreview();
      updateIndisponivel();
      clearLocaisUI();
      clearNoteirosUI();
      console.warn(e);
      return 0;
    }
  }

  // ===========================================================
  // BUSCA PRODUTOS (autocomplete)
  // ===========================================================
  function ensureSuggestBox() {
    if (suggestBox) return suggestBox;

    const input = $('#busca_prod');
    if (!input || !input.parentElement) return null;

    suggestBox = document.createElement('div');
    suggestBox.className = 'list-group';
    suggestBox.style.position = 'absolute';
    suggestBox.style.zIndex = '1050';
    suggestBox.style.width = '100%';
    suggestBox.style.maxHeight = '220px';
    suggestBox.style.overflowY = 'auto';
    suggestBox.hidden = true;

    input.parentElement.style.position = 'relative';
    input.parentElement.appendChild(suggestBox);

    function closeBox() {
      if (suggestBox) suggestBox.hidden = true;
    }

    document.addEventListener('click', (e) => {
      if (!suggestBox) return;
      if (!suggestBox.contains(e.target) && e.target !== input) closeBox();
    });

    input.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeBox();
    });

    return suggestBox;
  }

  function renderPreviewClear() {
    selectedProduto = null;
    saldoAtual = 0;
    CART.clear();
    NOTEIROS_CACHE = [];

    if ($('#produto_id')) $('#produto_id').value = '';
    if ($('#produto_sku')) $('#produto_sku').value = '';

    if ($('#prev_sku')) $('#prev_sku').textContent = '-';
    if ($('#prev_nome')) $('#prev_nome').textContent = '-';

    const saldoEl = $('#prev_saldo');
    if (saldoEl) {
      saldoEl.textContent = '0';
      saldoEl.classList.remove('saldo-ok');
      saldoEl.classList.add('saldo-zerado');
    }

    const ind = $('#prev_indisp');
    if (ind) ind.textContent = '0';

    if ($('#preview_prod')) $('#preview_prod').hidden = true;

    clearLocaisUI();
    clearNoteirosUI();

    if ($('#sum_sel')) $('#sum_sel').textContent = '0';
    if ($('#sum_falta')) $('#sum_falta').textContent = '0';

    updateIndisponivel();
  }

  function bindBuscaProduto() {
    const input = $('#busca_prod');
    if (!input) return;
    if (!IS_TECH || !R.produtosSelect2 || !R.produtoDisponivel) return;

    const box = ensureSuggestBox();
    if (!box) return;

    input.addEventListener('input', () => {
      const q = input.value.trim();

      if (q.length < BUSCA_MIN) {
        box.hidden = true;
        if (!q) renderPreviewClear();
        return;
      }

      if (q === lastQuery) return;

      lastQuery = q;
      clearTimeout(debounceTimer);

      debounceTimer = setTimeout(async () => {
        try {
          const url = new URL(R.produtosSelect2, window.location.origin);
          url.searchParams.set('q', q);
          url.searchParams.set('page', '1');

          const resp = await guardedFetch(url.toString(), { method: 'GET' });
          const j = await resp.json().catch(() => ({}));
          const items = Array.isArray(j?.results) ? j.results : [];

          if (!items.length) {
            box.innerHTML = '<div class="list-group-item text-muted">Nenhum produto encontrado.</div>';
            box.hidden = false;
            return;
          }

          box.innerHTML = items
            .map((it) => {
              const safeText = escapeHtml(String(it.text || ''));
              return `
              <button type="button" class="list-group-item list-group-item-action"
                      data-id="${Number(it.id || 0)}" data-text="${safeText}">
                ${safeText}
              </button>
            `;
            })
            .join('');

          box.hidden = false;

          $$('.list-group-item', box).forEach((btn) => {
            btn.addEventListener('click', async () => {
              CART.clear();
              NOTEIROS_CACHE = [];
              clearLocaisUI();
              clearNoteirosUI();

              const id = Number(btn.getAttribute('data-id') || '0');
              const text = btn.getAttribute('data-text') || '';

              const firstToken = text.split(' - ')[0] || '';
              const skuMaybe = firstToken.trim();

              selectedProduto = { id, sku: skuMaybe, text };

              if ($('#produto_id')) $('#produto_id').value = String(id);
              if ($('#produto_sku')) $('#produto_sku').value = skuMaybe || '';

              if ($('#prev_sku')) $('#prev_sku').textContent = skuMaybe || '-';
              if ($('#prev_nome')) {
                const nome = text.replace(/^([^-\s]+)\s*-\s*/, '') || text;
                $('#prev_nome').textContent = nome;
              }

              input.value = text;
              box.hidden = true;

              await loadItens(); // atualiza USED_NOTEIROS
              await carregarSaldoProduto(id, skuMaybe);
            });
          });
        } catch {
          box.innerHTML = '<div class="list-group-item text-danger">Erro ao buscar.</div>';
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

  // ===========================================================
  // ADICIONAR SELECIONADOS (locais + noteiros)
  // ===========================================================
  function bindAdicionarSelecionados() {
    const btn = $('#btn-add-selecionados');
    if (!btn || !R.itemAdd) return;

    btn.addEventListener('click', async () => {
      if (!IS_TECH) return alert('Somente técnicos podem adicionar materiais.');
      if (!selectedProduto?.id) return alert('Selecione um produto primeiro.');

      const tipo = getTipoLanc();
      const depId = getDepositoId();
      const galId = getGalpaoId();
      const autoriza = $('#autoriza')?.checked ? 1 : 0;
      const observacao = ($('input[name="observacao"]')?.value || '').trim();

      const ckNoteiros = $$('.ck-noteiro:checked:not([data-used="1"])');
      const noteirosSelecionados = ckNoteiros.map((ck) => String(ck.dataset.id || '').trim()).filter(Boolean);

      const itensLocaisCarrinho = Array.from(CART.values())
        .filter((x) => Number(x.qty) > 0)
        .map((x) => ({ local_id: Number(x.id), qtd: Number(x.qty) }));

      if (!noteirosSelecionados.length && !itensLocaisCarrinho.length) {
        return alert('Selecione algum ID único ou quantidade em pelo menos um local.');
      }

      const totalSelecionado =
        noteirosSelecionados.length +
        itensLocaisCarrinho.reduce((acc, it) => acc + (it.qtd || 0), 0);

      if (tipo === 'S' && totalSelecionado > (saldoAtual || 0)) {
        return alert(`Quantidade solicitada (${totalSelecionado}) excede o saldo disponível (${saldoAtual}).`);
      }

      for (const it of itensLocaisCarrinho) {
        const ref = CART.get(it.local_id);
        if (ref && it.qtd > (Number(ref.saldo) || 0)) {
          return alert(`Quantidade no local ${it.local_id} excede o saldo (${ref.saldo}).`);
        }
      }

      const payload = {
        produto_id: selectedProduto.id,
        sku: selectedProduto.sku || undefined,
        tipo,
        tipo_lancamento: tipo,
        deposito_id: depId,
        galpao_id: galId,
        autoriza,
        observacao,
        locais: itensLocaisCarrinho,
        noteiros: noteirosSelecionados,
      };

      const oldHTML = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processando...';

      try {
        const resp = await guardedFetch(R.itemAdd, { method: 'POST', body: JSON.stringify(payload) });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao adicionar materiais.');

        noteirosSelecionados.forEach((id) => USED_NOTEIROS.add(String(id)));

        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);

        if (NOTEIROS_CACHE.length) renderNoteirosUI(NOTEIROS_CACHE);

        CART.clear();
        $$('#lista_locais_saldo .loc-row input.qty').forEach((inp) => (inp.value = '0'));
        $$('#lista_locais_saldo .loc-row .ck-loc').forEach((ck) => (ck.checked = false));

        updateIndisponivel();
      } catch (e) {
        alert(e.message || 'Erro ao adicionar materiais.');
      } finally {
        btn.disabled = false;
        btn.innerHTML = oldHTML;
      }
    });
  }

  // ===========================================================
  // FALLBACK SUBMIT DO FORM
  // ===========================================================
  function bindAddItem() {
    const form = $('#frm-item');
    if (!form || !R.itemAdd) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (!IS_TECH) return alert('Somente técnicos podem adicionar materiais.');
      if (!selectedProduto?.id) return alert('Selecione um produto na busca antes de lançar.');

      const tipo = getTipoLanc();
      const dep = getDepositoId();
      const gal = getGalpaoId();

      const fd = new FormData(form);
      fd.set('produto_id', String(selectedProduto.id));
      fd.set('tipo_lancamento', tipo);
      fd.set('tipo', tipo);
      fd.set('deposito_id', String(dep));
      fd.set('galpao_id', String(gal));

      try {
        const resp = await guardedFetch(
          R.itemAdd,
          { method: 'POST', body: fd },
          () => {
            disableAll([form.querySelector('button[type="submit"]')]);
            form.querySelectorAll('input,select,textarea').forEach((el) => (el.disabled = true));
          },
        );

        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao adicionar item.');

        form.reset();
        if ($('#busca_prod')) $('#busca_prod').focus();

        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
        updateIndisponivel();
      } catch (err) {
        alert(err.message || 'Erro ao adicionar item.');
      }
    });
  }

  // ===========================================================
  // LANÇAR ESTOQUE
  // ===========================================================
  function bindLancarEstoque() {
    const btn = $('#btn-lancar-estoque');
    if (!btn || !R.itemLancar) return;

    btn.addEventListener('click', async () => {
      if (!IS_TECH) return alert('Somente técnicos podem lançar no estoque.');

      const ids = ITEMS_CACHE
        .filter((x) => !x.lancamento_id && String(x.autoriza) === '1')
        .map((x) => Number(x.id))
        .filter(Boolean);

      if (!ids.length) return alert('Nenhum item pendente/autorizado para lançar.');
      if (!confirm(`Lançar no estoque ${ids.length} item(ns)?`)) return;

      const fd = new FormData();
      ids.forEach((id) => fd.append('item_ids[]', id));

      try {
        const resp = await guardedFetch(R.itemLancar, { method: 'POST', body: fd });
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao lançar no estoque.');

        await loadItens();
        if (selectedProduto) await carregarSaldoProduto(selectedProduto.id, selectedProduto.sku);
      } catch (e) {
        alert(e.message || 'Erro ao lançar no estoque.');
      }
    });
  }

  // ===========================================================
  // ANEXOS
  // ===========================================================
  async function loadAnexos() {
    const ul = $('#lista-anexos');
    if (!ul || !R.anexos) return;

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

      ul.innerHTML = rows
        .map((a) => {
          const tipo = escapeHtml((a.tipo || 'ARQ').toString().toUpperCase());
          const desc = escapeHtml(a.descricao || 'Sem descrição');
          let arq = (a.arquivo || '').toString().trim();
          if (arq) arq = arq.replace(/^public\//, 'storage/').replace(/^\/+/, '');
          const href = arq ? `/${arq}` : '';
          const dt = fmtDT(a.created_at);

          return `
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <div>
              <div><strong>${tipo}</strong> — ${desc}</div>
              <small class="text-muted">${dt}</small>
            </div>
            ${
              arq
                ? `<a class="btn btn-sm btn-outline-secondary" href="${href}" target="_blank" rel="noopener">
                     <i class="fa fa-download"></i> Abrir
                   </a>`
                : ''
            }
          </li>
        `;
        })
        .join('');
    } catch (e) {
      console.error('[ANEXOS] erro:', e);
      ul.innerHTML = '<li class="list-group-item text-danger text-center">Erro ao carregar.</li>';
    }
  }

  function bindAddAnexo() {
    const form = $('#frm-anexo');
    if (!form || !R.anexar) return;

    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (!IS_TECH) return alert('Somente técnicos podem anexar arquivos.');

      const fd = new FormData(form);

      try {
        const resp = await guardedFetch(
          R.anexar,
          { method: 'POST', body: fd },
          () => {
            disableAll([form.querySelector('button[type="submit"]')]);
            form.querySelectorAll('input,select').forEach((el) => (el.disabled = true));
          },
        );

        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao anexar.');

        form.reset();
        await loadAnexos();
      } catch (err) {
        alert(err.message || 'Erro ao anexar.');
      }
    });
  }

  // ===========================================================
  // GERAR OS
  // ===========================================================
  function bindGerarOS() {
    const btn = document.querySelector('.js-gerar-os');
    if (!btn || !R.gerarOS) return;

    const osActions = document.getElementById('os-actions');

    btn.addEventListener('click', async () => {
      if (!IS_TECH) return alert('Somente técnicos podem gerar OS.');

      const obs = prompt('Observação para a OS (opcional):') || '';
      const fd = new FormData();
      if (obs) fd.append('obs', obs);

      const old = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Gerando...';

      try {
        const resp = await guardedFetch(R.gerarOS, { method: 'POST', body: fd }, () => (btn.disabled = true));
        const j = await resp.json().catch(() => null);
        if (!resp.ok || j?.ok === false) throw new Error(j?.error || j?.message || 'Falha ao gerar OS.');

        const osInfo = document.getElementById('os-info');
        if (osInfo) {
          osInfo.style.display = '';
          osInfo.innerHTML = j.already
            ? `<span class="text-warning"><i class="fa fa-info-circle"></i> OS já existia.</span> ${
                j.os_numero ? `Nº <strong>${escapeHtml(j.os_numero)}</strong>` : ''
              }`
            : `<span class="text-success"><i class="fa fa-check-circle"></i> OS gerada!</span> ${
                j.os_numero ? `Nº <strong>${escapeHtml(j.os_numero)}</strong>` : ''
              }`;
        }

        const printUrl =
          j.print_url || (R.ordemPrintTmpl && j.os_id ? String(R.ordemPrintTmpl).replace('__ID__', j.os_id) : '');

        if (osActions && printUrl) {
          const btnPrint = document.createElement('a');
          btnPrint.className = 'btn btn-sm btn-outline-primary';
          btnPrint.href = printUrl;
          btnPrint.target = '_blank';
          btnPrint.rel = 'noopener';
          btnPrint.innerHTML = `<i class="fa fa-print"></i> Imprimir OS ${
            j.os_numero ? `<span class="text-monospace">(${escapeHtml(j.os_numero)})</span>` : ''
          }`;

          btn.replaceWith(btnPrint);
        } else {
          btn.classList.remove('btn-outline-warning');
          btn.classList.add('btn-outline-secondary');
          btn.innerHTML = j.os_numero
            ? `<i class="fa fa-file-invoice"></i> OS gerada (${escapeHtml(j.os_numero)})`
            : `<i class="fa fa-file-invoice"></i> OS gerada`;
          btn.disabled = true;
        }

        if (printUrl) openOSPrint(printUrl);
        alert(j.already ? 'Já havia uma OS para este chamado.' : 'OS gerada com sucesso!');
      } catch (e) {
        alert(e.message || 'Erro ao gerar OS.');
        btn.disabled = false;
        btn.innerHTML = old;
      }
    });
  }

  // ===========================================================
  // BOOT
  // ===========================================================
  document.addEventListener('DOMContentLoaded', async () => {
    const currentText = (($('#show-status')?.textContent || '').trim().toLowerCase()).replace(/\s+/g, '_');
    if (currentText) setStatusUI(currentText);

    bindStatusButtons();
    bootClienteDetalhes();

    bindComentar();
    await loadComentarios();

    // ✅ sincroniza depósito/galpão e carrega dados dinâmicos
    syncDepositoGalpaoUI();

    bindBuscaProduto();
    bindBuscaNoteiros();

    bindAdicionarSelecionados();
    bindAddItem();

    await loadItens();
    bindRemoverItem();

    bindLancarEstoque();

    bindAddAnexo();
    await loadAnexos();

    bindGerarOS();

    updateIndisponivel();
  });
})();