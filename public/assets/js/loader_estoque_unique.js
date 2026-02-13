// public/assets/js/loader_estoque_unique.js
/* global $, window, document, Swal */
;(function ($, window, document) {
  "use strict";

  const NS = '[estoqueUnique]';
  const R  = (window.SC_ROUTES && window.SC_ROUTES.estoqueUnique) || {};

  // Esperado no Blade:
  // window.SC_ROUTES.estoqueUnique = {
  //   create: '...',
  //   galpoesPorDepositoTplUnique: '.../__ID__',
  //   locaisPorGalpaoTplUnique: '.../__ID__'
  // }
  if (!R || !R.create) {
    console.warn(NS, 'SC_ROUTES.estoqueUnique.create não definido.');
    return;
  }

  // Se você não usa mais tabs/pills, o script tem fallback de load direto.
  const TAB_ID    = 'lanc-idunico-tab';
  const PANE_ID   = '#lanc_idunico';
  const TARGET_ID = '#retorno_lanc_idunico';

  let alreadyLoaded = false;

  // ==========================
  // Helpers globais
  // ==========================
  function resolveTpl(tpl, id) {
    if (!tpl || !id) return null;
    return String(tpl).replace('__ID__', id);
  }

  function extrairLista(resp, key) {
    if (!resp) return [];
    if (Array.isArray(resp)) return resp;

    if (key && Array.isArray(resp[key])) return resp[key];
    if (key && resp[key] && typeof resp[key] === 'object') return Object.values(resp[key]);

    if (Array.isArray(resp.data)) return resp.data;
    if (resp.data && typeof resp.data === 'object') return Object.values(resp.data);

    return [];
  }

  function swalOk(cfg) {
    if (typeof Swal === 'undefined') return;
    Swal.fire(cfg);
  }

  function setBusy($btn, busy, textBusy, textIdle) {
    if (!$btn || !$btn.length) return;

    if (busy) {
      if (!$btn.data('old-text')) $btn.data('old-text', $btn.text());
      $btn.prop('disabled', true).text(textBusy || 'Salvando...');
    } else {
      const old = $btn.data('old-text') || textIdle || 'Salvar lançamento';
      $btn.prop('disabled', false).text(old);
      $btn.removeData('old-text');
    }
  }

  function resetSelect($el, placeholder, disable) {
    $el.empty().append(
      $('<option>', { value: '', text: placeholder || 'Selecione...' })
    );
    $el.prop('disabled', !!disable);
    $el.trigger('change');
  }

  // ==========================
  // UI: placeholders de load
  // ==========================
  function renderLoading() {
    const $target = $(TARGET_ID);
    if (!$target.length) return;

    $target.html(
      '<div class="d-flex flex-column align-items-center justify-content-center p-4">' +
        '<div class="spinner-border text-primary mb-2" role="status">' +
          '<span class="visually-hidden">Carregando...</span>' +
        '</div>' +
        '<div class="small text-muted">Carregando lançamento com ID único...</div>' +
      '</div>'
    );
  }

  function renderError() {
    const $target = $(TARGET_ID);
    if (!$target.length) return;

    $target.html(
      '<div class="alert alert-danger m-3 mb-0">' +
        'Não foi possível carregar a tela de Lançamento com ID Único. ' +
        'Tente novamente ou atualize a página.' +
      '</div>'
    );
  }

  // ==========================
  // Inicialização do formulário
  // ==========================
  function initUniqueForm($ctx) {
    if (!$ctx || !$ctx.length) return;

    const $form      = $ctx.find('#frm-unique');
    const $qtdInp    = $ctx.find('#qtd');
    const $cont      = $ctx.find('#noteiros-container');

    const $depSel    = $ctx.find('#unique_deposito_id');
    const $galpSel   = $ctx.find('#unique_galpao_id');
    const $localSel  = $ctx.find('#unique_local_id');

    const $btnSubmit = $ctx.find('#btn-unique');

    if (!$form.length || !$qtdInp.length || !$cont.length) {
      console.warn(NS, 'Elementos do formulário não encontrados.');
      return;
    }

    // ✅ Remove eventos anteriores desta partial (evita duplicar ao recarregar)
    $ctx.off('.unique');
    $form.off('.unique');
    $depSel.off('.unique');
    $galpSel.off('.unique');
    $qtdInp.off('.unique');

    // ✅ Select2 produto (destroy safe)
    if ($.fn.select2) {
      const $prod = $ctx.find('#produto_id.select2');
      try {
        if ($prod.length) {
          if ($prod.data('select2')) $prod.select2('destroy');
          $prod.select2({ theme: 'bootstrap-5', width: '100%' });
        }
      } catch (e) {
        console.warn(NS, 'Erro ao inicializar Select2:', e);
      }
    }

    // ==========================
    // Cascata Depósito -> Galpão -> Local
    // ==========================
    (function initEnderecoCascade() {
      if (!$depSel.length || !$galpSel.length || !$localSel.length) {
        console.warn(NS, 'selects não encontrados para cascata', {
          dep: $depSel.length, galp: $galpSel.length, local: $localSel.length
        });
        return;
      }

      // ✅ correção: aceita ambos nomes (caso antigo ainda exista)
      const galpoesTpl = R.galpoesPorDepositoTplUnique || R.galpoesPorDepositoTplUniqe || null;
      const locaisTpl  = R.locaisPorGalpaoTplUnique || null;

      if (!galpoesTpl || !locaisTpl) {
        console.warn(NS, 'Rotas da cascata faltando:', { galpoesTpl, locaisTpl, R });
      }

      // Proteção contra re-entrada quando limpamos o depósito no change
      let bypassDepChange = false;

      function carregarGalpoes(depositoId) {
        resetSelect($galpSel, 'Carregando galpões...', true);
        resetSelect($localSel, 'Selecione o galpão primeiro...', true);

        if (!depositoId || !galpoesTpl) {
          resetSelect($galpSel, 'Selecione o depósito primeiro...', true);
          return;
        }

        const url = resolveTpl(galpoesTpl, depositoId);
        if (!url) return;

        $.getJSON(url)
          .done(function (resp) {
            const galpoes = extrairLista(resp, 'galpoes');

            resetSelect($galpSel, 'Selecione o galpão...', false);

            galpoes.forEach(function (g) {
              const label = g.nome || g.descricao || ('Galpão #' + g.id);
              $galpSel.append($('<option>', { value: g.id, text: label }));
            });

            // Regra visual: Depósito 4 -> Galpão 9 automático
            if (String($depSel.val() || '') === '4') {
              const opt9 = $galpSel.find('option[value="9"]');
              if (opt9.length) {
                $galpSel.val('9').trigger('change');
                swalOk({
                  icon: 'info',
                  title: 'Endereçamento automático',
                  text: 'No depósito 4, as entradas são feitas somente no galpão 9. O galpão foi ajustado automaticamente.',
                  timer: 2500,
                  showConfirmButton: false
                });
                return;
              }
            }

            $galpSel.trigger('change');
          })
          .fail(function (xhr) {
            console.error(NS, 'Erro ao buscar galpões:', xhr);
            resetSelect($galpSel, 'Erro ao carregar galpões', true);
            resetSelect($localSel, 'Selecione o galpão primeiro...', true);
          });
      }

      function carregarLocais(galpaoId) {
        resetSelect($localSel, 'Carregando locais...', true);

        if (!galpaoId || !locaisTpl) {
          resetSelect($localSel, 'Selecione o galpão primeiro...', true);
          return;
        }

        const url = resolveTpl(locaisTpl, galpaoId);
        if (!url) return;

        $.getJSON(url)
          .done(function (resp) {
            const locais = extrairLista(resp, 'locais');

            resetSelect($localSel, 'Selecione o local...', false);

            locais.forEach(function (l) {
              const nome = l.local || l.nome || l.descricao || ('Local #' + l.id);
              const rua  = l.rua || '';
              const label = rua ? (nome + ' - ' + rua) : nome;

              $localSel.append($('<option>', { value: l.id, text: label }));
            });

            $localSel.trigger('change');
          })
          .fail(function (xhr) {
            console.error(NS, 'Erro ao buscar locais:', xhr);
            resetSelect($localSel, 'Erro ao carregar locais', true);
          });
      }

      // estado inicial
      resetSelect($galpSel, 'Selecione o depósito primeiro...', true);
      resetSelect($localSel, 'Selecione o galpão primeiro...', true);

      $depSel.on('change.unique', function () {
        if (bypassDepChange) return;

        const depositoId = String($(this).val() || '');

        // regra: depósito 7 não aceita entrada
        if (depositoId === '7') {
          swalOk({
            icon: 'warning',
            title: 'Depósito não permitido',
            text: 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.'
          });

          // limpa sem re-entrar no handler
          bypassDepChange = true;
          $depSel.val('');
          bypassDepChange = false;

          resetSelect($galpSel, 'Selecione o depósito primeiro...', true);
          resetSelect($localSel, 'Selecione o galpão primeiro...', true);
          return;
        }

        carregarGalpoes(depositoId);
      });

      $galpSel.on('change.unique', function () {
        const galpaoId = String($(this).val() || '');
        const depAtual = String($depSel.val() || '');

        // regra: depósito 4 só galpão 9
        if (depAtual === '4' && galpaoId && galpaoId !== '9') {
          swalOk({
            icon: 'warning',
            title: 'Galpão inválido',
            text: 'No depósito 4, as entradas são permitidas apenas no galpão 9.'
          });

          const opt9 = $galpSel.find('option[value="9"]');
          $galpSel.val(opt9.length ? '9' : '').trigger('change');
          return;
        }

        carregarLocais(galpaoId);
      });

      // se veio com old() preenchido
      if ($depSel.val()) $depSel.trigger('change');
    })();

    // ==========================
    // IDs únicos (noteiros)
    // ==========================
    function normalizeId(str) {
      return String(str || '').trim();
    }

    function escapeAttr(v) {
      return String(v || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    function buildNoteiroRow(index, value) {
      const v = (value != null ? String(value) : '');
      return `
        <div class="row g-2 align-items-center noteiro-row" data-idx="${index}">
          <div class="col-auto noteiro-index">${index + 1}.</div>
          <div class="col">
            <input type="text"
                   name="noteiros[]"
                   class="form-control form-control-sm noteiro-input"
                   placeholder="ID único / noteiro / serial"
                   value="${escapeAttr(v)}"
                   required>
            <div class="invalid-feedback">Informe um ID válido (sem duplicar).</div>
          </div>
        </div>
      `;
    }

    function markDuplicates() {
      const $inputs = $ctx.find('.noteiro-input');
      const map = Object.create(null);

      $inputs.removeClass('is-invalid');

      $inputs.each(function () {
        const val = normalizeId(this.value);
        if (!val) return;
        map[val] = (map[val] || 0) + 1;
      });

      $inputs.each(function () {
        const val = normalizeId(this.value);
        if (val && map[val] > 1) $(this).addClass('is-invalid');
      });
    }

    function renderNoteiros() {
      let qtd = parseInt($qtdInp.val() || '0', 10);

      if (isNaN(qtd) || qtd <= 0) {
        $cont.html('<div class="text-muted small">Informe a quantidade para gerar os campos de IDs.</div>');
        return;
      }

      // preserva o que já foi digitado
      const existentes = [];
      $ctx.find('.noteiro-input').each(function () {
        existentes.push(this.value);
      });

      let html = '';
      for (let i = 0; i < qtd; i++) {
        html += buildNoteiroRow(i, existentes[i] || '');
      }

      $cont.html(html);
      markDuplicates();
    }

    $qtdInp.on('input.unique change.unique', renderNoteiros);

    // ✅ suporte a “colar lista” (um por linha) em qualquer input
    $ctx.on('paste.unique', '.noteiro-input', function (e) {
      const ev = e.originalEvent;
      const text = (ev && ev.clipboardData) ? ev.clipboardData.getData('text') : '';

      if (!text || text.indexOf('\n') === -1) return;

      e.preventDefault();

      const lines = text
        .split(/\r?\n/)
        .map(normalizeId)
        .filter(Boolean);

      if (!lines.length) return;

      // se colar mais do que qtd, aumenta automaticamente
      const qtdAtual = parseInt($qtdInp.val() || '0', 10) || 0;
      if (lines.length > qtdAtual) {
        $qtdInp.val(lines.length);
        renderNoteiros();
      }

      const startIdx = parseInt($(this).closest('.noteiro-row').data('idx') || '0', 10) || 0;
      const $inputs = $ctx.find('.noteiro-input');

      for (let i = 0; i < lines.length; i++) {
        const idx = startIdx + i;
        if (idx >= $inputs.length) break;
        $inputs.eq(idx).val(lines[i]);
      }

      markDuplicates();
    });

    $ctx.on('input.unique blur.unique', '.noteiro-input', markDuplicates);

    // primeira renderização
    renderNoteiros();

    // ==========================
    // SUBMIT VIA AJAX + SWEETALERT
    // ==========================
    $form.on('submit.unique', function (e) {
      e.preventDefault();

      const depVal   = String($depSel.val() || '').trim();
      const galpVal  = String($galpSel.val() || '').trim();
      const localVal = String($localSel.val() || '').trim();

      if (!depVal) {
        swalOk({ icon: 'warning', title: 'Endereço incompleto', text: 'Selecione o depósito para o lançamento.' });
        $depSel.trigger('focus');
        return;
      }

      if (depVal === '7') {
        swalOk({ icon: 'warning', title: 'Depósito não permitido', text: 'O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.' });
        $depSel.val('').trigger('change');
        return;
      }

      if (!galpVal) {
        swalOk({ icon: 'warning', title: 'Endereço incompleto', text: 'Selecione o galpão para o lançamento.' });
        $galpSel.trigger('focus');
        return;
      }

      if (depVal === '4' && galpVal !== '9') {
        swalOk({ icon: 'warning', title: 'Galpão inválido', text: 'No depósito 4, as entradas são permitidas apenas no galpão 9.' });
        return;
      }

      if (!localVal) {
        swalOk({ icon: 'warning', title: 'Endereço incompleto', text: 'Selecione o local de estoque para o lançamento.' });
        $localSel.trigger('focus');
        return;
      }

      // valida duplicados antes de enviar
      markDuplicates();
      if ($ctx.find('.noteiro-input.is-invalid').length) {
        swalOk({ icon: 'warning', title: 'IDs duplicados', text: 'Existem IDs únicos repetidos. Corrija antes de salvar.' });
        return;
      }

      setBusy($btnSubmit, true, 'Salvando...', 'Salvar lançamento');

      $.ajax({
        url: $form.attr('action'),
        method: 'POST',
        data: $form.serialize(),
        dataType: 'json',
        headers: { 'Accept': 'application/json' }
      })
        .done(function (resp) {
          if (resp && resp.ok) {
            swalOk({
              icon: 'success',
              title: 'Lançamento salvo',
              text: resp.message || 'Lançamento realizado com sucesso.',
              timer: 2500,
              showConfirmButton: false
            });

            // limpa form
            $form[0].reset();

            // select2 produto
            $ctx.find('#produto_id').val('').trigger('change');

            // endereço
            $depSel.val('').trigger('change');
            resetSelect($galpSel, 'Selecione o depósito primeiro...', true);
            resetSelect($localSel, 'Selecione o galpão primeiro...', true);

            // volta qtd e inputs
            $qtdInp.val(1);
            renderNoteiros();
          } else {
            swalOk({
              icon: 'warning',
              title: 'Atenção',
              text: (resp && resp.message) || 'Não foi possível salvar o lançamento.'
            });
          }
        })
        .fail(function (xhr) {
          let msg = 'Erro ao salvar o lançamento.';

          if (xhr && xhr.status === 422 && xhr.responseJSON) {
            const rj = xhr.responseJSON;

            if (rj.errors) {
              const list = [];
              Object.keys(rj.errors).forEach(function (k) {
                rj.errors[k].forEach(function (e) { list.push(e); });
              });
              if (list.length) msg = list.join('\n');
            } else if (rj.message) {
              msg = rj.message;
            }
          }

          swalOk({ icon: 'error', title: 'Erro', text: msg });
        })
        .always(function () {
          setBusy($btnSubmit, false, 'Salvando...', 'Salvar lançamento');
        });
    });
  }

  // ==========================
  // Carregar tela via AJAX
  // ==========================
  function loadUniqueScreen() {
    if (alreadyLoaded) return;

    const $target = $(TARGET_ID);
    if (!$target.length) {
      console.warn(NS, 'TARGET_ID não encontrado:', TARGET_ID);
      return;
    }

    alreadyLoaded = true;
    renderLoading();

    $.get(R.create)
      .done(function (html) {
        $target.html(html);
        initUniqueForm($target);
      })
      .fail(function () {
        alreadyLoaded = false;
        renderError();
      });
  }

  // Tabs/pills (se existir)
  $(document).on('shown.bs.tab', 'a[data-bs-toggle="pill"]', function () {
    if (this.id === TAB_ID) loadUniqueScreen();
  });

  // Load imediato: se já estiver aberto ou se não usa tabs
  $(function () {
    const $tab  = $('#' + TAB_ID);
    const $pane = $(PANE_ID);

    if (($tab.length && $tab.hasClass('active')) || ($pane.length && $pane.hasClass('show'))) {
      loadUniqueScreen();
      return;
    }

    // fallback: se a tela não usa tabs, mas o container existe
    if ($(TARGET_ID).length && !alreadyLoaded) {
      loadUniqueScreen();
    }
  });

})(jQuery, window, document);
