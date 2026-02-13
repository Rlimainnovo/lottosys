// public/assets/js/loader_estoque_unique.js
/* global $, window, document, Swal */
;(function ($, window, document) {
  "use strict";

  const NS = "[estoqueUnique]";

  // ==========================
  // Helpers
  // ==========================
  function swalOk(cfg) {
    if (typeof Swal === "undefined") return;
    Swal.fire(cfg);
  }

  function resolveTpl(tpl, id) {
    if (!tpl || id === null || typeof id === "undefined") return null;
    return String(tpl).replace("__ID__", String(id));
  }

  function extrairLista(resp, key) {
    if (!resp) return [];
    if (Array.isArray(resp)) return resp;

    if (key && Array.isArray(resp[key])) return resp[key];
    if (key && resp[key] && typeof resp[key] === "object") return Object.values(resp[key]);

    if (Array.isArray(resp.data)) return resp.data;
    if (resp.data && typeof resp.data === "object") return Object.values(resp.data);

    return [];
  }

  function setBusy($btn, busy, textBusy) {
    if (!$btn || !$btn.length) return;

    if (busy) {
      if (!$btn.data("old-text")) $btn.data("old-text", $btn.text());
      $btn.prop("disabled", true).text(textBusy || "Salvando...");
    } else {
      const old = $btn.data("old-text") || "Salvar lançamento";
      $btn.prop("disabled", false).text(old);
      $btn.removeData("old-text");
    }
  }

  function resetSelect($el, placeholder, disable) {
    if (!$el || !$el.length) return;
    $el.empty().append($("<option>", { value: "", text: placeholder || "Selecione..." }));
    $el.prop("disabled", !!disable);
    $el.trigger("change");
  }

  function normalizeId(str) {
    return String(str || "").trim();
  }

  // para valores em input value="..."
  function escapeAttr(v) {
    return String(v || "")
      .replace(/&/g, "&amp;")
      .replace(/"/g, "&quot;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;");
  }

  // para HTML interno (div/ul/etc)
  function escapeHtml(v) {
    return String(v || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }

  function asArray(x) {
    if (!x) return [];
    return Array.isArray(x) ? x : [x];
  }

  function pickErrors422(xhr) {
    const out = [];
    const rj = xhr && xhr.responseJSON ? xhr.responseJSON : null;
    if (!rj) return out;

    if (rj.errors && typeof rj.errors === "object") {
      Object.keys(rj.errors).forEach(function (k) {
        asArray(rj.errors[k]).forEach(function (msg) {
          if (msg) out.push(String(msg));
        });
      });
    } else if (rj.message) {
      out.push(String(rj.message));
    }
    return out;
  }

  function renderRetornoSwal(retornos, novos, message) {
    const r = Array.isArray(retornos) ? retornos : [];
    const n = Array.isArray(novos) ? novos : [];

    const totalR = r.length;
    const totalN = n.length;

    const resumo = `
      <div style="text-align:left">
        <div style="margin-bottom:10px">
          ${message ? `<div style="white-space:pre-line">${escapeHtml(message)}</div>` : ""}
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px">
          <span style="display:inline-block; padding:6px 10px; border-radius:999px; background:#eef6ff; border:1px solid #d8e9ff;">
            <b>${totalN}</b> novo(s)
          </span>
          <span style="display:inline-block; padding:6px 10px; border-radius:999px; background:#fff7e6; border:1px solid #ffe3a3;">
            <b>${totalR}</b> retorno(s)
          </span>
        </div>

        <div style="max-height:260px; overflow:auto; border:1px solid #eee; border-radius:10px; padding:10px;">
          <div style="font-weight:700; margin-bottom:6px">IDs em retorno (voltaram para <b>em_estoque</b>):</div>
          <ul style="margin:0; padding-left:18px">
            ${r.map(id => `<li><code>${escapeHtml(id)}</code></li>`).join("")}
          </ul>
        </div>

        <div style="margin-top:10px; color:#6c757d; font-size:12.5px">
          Status anterior permitido: <code>baixado</code> / <code>devolvido</code>
        </div>
      </div>
    `;

    swalOk({
      icon: "warning",
      title: "Atenção: houve RETORNO de placa",
      html: resumo,
      width: 760,
      confirmButtonText: "Ciente"
    });
  }

  // ==========================
  // Boot
  // ==========================
  $(function () {
    // Layout novo: página direta
    const $ctx = $("#retorno_id_unico").length ? $("#retorno_id_unico") : $(document);

    // evita re-init em navegação/partial re-render
    if ($ctx.data("unique-initialized")) return;
    $ctx.data("unique-initialized", true);

    initUniqueForm($ctx);
  });

  // ==========================
  // Main init
  // ==========================
  function initUniqueForm($ctx) {
    const $form = $ctx.find("#frm-unique");
    const $qtdInp = $ctx.find("#qtd");
    const $cont = $ctx.find("#noteiros-container");

    const $depSel = $ctx.find("#unique_deposito_id");
    const $galpSel = $ctx.find("#unique_galpao_id");
    const $localSel = $ctx.find("#unique_local_id");

    const $btnSubmit = $ctx.find("#btn-unique");

    if (!$form.length || !$qtdInp.length || !$cont.length) {
      console.warn(NS, "Form/inputs não encontrados no contexto.");
      return;
    }

    // Rotas (definidas no index)
    const ROUTES = window.SC_ROUTES || {};
    const galpoesTpl = ROUTES.uniqueGalpoes || null;
    const locaisTpl = ROUTES.uniqueLocais || null;

    if (!galpoesTpl || !locaisTpl) {
      console.warn(NS, "Rotas não definidas em window.SC_ROUTES:", { galpoesTpl, locaisTpl, ROUTES });
    }

    // evita duplicação de handlers
    $ctx.off(".unique");
    $form.off(".unique");
    $depSel.off(".unique");
    $galpSel.off(".unique");
    $qtdInp.off(".unique");

    // ==========================
    // Select2 (produto)
    // ==========================
    if ($.fn.select2) {
      const $prod = $ctx.find("#produto_id");
      try {
        if ($prod.length) {
          if ($prod.data("select2")) $prod.select2("destroy");
          $prod.select2({ theme: "bootstrap-5", width: "100%" });
        }
      } catch (e) {
        console.warn(NS, "Erro ao inicializar Select2:", e);
      }
    }

    // ==========================
    // Cascata: Depósito -> Galpão -> Local
    // ==========================
    (function initEnderecoCascade() {
      if (!$depSel.length || !$galpSel.length || !$localSel.length) {
        console.warn(NS, "Selects da cascata não encontrados.");
        return;
      }

      let bypassDepChange = false;

      function carregarGalpoes(depositoId) {
        resetSelect($galpSel, "Carregando galpões...", true);
        resetSelect($localSel, "Selecione o galpão primeiro...", true);

        if (!depositoId || !galpoesTpl) {
          resetSelect($galpSel, "Selecione o depósito primeiro...", true);
          return;
        }

        const url = resolveTpl(galpoesTpl, depositoId);
        if (!url) return;

        $.getJSON(url)
          .done(function (resp) {
            const galpoes = extrairLista(resp, "galpoes");
            resetSelect($galpSel, "Selecione o galpão...", false);

            galpoes.forEach(function (g) {
              const label = g.nome || g.descricao || ("Galpão #" + g.id);
              $galpSel.append($("<option>", { value: g.id, text: label }));
            });

            // Depósito 4 -> auto galpão 9
            if (String($depSel.val() || "") === "4") {
              const opt9 = $galpSel.find('option[value="9"]');
              if (opt9.length) {
                $galpSel.val("9").trigger("change");
                swalOk({
                  icon: "info",
                  title: "Endereçamento automático",
                  text: "No depósito 4, as entradas são feitas somente no galpão 9. O galpão foi ajustado automaticamente.",
                  timer: 2500,
                  showConfirmButton: false,
                });
                return;
              }
            }

            $galpSel.trigger("change");
          })
          .fail(function (xhr) {
            console.error(NS, "Erro ao buscar galpões:", xhr);
            resetSelect($galpSel, "Erro ao carregar galpões", true);
            resetSelect($localSel, "Selecione o galpão primeiro...", true);
          });
      }

      function carregarLocais(galpaoId) {
        resetSelect($localSel, "Carregando locais...", true);

        if (!galpaoId || !locaisTpl) {
          resetSelect($localSel, "Selecione o galpão primeiro...", true);
          return;
        }

        const url = resolveTpl(locaisTpl, galpaoId);
        if (!url) return;

        $.getJSON(url)
          .done(function (resp) {
            const locais = extrairLista(resp, "locais");
            resetSelect($localSel, "Selecione o local...", false);

            locais.forEach(function (l) {
              const nome = l.local || l.nome || l.descricao || ("Local #" + l.id);
              const rua = l.rua || "";
              const label = rua ? (nome + " - " + rua) : nome;
              $localSel.append($("<option>", { value: l.id, text: label }));
            });

            $localSel.trigger("change");
          })
          .fail(function (xhr) {
            console.error(NS, "Erro ao buscar locais:", xhr);
            resetSelect($localSel, "Erro ao carregar locais", true);
          });
      }

      // estado inicial (não apaga se já veio old preenchido)
      if (!$galpSel.val()) resetSelect($galpSel, "Selecione o depósito primeiro...", true);
      if (!$localSel.val()) resetSelect($localSel, "Selecione o galpão primeiro...", true);

      $depSel.on("change.unique", function () {
        if (bypassDepChange) return;

        const depositoId = String($(this).val() || "");

        // Depósito 7 bloqueado
        if (depositoId === "7") {
          swalOk({
            icon: "warning",
            title: "Depósito não permitido",
            text: "O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas.",
          });

          bypassDepChange = true;
          $depSel.val("");
          bypassDepChange = false;

          resetSelect($galpSel, "Selecione o depósito primeiro...", true);
          resetSelect($localSel, "Selecione o galpão primeiro...", true);
          return;
        }

        carregarGalpoes(depositoId);
      });

      $galpSel.on("change.unique", function () {
        const galpaoId = String($(this).val() || "");
        const depAtual = String($depSel.val() || "");

        // Depósito 4 só galpão 9 (reforço no front)
        if (depAtual === "4" && galpaoId && galpaoId !== "9") {
          swalOk({
            icon: "warning",
            title: "Galpão inválido",
            text: "No depósito 4, as entradas são permitidas apenas no galpão 9.",
          });

          const opt9 = $galpSel.find('option[value="9"]');
          $galpSel.val(opt9.length ? "9" : "").trigger("change");
          return;
        }

        carregarLocais(galpaoId);
      });

      // se veio old() preenchido
      if ($depSel.val()) $depSel.trigger("change");
    })();

    // ==========================
    // IDs Únicos (noteiros)
    // ==========================
    function buildNoteiroRow(index, value) {
      return `
        <div class="row g-2 align-items-center noteiro-row" data-idx="${index}">
          <div class="col-auto noteiro-index">${index + 1}.</div>
          <div class="col">
            <input type="text"
                   name="noteiros[]"
                   class="form-control form-control-sm noteiro-input"
                   placeholder="ID único / noteiro / serial"
                   value="${escapeAttr(value)}"
                   required>
            <div class="invalid-feedback">Informe um ID válido (sem duplicar).</div>
          </div>
        </div>
      `;
    }

    function markDuplicates() {
      const $inputs = $ctx.find(".noteiro-input");
      const map = Object.create(null);

      $inputs.removeClass("is-invalid");

      $inputs.each(function () {
        const val = normalizeId(this.value);
        if (!val) return;
        map[val] = (map[val] || 0) + 1;
      });

      $inputs.each(function () {
        const val = normalizeId(this.value);
        if (val && map[val] > 1) $(this).addClass("is-invalid");
      });
    }

    function renderNoteiros() {
      const qtd = parseInt($qtdInp.val() || "0", 10);

      if (isNaN(qtd) || qtd <= 0) {
        $cont.html('<div class="text-muted small">Informe a quantidade para gerar os campos de IDs.</div>');
        return;
      }

      // preserva o que já foi digitado
      const existentes = [];
      $ctx.find(".noteiro-input").each(function () {
        existentes.push(this.value);
      });

      let html = "";
      for (let i = 0; i < qtd; i++) {
        html += buildNoteiroRow(i, existentes[i] || "");
      }

      $cont.html(html);
      markDuplicates();
    }

    $qtdInp.on("input.unique change.unique", renderNoteiros);

    // colar lista (um por linha) a partir do campo atual
    $ctx.on("paste.unique", ".noteiro-input", function (e) {
      const ev = e.originalEvent;
      const text = (ev && ev.clipboardData) ? ev.clipboardData.getData("text") : "";

      if (!text || text.indexOf("\n") === -1) return;

      e.preventDefault();

      const lines = text
        .split(/\r?\n/)
        .map(normalizeId)
        .filter(Boolean);

      if (!lines.length) return;

      // se colou mais do que qtd, aumenta automaticamente
      const qtdAtual = parseInt($qtdInp.val() || "0", 10) || 0;
      if (lines.length > qtdAtual) {
        $qtdInp.val(lines.length);
        renderNoteiros();
      }

      const startIdx = parseInt($(this).closest(".noteiro-row").data("idx") || "0", 10) || 0;
      const $inputs = $ctx.find(".noteiro-input");

      for (let i = 0; i < lines.length; i++) {
        const idx = startIdx + i;
        if (idx >= $inputs.length) break;
        $inputs.eq(idx).val(lines[i]);
      }

      markDuplicates();
    });

    $ctx.on("input.unique blur.unique", ".noteiro-input", markDuplicates);

    // primeira renderização
    renderNoteiros();

    // ==========================
    // SUBMIT AJAX
    // ==========================
    $form.on("submit.unique", function (e) {
      e.preventDefault();

      const depVal = String($depSel.val() || "").trim();
      const galpVal = String($galpSel.val() || "").trim();
      const localVal = String($localSel.val() || "").trim();

      if (!depVal) {
        swalOk({ icon: "warning", title: "Endereço incompleto", text: "Selecione o depósito para o lançamento." });
        $depSel.trigger("focus");
        return;
      }

      if (depVal === "7") {
        swalOk({ icon: "warning", title: "Depósito não permitido", text: "O depósito 7 (montagem) é exclusivo para saídas e não aceita entradas." });
        $depSel.val("").trigger("change");
        return;
      }

      if (!galpVal) {
        swalOk({ icon: "warning", title: "Endereço incompleto", text: "Selecione o galpão para o lançamento." });
        $galpSel.trigger("focus");
        return;
      }

      if (depVal === "4" && galpVal !== "9") {
        swalOk({ icon: "warning", title: "Galpão inválido", text: "No depósito 4, as entradas são permitidas apenas no galpão 9." });
        return;
      }

      if (!localVal) {
        swalOk({ icon: "warning", title: "Endereço incompleto", text: "Selecione o local de estoque para o lançamento." });
        $localSel.trigger("focus");
        return;
      }

      markDuplicates();
      if ($ctx.find(".noteiro-input.is-invalid").length) {
        swalOk({ icon: "warning", title: "IDs duplicados", text: "Existem IDs únicos repetidos. Corrija antes de salvar." });
        return;
      }

      setBusy($btnSubmit, true, "Salvando...");

      $.ajax({
        url: $form.attr("action"),
        method: "POST",
        data: $form.serialize(),
        dataType: "json",
        headers: { Accept: "application/json" }
      })
        .done(function (resp) {
          if (resp && resp.ok) {
            const retornos = Array.isArray(resp.retornos) ? resp.retornos : [];
            const novos = Array.isArray(resp.novos) ? resp.novos : [];
            const msg = resp.message || "Lançamento realizado com sucesso.";

            // ✅ se houve retorno, alerta específico (e mais forte)
            if (retornos.length) {
              renderRetornoSwal(retornos, novos, msg);
            } else {
              swalOk({
                icon: "success",
                title: "Lançamento salvo",
                text: msg,
                timer: 2500,
                showConfirmButton: false
              });
            }

            // reset form
            $form[0].reset();

            // produto (select2)
            $ctx.find("#produto_id").val("").trigger("change");

            // endereço
            $depSel.val("").trigger("change");
            resetSelect($galpSel, "Selecione o depósito primeiro...", true);
            resetSelect($localSel, "Selecione o galpão primeiro...", true);

            // volta qtd e inputs
            $qtdInp.val(1);
            renderNoteiros();
          } else {
            swalOk({
              icon: "warning",
              title: "Atenção",
              text: (resp && resp.message) || "Não foi possível salvar o lançamento."
            });
          }
        })
        .fail(function (xhr) {
          const errors = pickErrors422(xhr);

          if (xhr && xhr.status === 422 && errors.length) {
            swalOk({
              icon: "error",
              title: "Validação",
              width: 720,
              html: `
                <div style="text-align:left">
                  <div class="mb-2">Corrija os itens abaixo:</div>
                  <ul style="margin:0; padding-left:18px">
                    ${errors.map(e => `<li>${escapeHtml(e)}</li>`).join("")}
                  </ul>
                </div>
              `
            });
            return;
          }

          let msg = "Erro ao salvar o lançamento.";
          if (xhr && xhr.responseJSON && xhr.responseJSON.message) msg = String(xhr.responseJSON.message);

          swalOk({
            icon: "error",
            title: "Erro",
            html: "<div style='white-space:pre-line; text-align:left'>" + escapeHtml(msg) + "</div>"
          });
        })
        .always(function () {
          setBusy($btnSubmit, false);
        });
    });
  }

})(jQuery, window, document);
