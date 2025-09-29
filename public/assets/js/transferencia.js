// public/assets/js/transferencia.js
;(function ($, window, document) {
  "use strict";

  // ---------- Constantes de tab/rotas ----------
  const TAB_SEL  = 'a#transf-prod-tab[data-bs-toggle="pill"]';
  const PANE_SEL = '#transf_prod';
  const TARGET   = '#retorno_transf_produtos';

  const ROOT = (window.SC_ROUTES || {});
  const RP   = (ROOT.transfer || {}); // novas chaves
  const CSRF = document.querySelector('meta[name="csrf-token"]')
    ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
    : '';

  // Fallback p/ nomes antigos (não quebra legado)
  const R = {
    index:                 RP.index                 || ROOT.transfIndex,
    store:                 RP.store                 || ROOT.transfStore,
    depositos:             RP.depositos             || ROOT.transfDepositos,
    buscarProdutos:        RP.buscarProdutos        || ROOT.transfBuscarProd,
    resumoProduto:         RP.resumoProduto         || ROOT.transfResumo,
    historicoProduto:      RP.historicoProduto      || ROOT.transfHistorico,
    galpoesPorDepositoTpl: RP.galpoesPorDepositoTpl || ROOT.transfGalpoesDep,
    locaisPorGalpaoTpl:    RP.locaisPorGalpaoTpl    || ROOT.transfLocaisGalp,
    enderecosPorDepositoTpl: RP.enderecosPorDepositoTpl || ROOT.transfEnderecosDep
  };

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
      .replace(/__ID__/g, String(id))
      .replace(/:id/g, String(id))
      .replace(/{id}/gi, String(id));
    return resolveUrl(withId);
  }

  const nf3 = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  let carregado = false;

  // ---------- Helpers ----------
  function imageUrlFrom(p) {
    if (!p) return null;
    if (p.image_url) return p.image_url;
    if (p.anexo)     return '/storage/produtos/' + p.anexo;
    return null;
  }
  function todayStr() {
    const d = new Date();
    const m = (d.getMonth() + 1).toString().padStart(2, '0');
    const day = d.getDate().toString().padStart(2, '0');
    return `${d.getFullYear()}-${m}-${day}`;
  }

  function ensureResumoFooter() {
    const $tbl = $('#tbl_resumo');
    if (!$tbl.length) return null;
    let $tf = $tbl.find('tfoot');
    if (!$tf.length) {
      $tf = $('<tfoot><tr>'
        + '<th colspan="4" class="text-end">Totais</th>'
        + '<th class="text-end" id="ft_fisico">0</th>'
        + '<th class="text-end" id="ft_reservado">0</th>'
        + '<th class="text-end fw-semibold" id="ft_disponivel">0</th>'
        + '<th></th>'
        + '</tr></tfoot>');
      $tbl.append($tf);
    }
    return $tf;
  }
  function setFooterTotals(tot) {
    ensureResumoFooter();
    const fis = tot && tot.fisico     != null ? +tot.fisico     : 0;
    const res = tot && tot.reservado  != null ? +tot.reservado  : 0;
    const dsp = tot && tot.disponivel != null ? +tot.disponivel : 0;
    $('#ft_fisico').text(nf3.format(fis));
    $('#ft_reservado').text(nf3.format(res));
    $('#ft_disponivel').text(nf3.format(dsp));
  }
  function computeAndSetFooterTotalsFromRows(rows) {
    const acc = rows.reduce((a, r) => ({
      f: a.f + (+r.estoque_fisico   || 0),
      r: a.r + (+r.reservado        || 0),
      d: a.d + (+r.saldo_disponivel || 0),
    }), { f: 0, r: 0, d: 0 });
    setFooterTotals({ fisico: acc.f, reservado: acc.r, disponivel: acc.d });
  }

  // ---------- Carrega o parcial ----------
  async function loadParcial(force = false) {
    if (!R.index) return;
    if (carregado && !force) return;

    const $t = $(TARGET);
    $t.html('<div class="p-3 text-center">Carregando transferência de produtos…</div>');

    try {
      const html = await $.get(resolveUrl(R.index) + '?partial=1');
      $t.html(html);
      carregado = true;
      bindInside();
    } catch (e) {
      console.error(e);
      $t.html('<div class="alert alert-danger m-3">Falha ao carregar a tela.</div>');
    }
  }

  // ---------- Liga eventos dentro do parcial ----------
  function bindInside() {
    // Campos principais
    const $busca     = $('#busca_produto');
    const $produtoId = $('#produto_id');
    const $dtIni     = $('#dt_ini');
    const $dtFim     = $('#dt_fim');
    const $btnBuscar = $('#btn_buscar');

    // Data do movimento
    const $dtMov = $('#data_movimento');
    if ($dtMov.length) {
      const today = todayStr();
      $dtMov.attr('max', today);
      if (!$dtMov.val()) $dtMov.val(today);
      $dtMov.on('change', function () {
        if (this.value && this.value > todayStr()) {
          alert('A data de transferência não pode ser futura.');
          this.value = todayStr();
        }
      });
    }

    // Cards
    const $chip         = $('#produto_chip');
    const $cardResumo   = $('#card_resumo');
    const $cardHistorico= $('#card_historico');

    // Tabelas
    const $tblResumoBody = $('#tbl_resumo tbody');
    const $tblTotaisBody = $('#tbl_totais tbody'); // pode não existir
    const $tblHistBody   = $('#tbl_hist tbody');

    // Imagem/zoom
    const $lnkImg      = $('#lnk_ver_img');
    const $resumoImg   = $('#resumo_img');
    const $previewImg  = $('#produto_preview');
    const $resumoEmpty = $('#resumo_img_empty');
    const $zoomBtn     = $('#btn_zoom_preview');
    const $imgModal    = $('#modal_img_prod');
    const $imgModalSrc = $('#modal_img_prod_src');
    let produtoImgUrl = '';

    function setProdutoImg(url) {
      produtoImgUrl = url || '';
      const hasImg = !!produtoImgUrl;

      if ($resumoImg.length)  $resumoImg.attr('src', hasImg ? produtoImgUrl : '').toggleClass('d-none', !hasImg);
      if ($previewImg.length) $previewImg.attr('src', hasImg ? produtoImgUrl : '').toggleClass('d-none', !hasImg);
      if ($resumoEmpty.length)$resumoEmpty.toggleClass('d-none', hasImg);
      if ($lnkImg.length)     $lnkImg.toggleClass('d-none', !hasImg);
      if ($zoomBtn.length)    $zoomBtn.toggleClass('d-none', !hasImg).prop('disabled', !hasImg);
    }
    function abrirZoom() {
      if (!produtoImgUrl) return;
      $imgModalSrc.attr('src', produtoImgUrl);
      const m = bootstrap.Modal.getOrCreateInstance($imgModal[0]);
      m.show();
    }
    if ($lnkImg.length)     $lnkImg.on('click', (e)=>{ e.preventDefault(); abrirZoom(); });
    if ($zoomBtn.length)    $zoomBtn.on('click', abrirZoom);
    if ($resumoImg.length)  $resumoImg.on('click', abrirZoom).css('cursor','zoom-in');
    if ($previewImg.length) $previewImg.on('click', abrirZoom).css('cursor','zoom-in');

    // Modal transferência
    const modalEl = document.getElementById('modal_transferencia');
    const getTransferModal = () =>
      modalEl ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)) : null;

    const $depOrigem  = $('#dep_origem');
    const $galpOrigem = $('#galpao_origem');
    const $endOrigem  = $('#end_origem');
    const $depDestino  = $('#dep_destino');
    const $galpDestino = $('#galpao_destino');
    const $endDestino  = $('#end_destino');
    const $qtd = $('#qtd');
    const $btnTransf = $('#btn_transferir');
    const $btnLimpar = $('#btn_limpar');

    // Regras de igualdade completa (dep+galp+local iguais)
    function getOrigem()  { return { dep:$depOrigem.val()||'', galp:$galpOrigem.val()||'', loc:$endOrigem.val()||'' }; }
    function getDestino() { return { dep:$depDestino.val()||'', galp:$galpDestino.val()||'', loc:$endDestino.val()||'' }; }
    function isComboIgual() {
      const o = getOrigem(); const d = getDestino();
      return o.dep && o.galp && o.loc && d.dep && d.galp && d.loc &&
             o.dep===d.dep && o.galp===d.galp && o.loc===d.loc;
    }
    function evitarMesmoEndereco($changedSel) {
      if (isComboIgual()) {
        alert('Destino não pode ser exatamente igual à origem (depósito, galpão e local).');
        $changedSel.val('');
      }
    }

    // Histórico: preferências de collapse
    const histCollapseEl = document.getElementById('hist_collapse');
    const btnHistToggle  = document.getElementById('btn_hist_toggle');
    const histCollapse   = histCollapseEl ? new bootstrap.Collapse(histCollapseEl, { toggle:false }) : null;
    const histPrefCollapsed = localStorage.getItem('histCollapsed') !== '0';
    if (histCollapse) {
      if (histPrefCollapsed) {
        histCollapse.hide(); btnHistToggle && (btnHistToggle.textContent = 'Expandir'); btnHistToggle?.setAttribute('aria-expanded','false');
      } else {
        histCollapse.show(); btnHistToggle && (btnHistToggle.textContent = 'Minimizar'); btnHistToggle?.setAttribute('aria-expanded','true');
      }
      histCollapseEl.addEventListener('shown.bs.collapse', () => {
        localStorage.setItem('histCollapsed', '0');
        btnHistToggle && (btnHistToggle.textContent = 'Minimizar'); btnHistToggle?.setAttribute('aria-expanded','true');
      });
      histCollapseEl.addEventListener('hidden.bs.collapse', () => {
        localStorage.setItem('histCollapsed', '1');
        btnHistToggle && (btnHistToggle.textContent = 'Expandir'); btnHistToggle?.setAttribute('aria-expanded','false');
      });
    }

    // Autocomplete
    let timer = null, $popup = null;
    function hidePopup(){ if ($popup){ $popup.remove(); $popup=null; } }

    $busca.on('input', function () {
      clearTimeout(timer);
      const q = this.value.trim();
      if (!R.buscarProdutos || q.length < 2) { hidePopup(); return; }
      timer = setTimeout(async () => {
        try {
          const url = new URL(resolveUrl(R.buscarProdutos));
          url.searchParams.set('q', q);
          const items = await $.get(url.toString());
          renderPopup(Array.isArray(items) ? items : []);
        } catch { hidePopup(); }
      }, 250);
    });
    $busca.on('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $btnBuscar.click(); } });

    function renderPopup(items) {
      hidePopup();
      if (!items.length) return;
      $popup = $('<div class="position-absolute bg-white border rounded w-100 shadow-sm"></div>');
      $popup.css({ zIndex: 1000, maxHeight: '260px', overflowY: 'auto', marginTop: '2px' });
      items.forEach(p => {
        const sku  = (p.sku ?? '') + '';
        const nome = (p.nome_descricao ?? '') + '';
        const nick = (p.apelido ?? '') + '';
        const linha = `${sku ? sku + ' — ' : ''}${nome || nick || '(sem descrição)'}`;
        const sub   = nick ? `<div class="small text-muted">apelido: ${nick}</div>` : '';
        const $it = $(`
          <button type="button" class="w-100 text-start px-2 py-2 btn btn-link" style="text-decoration:none">
            <div>${linha}</div>${sub}
          </button>
        `);
        $it.on('click', () => {
          const rotulo = nick || nome || sku || p.id;
          $busca.val(`${sku ? sku + ' — ' : ''}${rotulo}`);
          $produtoId.val(p.id);
          $('#produto_chip').html(`Selecionado: <span class="badge bg-primary">${rotulo}</span>`);
          setProdutoImg(imageUrlFrom(p));
          hidePopup();
        });
        $popup.append($it);
      });
      $busca.parent().css('position', 'relative').append($popup);
    }
    $(document).on('click', (e) => { if ($popup && !$popup[0].contains(e.target) && e.target !== $busca[0]) hidePopup(); });

    // Buscar / Renderizar
    $btnBuscar.on('click', async () => {
      const pid = +$produtoId.val() || 0;
      if (!pid) return alert('Selecione um produto pela busca.');
      if (!R.resumoProduto) return alert('Rota de resumo não configurada.');

      const url = new URL(resolveUrl(R.resumoProduto));
      url.searchParams.set('produto_id', pid);
      if ($dtIni.val()) url.searchParams.set('dt_ini', $dtIni.val());
      if ($dtFim.val()) url.searchParams.set('dt_fim', $dtFim.val());

      $tblResumoBody.html('<tr><td colspan="8" class="text-center">Carregando…</td></tr>');
      try {
        const j = await $.get(url.toString());
        if (!j.ok) throw new Error(j.message || 'Erro ao buscar resumo.');

        renderResumo(j.resumo_enderecos || []);
        if (j.totais_gerais) setFooterTotals(j.totais_gerais);
        else computeAndSetFooterTotalsFromRows(j.resumo_enderecos || []);

        await carregarDepositos();
        await carregarHistorico(pid, $dtIni.val(), $dtFim.val());

        // imagem/chip
        if (j.produto) {
          setProdutoImg(imageUrlFrom(j.produto));
          if (!$('#produto_chip').text().trim()) {
            const rot = j.produto.nome || j.produto.sku || j.produto.id;
            $('#produto_chip').html(`Selecionado: <span class="badge bg-primary">${rot}</span>`);
          }
        }

        $cardResumo.removeClass('d-none');
        $cardHistorico.removeClass('d-none');
      } catch (err) {
        console.error(err);
        $tblResumoBody.html('<tr><td colspan="8" class="text-center text-danger">Falha ao carregar.</td></tr>');
        setFooterTotals({ fisico: 0, reservado: 0, disponivel: 0 });
      }
    });

    function renderResumo(rows) {
      $tblResumoBody.empty();
      ensureResumoFooter();

      if (!rows.length) {
        $tblResumoBody.append('<tr><td colspan="8" class="text-center text-muted">Sem movimentações para este produto.</td></tr>');
        setFooterTotals({ fisico: 0, reservado: 0, disponivel: 0 });
        return;
      }

      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const idSuffix = r.endereco_id ? `loc-${r.endereco_id}` : `g-${r.galpao_id || '0'}`;
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${r.deposito ?? ''}</td>
          <td>${r.galpao ?? ''}</td>
          <td>${r.rua ?? '-'}</td>
          <td>${r.local ?? '-'}</td>
          <td class="text-end">${nf3.format(+r.estoque_fisico || 0)}</td>
          <td class="text-end">${nf3.format(+r.reservado || 0)}</td>
          <td class="text-end fw-semibold">${nf3.format(+r.saldo_disponivel || 0)}</td>
          <td class="text-center">
            <button
              id="btn-efetivar-${idSuffix}"
              data-dep="${r.deposito_id}"
              data-galpao="${r.galpao_id || ''}"
              data-end="${r.endereco_id || ''}"
              class="btn btn-sm btn-success sel-origem">
              Efetivar transferência
            </button>
          </td>`;
        frg.appendChild(tr);
      });
      $tblResumoBody.append(frg);
    }

    function renderTotais(rows) {
      if (!$tblTotaisBody?.length) return;
      $tblTotaisBody.empty();
      if (!rows.length) {
        $tblTotaisBody.append('<tr><td colspan="4" class="text-center text-muted">Sem dados.</td></tr>');
        return;
      }
      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${r.deposito ?? ''}</td>
          <td class="text-end">${nf3.format(+r.fisico || 0)}</td>
          <td class="text-end">${nf3.format(+r.reservado || 0)}</td>
          <td class="text-end fw-semibold">${nf3.format(+r.disponivel || 0)}</td>`;
        frg.appendChild(tr);
      });
      $tblTotaisBody.append(frg);
    }

    // Histórico
    async function carregarHistorico(produtoId, dtIni, dtFim) {
      if (!R.historicoProduto) return;
      const url = new URL(resolveUrl(R.historicoProduto));
      url.searchParams.set('produto_id', produtoId);
      if (dtIni) url.searchParams.set('dt_ini', dtIni);
      if (dtFim) url.searchParams.set('dt_fim', dtFim);

      $tblHistBody.html('<tr><td colspan="9" class="text-center">Carregando…</td></tr>');
      try {
        const j = await $.get(url.toString());
        if (!j.ok) throw new Error(j.message || 'Erro ao carregar histórico.');
        renderHistorico(j.historico || []);
      } catch (e) {
        console.error(e);
        $tblHistBody.html('<tr><td colspan="9" class="text-center text-danger">Falha ao carregar.</td></tr>');
      }
    }
    function renderHistorico(rows) {
      $tblHistBody.empty();
      if (!rows.length) {
        $tblHistBody.append('<tr><td colspan="9" class="text-center text-muted">Sem movimentações.</td></tr>');
        return;
      }
      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const pairBtn = r.pair_key
          ? `<button type="button" class="btn btn-xs btn-outline-secondary js-pair"
                  data-pair="${r.pair_key}" title="Ver linha correspondente">↔</button>`
          : '';
        const tr = document.createElement('tr');
        tr.setAttribute('data-pair', r.pair_key || '');
        if (r.transfer_kind) tr.classList.add('is-transfer', `is-${r.transfer_kind}`);
        tr.innerHTML = `
          <td>${r.data ?? ''}</td>
          <td>${(r.operacao ?? '')} ${pairBtn}</td>
          <td>${r.deposito ?? ''}</td>
          <td>${r.galpao ?? ''}</td>
          <td>${r.rua ?? '-'}</td>
          <td>${r.local ?? '-'}</td>
          <td class="text-end">${r.entrada != null ? nf3.format(+r.entrada) : ''}</td>
          <td class="text-end">${r.saida   != null ? nf3.format(+r.saida)   : ''}</td>
          <td class="text-end fw-semibold">${nf3.format(+r.saldo || 0)}</td>`;
        frg.appendChild(tr);
      });
      $tblHistBody.append(frg);
    }
    $('#tbl_hist tbody').on('click', '.js-pair', function () {
      const key = $(this).data('pair');
      if (!key) return;
      $('#tbl_hist tbody tr').removeClass('pair-hi');
      const $rows = $(`#tbl_hist tbody tr[data-pair="${key}"]`).addClass('pair-hi');
      if ($rows.length) $rows.get($rows.length - 1)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // Combos em cascata
    async function carregarDepositos() {
      if (!R.depositos) return;
      const deps = await $.get(resolveUrl(R.depositos));
      const opts = ['<option value="">Selecione...</option>']
        .concat((deps || []).map(d => `<option value="${d.id}">${d.nome}</option>`)).join('');
      $('#dep_origem').html(opts);  $('#dep_destino').html(opts);
      $('#galpao_origem').html('<option value="">Selecione o depósito...</option>');
      $('#galpao_destino').html('<option value="">Selecione o depósito...</option>');
      $('#end_origem').html('<option value="">Selecione o galpão...</option>');
      $('#end_destino').html('<option value="">(opcional)</option>');
    }
    async function carregarGalpoes(depId, $sel) {
      if (!depId || !R.galpoesPorDepositoTpl) {
        $sel.html('<option value="">Selecione o depósito...</option>');
        return;
      }
      const url = replaceId(R.galpoesPorDepositoTpl, depId);
      const rows = await $.get(url);
      $sel.html(
        (rows && rows.length)
          ? '<option value="">Selecione...</option>' + rows.map(g => `<option value="${g.id}">${g.nome}</option>`).join('')
          : '<option value="">(Sem galpões)</option>'
      );
    }
    async function carregarLocais(galpId, $sel, destino=false) {
      if (!galpId || !R.locaisPorGalpaoTpl) {
        $sel.html(destino ? '<option value="">(opcional)</option>' : '<option value="">Selecione o galpão...</option>');
        return;
      }
      const url = replaceId(R.locaisPorGalpaoTpl, galpId);
      const rows = await $.get(url);
      $sel.html(
        (rows && rows.length)
          ? '<option value="">Selecione...</option>' + rows.map(l => `<option value="${l.id}">${[l.rua,l.local].filter(Boolean).join(' / ')}</option>`).join('')
          : (destino ? '<option value="">(Sem locais — opcional)</option>' : '<option value="">(Sem locais)</option>')
      );
    }

    // Origem muda
    $('#dep_origem').on('change', async () => {
      await carregarGalpoes($('#dep_origem').val(), $('#galpao_origem'));
      $('#end_origem').html('<option value="">Selecione o galpão...</option>');
      if (isComboIgual()) $('#end_destino').val('');
    });
    $('#galpao_origem').on('change', async () => {
      await carregarLocais($('#galpao_origem').val(), $('#end_origem'), false);
      if (isComboIgual()) $('#end_destino').val('');
    });
    $('#end_origem').on('change', () => { if (isComboIgual()) $('#end_destino').val(''); });

    // Destino muda
    $('#dep_destino').on('change', async () => {
      await carregarGalpoes($('#dep_destino').val(), $('#galpao_destino'));
      $('#end_destino').html('<option value="">(opcional)</option>');
    });
    $('#galpao_destino').on('change', async () => {
      await carregarLocais($('#galpao_destino').val(), $('#end_destino'), true);
      evitarMesmoEndereco($('#galpao_destino'));
    });
    $('#end_destino').on('change', function () { evitarMesmoEndereco($('#end_destino')); });

    // Selecionar origem pelo resumo -> abre modal
    $tblResumoBody.on('click', '.sel-origem', async function () {
      const depId = $(this).data('dep');
      const galpId = $(this).data('galpao');
      const endId = $(this).data('end');
      if (depId)  { $('#dep_origem').val(String(depId));   await carregarGalpoes(depId, $('#galpao_origem')); }
      if (galpId) { $('#galpao_origem').val(String(galpId)); await carregarLocais(galpId, $('#end_origem'), false); }
      if (endId)  { $('#end_origem').val(String(endId)); }

      if (isComboIgual()) { $('#end_destino').val(''); }

      const m = getTransferModal(); if (m) m.show();
    });

    // Transferir
    $btnTransf.on('click', async () => {
      if (!R.store) return alert('Rota de gravação não configurada.');

      const motivoTexto = ($('#motivo_transfer').val() || '').trim()
        ? $('#motivo_transfer').find('option:selected').text().trim()
        : '';

      const dtMov = $dtMov.length && $dtMov.val() ? $dtMov.val() : todayStr();
      if (dtMov > todayStr()) { alert('A data de transferência não pode ser futura.'); return; }

      const payload = {
        produto_id:         +($('#produto_id').val() || 0),
        endereco_origem:    +($('#end_origem').val() || 0),
        endereco_destino:   +($('#end_destino').val() || 0),
        galpao_origem_id:   +($('#galpao_origem').val() || 0),
        galpao_destino_id:  +($('#galpao_destino').val() || 0),
        qtd:                parseFloat(($('#qtd').val() || '0').toString().replace(',', '.')) || 0,
        obs:                motivoTexto,
        data_movimento:     dtMov
      };

      if (!payload.produto_id) { alert('Selecione um produto.'); return; }
      if (!payload.endereco_origem && !payload.galpao_origem_id) { alert('Informe a ORIGEM (galpão ou local).'); return; }
      if (!payload.endereco_destino && !payload.galpao_destino_id){ alert('Informe o DESTINO (galpão ou local).'); return; }
      const mesmaLocal  = payload.endereco_origem && payload.endereco_destino && (payload.endereco_origem === payload.endereco_destino);
      const mesmoGalpao = !payload.endereco_origem && !payload.endereco_destino &&
                          payload.galpao_origem_id && payload.galpao_destino_id &&
                          (payload.galpao_origem_id === payload.galpao_destino_id);
      if (mesmaLocal || mesmoGalpao) { alert('Origem e destino devem ser diferentes.'); return; }
      if (isComboIgual()) { alert('Destino não pode ser exatamente igual à origem.'); return; }
      if (payload.qtd <= 0) { alert('Informe uma quantidade válida.'); return; }
      if (!payload.obs) { alert('Selecione o motivo da transferência.'); $('#motivo_transfer').focus(); return; }

      try {
        const res = await fetch(resolveUrl(R.store), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
          body: JSON.stringify(payload)
        });
        const j = await res.json();
        if (!j.ok) throw new Error(j.message || 'Erro ao transferir.');

        alert('Transferência concluída!');
        $('#btn_buscar').trigger('click'); // recarrega
        $('#qtd').val(''); $('#motivo_transfer').val('');
        const m = getTransferModal(); if (m) m.hide();
      } catch (err) {
        alert(err.message);
      }
    });

    // Limpar
    $btnLimpar.on('click', () => {
      $('#produto_id, #busca_produto, #dt_ini, #dt_fim').val('');
      $cardResumo.addClass('d-none'); $cardHistorico.addClass('d-none');
      $tblResumoBody.empty(); $tblTotaisBody?.empty(); $tblHistBody && $tblHistBody.empty();

      $('#dep_origem, #dep_destino').val('');
      $('#galpao_origem').html('<option value="">Selecione o depósito...</option>');
      $('#galpao_destino').html('<option value="">Selecione o depósito...</option>');
      $('#end_origem').html('<option value="">Selecione o galpão...</option>');
      $('#end_destino').html('<option value="">(opcional)</option>');

      $('#qtd, #motivo_transfer').val('');
      if ($dtMov.length) $dtMov.val(todayStr());

      $('#produto_chip').html('');
      setProdutoImg('');
      if ($('#produto_preview').length) $('#produto_preview').attr('src', '');
      setFooterTotals({ fisico: 0, reservado: 0, disponivel: 0 });

      const m = getTransferModal(); if (m) m.hide();
    });

    // Reset leve ao fechar a modal
    if (modalEl) {
      modalEl.addEventListener('hidden.bs.modal', () => { $('#qtd').val(''); });
    }
  }

  // Dispara quando abre a aba
  $(document).on('shown.bs.tab', TAB_SEL, () => loadParcial(false));
  if ($(PANE_SEL).hasClass('show') && $(PANE_SEL).hasClass('active')) loadParcial(false);

  // Disponibiliza um recarregar externo
  window.reloadTransferencias = () => loadParcial(true);

})(jQuery, window, document);
