// public/assets/js/transferencia.js — versão ajustada (31/10/2025)
; (function ($, window, document) {
  "use strict";

  // ============================
  //  CONSTANTES / ROTAS
  // ============================
  const TAB_SEL = 'a#transf-prod-tab[data-bs-toggle="pill"]';
  const PANE_SEL = '#transf_prod';
  const TARGET = '#retorno_transf_produtos';

  const ROOT = (window.SC_ROUTES || {});
  const RP = (ROOT.transfer || {});
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const R = {
    index: RP.index || ROOT.transfIndex,
    store: RP.store || ROOT.transfStore,
    depositos: RP.depositos || ROOT.transfDepositos,
    buscarProdutos: RP.buscarProdutos || ROOT.transfBuscarProd,
    resumoProduto: RP.resumoProduto || ROOT.transfResumo,
    historicoProduto: RP.historicoProduto || ROOT.transfHistorico,
    galpoesPorDepositoTpl: RP.galpoesPorDepositoTpl || ROOT.transfGalpoesDep,
    locaisPorGalpaoTpl: RP.locaisPorGalpaoTpl || ROOT.transfLocaisGalp,
    enderecosPorDepositoTpl: RP.enderecosPorDepositoTpl || ROOT.transfEnderecosDep,
    // NOTEIROS
    noteirosSelect2: (RP.noteirosSelect2 || (ROOT.transfer && ROOT.transfer.noteirosSelect2)) || null
  };

  // ============================
  //  HELPERS
  // ============================
  const nf3 = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  let carregado = false;

  function resolveUrl(u) { if (!u) return u; const s = String(u); if (/^https?:\/\//i.test(s)) return s; if (s.startsWith('/')) return location.origin + s; return location.origin + '/' + s.replace(/^\/+/, ''); }
  function replaceId(templateOrUrl, id) { const s = String(templateOrUrl || ''); return resolveUrl(s.replace(/__ID__/g, String(id)).replace(/:id/g, String(id)).replace(/{id}/gi, String(id))); }
  function cacheBuster(url) { try { url.searchParams.set('_', Date.now()); } catch { } return url; }
  function todayStr() { const d = new Date(); const m = String(d.getMonth() + 1).padStart(2, '0'); const day = String(d.getDate()).padStart(2, '0'); return `${d.getFullYear()}-${m}-${day}`; }
  function imageUrlFrom(p) {
    if (!p) return null;
    if (p.image_url) return resolveUrl(p.image_url);
    const path = p.caminho || p.anexo; if (!path) return null;
    const clean = String(path).replace(/^\/+/, '');
    if (/^https?:\/\//i.test(clean)) return clean;
    if (p.id) return `/storage/produtos/${p.id}/${clean}`;
    return '/storage/produtos/' + clean;
  }

  // GET/POST com AbortController
  function getJson(url) {
    const ctrl = new AbortController();
    const p = fetch(url, { signal: ctrl.signal }).then(r => r.json ? r.json() : r);
    p.abort = () => ctrl.abort();
    return p;
  }
  function postJson(url, payload) {
    const ctrl = new AbortController();
    const p = fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify(payload),
      signal: ctrl.signal
    }).then(async r => {
      const ct = r.headers.get('content-type') || '';
      const data = ct.includes('application/json') ? await r.json() : { ok: r.ok };
      if (!r.ok) throw new Error(data.message || `Erro HTTP ${r.status}`);
      return data;
    });
    p.abort = () => ctrl.abort();
    return p;
  }

  // ============================
  //  CARREGAR PARCIAL
  // ============================
  async function loadParcial(force = false) {
    if (!R.index) return;
    if (carregado && !force) return;
    const $t = $(TARGET);
    $t.html('<div class="p-3 text-center">Carregando transferência de produtos…</div>');
    try {
      const html = await $.get(resolveUrl(R.index) + '?partial=1&_=' + Date.now());
      $t.html(html);
      carregado = true;
      bindInside();
    } catch (e) {
      console.error(e);
      $t.html('<div class="alert alert-danger m-3">Falha ao carregar a tela.</div>');
    }
  }

  // ============================
  //  BIND INTERNO
  // ============================
  function bindInside() {
    // principais
    const $busca = $('#busca_produto');
    const $produtoId = $('#produto_id');
    const $dtIni = $('#dt_ini');
    const $dtFim = $('#dt_fim');
    const $btnBuscar = $('#btn_buscar');

    // NOTEIROS
    const $noteiroFiltro = $('#filtro_noteiro_id');
    const $noteiroModal = $('#noteiro_id_modal');
    const $noteiroCount = $('#noteiro_count');
    const $noteiroTags = $('#noteiro_tags'); // <— mostrará as “pílulas”
    const $page = $('.tp-page');
    const urlNoteirosAmplo = ($page.data('url-noteiros') || R.noteirosSelect2 || '').toString();
    const urlNoteirosEndereco = ($page.data('url-noteiros-endereco') || '').toString();

    // cards/tabelas
    const $cardResumo = $('#card_resumo');
    const $cardHistorico = $('#card_historico');
    const $tblResumoBody = $('#tbl_resumo tbody');
    const $tblTotaisBody = $('#tbl_totais tbody'); // opcional
    const $tblHistBody = $('#tbl_hist tbody');

    // imagens
    const $resumoImg = $('#resumo_img');
    const $previewImg = $('#produto_preview');
    const $resumoEmpty = $('#resumo_img_empty');
    const $zoomBtn = $('#btn_zoom_preview');
    const $imgModal = $('#modal_img_prod');
    const $imgModalSrc = $('#modal_img_prod_src');
    let produtoImgUrl = '';

    // modal
    const modalEl = document.getElementById('modal_transferencia');
    const getTransferModal = () => modalEl ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)) : null;

    const $depOrigem = $('#dep_origem');
    const $galpOrigem = $('#galpao_origem');
    const $endOrigem = $('#end_origem');
    const $depDestino = $('#dep_destino');
    const $galpDestino = $('#galpao_destino');
    const $endDestino = $('#end_destino');
    const $dtMov = $('#data_movimento');
    const $qtd = $('#qtd');
    const $btnTransf = $('#btn_transferir');
    const $btnLimpar = $('#btn_limpar');

    // collapse preferências
    const histCollapseEl = document.getElementById('hist_collapse');
    const btnHistToggle = document.getElementById('btn_hist_toggle');
    const histCollapse = histCollapseEl ? new bootstrap.Collapse(histCollapseEl, { toggle: false }) : null;
    const histPrefCollapsed = localStorage.getItem('histCollapsed') !== '0';
    if (histCollapse) {
      if (histPrefCollapsed) { histCollapse.hide(); if (btnHistToggle) { btnHistToggle.textContent = 'Expandir'; btnHistToggle.setAttribute('aria-expanded', 'false'); } }
      else { histCollapse.show(); if (btnHistToggle) { btnHistToggle.textContent = 'Minimizar'; btnHistToggle.setAttribute('aria-expanded', 'true'); } }
      histCollapseEl.addEventListener('shown.bs.collapse', () => { localStorage.setItem('histCollapsed', '0'); if (btnHistToggle) { btnHistToggle.textContent = 'Minimizar'; btnHistToggle.setAttribute('aria-expanded', 'true'); } });
      histCollapseEl.addEventListener('hidden.bs.collapse', () => { localStorage.setItem('histCollapsed', '1'); if (btnHistToggle) { btnHistToggle.textContent = 'Expandir'; btnHistToggle.setAttribute('aria-expanded', 'false'); } });
    }

    // trava data futura
    if ($dtMov.length) {
      const today = todayStr();
      $dtMov.attr('max', today);
      if (!$dtMov.val()) $dtMov.val(today);
      $dtMov.on('change', function () { if (this.value && this.value > todayStr()) { alert('A data de transferência não pode ser futura.'); this.value = todayStr(); } });
    }

    // abort tokens
    let resumoReqCtrl = null;
    let histReqCtrl = null;

    // =====================
    //  NOTEIRO — Select2
    // =====================
    const origemParams = () => ({
      produto_id: parseInt($produtoId.val() || '0', 10) || '',
      deposito_id: parseInt($depOrigem.val() || '0', 10) || '',
      galpao_id: parseInt($galpOrigem.val() || '0', 10) || '',
      local_id: parseInt($endOrigem.val() || '0', 10) || ''
    });
    const origemPreenchida = () => { const o = origemParams(); return !!(o.produto_id && o.deposito_id && o.galpao_id && o.local_id); };

    function s2StatusDot(status) {
      const ok = String(status || '').toLowerCase() === 'em_estoque';
      const cls = ok ? 's2-dot s2-dot-ok' : 's2-dot s2-dot-down';
      return `<span class="${cls}"></span>`;
    }
    function templateResult(item) {
      if (item.loading) return item.text;
      const id = item.id || '';
      const st = (item.status || item.extra_status || '').toString() || '';
      return $(`<div class="s2-item-line">
                  <div><span class="s2-id">${id}</span></div>
                  <div class="s2-status">${s2StatusDot(st)}${st || ''}</div>
                </div>`);
    }

    // --- pílulas fora do Select2
    function renderNoteiroTags($el) {
      if (!$noteiroTags.length) return;
      const data = ($el.data('select2') ? $el.select2('data') : []) || [];
      $noteiroTags.empty();
      data.forEach(d => {
        const id = String(d.id || '').trim();
        if (!id) return;
        const $tag = $(`
          <span class="noteiro-tag">
            <span class="id">${id}</span>
            <button type="button" class="rm" data-id="${id}" aria-label="Remover ${id}">×</button>
          </span>`);
        $noteiroTags.append($tag);
      });
      $noteiroTags.off('click', '.rm').on('click', '.rm', function () {
        const id = String($(this).data('id') || '');
        const vals = ($el.val() || []).filter(v => String(v) !== id);
        $el.val(vals).trigger('change');
      });
    }

    function initSelect2Noteiro($el) {
      if (!$el.length || !$.fn.select2) return;

      const placeholder = $el.data('placeholder') || ($page.data('placeholder-noteiros') || 'Selecione ou digite os IDs');
      const sourceMode = ($el.data('source') || '').toString(); // "endereco" | ""
      const useEndereco = (sourceMode === 'endereco') && !!urlNoteirosEndereco;
      const isMultiple = $el.prop('multiple') === true;

      $el.find('option[value=""], option[value="0"]').remove();
      const v0 = $el.val();
      if (v0 === '0' || (Array.isArray(v0) && v0.includes('0'))) { $el.val(null); }

      if ($el.data('select2')) $el.select2('destroy');
      const $parentModal = $el.closest('.modal');
      const dropdownParent = $parentModal.length ? $parentModal : $(document.body);

      $el.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder,
        allowClear: true,
        minimumInputLength: 0,
        closeOnSelect: isMultiple ? false : true,
        dropdownParent,
        escapeMarkup: m => m,
        templateResult,
        tags: false,
        createTag: () => null,
        dropdownCssClass: 's2-noteiros-dd',
        ajax: {
          url: useEndereco ? resolveUrl(urlNoteirosEndereco) : resolveUrl(urlNoteirosAmplo),
          dataType: 'json',
          delay: 200,
          data: function (params) {
            const term = (params.term || '').trim();
            if (useEndereco) {
              const o = origemParams();
              return { q: term, produto_id: o.produto_id, deposito_id: o.deposito_id, galpao_id: o.galpao_id, local_id: o.local_id };
            }
            return { q: term, produto_id: parseInt($produtoId.val() || '0', 10) || '' };
          },
          processResults: function (data) {
            let results = Array.isArray(data?.results) ? data.results : [];

            // mantém só em_estoque
            results = results.filter(it => {
              if (typeof it?.status !== 'undefined') return String(it.status).toLowerCase() === 'em_estoque';
              return /(?:^|[\s·-])em_estoque/i.test(String(it?.text || ''));
            });

            results = results.map(it => {
              const rawId = it?.id ?? it?.noteiro_id ?? it?.value ?? '';
              const idStr = String(rawId).trim();
              const status = (it?.status || 'em_estoque').toString();
              const text = it?.text ? String(it.text) : (idStr ? `${idStr} — ${status}` : '');
              return { id: idStr, text, status };
            }).filter(it => it.id.length > 0 && it.id !== '0');

            return { results };
          },
          cache: true,
          transport: function (params, success, failure) {
            if (useEndereco && !origemPreenchida()) { success({ results: [] }); return; }
            const request = $.ajax(params); request.then(success); request.fail(failure); return request;
          }
        },
        language: {
          inputTooShort: () => 'Digite para pesquisar…',
          noResults: () => 'Nenhum noteiro elegível neste endereço.'
        }
      });

      if (useEndereco) {
        $el.off('select2:opening.__guard').on('select2:opening.__guard', function (ev) {
          if (!origemPreenchida()) {
            ev.preventDefault();
            alert('Selecione Depósito, Galpão e Local de ORIGEM para listar os noteiros deste endereço.');
            $('#end_origem').focus();
          }
        });
      }

      $el.off('select2:selecting.__guard').on('select2:selecting.__guard', function (ev) {
        const cand = ev.params?.args?.data;
        const id = (cand?.id ?? '').toString().trim();
        if (!id || id === '0') { ev.preventDefault(); }
      });

      $el.off('change.__qtyMulti').on('change.__qtyMulti', function () {
        const vals = ($(this).val() || []);
        const n = Array.isArray(vals) ? vals.length : (vals ? 1 : 0);
        if (n > 0) { $qtd.val(n.toFixed(3)).prop('readonly', true); }
        else { $qtd.val('').prop('readonly', false); }
        if ($noteiroCount.length) $noteiroCount.text(n ? `${n} selecionado(s)` : '0 selecionado(s)');
        renderNoteiroTags($el);
      });

      $el.off('select2:open.__focus').on('select2:open.__focus', () => {
        setTimeout(() => {
          const input = document.querySelector('.select2-container--open .select2-search__field');
          if (input) input.focus();
        }, 0);
      });

      renderNoteiroTags($el);
    }

    // init
    initSelect2Noteiro($noteiroFiltro);
    initSelect2Noteiro($noteiroModal);
    if (modalEl) { modalEl.addEventListener('shown.bs.modal', () => { initSelect2Noteiro($noteiroModal); }); }

    function resetNoteiros() {
      if ($noteiroFiltro.length) { if ($noteiroFiltro.data('select2')) $noteiroFiltro.val(null).trigger('change'); else $noteiroFiltro.val(''); }
      if ($noteiroModal.length) { if ($noteiroModal.data('select2')) $noteiroModal.val(null).trigger('change'); else $noteiroModal.val(''); }
      if ($noteiroCount.length) $noteiroCount.text('0 selecionado(s)');
      if ($noteiroTags.length) $noteiroTags.empty();
    }
    function refreshNoteirosEndereco() {
      if ($noteiroModal.length && $noteiroModal.data('select2')) { $noteiroModal.val(null).trigger('change'); }
    }

    // =====================
    //  BUSCA PRODUTO (AC)
    // =====================
    let timer = null, $popup = null;
    function hidePopup() { if ($popup) { $popup.remove(); $popup = null; } }

    function setProdutoImg(url) {
      produtoImgUrl = url || '';
      const has = !!produtoImgUrl;
      const onImgError = () => { produtoImgUrl = ''; $resumoImg.addClass('d-none').attr('src', ''); $resumoEmpty.removeClass('d-none'); $zoomBtn.addClass('d-none').prop('disabled', true); };
      if ($resumoImg.length) { $resumoImg.off('error').on('error', onImgError); }
      if ($resumoImg.length) $resumoImg.attr('src', has ? produtoImgUrl : '').toggleClass('d-none', !has);
      if ($previewImg.length) $previewImg.attr('src', has ? produtoImgUrl : '').toggleClass('d-none', !has);
      if ($resumoEmpty.length) $resumoEmpty.toggleClass('d-none', has);
      if ($zoomBtn.length) $zoomBtn.toggleClass('d-none', !has).prop('disabled', !has);
    }
    function abrirZoom() { if (!produtoImgUrl) return; $imgModalSrc.attr('src', produtoImgUrl); bootstrap.Modal.getOrCreateInstance($imgModal[0]).show(); }
    if ($zoomBtn.length) $zoomBtn.on('click', abrirZoom);
    if ($resumoImg.length) $resumoImg.on('click', abrirZoom).css('cursor', 'zoom-in');
    if ($previewImg.length) $previewImg.on('click', abrirZoom).css('cursor', 'zoom-in');

    $busca.on('input', function () {
      clearTimeout(timer);
      const q = this.value.trim();
      if (!R.buscarProdutos || q.length < 1) { hidePopup(); return; }
      timer = setTimeout(async () => {
        try {
          const url = cacheBuster(new URL(resolveUrl(R.buscarProdutos)));
          url.searchParams.set('q', q);
          const items = await $.get(url.toString());
          renderPopup(Array.isArray(items) ? items : []);
        } catch { hidePopup(); }
      }, 250);
    });
    $busca.on('keydown', async (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      const $first = $popup && $popup.find('.ac-item').first();
      if ($first && $first.length) { $first.trigger('click'); return; }
      try {
        if (!R.buscarProdutos) return;
        const url = cacheBuster(new URL(resolveUrl(R.buscarProdutos)));
        url.searchParams.set('q', ($busca.val() || '').trim());
        const items = await $.get(url.toString());
        if (Array.isArray(items) && items.length) selectProduto(items[0]);
      } catch { }
      $('#btn_buscar').click();
    });

    function selectProduto(p) {
      if (!p) return;
      const sku = (p.sku ?? '') + '';
      const nome = (p.nome_descricao ?? '') + '';
      const nick = (p.apelido ?? '') + '';
      const rotulo = nick || nome || sku || p.id;
      $busca.val(`${sku ? sku + ' — ' : ''}${rotulo}`);
      $produtoId.val(p.id);
      $('#produto_chip').html(`Selecionado: <span class="badge bg-primary">${rotulo}</span>`);
      setProdutoImg(imageUrlFrom(p));
      resetNoteiros();
    }

    function renderPopup(items) {
      hidePopup();
      if (!items.length) return;
      $popup = $('<div/>', { class: 'position-absolute bg-white border rounded w-100 shadow-sm' })
        .css({ zIndex: 1000, maxHeight: '260px', overflowY: 'auto', marginTop: '2px' });
      items.forEach(p => {
        const sku = (p.sku ?? '') + '';
        const nome = (p.nome_descricao ?? '') + '';
        const nick = (p.apelido ?? '') + '';
        const $btn = $('<button/>', { type: 'button', class: 'w-100 text-start px-2 py-2 btn btn-link ac-item', style: 'text-decoration:none' });
        $('<div/>').text(`${sku ? sku + ' — ' : ''}${nome || nick || '(sem descrição)'}`).appendTo($btn);
        if (nick) $('<div/>', { class: 'small text-muted' }).text('apelido: ' + nick).appendTo($btn);
        $btn.on('click', () => { selectProduto(p); hidePopup(); });
        $popup.append($btn);
      });
      $busca.parent().css('position', 'relative').append($popup);
    }
    $(document).on('click', (e) => { if ($popup && !$popup[0].contains(e.target) && e.target !== $busca[0]) hidePopup(); });

    // =====================
    //  RESUMO + HISTÓRICO
    // =====================
    function ensureResumoFooter() {
      const $tbl = $('#tbl_resumo'); if (!$tbl.length) return null;
      let $tf = $tbl.find('tfoot');
      if (!$tf.length) {
        $tf = $('<tfoot><tr>'
          + '<th colspan="4" class="text-end">Totais:</th>'
          + '<th class="text-end" id="ft_entradas">0</th>'
          + '<th class="text-end" id="ft_saidas">0</th>'
          + '<th class="text-end" id="ft_reservado">0</th>'
          + '<th class="text-end fw-semibold" id="ft_disponivel">0</th>'
          + '<th></th>'
          + '</tr></tfoot>');
        $tbl.append($tf);
      }
      return $tf;
    }
    function setFooterTotals(t) {
      ensureResumoFooter();
      const e = t && t.entradas != null ? +t.entradas : 0;
      const s = t && t.saidas != null ? +t.saidas : (t.saídas != null ? +t.saídas : 0);
      const r = t && t.reservado != null ? +t.reservado : 0;
      const d = t && t.disponivel != null ? +t.disponivel : 0;
      $('#ft_entradas').text(nf3.format(e));
      $('#ft_saidas').text(nf3.format(s));
      $('#ft_reservado').text(nf3.format(r));
      $('#ft_disponivel').text(nf3.format(d));
    }
    // Totais: somar E/S/Res/Disp apenas onde Disponível > 0 (política visual); sem “físico”
    function computeAndSetFooterTotalsFromRows(rows) {
      const arr = Array.isArray(rows) ? rows : [];

      // ignora todas as linhas com deposito_id = 8
      const valid = arr.filter(r => String(r.deposito_id) !== '8');

      // Entradas / Reservado / Disponível apenas onde Disponível > 0
      const pos = valid.filter(r => (+r.saldo_disponivel || 0) > 0);
      const e = pos.reduce((a, r) => a + (+r.entradas || 0), 0);
      const r = pos.reduce((a, r) => a + (+r.reservado || 0), 0);
      const d = pos.reduce((a, r) => a + (+r.saldo_disponivel || 0), 0);

      // Saídas: somar todas (inclui disponíveis negativos/zero)
      const s = valid.reduce((a, r) => a + (+r.saídas || +r.saidas || 0), 0);

      setFooterTotals({ entradas: e, saidas: s, reservado: r, disponivel: d });
    }

    function setFooterTotalsFromResponse(j) {
      computeAndSetFooterTotalsFromRows(j?.resumo_enderecos || []);
    }

    // >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    // RENDER RESUMO — Entradas / Saídas / Reservado / Disponível
    // >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    // >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    // RENDER RESUMO — Entradas / Saídas / Reservado / Disponível
    // >>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>>
    function renderResumo(rows) {
      $tblResumoBody.empty();
      ensureResumoFooter();

      if (!rows.length) {
        $tblResumoBody.append('<tr><td colspan="9" class="text-center text-muted">Sem movimentações para este produto.</td></tr>');
        setFooterTotals({ entradas: 0, saidas: 0, reservado: 0, disponivel: 0 });
        return;
      }

      const frg = document.createDocumentFragment();

      rows.forEach(r => {
        const idSuffix = r.endereco_id ? `loc-${r.endereco_id}` : `g-${r.galpao_id || '0'}`;
        const isMontagem = String(r.deposito_id) === '8';

        // valores brutos vindos do backend
        const entradasRaw = (+r.entradas || 0);
        const saidasRaw = (+r.saídas || +r.saidas || 0);
        const reservado = (+r.reservado || 0);
        const disponivel = (+r.saldo_disponivel || 0);

        // Regras de visualização para depósito 8 (montagem)
        const entradasVis = isMontagem ? (entradasRaw + saidasRaw) : entradasRaw;
        const saidasVis = isMontagem ? 0 : saidasRaw;

        // Ação: sem botão no depósito 8; nos demais só com disponível > 0
        let acaoHtml = '';
        if (isMontagem) {
          acaoHtml = '<span class="badge badge-consumo">Consumo de Produção</span>';
        } else if (disponivel > 0) {
          acaoHtml = `
        <button id="btn-efetivar-${idSuffix}"
                data-dep="${r.deposito_id}"
                data-galpao="${r.galpao_id || ''}"
                data-end="${r.endereco_id || ''}"
                data-avail="${disponivel}"
                class="btn btn-sm btn-success sel-origem">Efetivar transferência</button>`;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
      <td>${r.deposito ?? ''}</td>
      <td>${r.galpao ?? ''}</td>
      <td>${r.rua ?? '-'}</td>
      <td>${r.local ?? '-'}</td>
      <td class="text-end">${nf3.format(entradasVis)}</td>
      <td class="text-end">${nf3.format(saidasVis)}</td>
      <td class="text-end">${nf3.format(reservado)}</td>
      <td class="text-end fw-semibold">${nf3.format(disponivel)}</td>
      <td class="text-center">${acaoHtml}</td>`;
        frg.appendChild(tr);
      });

      $tblResumoBody.append(frg);

      const hasDep8 = (Array.isArray(rows) ? rows : []).some(r => String(r.deposito_id) === '8');
      $('#dep8_hint').toggleClass('d-none', !hasDep8);
    }


    function renderTotais(rows) {
      if (!($tblTotaisBody && $tblTotaisBody.length)) return;
      $tblTotaisBody.empty();
      if (!rows.length) { $tblTotaisBody.append('<tr><td colspan="6" class="text-center text-muted">Sem dados.</td></tr>'); return; }
      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${r.deposito ?? ''}</td>
          <td class="text-end">${nf3.format(+r.entradas || 0)}</td>
          <td class="text-end">${nf3.format(+r.saídas || +r.saidas || 0)}</td>
          <td class="text-end">${nf3.format(+r.reservado || 0)}</td>
          <td class="text-end fw-semibold">${nf3.format(+r.disponivel || +r.saldo_disponivel || 0)}</td>`;
        frg.appendChild(tr);
      });
      $tblTotaisBody.append(frg);
    }

    function renderHistorico(rows) {
      $tblHistBody.empty();
      if (!rows.length) { $tblHistBody.append('<tr><td colspan="9" class="text-center text-muted">Sem movimentações.</td></tr>'); return; }
      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const pairBtn = r.pair_key ? `<button type="button" class="btn btn-xs btn-outline-secondary js-pair" data-pair="${r.pair_key}" title="Ver linha correspondente">↔</button>` : '';
        const badge = r.transfer_kind === 'origem' ? '<span class="badge bg-danger ms-1">TS</span>' : (r.transfer_kind === 'destino' ? '<span class="badge bg-success ms-1">TE</span>' : '');
        const tr = document.createElement('tr');
        tr.setAttribute('data-pair', r.pair_key || '');
        if (r.transfer_kind) tr.classList.add('is-transfer', `is-${r.transfer_kind}`);
        tr.innerHTML = `
          <td>${r.data ?? ''}</td>
          <td>${(r.operacao ?? '')} ${pairBtn} ${badge}</td>
          <td>${r.deposito ?? ''}</td>
          <td>${r.galpao ?? ''}</td>
          <td>${r.rua ?? '-'}</td>
          <td>${r.local ?? '-'}</td>
          <td class="text-end">${r.entrada != null ? nf3.format(+r.entrada) : ''}</td>
          <td class="text-end">${r.saida != null ? nf3.format(+r.saida) : ''}</td>
          <td class="text-end fw-semibold">${nf3.format(+r.saldo || 0)}</td>`;
        frg.appendChild(tr);
      });
      $tblHistBody.append(frg);
    }

    $('#tbl_hist tbody').on('click', '.js-pair', function () {
      const key = $(this).data('pair'); if (!key) return;
      $('#tbl_hist tbody tr').removeClass('pair-hi');
      const $rows = $(`#tbl_hist tbody tr[data-pair="${key}"]`).addClass('pair-hi');
      if ($rows.length) $rows.get($rows.length - 1)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // =====================
    //  CASCATA DE COMBOS
    // =====================
    async function carregarDepositos() {
      if (!R.depositos) return;
      const url = resolveUrl(R.depositos) + '?_=' + Date.now();
      const deps = await $.get(url);
      const opts = ['<option value="">Selecione...</option>']
        .concat((deps || []).map(d => `<option value="${d.id}">${d.nome}</option>`)).join('');
      $depOrigem.html(opts); $depDestino.html(opts);
      $galpOrigem.html('<option value="">Selecione o depósito...</option>');
      $galpDestino.html('<option value="">Selecione o depósito...</option>');
      $endOrigem.html('<option value="">Selecione o galpão...</option>');
      $endDestino.html('<option value="">(opcional)</option>');
    }
    async function carregarGalpoes(depId, $sel) {
      if (!depId || !R.galpoesPorDepositoTpl) { $sel.html('<option value="">Selecione o depósito...</option>'); return; }
      const url = replaceId(R.galpoesPorDepositoTpl, depId);
      const rows = await $.get(resolveUrl(url) + (url.includes('?') ? '&' : '?') + '_=' + Date.now());
      $sel.html((rows && rows.length)
        ? '<option value="">Selecione...</option>' + rows.map(g => `<option value="${g.id}">${g.nome}</option>`).join('')
        : '<option value="">(Sem galpões)</option>'
      );
    }
    async function carregarLocais(galpId, $sel, destino = false) {
      if (!galpId || !R.locaisPorGalpaoTpl) { $sel.html(destino ? '<option value="">(opcional)</option>' : '<option value="">Selecione o galpão...</option>'); return; }
      const url = replaceId(R.locaisPorGalpaoTpl, galpId);
      const rows = await $.get(resolveUrl(url) + (url.includes('?') ? '&' : '?') + '_=' + Date.now());
      $sel.html((rows && rows.length)
        ? '<option value="">Selecione...</option>' + rows.map(l => `<option value="${l.id}">${[l.rua, l.local].filter(Boolean).join(' / ')}</option>`).join('')
        : (destino ? '<option value="">(Sem locais — opcional)</option>' : '<option value="">(Sem locais)</option>')
      );
    }

    function getOrigem() { return { dep: $depOrigem.val() || '', galp: $galpOrigem.val() || '', loc: $endOrigem.val() || '' }; }
    function getDestino() { return { dep: $depDestino.val() || '', galp: $galpDestino.val() || '', loc: $endDestino.val() || '' }; }
    function isComboIgual() { const o = getOrigem(); const d = getDestino(); return o.dep && o.galp && o.loc && d.dep && d.galp && d.loc && o.dep === d.dep && o.galp === d.galp && o.loc === d.loc; }
    function evitarMesmoEndereco($changedSel) { if (isComboIgual()) { alert('Destino não pode ser exatamente igual à origem (depósito, galpão e local).'); $changedSel.val(''); } }

    $depOrigem.on('change', async () => { await carregarGalpoes($depOrigem.val(), $galpOrigem); $endOrigem.html('<option value="">Selecione o galpão...</option>'); refreshNoteirosEndereco(); if (isComboIgual()) $endDestino.val(''); });
    $galpOrigem.on('change', async () => { await carregarLocais($galpOrigem.val(), $endOrigem, false); refreshNoteirosEndereco(); if (isComboIgual()) $endDestino.val(''); });
    $endOrigem.on('change', () => { refreshNoteirosEndereco(); if (isComboIgual()) $endDestino.val(''); });

    $depDestino.on('change', async () => { await carregarGalpoes($depDestino.val(), $galpDestino); $endDestino.html('<option value="">(opcional)</option>'); });
    $galpDestino.on('change', async () => { await carregarLocais($galpDestino.val(), $endDestino, true); evitarMesmoEndereco($galpDestino); });
    $endDestino.on('change', function () { evitarMesmoEndereco($endDestino); });

    // selecionar origem pelo resumo
    $tblResumoBody.on('click', '.sel-origem', async function () {
      const depId = $(this).data('dep');
      const galpId = $(this).data('galpao');
      const endId = $(this).data('end');

      const avail = Number($(this).data('avail') || 0);
      if (avail <= 0) return; // regra: só bloqueia se não houver disponível

      if (depId) { $depOrigem.val(String(depId)); await carregarGalpoes(depId, $galpOrigem); }
      if (galpId) { $galpOrigem.val(String(galpId)); await carregarLocais(galpId, $endOrigem, false); }
      if (endId) { $endOrigem.val(String(endId)); }
      refreshNoteirosEndereco();
      if (isComboIgual()) $endDestino.val('');
      getTransferModal()?.show();
    });

    // =====================
    //  AÇÕES
    // =====================
    function lockBtn($btn) { $btn.prop('disabled', true).data('__locked', true); }
    function unlockBtn($btn) { $btn.prop('disabled', false).data('__locked', false); }

    // Buscar
    $btnBuscar.on('click', async () => {
      let pid = +$produtoId.val() || 0;
      if (!pid && $busca.val()?.trim()) {
        try {
          if (R.buscarProdutos) {
            const url = cacheBuster(new URL(resolveUrl(R.buscarProdutos)));
            url.searchParams.set('q', ($busca.val() || '').trim());
            const items = await $.get(url.toString());
            if (Array.isArray(items) && items.length) { selectProduto(items[0]); pid = +$produtoId.val() || 0; }
          }
        } catch { }
      }
      if (!pid) return alert('Selecione um produto pela busca.');
      if (!R.resumoProduto) return alert('Rota de resumo não configurada.');

      const noteiroId = ($noteiroFiltro.val() || '').toString().trim();

      resumoReqCtrl?.abort?.(); histReqCtrl?.abort?.();

      const url = cacheBuster(new URL(resolveUrl(R.resumoProduto)));
      url.searchParams.set('produto_id', pid);
      if ($dtIni.val()) url.searchParams.set('dt_ini', $dtIni.val());
      if ($dtFim.val()) url.searchParams.set('dt_fim', $dtFim.val());
      if (noteiroId) url.searchParams.set('noteiro_id', noteiroId);

      setFooterTotals({ entradas: 0, saidas: 0, reservado: 0, disponivel: 0 });
      $tblResumoBody.html('<tr><td colspan="9" class="text-center">Carregando…</td></tr>');
      lockBtn($btnBuscar);

      try {
        resumoReqCtrl = getJson(url.toString());
        const j = await resumoReqCtrl;
        if (!j?.ok) throw new Error(j?.message || 'Erro ao buscar resumo.');

        renderResumo(j.resumo_enderecos || []);
        setFooterTotalsFromResponse(j);

        await carregarDepositos();

        if (R.historicoProduto) {
          const hUrl = cacheBuster(new URL(resolveUrl(R.historicoProduto)));
          hUrl.searchParams.set('produto_id', pid);
          if ($dtIni.val()) hUrl.searchParams.set('dt_ini', $dtIni.val());
          if ($dtFim.val()) hUrl.searchParams.set('dt_fim', $dtFim.val());
          $tblHistBody.html('<tr><td colspan="9" class="text-center">Carregando…</td></tr>');
          histReqCtrl = getJson(hUrl.toString());
          const hj = await histReqCtrl;
          if (!hj?.ok) throw new Error(hj?.message || 'Erro ao carregar histórico.');
          renderHistorico(hj.historico || []);
        }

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
        if (err?.name === 'AbortError') return;
        console.error(err);
        $tblResumoBody.html('<tr><td colspan="9" class="text-center text-danger">Falha ao carregar.</td></tr>');
        setFooterTotals({ entradas: 0, saidas: 0, reservado: 0, disponivel: 0 });
      } finally {
        unlockBtn($btnBuscar);
      }
    });

    // Transferir
    let transfSending = false;
    $btnTransf.on('click', async () => {
      if (transfSending) return; transfSending = true; lockBtn($btnTransf);
      try {
        if (!R.store) throw new Error('Rota de gravação não configurada.');
        const motivoTexto = ($('#motivo_transfer').val() ? $('#motivo_transfer').find('option:selected').text().trim() : '') || '';
        const dtMov = $dtMov.val() || todayStr();
        if (dtMov > todayStr()) throw new Error('A data de transferência não pode ser futura.');

        const selectedNoteiros = ($('#noteiro_id_modal').val() || []);
        const payload = {
          produto_id: +($('#produto_id').val() || 0),
          endereco_origem: +($('#end_origem').val() || 0),
          endereco_destino: +($('#end_destino').val() || 0),
          galpao_origem_id: +($('#galpao_origem').val() || 0),
          galpao_destino_id: +($('#galpao_destino').val() || 0),
          qtd: parseFloat(String($('#qtd').val() || '0').replace(',', '.')) || 0,
          obs: motivoTexto,
          data_movimento: dtMov,
          noteiro_ids: Array.isArray(selectedNoteiros) ? selectedNoteiros : []
        };

        if (!payload.produto_id) throw new Error('Selecione um produto.');
        if (!payload.endereco_origem && !payload.galpao_origem_id) throw new Error('Informe a ORIGEM (galpão ou local).');
        if (!payload.endereco_destino && !payload.galpao_destino_id) throw new Error('Informe o DESTINO (galpão ou local).');

        if (payload.noteiro_ids.length > 0) {
          payload.qtd = payload.noteiro_ids.length;
          $('#qtd').val(payload.qtd.toFixed(3)).prop('readonly', true);
        }

        const origemBtn = document.querySelector(`.sel-origem[data-end="${payload.endereco_origem}"]`);
        const avail = origemBtn ? (+origemBtn.getAttribute('data-avail') || 0) : null;
        if (avail != null && payload.noteiro_ids.length > 0 && payload.noteiro_ids.length > avail) {
          throw new Error(`Você selecionou ${payload.noteiro_ids.length} noteiros, mas o saldo disponível na origem é ${avail}.`);
        }

        const mesmaLocal = payload.endereco_origem && payload.endereco_destino && (payload.endereco_origem === payload.endereco_destino);
        const mesmoGalpao = !payload.endereco_origem && !payload.endereco_destino && payload.galpao_origem_id && payload.galpao_destino_id && (payload.galpao_origem_id === payload.galpao_destino_id);
        if (mesmaLocal || mesmoGalpao) throw new Error('Origem e destino devem ser diferentes.');
        if (isComboIgual()) throw new Error('Destino não pode ser exatamente igual à origem.');
        if (payload.qtd <= 0) throw new Error('Informe uma quantidade válida.');
        if (!payload.obs) { $('#motivo_transfer').focus(); throw new Error('Selecione o motivo da transferência.'); }

        const j = await postJson(resolveUrl(R.store), payload);
        if (!j?.ok) throw new Error(j?.message || 'Erro ao transferir.');

        alert('Transferência concluída!');
        $('#btn_buscar').trigger('click');
        $('#qtd').val(''); $('#motivo_transfer').val('');
        if ($noteiroModal.length && $noteiroModal.data('select2')) $noteiroModal.val(null).trigger('change');
        getTransferModal()?.hide();
      } catch (err) {
        if (err?.name !== 'AbortError') alert(err.message || 'Falha ao transferir.');
      } finally {
        transfSending = false; unlockBtn($btnTransf);
      }
    });

    // Limpar
    $btnLimpar.on('click', () => {
      $('#produto_id, #busca_produto, #dt_ini, #dt_fim').val('');
      $cardResumo.addClass('d-none'); $cardHistorico.addClass('d-none');
      $tblResumoBody.empty(); if ($tblTotaisBody && $tblTotaisBody.length) $tblTotaisBody.empty();
      $tblHistBody.empty();

      $('#dep8_hint').addClass('d-none');

      $depOrigem.val(''); $depDestino.val('');
      $galpOrigem.html('<option value="">Selecione o depósito...</option>');
      $galpDestino.html('<option value="">Selecione o depósito...</option>');
      $endOrigem.html('<option value="">Selecione o galpão...</option>');
      $endDestino.html('<option value="">(opcional)</option>');

      $('#qtd, #motivo_transfer').val('');
      $qtd.prop('readonly', false);
      if ($dtMov.length) $dtMov.val(todayStr());
      resetNoteiros();

      $('#produto_chip').html('');
      setProdutoImg('');
      if ($previewImg.length) $previewImg.attr('src', '');
      setFooterTotals({ entradas: 0, saidas: 0, reservado: 0, disponivel: 0 });
      getTransferModal()?.hide();
    });

    if (modalEl) { modalEl.addEventListener('hidden.bs.modal', () => { $('#qtd').val(''); }); }
  }

  // ============================
  //  STARTUP
  // ============================
  $(document).on('shown.bs.tab', TAB_SEL, () => loadParcial(false));
  if ($(PANE_SEL).hasClass('show') && $(PANE_SEL).hasClass('active')) loadParcial(false);
  window.reloadTransferencias = () => loadParcial(true);

})(jQuery, window, document);
