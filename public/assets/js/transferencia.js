// public/assets/js/transferencia.js — UNIFICADO (ajustado p/ layout ESTOQUE)
// ✅ Mantém todas as funcionalidades
// ✅ Auto-detecta NOVO vs LEGADO (tabs/targets)
// ✅ Rotas: SC_ROUTES.transferencias.* (com fallbacks pros nomes antigos)
// ✅ Depósitos consumo (4/7): ORIGEM pode; DESTINO bloqueia com exceção (Dep 4 / Galp 14)
// ✅ Lê exceção do Blade: data-dep-destino-excecao / data-galp-destino-excecao
// ✅ Usa data-depositos-consumo do blade se existir (fallback [4,7])
// ✅ Integra badge #badge_destino_consumo e alerta #alert_destino_dep4_galp (se existirem)
// ✅ Desabilita botão Transferir quando destino inválido
// ✅ Evita quebrar quando histórico foi removido (410 ou retorno não-json)

;(function ($, window, document) {
  "use strict";

  // ============================
  //  SELECTORES (LEGADO x NOVO)
  // ============================
  const TAB_SEL_LEGACY  = 'a#transf-prod-tab[data-bs-toggle="pill"]';
  const PANE_SEL_LEGACY = '#transf_prod';

  function getTargetSelector() {
    if (document.querySelector('#retorno_transferencias')) return '#retorno_transferencias';      // NOVO
    if (document.querySelector('#retorno_transf_produtos')) return '#retorno_transf_produtos';    // LEGADO
    return null;
  }

  // ============================
  //  ALERTS (Swal > alert)
  // ============================
  function toast(type, title, text) {
    if (window.Swal) {
      Swal.fire({
        icon: type || 'info',
        title: title || '',
        text: text || '',
        timer: 2600,
        showConfirmButton: false
      });
      return;
    }
    alert([title, text].filter(Boolean).join(' - ') || text || title || 'Ok');
  }
  function msgError(text) { toast('error', 'Atenção', text); }
  function msgOk(text)    { toast('success', 'Ok', text); }
  function msgInfo(text)  { toast('info', 'Info', text); }

  // ============================
  //  ROTAS
  // ============================
  const ROOT = (window.SC_ROUTES || {});
  const RP =
    (ROOT.transferencias) ||
    (ROOT.transfer) ||
    (ROOT.estoque && ROOT.estoque.transferencias) ||
    {};

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  const R = {
    index:          RP.index          || ROOT.transfIndex       || null,
    store:          RP.store          || ROOT.transfStore       || null,
    depositos:      RP.depositos      || ROOT.transfDepositos   || null,
    buscarProdutos: RP.buscarProdutos || ROOT.transfBuscarProd   || null,
    resumoProduto:  RP.resumoProduto  || ROOT.transfResumo      || null,
    historicoProduto: RP.historicoProduto || ROOT.transfHistorico || null,

    galpoesPorDepositoTpl:
      RP.galpoesPorDepositoTpl ||
      ROOT.transfGalpoesDep ||
      ROOT.transfGalpoes ||
      ROOT.transfGalpoesPorDepositoTpl || null,

    locaisPorGalpaoTpl:
      RP.locaisPorGalpaoTpl ||
      ROOT.transfLocaisGalp ||
      ROOT.transfLocais ||
      ROOT.transfLocaisPorGalpaoTpl || null,

    enderecosPorDepositoTpl:
      RP.enderecosPorDepositoTpl ||
      ROOT.transfEnderecosDep ||
      ROOT.transfEnderecos ||
      ROOT.transfEnderecosPorDepositoTpl || null,

    noteirosSelect2:
      RP.noteirosSelect2 ||
      (ROOT.transfer && ROOT.transfer.noteirosSelect2) ||
      ROOT.transfNoteiros || null,

    noteirosPorEndereco:
      RP.noteirosPorEndereco ||
      (ROOT.transfer && ROOT.transfer.noteirosPorEndereco) ||
      ROOT.transfNoteirosEndereco || null,
  };

  // ============================
  //  REGRAS / CONSTANTES
  // ============================
  // Regra do RESUMO/TOTAIS (hint): Dep 4 é consumo, mas Dep4/Galp9 (Montagem) entra nos totais
  const DEP_TOTAIS_EXCECAO  = 4;
  const GALP_TOTAIS_EXCECAO = 9;

  function getDepositosConsumoFromDOM() {
    try {
      const v = $('.tp-page').first().data('depositos-consumo');
      if (Array.isArray(v) && v.length) return v.map(n => parseInt(n, 10)).filter(Boolean);
      if (typeof v === 'string' && v.trim()) {
        const arr = JSON.parse(v);
        if (Array.isArray(arr)) return arr.map(n => parseInt(n, 10)).filter(Boolean);
      }
    } catch {}
    return [4, 7];
  }

  function getDestinoExcecaoFromDOM($page) {
    // Blade novo injeta: data-dep-destino-excecao / data-galp-destino-excecao
    const dep = parseInt(($page.data('dep-destino-excecao') ?? 4), 10) || 4;
    const galp = parseInt(($page.data('galp-destino-excecao') ?? 14), 10) || 14;
    return { dep, galp };
  }

  function entraNosTotais(depositoId, galpaoId, depositosConsumo) {
    const dep  = parseInt(depositoId || 0, 10);
    const galp = parseInt(galpaoId || 0, 10);
    if (!depositosConsumo.includes(dep)) return true;
    return (dep === DEP_TOTAIS_EXCECAO && galp === GALP_TOTAIS_EXCECAO);
  }

  // ============================
  //  HELPERS
  // ============================
  const nf3 = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });

  function resolveUrl(u) {
    if (!u) return u;
    const s = String(u);
    if (/^https?:\/\//i.test(s)) return s;
    if (s.startsWith('/')) return location.origin + s;
    return location.origin + '/' + s.replace(/^\/+/, '');
  }

  function replaceId(templateOrUrl, id) {
    const s = String(templateOrUrl || '');
    return resolveUrl(
      s.replace(/__ID__/g, String(id))
        .replace(/:id/g, String(id))
        .replace(/{id}/gi, String(id))
    );
  }

  function cacheBuster(urlObjOrStr) {
    try {
      const u = (urlObjOrStr instanceof URL) ? urlObjOrStr : new URL(String(urlObjOrStr));
      u.searchParams.set('_', String(Date.now()));
      return u;
    } catch {
      return urlObjOrStr;
    }
  }

  function todayStr() {
    const d = new Date();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${d.getFullYear()}-${m}-${day}`;
  }

  function imageUrlFrom(p) {
    if (!p) return null;
    if (p.image_url) return resolveUrl(p.image_url);
    return null;
  }

  function getJson(url) {
    const ctrl = new AbortController();
    const p = fetch(url, { signal: ctrl.signal }).then(async r => {
      const ct = r.headers.get('content-type') || '';
      if (ct.includes('application/json')) return r.json();
      return r.text();
    });
    p.abort = () => ctrl.abort();
    return p;
  }

  async function postJson(url, payload) {
    const ctrl = new AbortController();
    const p = fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
      body: JSON.stringify(payload),
      signal: ctrl.signal
    }).then(async r => {
      const ct = r.headers.get('content-type') || '';
      const data = ct.includes('application/json') ? await r.json() : { ok: r.ok };
      if (!r.ok) {
        const msg = (data && (data.message || data.error)) ? (data.message || data.error) : `Erro HTTP ${r.status}`;
        throw new Error(msg);
      }
      return data;
    });
    p.abort = () => ctrl.abort();
    return p;
  }

  // ============================
  //  CSS (scroll no Select2)
  // ============================
  function ensureNoteiroScrollCss() {
    if (document.getElementById('tp-noteiro-scroll-css')) return;
    const css = `
/* ===== Select2 (ID Único) — não estoura o layout ===== */
.s2-noteiros-dd .select2-results__options{ max-height: 280px !important; overflow-y: auto !important; }
.select2-container--bootstrap-5 .select2-selection--multiple{ min-height: 38px; }
.select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered{
  display:block; max-height:140px; overflow-y:auto; padding-right:8px;
}
.s2-noteiros-cards .noteiro-card{
  display:flex; align-items:center; gap:.6rem;
  padding:.45rem .55rem;
  border:1px solid rgba(0,0,0,.06);
  border-radius:12px;
  margin:.35rem .25rem;
}
.s2-noteiros-cards .noteiro-main{min-width:0}
.s2-noteiros-cards .noteiro-id{white-space:nowrap; overflow:hidden; text-overflow:ellipsis}
.s2-noteiros-cards .noteiro-card .form-check-input{ pointer-events:none; }
.noteiro-tag{
  display:inline-flex; align-items:center; gap:.35rem;
  padding:.25rem .5rem; border-radius:999px;
  background:#f1f5f9; color:#0f172a; margin:.15rem .2rem 0 0;
}
.noteiro-tag .rm{ border:0; background:transparent; font-weight:700; line-height:1; cursor:pointer; }
.noteiro-tag-locked{background:#fee2e2; color:#991b1b}
`;
    const st = document.createElement('style');
    st.id = 'tp-noteiro-scroll-css';
    st.type = 'text/css';
    st.appendChild(document.createTextNode(css));
    document.head.appendChild(st);
  }

  // ============================
  //  MODO HÍBRIDO (LEGADO/NEW)
  // ============================
  let carregado = false;
  let BOUND = false;

  async function loadParcial(force = false) {
    const TARGET = getTargetSelector();
    if (!TARGET || !R.index) return;

    if (carregado && !force) return;

    if (document.querySelector('#busca_produto')) {
      carregado = true;
      BOUND = false;
      bindInsideUnified();
      return;
    }

    const $t = $(TARGET);
    if ($t.length) $t.html('<div class="p-3 text-center">Carregando transferência…</div>');

    try {
      const html = await $.get(resolveUrl(R.index) + '?partial=1&_=' + Date.now());
      if ($t.length) $t.html(html);
      carregado = true;

      BOUND = false;
      bindInsideUnified();
    } catch (e) {
      console.error(e);
      if ($t.length) $t.html('<div class="alert alert-danger m-3">Falha ao carregar a tela.</div>');
    }
  }

  // ============================
  //  DESTINO: regras (consumo + exceção)
  // ============================
  function destinoPermitido(depId, galpId, depositosConsumo, DESTINO_EXCECOES) {
    const dep  = parseInt(depId || 0, 10);
    const galp = parseInt(galpId || 0, 10);

    if (!depositosConsumo.includes(dep)) return true;

    const allowed = DESTINO_EXCECOES[dep];
    if (Array.isArray(allowed) && allowed.length) {
      // se galp ainda não selecionado, deixamos seguir na UI, mas bloquearemos o "Transferir"
      if (!galp) return true;
      return allowed.includes(galp);
    }
    return false;
  }

  function motivoBloqueioDestino(depId, galpId, depositosConsumo, destinoExc) {
    const dep  = parseInt(depId || 0, 10);
    const galp = parseInt(galpId || 0, 10);

    if (!depositosConsumo.includes(dep)) return '';

    if (dep === destinoExc.dep) {
      return `Depósito ${destinoExc.dep} é de consumo. Como DESTINO, somente Galpão ${destinoExc.galp} (Manutenção) é permitido.`;
    }
    return 'Destino é um depósito de consumo. Para baixar/consumir, use Chamado ou Pedido de Saída.';
  }

  // ============================
  //  BIND
  // ============================
  function bindInsideUnified() {
    if (!$('#busca_produto').length) return;
    if (BOUND) return;
    BOUND = true;

    ensureNoteiroScrollCss();

    const $page = $('.tp-page');
    const DEPOSITOS_CONSUMO = getDepositosConsumoFromDOM();

    const destinoExc = getDestinoExcecaoFromDOM($page);

    // ✅ Exceções de DESTINO permitidas dentro de depósitos de consumo (vem do Blade)
    const DESTINO_EXCECOES = {};
    DESTINO_EXCECOES[destinoExc.dep] = [destinoExc.galp];

    const $busca = $('#busca_produto');
    const $produtoId = $('#produto_id');
    const $dtIni = $('#dt_ini');
    const $dtFim = $('#dt_fim');
    const $btnBuscar = $('#btn_buscar');
    const $btnLimparFiltros = $('#btn_limpar_filtros');

    const $noteiroFiltroInput = $('#filtro_noteiro');
    const $noteiroFiltroId = $('#filtro_noteiro_id');
    const $noteiroChip = $('#noteiro_chip');

    const $cardResumo = $('#card_resumo');
    const $cardHistorico = $('#card_historico');
    const $tblResumoBody = $('#tbl_resumo tbody');
    const $tblHistBody = $('#tbl_hist tbody');

    const $histPager = $('#hist_pager');
    const $histPrev  = $('#hist_prev');
    const $histNext  = $('#hist_next');
    const $histInfo  = $('#hist_info');
    const $histPerPg = $('#hist_per_page');

    let HIST_ENABLED = !!(R.historicoProduto && $cardHistorico.length && $tblHistBody.length);

    function disableHistoricoUI(msg) {
      HIST_ENABLED = false;
      if ($tblHistBody.length) {
        $tblHistBody.html(`<tr><td colspan="9" class="text-center text-muted">${msg || 'Histórico desativado nesta tela.'}</td></tr>`);
      }
      if ($histPager.length) $histPager.hide();
      if ($cardHistorico.length) $cardHistorico.addClass('d-none');
    }

    let HIST = {
      page: 1,
      per_page: parseInt($histPerPg.val() || '50', 10) || 50,
      last_page: 1,
      total: 0,
      noteiroMode: false
    };

    const $resumoImg   = $('#resumo_img');
    const $resumoEmpty = $('#resumo_img_empty');
    const $zoomBtn     = $('#btn_zoom_preview');
    const $imgModal    = $('#modal_img_prod');
    const $imgModalSrc = $('#modal_img_prod_src');
    let produtoImgUrl  = '';

    const modalEl = document.getElementById('modal_transferencia');
    const getTransferModal = () =>
      modalEl ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)) : null;

    const $depOrigem   = $('#dep_origem');
    const $galpOrigem  = $('#galpao_origem');
    const $endOrigem   = $('#end_origem');

    const $depDestino  = $('#dep_destino');
    const $galpDestino = $('#galpao_destino');
    const $endDestino  = $('#end_destino');

    const $dtMov       = $('#data_movimento');
    const $qtd         = $('#qtd');
    const $btnTransf   = $('#btn_transferir');
    const $btnLimparModal = $('#btn_limpar');

    const $badgeDestinoConsumo = $('#badge_destino_consumo');
    const $alertDestinoDep4Galp = $('#alert_destino_dep4_galp');

    const $obsTransfer = $('#obs_transfer');

    const urlNoteirosAmplo   = ($page.data('url-noteiros') || R.noteirosSelect2 || '').toString();
    const urlNoteirosEndereco = ($page.data('url-noteiros-endereco') || R.noteirosPorEndereco || '').toString();
    const $noteiroModal = $('#noteiro_id_modal');
    const $noteiroCount = $('#noteiro_count');
    const $noteiroTags  = $('#noteiro_tags');

    let PROD_HAS_UNICO = false;

    // limpa binds anteriores
    $busca.off('.tp');
    $btnBuscar.off('.tp');
    $btnLimparFiltros.off('.tp');
    $noteiroFiltroInput.off('.tp');
    $(document).off('.tp_prod_popup');
    $(document).off('.tp_noteiro_popup');
    $tblResumoBody.off('.tp');
    $tblHistBody.off('.tp');

    $depOrigem.off('.tp');
    $galpOrigem.off('.tp');
    $endOrigem.off('.tp');
    $depDestino.off('.tp');
    $galpDestino.off('.tp');
    $endDestino.off('.tp');

    $btnTransf.off('.tp');
    $btnLimparModal.off('.tp');

    $histPrev.off('.tp');
    $histNext.off('.tp');
    $histPerPg.off('.tp');

    // ============================
    //  DESTINO: validação + UI
    // ============================
    function isDestinoBloqueado(depId, galpId) {
      return !destinoPermitido(depId, galpId, DEPOSITOS_CONSUMO, DESTINO_EXCECOES);
    }

    function shouldDisableTransferByDestino() {
      const dep  = parseInt($depDestino.val() || 0, 10);
      const galp = parseInt($galpDestino.val() || 0, 10);

      // nada selecionado ainda -> não trava (deixa usuário preencher)
      if (!dep) return false;

      // dep 7 -> travado sempre
      if (dep === 7) return true;

      // depósitos consumo (inclui dep4): se dep4, exige galp exc; se outros consumo, bloqueia geral
      if (DEPOSITOS_CONSUMO.includes(dep)) {
        if (dep === destinoExc.dep) {
          // se escolheu dep4 mas não escolheu galp ainda -> trava o transferir para forçar seleção
          if (!galp) return true;
          return isDestinoBloqueado(dep, galp);
        }
        return true;
      }

      // depósito normal: ok
      return false;
    }

    function applyDestinoConsumoUI() {
      if (!$depDestino.length) return;

      const dep  = parseInt($depDestino.val() || 0, 10);
      const galp = parseInt($galpDestino.val() || 0, 10);
      const isConsumo = dep && DEPOSITOS_CONSUMO.includes(dep);

      // badge
      if ($badgeDestinoConsumo.length) {
        if (!isConsumo) {
          $badgeDestinoConsumo.addClass('d-none');
        } else {
          $badgeDestinoConsumo.removeClass('d-none');
          if (dep === destinoExc.dep) {
            $badgeDestinoConsumo.text(`Depósito ${destinoExc.dep} (consumo): como DESTINO, apenas Galpão ${destinoExc.galp} (Manutenção).`);
          } else {
            $badgeDestinoConsumo.text('Destino é depósito de consumo (bloqueado). Use Chamado/Pedido de Saída.');
          }
        }
      }

      // alerta inline (dep4/galp14)
      if ($alertDestinoDep4Galp.length) {
        const show =
          dep === destinoExc.dep &&
          (
            !galp || // ainda não escolheu galpão
            (galp && isDestinoBloqueado(dep, galp)) // tentou algo inválido
          );
        $alertDestinoDep4Galp.toggleClass('d-none', !show);
      }

      // dep 7: limpa combos
      if (dep === 7) {
        $galpDestino.html('<option value="">Destino bloqueado (consumo)</option>').val('');
        $endDestino.html('<option value="">Destino bloqueado (consumo)</option>').val('');
      }

      // desabilita/abilita botão transferir conforme destino
      if ($btnTransf.length) {
        $btnTransf.prop('disabled', shouldDisableTransferByDestino());
      }
    }

    // ============================
    // data modal
    // ============================
    if ($dtMov.length) {
      const today = todayStr();
      $dtMov.attr('max', today);
      if (!$dtMov.val()) $dtMov.val(today);
      $dtMov.off('.tp').on('change.tp', function () {
        if (this.value && this.value > todayStr()) {
          msgError('A data de transferência não pode ser futura.');
          this.value = todayStr();
        }
      });
    }

    let resumoReqCtrl = null;
    let histReqCtrl = null;

    let lastSearchNoteiroId = '';
    let lastSearchNoteiroHasStock = false;

    let lockedNoteiroId = null;

    // ============================
    //  MODO QTD (por ID Único)
    // ============================
    function setQtdReadonly(isRO) {
      $qtd.prop('readonly', !!isRO);
      if (isRO) $qtd.attr('inputmode', 'none');
      else $qtd.removeAttr('inputmode');
    }
    function setQtdFromNoteirosCount(n) {
      const nn = Math.max(0, parseInt(n || 0, 10) || 0);
      $qtd.val(Number(nn).toFixed(3));
    }
    function applyQtdMode() {
      if (!$qtd.length) return;

      const vals = ($noteiroModal.val() || []);
      const n = Array.isArray(vals) ? vals.length : (vals ? 1 : 0);

      if (PROD_HAS_UNICO) {
        setQtdReadonly(true);
        setQtdFromNoteirosCount(n);
        return;
      }

      if (n > 0) {
        setQtdReadonly(true);
        setQtdFromNoteirosCount(n);
      } else {
        setQtdReadonly(false);
      }
    }

    // ============================
    //  IMAGEM / ZOOM
    // ============================
    function setProdutoImg(url) {
      produtoImgUrl = url || '';
      const has = !!produtoImgUrl;

      const onImgError = () => {
        produtoImgUrl = '';
        $resumoImg.addClass('d-none').attr('src', '');
        $resumoEmpty.removeClass('d-none');
        $zoomBtn.addClass('d-none').prop('disabled', true);
      };

      if ($resumoImg.length) $resumoImg.off('error.tp').on('error.tp', onImgError);
      if ($resumoImg.length) $resumoImg.attr('src', has ? produtoImgUrl : '').toggleClass('d-none', !has);
      if ($resumoEmpty.length) $resumoEmpty.toggleClass('d-none', has);
      if ($zoomBtn.length) $zoomBtn.toggleClass('d-none', !has).prop('disabled', !has);
    }
    function abrirZoom() {
      if (!produtoImgUrl) return;
      $imgModalSrc.attr('src', produtoImgUrl);
      if ($imgModal.length) bootstrap.Modal.getOrCreateInstance($imgModal[0]).show();
    }
    if ($zoomBtn.length) $zoomBtn.off('.tp').on('click.tp', abrirZoom);
    if ($resumoImg.length) $resumoImg.off('.tp').on('click.tp', abrirZoom).css('cursor', 'zoom-in');

    // ============================
    //  AUTOCOMPLETE PRODUTO
    // ============================
    let timer = null, $popup = null;
    function hidePopup() { if ($popup) { $popup.remove(); $popup = null; } }

    function unlockNoteiroModalField() {
      lockedNoteiroId = null;
      if (!$noteiroModal.length) return;
      $noteiroModal.prop('disabled', false);
      renderNoteiroTags($noteiroModal);
    }

    function resetNoteiros() {
      if ($noteiroFiltroInput.length) $noteiroFiltroInput.val('');
      if ($noteiroFiltroId.length) $noteiroFiltroId.val('');
      if ($noteiroChip.length) $noteiroChip.text('');

      if ($noteiroModal.length) {
        if ($noteiroModal.data('select2')) $noteiroModal.val(null).trigger('change');
        else $noteiroModal.val('');
      }
      if ($noteiroCount.length) $noteiroCount.text('0 selecionado(s)');
      if ($noteiroTags.length) $noteiroTags.empty();

      unlockNoteiroModalField();
      applyQtdMode();
    }

    function selectProduto(p) {
      if (!p) return;
      const sku  = (p.sku ?? '') + '';
      const nome = (p.nome_descricao ?? p.nome ?? '') + '';
      const nick = (p.apelido ?? '') + '';
      const rotulo = nick || nome || sku || p.id;

      $busca.val(`${sku ? sku + ' — ' : ''}${rotulo}`);
      $produtoId.val(p.id);
      $('#produto_chip').html(`Selecionado: <span class="badge bg-primary">${rotulo}</span>`);
      setProdutoImg(imageUrlFrom(p));

      PROD_HAS_UNICO = false;
      resetNoteiros();
    }

    function renderPopup(items) {
      hidePopup();
      if (!items.length) return;

      $popup = $('<div/>', { class: 'position-absolute bg-white border rounded w-100 shadow-sm' })
        .css({ zIndex: 1000, maxHeight: '260px', overflowY: 'auto', marginTop: '2px' });

      items.forEach(p => {
        const sku  = (p.sku ?? '') + '';
        const nome = (p.nome_descricao ?? p.nome ?? '') + '';
        const nick = (p.apelido ?? '') + '';

        const $btn = $('<button/>', {
          type: 'button',
          class: 'w-100 text-start px-2 py-2 btn btn-link ac-item',
          style: 'text-decoration:none'
        });

        $('<div/>').text(`${sku ? sku + ' — ' : ''}${nome || nick || '(sem descrição)'}`).appendTo($btn);
        if (nick) $('<div/>', { class: 'small text-muted' }).text('apelido: ' + nick).appendTo($btn);

        $btn.on('click', () => { selectProduto(p); hidePopup(); });
        $popup.append($btn);
      });

      $busca.parent().css('position', 'relative').append($popup);
    }

    $busca.on('input.tp', function () {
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

    $busca.on('keydown.tp', async (e) => {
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
      } catch {}
      $('#btn_buscar').click();
    });

    $(document).on('click.tp_prod_popup', (e) => {
      if ($popup && !$popup[0].contains(e.target) && e.target !== $busca[0]) hidePopup();
    });

    // ============================
    //  AUTOCOMPLETE ID ÚNICO (filtro topo)
    // ============================
    let timerNoteiro = null, $popupNoteiro = null;
    function hidePopupNoteiro() { if ($popupNoteiro) { $popupNoteiro.remove(); $popupNoteiro = null; } }

    function selectNoteiro(item) {
      if (!item) return;
      const id = (item.id || item.id_noteiro || '').toString().trim();
      const txt = item.text || id;
      if (!id) return;

      $noteiroFiltroInput.val(id);
      $noteiroFiltroId.val(id);
      if ($noteiroChip.length) $noteiroChip.text('Selecionado: ' + txt);
      hidePopupNoteiro();
    }

    function renderPopupNoteiro(items) {
      hidePopupNoteiro();
      if (!items.length) return;

      $popupNoteiro = $('<div/>', { class: 'position-absolute bg-white border rounded w-100 shadow-sm' })
        .css({ zIndex: 1000, maxHeight: '260px', overflowY: 'auto', marginTop: '2px' });

      items.forEach(it => {
        const id = (it.id || it.id_noteiro || '').toString();
        const st = (it.status || '').toString() || '(sem status)';

        const $btn = $('<button/>', {
          type: 'button',
          class: 'w-100 text-start px-2 py-2 btn btn-link ac-item',
          style: 'text-decoration:none'
        });

        const $line = $('<div/>').addClass('d-flex justify-content-between align-items-center');
        $('<span/>').text(id).appendTo($line);
        $('<span/>', { class: 'small text-muted' }).text(st).appendTo($line);

        $btn.append($line);
        $btn.on('click', () => selectNoteiro(it));
        $popupNoteiro.append($btn);
      });

      $noteiroFiltroInput.parent().css('position', 'relative').append($popupNoteiro);
    }

    $noteiroFiltroInput.on('input.tp', function () {
      clearTimeout(timerNoteiro);
      const q = this.value.trim();
      $noteiroFiltroId.val('');
      if ($noteiroChip.length) $noteiroChip.text('');

      if (!urlNoteirosAmplo || q.length < 1) { hidePopupNoteiro(); return; }

      timerNoteiro = setTimeout(async () => {
        try {
          const url = cacheBuster(new URL(resolveUrl(urlNoteirosAmplo)));
          url.searchParams.set('q', q);
          const data = await $.get(url.toString());
          let results = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
          results = results
            .map(it => ({ id: (it.id || it.id_noteiro || '').toString().trim(), text: it.text || '', status: it.status || '' }))
            .filter(it => it.id);
          renderPopupNoteiro(results);
        } catch { hidePopupNoteiro(); }
      }, 250);
    });

    $noteiroFiltroInput.on('keydown.tp', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      const $first = $popupNoteiro && $popupNoteiro.find('.ac-item').first();
      if ($first && $first.length) $first.trigger('click');
    });

    $(document).on('click.tp_noteiro_popup', (e) => {
      if ($popupNoteiro && !$popupNoteiro[0].contains(e.target) && e.target !== $noteiroFiltroInput[0]) hidePopupNoteiro();
    });

    // ============================
    //  NOTEIROS — SELECT2 (MODAL, POR ENDEREÇO)
    // ============================
    const origemParams = () => ({
      produto_id: parseInt($produtoId.val() || '0', 10) || '',
      deposito_id: parseInt($depOrigem.val() || '0', 10) || '',
      galpao_id: parseInt($galpOrigem.val() || '0', 10) || '',
      local_id: parseInt($endOrigem.val() || '0', 10) || ''
    });

    const origemPreenchida = () => {
      const o = origemParams();
      return !!(o.deposito_id && o.galpao_id && o.local_id);
    };

    function selectedSet($el) {
      const vals = ($el.val() || []);
      const arr = Array.isArray(vals) ? vals : (vals ? [vals] : []);
      return new Set(arr.map(v => String(v)));
    }

    function syncResultCheckboxes($el) {
      if (!$el || !$el.length) return;
      const s2 = $el.data('select2');
      if (!s2 || !s2.$dropdown) return;

      const set = selectedSet($el);
      s2.$dropdown.find('.noteiro-card').each(function () {
        const id = String($(this).data('id') || '').trim();
        $(this).find('input.form-check-input').prop('checked', set.has(id));
      });
    }

    function templateResult(item) {
      if (item.loading) return item.text;

      const id = (item.id || '').toString().trim();
      if (!id) return item.text;

      const rawStatus = (item.status || '').toString().toLowerCase();
      const statusText = rawStatus || 'sem_status';
      const ok = (rawStatus === 'em_estoque' || rawStatus === 'disponivel');

      const checked = selectedSet($noteiroModal).has(String(id));

      return $(`
        <div class="noteiro-card" data-id="${id}">
          <div class="form-check flex-shrink-0">
            <input class="form-check-input" type="checkbox" tabindex="-1" ${checked ? 'checked' : ''}>
          </div>
          <div class="noteiro-main flex-grow-1">
            <div class="noteiro-id fw-semibold">${id}</div>
          </div>
          <span class="noteiro-status badge ${ok ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis'}">
            ${statusText}
          </span>
        </div>
      `);
    }

    function renderNoteiroTags($el) {
      if (!$noteiroTags.length) return;

      if (lockedNoteiroId) {
        $noteiroTags.removeClass('d-none')
          .html(`<span class="noteiro-tag noteiro-tag-locked"><span class="id">${lockedNoteiroId}</span></span>`);
        return;
      }

      const data = ($el.data('select2') ? $el.select2('data') : []) || [];
      $noteiroTags.empty().removeClass('d-none');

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

      $noteiroTags.off('click.tp', '.rm').on('click.tp', '.rm', function () {
        const id = String($(this).data('id') || '');
        const vals = ($el.val() || []).filter(v => String(v) !== id);
        $el.val(vals).trigger('change');
      });
    }

    function lockNoteiroModalField(id) {
      lockedNoteiroId = id ? String(id) : null;
      if (!$noteiroModal.length || !$noteiroModal.data('select2')) return;
      $noteiroModal.prop('disabled', true);
      renderNoteiroTags($noteiroModal);
    }

    function initSelect2NoteiroEndereco($el) {
      if (!$el.length || !$.fn.select2) return;
      if (!urlNoteirosEndereco) return;

      const placeholder = $el.data('placeholder') || ($page.data('placeholder-noteiros') || 'Selecione ou digite o ID único');

      if ($el.data('select2')) $el.select2('destroy');

      const $parentModal = $el.closest('.modal');
      const dropdownParent = $parentModal.length ? $parentModal : $(document.body);

      $el.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder,
        allowClear: true,
        minimumInputLength: 0,
        closeOnSelect: false,
        dropdownParent,
        escapeMarkup: m => m,
        templateResult,
        tags: false,
        createTag: () => null,
        dropdownCssClass: 's2-noteiros-dd s2-noteiros-cards',
        ajax: {
          url: resolveUrl(urlNoteirosEndereco),
          dataType: 'json',
          delay: 200,
          data: function (params) {
            const term = (params.term || '').trim();
            const o = origemParams();
            return { q: term, produto_id: o.produto_id, deposito_id: o.deposito_id, galpao_id: o.galpao_id, local_id: o.local_id };
          },
          processResults: function (data) {
            let results = Array.isArray(data?.results) ? data.results : [];
            const set = selectedSet($el);

            results = results
              .map(it => {
                const id = String(it.id || '').trim();
                return { id, text: it.text || id, status: it.status || 'em_estoque', selected: set.has(id) };
              })
              .filter(it => it.id && it.id !== '0');

            return { results };
          },
          cache: true,
          transport: function (params, success, failure) {
            if (!origemPreenchida()) { success({ results: [] }); return; }
            const request = $.ajax(params);
            request.then(success);
            request.fail(failure);
            return request;
          }
        },
        language: {
          inputTooShort: () => 'Digite para pesquisar…',
          noResults: () => 'Nenhum ID único elegível neste endereço.'
        }
      });

      $el.off('select2:open.tp_noteiros_open').on('select2:open.tp_noteiros_open', function () {
        const s2 = $el.data('select2');
        if (!s2 || !s2.$dropdown) return;

        setTimeout(() => syncResultCheckboxes($el), 0);

        s2.$dropdown
          .off('mousedown.tp_noteiros_card')
          .on('mousedown.tp_noteiros_card', '.noteiro-card', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const id = String($(this).data('id') || '').trim();
            if (!id) return;

            const arr = Array.from(selectedSet($el));
            const idx = arr.indexOf(id);
            if (idx >= 0) arr.splice(idx, 1);
            else arr.push(id);

            $el.val(arr).trigger('change');
            $(this).find('input.form-check-input').prop('checked', idx < 0);
          });
      });

      $el
        .off('select2:results:all.tp_sync select2:results:append.tp_sync')
        .on('select2:results:all.tp_sync select2:results:append.tp_sync', function () {
          setTimeout(() => syncResultCheckboxes($el), 0);
        });

      $el.off('change.tp_noteiros').on('change.tp_noteiros', function () {
        setTimeout(() => {
          const vals = ($el.val() || []);
          const n = Array.isArray(vals) ? vals.length : (vals ? 1 : 0);

          if ($noteiroCount.length) $noteiroCount.text(n ? `${n} selecionado(s)` : '0 selecionado(s)');
          renderNoteiroTags($el);

          applyQtdMode();
          syncResultCheckboxes($el);
        }, 0);
      });

      renderNoteiroTags($el);
    }

    initSelect2NoteiroEndereco($noteiroModal);

    function resetNoteirosModalOnly() {
      if ($noteiroModal.length) {
        if ($noteiroModal.data('select2')) $noteiroModal.val(null).trigger('change');
        else $noteiroModal.val('');
      }
      if ($noteiroCount.length) $noteiroCount.text('0 selecionado(s)');
      if ($noteiroTags.length) $noteiroTags.empty();
      lockedNoteiroId = null;
      $noteiroModal.prop('disabled', false);
      applyQtdMode();
    }

    function refreshNoteirosEndereco() {
      resetNoteirosModalOnly();
      if ($noteiroModal.length && $noteiroModal.data('select2')) $noteiroModal.trigger('change');
    }

    // ============================
    //  FOOTER TOTAIS
    // ============================
    function setFooterTotalsFromResumo(t) {
      $('#ft_e').text(nf3.format(+t.ent_e || 0));
      $('#ft_te').text(nf3.format(+t.ent_te || 0));
      $('#ft_s').text(nf3.format(+t.sai_s || 0));
      $('#ft_ts').text(nf3.format(+t.sai_ts || 0));
      $('#ft_reservado').text(nf3.format(+t.reservado || 0));
      $('#ft_disponivel').text(nf3.format(+t.disponivel || 0));
    }

    // ============================
    //  RESUMO
    // ============================
    function renderResumo(rows) {
      $tblResumoBody.empty();

      if (!rows.length) {
        $tblResumoBody.append('<tr><td colspan="8" class="text-center text-muted">Sem movimentações para este produto.</td></tr>');
        setFooterTotalsFromResumo({ ent_e: 0, ent_te: 0, sai_s: 0, sai_ts: 0, reservado: 0, disponivel: 0 });
        return;
      }

      const frg = document.createDocumentFragment();

      rows.forEach(r => {
        const depId  = parseInt(r.deposito_id || 0, 10);
        const galpId = parseInt(r.galpao_id || 0, 10);

        const disponivel = (+r.saldo_disponivel || 0);

        const badgeE = (+r.ent_e || 0) > 0 ? 'badge-entrada' : 'badge-zero';
        const badgeTE = (+r.ent_te || 0) > 0 ? 'badge-entrada' : 'badge-zero';
        const badgeS = (+r.sai_s || 0) > 0 ? 'badge-saida' : 'badge-zero';
        const badgeTS = (+r.sai_ts || 0) > 0 ? 'badge-saida' : 'badge-zero';
        const badgeReservado = (+r.reservado || 0) > 0 ? 'badge-saida' : 'badge-zero';
        const badgeDisponivel = disponivel > 0 ? 'badge-disponivel' : 'badge-zero';

        const enderecoTitulo = `${r.deposito ?? ''} / ${r.galpao ?? ''}`;
        let enderecoDetalhes = '';
        if ((r.rua ?? '-') !== '-' || (r.local ?? '-') !== '-') {
          const parts = [];
          if ((r.rua ?? '-') !== '-') parts.push(`Rua: ${r.rua}`);
          if ((r.local ?? '-') !== '-') parts.push(`Local: ${r.local}`);
          enderecoDetalhes = parts.join(' / ');
        }

        let acaoHtml = '';
        if (disponivel > 0) {
          acaoHtml = `
            <button type="button"
              data-dep="${depId}" data-galpao="${galpId}" data-end="${r.endereco_id || ''}" data-avail="${disponivel}"
              class="btn btn-success btn-sm btn-efetivar sel-origem">Efetivar</button>`;
        } else {
          acaoHtml = `<span class="text-muted">—</span>`;
        }

        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="endereco-cell">
            <div class="endereco-title">${enderecoTitulo}</div>
            ${enderecoDetalhes ? `<div class="endereco-details">${enderecoDetalhes}</div>` : ''}
          </td>
          <td class="text-center"><span class="badge-movimentacao ${badgeE}">${nf3.format(+r.ent_e || 0)}</span></td>
          <td class="text-center"><span class="badge-movimentacao ${badgeTE}">${nf3.format(+r.ent_te || 0)}</span></td>
          <td class="text-center"><span class="badge-movimentacao ${badgeS}">${nf3.format(+r.sai_s || 0)}</span></td>
          <td class="text-center"><span class="badge-movimentacao ${badgeTS}">${nf3.format(+r.sai_ts || 0)}</span></td>
          <td class="text-center"><span class="badge-movimentacao ${badgeReservado}">${nf3.format(+r.reservado || 0)}</span></td>
          <td class="text-center"><span class="badge-movimentacao ${badgeDisponivel}">${nf3.format(disponivel)}</span></td>
          <td class="text-center">${acaoHtml}</td>
        `;
        frg.appendChild(tr);
      });

      $tblResumoBody.append(frg);
    }

    // ============================
    //  HISTÓRICO (opcional) — mantido igual ao seu
    // ============================
    function opMetaFrom(r) {
      const raw = (r.operacao ?? r.tipo ?? '').toString().trim();
      const tipo = raw.toUpperCase();

      const isTS = (tipo === 'TS') || (/TRANSFER/i.test(tipo) && /ORIG/i.test(tipo));
      const isTE = (tipo === 'TE') || (/TRANSFER/i.test(tipo) && /DEST/i.test(tipo));

      if (isTS) return { code: 'TS', label: 'Transferência', arrow: '↘', cls: 'text-danger', badge: 'bg-danger' };
      if (isTE) return { code: 'TE', label: 'Transferência', arrow: '↗', cls: 'text-success', badge: 'bg-success' };

      if (tipo === 'S' || /SA[IÍ]DA/i.test(tipo)) return { code: 'S', label: 'Saída', arrow: '', cls: 'text-body', badge: 'bg-secondary' };
      return { code: 'E', label: 'Entrada', arrow: '', cls: 'text-body', badge: 'bg-secondary' };
    }
    function renderOperacao(r) {
      const m = opMetaFrom(r);
      if (m.code === 'TS' || m.code === 'TE') {
        return `<span class="${m.cls} fw-semibold">${m.arrow} ${m.label}</span><span class="badge ${m.badge} ms-1">${m.code}</span>`;
      }
      return `<span class="fw-normal">${m.label}</span>`;
    }
    function renderHistorico(rows) {
      $tblHistBody.empty();
      if (!rows.length) {
        $tblHistBody.append('<tr><td colspan="9" class="text-center text-muted">Sem movimentações.</td></tr>');
        return;
      }

      const frg = document.createDocumentFragment();
      rows.forEach(r => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${r.data ?? ''}</td>
          <td>${renderOperacao(r)}</td>
          <td>${r.deposito ?? ''}</td>
          <td>${r.galpao ?? ''}</td>
          <td>${r.rua ?? '-'}</td>
          <td>${r.local ?? '-'}</td>
          <td>${r.id_unico ?? r.noteiro_id ?? '-'}</td>
          <td class="text-end">${(r.entrada != null) ? nf3.format(+r.entrada) : ''}</td>
          <td class="text-end">${(r.saida != null) ? nf3.format(+r.saida) : ''}</td>
        `;
        frg.appendChild(tr);
      });
      $tblHistBody.append(frg);
    }

    function updateHistPagerUI() {
      if (!$histPager.length) return;
      if (HIST.noteiroMode) { $histPager.hide(); return; }
      $histPager.show();
      if ($histInfo.length) $histInfo.text(`Página ${HIST.page} de ${HIST.last_page} • Total ${HIST.total}`);
      if ($histPrev.length) $histPrev.prop('disabled', HIST.page <= 1);
      if ($histNext.length) $histNext.prop('disabled', HIST.page >= HIST.last_page);
      if ($histPerPg.length && $histPerPg.val() !== String(HIST.per_page)) $histPerPg.val(String(HIST.per_page));
    }

    async function loadHistoricoPage({ page, per_page, produto_id, noteiro_id, dt_ini, dt_fim } = {}) {
      if (!HIST_ENABLED) return;
      if (!R.historicoProduto) { disableHistoricoUI('Histórico não configurado.'); return; }

      const nId = (noteiro_id || '').toString().trim();
      HIST.noteiroMode = !!nId;

      HIST.page = Math.max(1, parseInt(page || HIST.page || 1, 10) || 1);
      HIST.per_page = Math.max(1, parseInt(per_page || HIST.per_page || 50, 10) || 50);

      const hUrl = cacheBuster(new URL(resolveUrl(R.historicoProduto)));
      if (produto_id) hUrl.searchParams.set('produto_id', produto_id);
      if (nId) hUrl.searchParams.set('noteiro_id', nId);
      if (dt_ini) hUrl.searchParams.set('dt_ini', dt_ini);
      if (dt_fim) hUrl.searchParams.set('dt_fim', dt_fim);

      if (!HIST.noteiroMode) {
        hUrl.searchParams.set('page', String(HIST.page));
        hUrl.searchParams.set('per_page', String(HIST.per_page));
      }

      $tblHistBody.html('<tr><td colspan="9" class="text-center">Carregando…</td></tr>');

      try {
        histReqCtrl?.abort?.();
        histReqCtrl = getJson(hUrl.toString());
        const hj = await histReqCtrl;

        if (typeof hj === 'string') { disableHistoricoUI('Histórico removido desta tela.'); return; }

        if (hj && typeof hj === 'object' && hj.ok === false) {
          const msg = String(hj.message || '').toLowerCase();
          if (msg.includes('remov') || msg.includes('410') || msg.includes('histó') || msg.includes('historico')) {
            disableHistoricoUI(hj.message || 'Histórico removido desta tela.');
            return;
          }
          throw new Error(hj.message || 'Erro ao carregar histórico.');
        }

        if (!hj?.ok) throw new Error(hj?.message || 'Erro ao carregar histórico.');
        renderHistorico(hj.historico || []);

        if (HIST.noteiroMode) {
          HIST.page = 1;
          HIST.last_page = 1;
          HIST.total = (hj.historico || []).length;
        } else {
          const pg = hj.pagination || {};
          HIST.page = parseInt(pg.page || HIST.page, 10) || 1;
          HIST.per_page = parseInt(pg.per_page || HIST.per_page, 10) || HIST.per_page;
          HIST.total = parseInt(pg.total || 0, 10) || 0;
          HIST.last_page = parseInt(pg.last_page || 1, 10) || 1;
        }
        updateHistPagerUI();
      } catch (e) {
        console.warn('Histórico desativado:', e?.message || e);
        disableHistoricoUI('Histórico removido desta tela.');
      }
    }

    if ($histPrev.length) {
      $histPrev.on('click.tp', async () => {
        if (!HIST_ENABLED) return;
        if (HIST.noteiroMode || HIST.page <= 1) return;
        await loadHistoricoPage({
          page: HIST.page - 1,
          per_page: HIST.per_page,
          produto_id: +($produtoId.val() || 0),
          noteiro_id: ($noteiroFiltroId.val() || $noteiroFiltroInput.val() || '').toString().trim(),
          dt_ini: $dtIni.val() || '',
          dt_fim: $dtFim.val() || ''
        });
      });
    }
    if ($histNext.length) {
      $histNext.on('click.tp', async () => {
        if (!HIST_ENABLED) return;
        if (HIST.noteiroMode || HIST.page >= HIST.last_page) return;
        await loadHistoricoPage({
          page: HIST.page + 1,
          per_page: HIST.per_page,
          produto_id: +($produtoId.val() || 0),
          noteiro_id: ($noteiroFiltroId.val() || $noteiroFiltroInput.val() || '').toString().trim(),
          dt_ini: $dtIni.val() || '',
          dt_fim: $dtFim.val() || ''
        });
      });
    }
    if ($histPerPg.length) {
      $histPerPg.on('change.tp', async () => {
        if (!HIST_ENABLED) return;
        if (HIST.noteiroMode) return;
        const per = parseInt($histPerPg.val() || '50', 10) || 50;
        await loadHistoricoPage({
          page: 1,
          per_page: per,
          produto_id: +($produtoId.val() || 0),
          noteiro_id: ($noteiroFiltroId.val() || $noteiroFiltroInput.val() || '').toString().trim(),
          dt_ini: $dtIni.val() || '',
          dt_fim: $dtFim.val() || ''
        });
      });
    }

    // ============================
    //  CASCATA MODAL (dep->galp->local)
    // ============================
    async function carregarDepositos() {
      if ($depOrigem.find('option').length > 1 && $depDestino.find('option').length > 1) {
        applyDestinoConsumoUI();
        return;
      }

      if (!R.depositos) return;
      const url = resolveUrl(R.depositos) + '?_=' + Date.now();
      const deps = await $.get(url);

      const optsOrigem = ['<option value="">Selecione...</option>']
        .concat((deps || []).map(d => `<option value="${d.id}">${d.nome}</option>`))
        .join('');

      // ✅ DESTINO: Dep 7 bloqueado; Dep 4 permitido (mas só galp exc)
      const optsDestino = ['<option value="">Selecione...</option>']
        .concat((deps || []).map(d => {
          const id = parseInt(d.id, 10);

          if (id === 7) {
            return `<option value="${d.id}" disabled>${d.nome} — (Consumo)</option>`;
          }

          if (id === destinoExc.dep) {
            return `<option value="${d.id}">${d.nome} — (Somente Galpão ${destinoExc.galp})</option>`;
          }

          // outros consumo: pode aparecer, mas será bloqueado na UI/validação
          return `<option value="${d.id}">${d.nome}</option>`;
        }))
        .join('');

      $depOrigem.html(optsOrigem);
      $depDestino.html(optsDestino);

      $galpOrigem.html('<option value="">Selecione o depósito...</option>');
      $galpDestino.html('<option value="">Selecione o depósito...</option>');
      $endOrigem.html('<option value="">Selecione o galpão...</option>');
      $endDestino.html('<option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>');

      applyDestinoConsumoUI();
    }

    async function carregarGalpoes(depId, $sel, opts = {}) {
      if (!depId || !R.galpoesPorDepositoTpl) {
        $sel.html('<option value="">Selecione o depósito...</option>');
        return;
      }
      const url = replaceId(R.galpoesPorDepositoTpl, depId);
      let rows = await $.get(resolveUrl(url) + (url.includes('?') ? '&' : '?') + '_=' + Date.now());

      // ✅ Se destino é Dep EXCEÇÃO, filtra para somente galpões permitidos (ex: 14)
      if (opts.onlyAllowed && parseInt(depId, 10) === destinoExc.dep) {
        const allowed = DESTINO_EXCECOES[destinoExc.dep] || [];
        rows = (rows || []).filter(g => allowed.includes(parseInt(g.id, 10)));
      }

      $sel.html(
        (rows && rows.length)
          ? '<option value="">Selecione...</option>' + rows.map(g => `<option value="${g.id}">${g.nome}</option>`).join('')
          : '<option value="">(Sem galpões)</option>'
      );
    }

    async function carregarLocais(galpId, $sel, destino = false) {
      if (!galpId || !R.locaisPorGalpaoTpl) {
        $sel.html(destino
          ? '<option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>'
          : '<option value="">Selecione o galpão...</option>');
        return;
      }
      const url = replaceId(R.locaisPorGalpaoTpl, galpId);
      const rows = await $.get(resolveUrl(url) + (url.includes('?') ? '&' : '?') + '_=' + Date.now());

      $sel.html(
        (rows && rows.length)
          ? '<option value="">Selecione...</option>' +
            rows.map(l => `<option value="${l.id}">${[l.rua, l.local].filter(Boolean).join(' / ')}</option>`).join('')
          : (destino ? '<option value="">(Sem locais — opcional)</option>' : '<option value="">(Sem locais)</option>')
      );
    }

    function isComboIgual() {
      const o = { dep: $depOrigem.val(), galp: $galpOrigem.val(), loc: $endOrigem.val() };
      const d = { dep: $depDestino.val(), galp: $galpDestino.val(), loc: $endDestino.val() };
      return o.dep && o.galp && o.loc && d.dep && d.galp && d.loc && o.dep === d.dep && o.galp === d.galp && o.loc === d.loc;
    }

    function evitarMesmoEndereco($changedSel) {
      if (isComboIgual()) {
        msgError('Destino não pode ser exatamente igual à origem (depósito, galpão e local).');
        $changedSel.val('');
      }
    }

    $depOrigem.on('change.tp', async () => {
      await carregarGalpoes($depOrigem.val(), $galpOrigem);
      $endOrigem.html('<option value="">Selecione o galpão...</option>');
      refreshNoteirosEndereco();
      if (isComboIgual()) $endDestino.val('');
    });

    $galpOrigem.on('change.tp', async () => {
      await carregarLocais($galpOrigem.val(), $endOrigem, false);
      refreshNoteirosEndereco();
      if (isComboIgual()) $endDestino.val('');
    });

    $endOrigem.on('change.tp', () => {
      refreshNoteirosEndereco();
      if (isComboIgual()) $endDestino.val('');
    });

    // ✅ DESTINO: Dep 7 bloqueia; Dep 4 permitido (mas só Galp exceção)
    $depDestino.on('change.tp', async () => {
      const dep = parseInt($depDestino.val() || 0, 10);

      // dep 7: trava
      if (dep === 7) {
        applyDestinoConsumoUI();
        msgError(motivoBloqueioDestino(dep, 0, DEPOSITOS_CONSUMO, destinoExc));
        $depDestino.val('');
        applyDestinoConsumoUI();
        return;
      }

      // depósitos de consumo (exceto dep4): avisa mas deixa o usuário ver o porquê (e o botão ficará desabilitado)
      if (dep && DEPOSITOS_CONSUMO.includes(dep) && dep !== destinoExc.dep) {
        applyDestinoConsumoUI();
        msgInfo(motivoBloqueioDestino(dep, 0, DEPOSITOS_CONSUMO, destinoExc));
      }

      const onlyAllowed = (dep === destinoExc.dep);
      await carregarGalpoes(dep, $galpDestino, { onlyAllowed });

      $endDestino.html('<option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>');
      evitarMesmoEndereco($galpDestino);
      applyDestinoConsumoUI();
    });

    $galpDestino.on('change.tp', async () => {
      const dep  = parseInt($depDestino.val() || 0, 10);
      const galp = parseInt($galpDestino.val() || 0, 10);

      // dep exceção: se tentar fora, zera e avisa (segurança extra)
      if (dep === destinoExc.dep && galp && isDestinoBloqueado(dep, galp)) {
        msgError(motivoBloqueioDestino(dep, galp, DEPOSITOS_CONSUMO, destinoExc));
        $galpDestino.val('');
        $endDestino.html('<option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>');
        applyDestinoConsumoUI();
        return;
      }

      await carregarLocais($galpDestino.val(), $endDestino, true);
      evitarMesmoEndereco($galpDestino);
      applyDestinoConsumoUI();
    });

    $endDestino.on('change.tp', function () {
      evitarMesmoEndereco($endDestino);
    });

    // Efetivar (seleciona origem + abre modal)
    $tblResumoBody.on('click.tp', '.sel-origem', async function () {
      const depId  = $(this).data('dep');
      const galpId = $(this).data('galpao');
      const endId  = $(this).data('end');
      const avail  = Number($(this).data('avail') || 0);
      if (avail <= 0) return;

      if (depId)  { $depOrigem.val(String(depId)); await carregarGalpoes(depId, $galpOrigem); }
      if (galpId) { $galpOrigem.val(String(galpId)); await carregarLocais(galpId, $endOrigem, false); }
      if (endId)  { $endOrigem.val(String(endId)); }

      refreshNoteirosEndereco();
      if (isComboIgual()) $endDestino.val('');

      applyQtdMode();
      getTransferModal()?.show();

      if (lastSearchNoteiroId && lastSearchNoteiroHasStock && $noteiroModal.length) {
        const nid = lastSearchNoteiroId.toString().trim();
        if (nid) {
          let exists = false;
          $noteiroModal.find('option').each(function () {
            if (String(this.value) === nid) { exists = true; return false; }
          });
          if (!exists) $noteiroModal.append(new Option(nid, nid, true, true));

          $noteiroModal.val([nid]).trigger('change');
          lockNoteiroModalField(nid);
          applyQtdMode();
        }
      }

      applyDestinoConsumoUI();
    });

    // ============================
    //  BUSCAR (resumo + histórico)
    // ============================
    function lockBtn($btn) { $btn.prop('disabled', true).data('__locked', true); }
    function unlockBtn($btn) { $btn.prop('disabled', false).data('__locked', false); }

    $btnBuscar.on('click.tp', async () => {
      let pid = +$produtoId.val() || 0;

      let noteiroId = ($noteiroFiltroId.val() || '').toString().trim();
      if (!noteiroId && ($noteiroFiltroInput.val() || '').trim()) noteiroId = $noteiroFiltroInput.val().trim();

      lastSearchNoteiroId = noteiroId || '';
      lastSearchNoteiroHasStock = false;

      if (!pid && ($busca.val() || '').trim()) {
        try {
          if (R.buscarProdutos) {
            const url = cacheBuster(new URL(resolveUrl(R.buscarProdutos)));
            url.searchParams.set('q', ($busca.val() || '').trim());
            const items = await $.get(url.toString());
            if (Array.isArray(items) && items.length) {
              selectProduto(items[0]);
              pid = +$produtoId.val() || 0;
            }
          }
        } catch {}
      }

      if (!pid && !noteiroId) return msgError('Selecione um produto OU informe um ID único válido.');
      if (!R.resumoProduto) return msgError('Rota resumoProduto não configurada.');

      resumoReqCtrl?.abort?.();
      histReqCtrl?.abort?.();

      const url = cacheBuster(new URL(resolveUrl(R.resumoProduto)));
      if (pid) url.searchParams.set('produto_id', pid);
      if (noteiroId) url.searchParams.set('noteiro_id', noteiroId);
      if ($dtIni.val()) url.searchParams.set('dt_ini', $dtIni.val());
      if ($dtFim.val()) url.searchParams.set('dt_fim', $dtFim.val());

      $tblResumoBody.html('<tr><td colspan="8" class="text-center">Carregando…</td></tr>');
      if (HIST_ENABLED) $tblHistBody.html('<tr><td colspan="9" class="text-center">Carregando…</td></tr>');
      lockBtn($btnBuscar);

      try {
        resumoReqCtrl = getJson(url.toString());
        const j = await resumoReqCtrl;

        if (typeof j === 'string') throw new Error('Resposta inválida (rota resumo não retornou JSON).');
        if (!j?.ok) throw new Error(j?.message || 'Erro ao buscar resumo.');

        if (j.produto) {
          $produtoId.val(j.produto.id || pid || '');
          setProdutoImg(imageUrlFrom(j.produto));
          const rot = j.produto.apelido || j.produto.nome || j.produto.sku || j.produto.id;
          $('#produto_chip').html(`Selecionado: <span class="badge bg-primary">${rot}</span>`);

          PROD_HAS_UNICO = !!(j.tem_controle_noteiro || j.produto.has_id_unico);
        } else {
          PROD_HAS_UNICO = false;
        }

        const rows = j.resumo_enderecos || [];
        renderResumo(rows);

        if (j.produto) {
          const produtoNome = j.produto.apelido || j.produto.nome || j.produto.sku || ('Produto #' + j.produto.id);
          $('#resumo_produto_nome').text(produtoNome);
        }
        $('#resumo_total_enderecos').text(rows.length || 0);
        if (j.totais_resumo) setFooterTotalsFromResumo(j.totais_resumo);
        else setFooterTotalsFromResumo({ ent_e: 0, ent_te: 0, sai_s: 0, sai_ts: 0, reservado: 0, disponivel: 0 });

        $('#dep8_hint').toggleClass('d-none', !j.show_dep_hint);

        if (lastSearchNoteiroId) {
          lastSearchNoteiroHasStock = rows.some(r => (+r.saldo_disponivel || 0) > 0);
        }

        await carregarDepositos();
        applyQtdMode();
        applyDestinoConsumoUI();

        if (HIST_ENABLED) {
          HIST.page = 1;
          HIST.per_page = parseInt($histPerPg.val() || String(HIST.per_page || 50), 10) || 50;

          await loadHistoricoPage({
            page: 1,
            per_page: HIST.per_page,
            produto_id: (j?.produto?.id || pid),
            noteiro_id: noteiroId,
            dt_ini: $dtIni.val() || '',
            dt_fim: $dtFim.val() || ''
          });
        }

        $cardResumo.removeClass('d-none');
        if (HIST_ENABLED) $cardHistorico.removeClass('d-none');
      } catch (err) {
        if (err?.name !== 'AbortError') {
          console.error(err);
          $tblResumoBody.html('<tr><td colspan="8" class="text-center text-danger">Falha ao carregar resumo.</td></tr>');
          if (HIST_ENABLED) $tblHistBody.html('<tr><td colspan="9" class="text-center text-danger">Falha ao carregar histórico.</td></tr>');
          setFooterTotalsFromResumo({ ent_e: 0, ent_te: 0, sai_s: 0, sai_ts: 0, reservado: 0, disponivel: 0 });
          $('#dep8_hint').addClass('d-none');
          if ($histPager.length) $histPager.hide();
          PROD_HAS_UNICO = false;
          applyQtdMode();
          msgError(err?.message || 'Falha ao buscar.');
        }
      } finally {
        unlockBtn($btnBuscar);
      }
    });

    // ============================
    //  LIMPAR FILTROS
    // ============================
    function limparFiltros() {
      $('#produto_id, #busca_produto, #dt_ini, #dt_fim').val('');
      PROD_HAS_UNICO = false;
      resetNoteiros();

      lastSearchNoteiroId = '';
      lastSearchNoteiroHasStock = false;

      $cardResumo.addClass('d-none');
      if ($cardHistorico.length) $cardHistorico.addClass('d-none');
      $tblResumoBody.empty();
      if ($tblHistBody.length) $tblHistBody.empty();
      $('#dep8_hint').addClass('d-none');

      if ($histPager.length) $histPager.hide();

      $('#produto_chip').html('');
      setProdutoImg('');

      setFooterTotalsFromResumo({ ent_e: 0, ent_te: 0, sai_s: 0, sai_ts: 0, reservado: 0, disponivel: 0 });
      applyQtdMode();
      applyDestinoConsumoUI();
    }
    $btnLimparFiltros.on('click.tp', (e) => { e.preventDefault(); limparFiltros(); });

    // ============================
    //  TRANSFERIR
    // ============================
    let transfSending = false;

    $btnTransf.on('click.tp', async () => {
      if (transfSending) return;
      transfSending = true;
      lockBtn($btnTransf);

      try {
        if (!R.store) throw new Error('Rota store não configurada.');

        const depD  = parseInt($depDestino.val() || 0, 10);
        const galpD = parseInt($galpDestino.val() || 0, 10);

        // ✅ valida destino (Dep 7 bloqueado; Dep 4 só Galp exceção; outros consumo bloqueado)
        if (!depD) throw new Error('Selecione o depósito de DESTINO.');
        if (depD === 7) throw new Error(motivoBloqueioDestino(depD, galpD, DEPOSITOS_CONSUMO, destinoExc));
        if (DEPOSITOS_CONSUMO.includes(depD)) {
          if (depD === destinoExc.dep) {
            if (!galpD) throw new Error(`No Depósito ${destinoExc.dep}, selecione o Galpão ${destinoExc.galp} (Manutenção).`);
            if (isDestinoBloqueado(depD, galpD)) throw new Error(motivoBloqueioDestino(depD, galpD, DEPOSITOS_CONSUMO, destinoExc));
          } else {
            throw new Error(motivoBloqueioDestino(depD, galpD, DEPOSITOS_CONSUMO, destinoExc));
          }
        }

        const motivoTexto = ($('#motivo_transfer').val()
          ? $('#motivo_transfer').find('option:selected').text().trim()
          : '') || '';

        const obsExtra = ($obsTransfer.length ? String($obsTransfer.val() || '').trim() : '');
        const obsFinal = obsExtra || motivoTexto;

        const dtMovVal = $dtMov.val() || todayStr();
        if (dtMovVal > todayStr()) throw new Error('A data de transferência não pode ser futura.');

        const selectedNoteiros = ($noteiroModal.val() || []);
        const noteiroIds = Array.isArray(selectedNoteiros) ? selectedNoteiros : (selectedNoteiros ? [selectedNoteiros] : []);
        const noteiroCount = noteiroIds.length;

        if (PROD_HAS_UNICO && noteiroCount <= 0) {
          throw new Error('Este produto possui ID único. Selecione um ou mais ID únicos para efetivar a transferência.');
        }

        const payload = {
          produto_id: +($('#produto_id').val() || 0),
          endereco_origem: +($('#end_origem').val() || 0),
          endereco_destino: +($('#end_destino').val() || 0),
          galpao_origem_id: +($('#galpao_origem').val() || 0),
          galpao_destino_id: +($('#galpao_destino').val() || 0),
          qtd: parseFloat(String($('#qtd').val() || '0').replace(',', '.')) || 0,
          obs: obsFinal,
          data_movimento: dtMovVal,
          noteiro_ids: noteiroIds
        };

        if (!payload.produto_id) throw new Error('Selecione um produto.');
        if (!payload.endereco_origem && !payload.galpao_origem_id) throw new Error('Informe a ORIGEM (local ou galpão).');
        if (!payload.endereco_destino && !payload.galpao_destino_id) throw new Error('Informe o DESTINO (local ou galpão).');

        if (noteiroCount > 0) {
          payload.qtd = noteiroCount;
          setQtdFromNoteirosCount(noteiroCount);
          applyQtdMode();
        }

        if (payload.qtd <= 0) throw new Error('Informe uma quantidade válida ou selecione IDs únicos.');

        if (!payload.obs || payload.obs.length < 3) {
          ($obsTransfer.length ? $obsTransfer : $('#motivo_transfer')).focus();
          throw new Error('Informe o motivo/observação da transferência (mín. 3 caracteres).');
        }
        if (payload.obs.length > 500) {
          ($obsTransfer.length ? $obsTransfer : $('#motivo_transfer')).focus();
          throw new Error('Observação muito longa (máx. 500 caracteres).');
        }

        const mesmaLocal = payload.endereco_origem && payload.endereco_destino && (payload.endereco_origem === payload.endereco_destino);
        if (mesmaLocal) throw new Error('Origem e destino precisam ser diferentes.');

        const comboIgual = (function () {
          const o = { dep: $depOrigem.val(), galp: $galpOrigem.val(), loc: $endOrigem.val() };
          const d = { dep: $depDestino.val(), galp: $galpDestino.val(), loc: $endDestino.val() };
          return o.dep && o.galp && o.loc && d.dep && d.galp && d.loc && o.dep === d.dep && o.galp === d.galp && o.loc === d.loc;
        })();
        if (comboIgual) throw new Error('Destino não pode ser exatamente igual à origem.');

        const j = await postJson(resolveUrl(R.store), payload);
        if (!j?.ok) throw new Error(j?.message || 'Erro ao transferir.');

        msgOk('Transferência concluída!');
        $('#btn_buscar').trigger('click');

        $('#motivo_transfer').val('');
        if ($obsTransfer.length) $obsTransfer.val('');

        resetNoteirosModalOnly();

        if (!PROD_HAS_UNICO) {
          $('#qtd').val('').prop('readonly', false);
        } else {
          setQtdFromNoteirosCount(0);
          applyQtdMode();
        }

        getTransferModal()?.hide();
      } catch (err) {
        if (err?.name !== 'AbortError') msgError(err.message || 'Falha ao transferir.');
      } finally {
        transfSending = false;
        unlockBtn($btnTransf);
        applyDestinoConsumoUI();
      }
    });

    // ============================
    //  LIMPAR MODAL
    // ============================
    function limparModalTransferencia() {
      $depOrigem.val('');
      $depDestino.val('');
      $galpOrigem.html('<option value="">Selecione o depósito...</option>');
      $galpDestino.html('<option value="">Selecione o depósito...</option>');
      $endOrigem.html('<option value="">Selecione o galpão...</option>');
      $endDestino.html('<option value="">(opcional) Se vazio, usaremos/criaremos o local "GERAL".</option>');

      $('#motivo_transfer').val('');
      if ($obsTransfer.length) $obsTransfer.val('');
      if ($dtMov.length) $dtMov.val(todayStr());

      resetNoteirosModalOnly();

      if (PROD_HAS_UNICO) setQtdFromNoteirosCount(0);
      else $('#qtd').val('');

      applyQtdMode();
      applyDestinoConsumoUI();
    }
    $btnLimparModal.on('click.tp', (e) => { e.preventDefault(); limparModalTransferencia(); });

    if (modalEl) {
      modalEl.addEventListener('shown.bs.modal', () => {
        applyDestinoConsumoUI();
        if (lockedNoteiroId && $noteiroModal.data('select2')) lockNoteiroModalField(lockedNoteiroId);
        applyQtdMode();
      });
      modalEl.addEventListener('hidden.bs.modal', () => {
        unlockNoteiroModalField();
      });
    }

    if ($histPager.length) $histPager.hide();

    // init
    carregarDepositos().catch(() => {});
    applyDestinoConsumoUI();
    applyQtdMode();
  }

  // ============================
  //  STARTUP
  // ============================
  $(document).on('shown.bs.tab', TAB_SEL_LEGACY, () => loadParcial(false));

  if ($(PANE_SEL_LEGACY).length && $(PANE_SEL_LEGACY).hasClass('show') && $(PANE_SEL_LEGACY).hasClass('active')) {
    loadParcial(false);
  }

  $(function () {
    if ($('#busca_produto').length) {
      carregado = true;
      BOUND = false;
      bindInsideUnified();
      return;
    }

    const TARGET = getTargetSelector();
    if (TARGET && R.index) {
      carregado = false;
      BOUND = false;
      loadParcial(false);
    }
  });

  window.reloadTransferencias = () => {
    const TARGET = getTargetSelector();
    if (TARGET && R.index) {
      BOUND = false;
      carregado = false;
      loadParcial(true);
    } else {
      BOUND = false;
      bindInsideUnified();
    }
  };

})(jQuery, window, document);
