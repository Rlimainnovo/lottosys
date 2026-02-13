// Locais de Armazenamento — NOVO LAYOUT (estoque / locais de armazém)
// ✅ compatível com suas rotas ATUAIS (estoque.armazenamento.*)
// ✅ index em /estoque/locais-armazenamento (route: estoque.armazenamento.index)
// ✅ galpões por depósito: estoque.armazenamento.galpoes.por_deposito
// ✅ locais por galpão:   estoque.armazenamento.locais.por_galpao
// ✅ criar galpão:        estoque.armazenamento.galpoes.store
// ✅ criar local:         estoque.armazenamento.locais.store_vinculado
// ✅ json:                depositos.json / galpoes.json / locais.json
// ✅ update:              depositos.update / galpoes.update / locais.update
//
// Depende de window.SC_ROUTES.locais.* definido no Blade
;(function ($, window, document) {
  "use strict";

  $(function () {
    // Se ainda existir aba/tab para carregar via AJAX:
    const $tabBtn = $("#deposito-pill-tab");
    const $target = $("#retorno_deposito");
    let carregadoUmaVez = false;

    // ---------- Acesso centralizado às rotas ----------
    function RS() {
      const R = (window.SC_ROUTES && window.SC_ROUTES.locais) || {};
      return {
        index:                 R.index || null,

        galpoesPorDepositoTpl: R.galpoesPorDepositoTpl || null, // GET depositos/{deposito}/galpoes
        locaisPorGalpaoTpl:    R.locaisPorGalpaoTpl    || null, // GET galpoes/{galpao}/locais

        storeGalpaoTpl:        R.storeGalpaoTpl        || null, // POST depositos/{deposito}/galpoes
        storeLocalTpl:         R.storeLocalTpl         || null, // POST galpoes/{galpao}/locais (store_vinculado)

        storeDeposito:         R.storeDeposito         || null, // POST depositos

        depositoJsonTpl:       R.depositoJsonTpl       || null, // GET depositos/{id}/json
        depositoUpdateTpl:     R.depositoUpdateTpl     || null, // PUT depositos/{id}

        galpaoJsonTpl:         R.galpaoJsonTpl         || null, // GET galpoes/{id}/json
        galpaoUpdateTpl:       R.galpaoUpdateTpl       || null, // PUT galpoes/{id}

        localJsonTpl:          R.localJsonTpl          || null, // GET locais/{id}/json
        localUpdateTpl:        R.localUpdateTpl        || null, // PUT locais/{id}

        localToggleStatusTpl:  R.localToggleStatusTpl  || null  // PATCH locais/{id}/toggle-status (opcional)
      };
    }

    // (opcional) “ver estoque do depósito” vem do namespace de produtos
    const ROUTE_CONS_DEP =
      (window.SC_ROUTES &&
       window.SC_ROUTES.produtos &&
       window.SC_ROUTES.produtos.consultarPorDepositoTpl) || null;

    // helpers de method spoof
    function ensureMethodSpoof($form, verb) {
      const cur = (($form.find('input[name="_method"]').val() || '') + '').toUpperCase();
      if (cur !== (verb + '').toUpperCase()) {
        $form.find('input[name="_method"]').remove();
        $form.append('<input type="hidden" name="_method" value="'+ String(verb).toUpperCase() +'">');
      }
    }
    function removeMethodSpoof($form){ $form.find('input[name="_method"]').remove(); }

    // util: trocar placeholder "__ID__"
    function tpl(tplStr, id) {
      return (tplStr || '').replace('__ID__', String(id));
    }

    // ==========================================================
    // EXPANSÃO NOVO LAYOUT (sem DataTable child)
    // ==========================================================

    function depExpandEls(depositoId) {
      const $row = $('#dep_expand_row_' + depositoId);
      const $box = $('#dep_expand_box_' + depositoId);
      return { $row, $box };
    }

    function showExpand(depositoId) {
      const { $row } = depExpandEls(depositoId);
      if ($row.length) $row.removeClass('d-none');
    }
    function hideExpand(depositoId) {
      const { $row } = depExpandEls(depositoId);
      if ($row.length) $row.addClass('d-none');
    }

    // ---------- refresh galpões do depósito (novo layout) ----------
    function refreshGalpoesDeposito(depositoId) {
      const routes = RS();
      const route = routes.galpoesPorDepositoTpl;
      if (!route) return;

      const { $row, $box } = depExpandEls(depositoId);
      if (!$row.length || !$box.length) return;

      showExpand(depositoId);

      const url  = tpl(route, depositoId) + '?partial=1&nocache=' + Date.now();
      $box.html('<div class="p-2 text-muted">Carregando galpões…</div>');

      $.get(url)
        .done(function (html) {
          $box.html(html);

          // garante placeholder-locais existe (se seu partial galpoes já cria, ok)
          const $tbl = $box.find('table').first();
          if ($tbl.length && !$tbl.nextAll('.placeholder-locais').length) {
            $('<div class="placeholder-locais"></div>').insertAfter($tbl);
          }

          if (window.bootstrap) {
            $box.find('[data-bs-toggle="tooltip"]').each(function () {
              new bootstrap.Tooltip(this);
            });
          }
        })
        .fail(function (xhr) {
          $box.html('<div class="text-danger p-2">Erro: ' + xhr.status + ' ' + xhr.statusText + '</div>');
        });
    }
    window.refreshGalpoesDeposito = refreshGalpoesDeposito;

    // ==========================================================
    // BINDS E AÇÕES
    // ==========================================================
    function initBindings(ctx) {
      const routes = RS();

      // tooltips
      if (window.bootstrap) {
        ctx.find('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this); });
      }

      // -------- Ver estoque (se usar) --------
      ctx.off("click", ".link-consulte-dep").on("click", ".link-consulte-dep", function (e) {
        e.preventDefault();
        if (!ROUTE_CONS_DEP) return alert("Rota consultarPorDepositoTpl não definida.");
        const iddep = $(this).data("id");
        $target.load(tpl(ROUTE_CONS_DEP, iddep), function (res, status, xhr) {
          if (status === "error") alert("Erro ao carregar produtos: " + xhr.status + " " + xhr.statusText);
        });
      });

      // ==================== VER GALPÕES (NOVO LAYOUT) ====================
      ctx.off("click", ".link-galpoes-dep").on("click", ".link-galpoes-dep", function (e) {
        e.preventDefault();
        const route = routes.galpoesPorDepositoTpl;
        if (!route) return alert("galpoesPorDepositoTpl não definida.");

        const depositoId = $(this).data("id");
        const { $row } = depExpandEls(depositoId);

        // se já está aberto, fecha
        if ($row.length && !$row.hasClass('d-none')) {
          hideExpand(depositoId);
          return;
        }

        // abre e carrega/atualiza
        refreshGalpoesDeposito(depositoId);
      });

      // ==================== CRIAR GALPÃO ====================
      ctx.off("click", ".link-criar-galpao").on("click", ".link-criar-galpao", function (e) {
        e.preventDefault();
        const depositoId = $(this).data("id");

        const $modal = $("#modalCriarGalpao");
        const $form  = $("#formCriarGalpao");
        if (!$modal.length) return alert("Modal #modalCriarGalpao não encontrada.");

        const route = routes.storeGalpaoTpl;
        if (!route) return alert('Rota de criação de galpão não está definida.');

        $modal.find("#deposito_id").val(depositoId);
        $form.attr("action", tpl(route, depositoId));
        $form[0].reset();
        $form.data("deposito-id", depositoId);
        removeMethodSpoof($form); // criar = POST

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off("submit", "#formCriarGalpao").on("submit", "#formCriarGalpao", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();

        const action = $form.attr("action") || "";
        if (!action || action.indexOf("/depositos/") === -1) {
          alert("Action do formulário de galpão inválido.");
          return;
        }

        const depositoId = $form.data("deposito-id");
        const $btn  = $form.find('button[type="submit"]');
        const $nome = $form.find('input[name="nome"]');

        $nome.removeClass('is-invalid'); $form.find('.invalid-feedback.nome').remove();
        $btn.prop("disabled", true).data("txt", $btn.text()).text("Salvando…");

        $.ajax({
          url: action,
          method: "POST",
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("modalCriarGalpao")).hide();
          if (depositoId) refreshGalpoesDeposito(depositoId);
        })
        .fail(function (xhr) {
          if (xhr.status === 422) {
            const rsp = xhr.responseJSON || {};
            const msg = (rsp.errors && rsp.errors.nome && rsp.errors.nome[0]) || rsp.message || "Dados inválidos.";
            $nome.addClass("is-invalid").after('<div class="invalid-feedback nome">' + msg + "</div>");
            $nome.focus();
            return;
          }
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || xhr.responseText
                   || (xhr.status + " " + xhr.statusText);
          alert("Erro ao salvar galpão: " + msg);
        })
        .always(function () {
          $btn.prop("disabled", false).text($btn.data("txt") || "Salvar");
        });
      });

      // ==================== VER LOCAIS (inline) ====================
      $(document).off("click", ".link-locais-galpao").on("click", ".link-locais-galpao", function (e) {
        e.preventDefault();
        const route = routes.locaisPorGalpaoTpl;
        if (!route) return alert("locaisPorGalpaoTpl não definida.");

        const galpaoId = $(this).data("galpao");
        if (!galpaoId) return alert("galpaoId não informado.");

        const $tablePartial = $(this).closest("table");
        const $gRow  = $(this).closest("tr");
        const colSpan = $tablePartial.find("thead th").length || 6;

        let $rowLocais = $gRow.next('.row-locais[data-parent-galpao="' + galpaoId + '"]');
        if ($rowLocais.length) { $rowLocais.toggle(); return; }

        // remove outros locais abertos nesse bloco
        $tablePartial.find(".row-locais").remove();

        $rowLocais = $(
          '<tr class="row-locais" data-parent-galpao="'+ galpaoId +'">' +
            '<td colspan="'+ colSpan +'">' +
              '<div class="locais-holder p-2">Carregando locais…</div>' +
            '</td>' +
          '</tr>'
        ).insertAfter($gRow);

        const url = tpl(route, galpaoId) + "?partial=1&nocache=" + Date.now();
        $.get(url)
          .done(function (html) {
            $rowLocais.find(".locais-holder").html(html);
            if (window.bootstrap) {
              $rowLocais.find('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this); });
            }
          })
          .fail(function (xhr) {
            $rowLocais.find(".locais-holder").html('<div class="text-danger">Erro: ' + xhr.status + ' ' + xhr.statusText + "</div>");
          });
      });

      // ==================== CRIAR LOCAL ====================
      $(document).off("click", ".link-criar-local").on("click", ".link-criar-local", function (e) {
        e.preventDefault();
        const route = routes.storeLocalTpl;
        if (!route) return alert("storeLocalTpl não definida.");

        const galpaoId = $(this).data("galpao");
        if (!galpaoId) return alert("galpaoId não informado.");

        const $modal = $("#modalCriarLocal");
        const $form  = $("#formCriarLocal");
        if (!$modal.length) return alert("Modal #modalCriarLocal não encontrada.");

        $form.attr("action", tpl(route, galpaoId));
        $form.data("galpao-id", galpaoId);

        // se você adicionou hidden #create_local_galpao_id no modal:
        $("#create_local_galpao_id").val(galpaoId);

        $form[0].reset();
        removeMethodSpoof($form); // criar = POST

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off("submit", "#formCriarLocal").on("submit", "#formCriarLocal", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();

        const action  = $form.attr("action") || "";
        if (!action || action.indexOf("/galpoes/") === -1) {
          alert("Action do formulário de local inválido.");
          return;
        }

        const galpaoId = $form.data("galpao-id");
        const $btn = $form.find('button[type="submit"]');
        $btn.prop("disabled", true).data("txt", $btn.text()).text("Salvando…");

        $.ajax({
          url: action,
          method: "POST",
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
          .done(function () {
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalCriarLocal")).hide();

            // recarrega o bloco de locais aberto
            const $holder = $('.row-locais[data-parent-galpao="' + galpaoId + '"] .locais-holder');
            const route2 = RS().locaisPorGalpaoTpl;
            if ($holder.length && route2) {
              const url = tpl(route2, galpaoId) + "?partial=1&nocache=" + Date.now();
              $holder.html('<div class="p-2">Atualizando…</div>');
              $.get(url)
                .done(function (html) { $holder.html(html); })
                .fail(function(xhr){ $holder.html('<div class="text-danger p-2">Erro: '+xhr.status+' '+xhr.statusText+'</div>'); });
            }
          })
          .fail(function (xhr) {
            const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                     || (xhr.responseText && xhr.responseText.substr(0, 300))
                     || (xhr.status + " " + xhr.statusText);
            alert("Erro ao salvar local: " + msg);
          })
          .always(function () {
            $btn.prop("disabled", false).text($btn.data("txt") || "Salvar");
          });
      });

      // ==================== CRIAR DEPÓSITO (com fallback) ====================
      $(document).off("click", "#btnNovoDeposito").on("click", "#btnNovoDeposito", function () {
        const routes2 = RS();
        const $modal = $("#modalCriarDeposito");
        const $form  = $("#formCriarDeposito");
        if (!$modal.length) return alert("Modal #modalCriarDeposito não encontrada.");

        const route = routes2.storeDeposito || ($form.attr("action") || null);
        if (!route) return alert("Rota de criação de depósito não definida.");

        $form[0].reset();
        $form.find(".is-invalid").removeClass("is-invalid");
        $form.find(".invalid-feedback").remove();
        removeMethodSpoof($form);
        $form.attr("action", route);

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off("submit", "#formCriarDeposito").on("submit", "#formCriarDeposito", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();

        const action = $form.attr("action") || "";
        if (!action) {
          alert("Action do formulário de depósito inválido.");
          return;
        }

        $form.find(".is-invalid").removeClass("is-invalid");
        $form.find(".invalid-feedback").remove();

        const $btn  = $form.find('button[type="submit"]');
        const $nome = $form.find('input[name="nome"]');
        const old   = $btn.text();
        $btn.prop("disabled", true).text("Salvando…");

        $.ajax({
          url: action,
          method: "POST",
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("modalCriarDeposito")).hide();
          window.reloadLocaisIndex && window.reloadLocaisIndex();
        })
        .fail(function (xhr) {
          if (xhr.status === 422 && xhr.responseJSON) {
            const errs = xhr.responseJSON.errors || {};
            if (errs.nome && errs.nome[0]) {
              $nome.addClass("is-invalid").after('<div class="invalid-feedback">'+ errs.nome[0] +'</div>').focus();
              return;
            }
          }
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || xhr.responseText
                   || (xhr.status + " " + xhr.statusText);
          alert("Erro ao salvar depósito: " + msg);
        })
        .always(function () {
          $btn.prop("disabled", false).text(old);
        });
      });

      // ==================== EDITAR (Depósito, Galpão, Local) ====================
      // Editar Depósito
      $(document).off("click", ".link-editar-deposito").on("click", ".link-editar-deposito", function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.depositoJsonTpl, u = r.depositoUpdateTpl;
        if (!j || !u) { alert("Rotas de edição de depósito não definidas."); return; }

        const id = $(this).data("id");
        $.get(tpl(j, id))
          .done(function (row) {
            $("#edit_dep_id").val(row.id);
            $("#edit_dep_nome").val(row.nome);
            $("#edit_dep_obs").val(row.obs || "");
            const $form = $("#formEditarDeposito");
            $form.attr("action", tpl(u, row.id));
            ensureMethodSpoof($form, "PUT");
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarDeposito")).show();
          })
          .fail(function () { alert("Falha ao carregar depósito."); });
      });

      $(document).off("submit", "#formEditarDeposito").on("submit", "#formEditarDeposito", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();
        $.ajax({
          url: $form.attr("action"),
          method: "POST", // spoof PUT via _method
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarDeposito")).hide();
          window.reloadLocaisIndex && window.reloadLocaisIndex();
        })
        .fail(function (xhr) {
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || (xhr.responseText && xhr.responseText.substr(0, 300))
                   || xhr.statusText;
          alert("Erro ao atualizar depósito: " + msg);
        });
      });

      // Editar Galpão
      $(document).off("click", ".link-editar-galpao").on("click", ".link-editar-galpao", function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.galpaoJsonTpl, u = r.galpaoUpdateTpl;
        if (!j || !u) { alert("Rotas de edição de galpão não definidas."); return; }

        const id  = $(this).data("galpao");
        const dep = $(this).data("deposito");
        $.get(tpl(j, id))
          .done(function (row) {
            $("#edit_galpao_id").val(row.id);
            $("#edit_galpao_dep").val(dep || row.deposito_id);
            $("#edit_galpao_nome").val(row.nome);
            $("#edit_galpao_obs").val(row.obs || "");
            const $form = $("#formEditarGalpao");
            $form.attr("action", tpl(u, row.id));
            ensureMethodSpoof($form, "PUT");
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarGalpao")).show();
          })
          .fail(function () { alert("Falha ao carregar galpão."); });
      });

      $(document).off("submit", "#formEditarGalpao").on("submit", "#formEditarGalpao", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();
        const depId = $("#edit_galpao_dep").val();
        $.ajax({
          url: $form.attr("action"),
          method: "POST", // spoof PUT via _method
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarGalpao")).hide();
          if (depId) window.refreshGalpoesDeposito && window.refreshGalpoesDeposito(depId);
        })
        .fail(function (xhr) {
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || (xhr.responseText && xhr.responseText.substr(0, 300))
                   || xhr.statusText;
          alert("Erro ao atualizar galpão: " + msg);
        });
      });

      // Editar Local
      $(document).off("click", ".link-editar-local").on("click", ".link-editar-local", function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.localJsonTpl, u = r.localUpdateTpl;
        if (!j || !u) { alert("Rotas de edição de local não definidas."); return; }

        const id  = $(this).data("local");
        const gal = $(this).data("galpao");
        $.get(tpl(j, id))
          .done(function (row) {
            $("#edit_local_id").val(row.id);
            $("#edit_local_galpao").val(gal || row.galpao_id);
            $("#edit_local_nome").val(row.local);
            $("#edit_local_rua").val(row.rua || "");
            $("#edit_local_obs").val(row.obs || "");
            const $form = $("#formEditarLocal");
            $form.attr("action", tpl(u, row.id));
            ensureMethodSpoof($form, "PUT");
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarLocal")).show();
          })
          .fail(function () { alert("Falha ao carregar local."); });
      });

      $(document).off("submit", "#formEditarLocal").on("submit", "#formEditarLocal", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return; // mantém seu comportamento
        e.preventDefault();
        const galId = $("#edit_local_galpao").val();

        $.ajax({
          url: $form.attr("action"),
          method: "POST", // spoof PUT via _method
          data: $form.serialize(),
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById("modalEditarLocal")).hide();

          // recarrega locais do galpão aberto (se estiver aberto)
          const route = RS().locaisPorGalpaoTpl;
          if (galId && route) {
            const $holder = $('.row-locais[data-parent-galpao="' + galId + '"] .locais-holder');
            if ($holder.length) {
              const url = tpl(route, galId) + "?partial=1&nocache=" + Date.now();
              $holder.html('<div class="p-2">Atualizando…</div>');
              $.get(url).done(function (html) { $holder.html(html); });
            }
          }
        })
        .fail(function (xhr) {
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || (xhr.responseText && xhr.responseText.substr(0, 300))
                   || xhr.statusText;
          alert("Erro ao atualizar local: " + msg);
        });
      });

      // QoL: limpar backdrop global
      $(document).on("hidden.bs.modal", ".modal", function () {
        $(".modal-backdrop").remove();
        $("body").removeClass("modal-open").css("padding-right", "");
      });
    }

    // ==========================================================
    // CARREGAR INDEX (se você ainda usa load via ajax em tabs)
    // ==========================================================
    function carregarIndex(force = false) {
      const routes = RS();
      const ROUTE_INDEX = routes.index;
      if (!ROUTE_INDEX) {
        console.error("SC_ROUTES.locais.index não definido.", { SC_ROUTES: window.SC_ROUTES });
        $target.html('<div class="alert alert-danger m-3">Rota estoque.armazenamento.index não configurada.</div>');
        return;
      }
      if (carregadoUmaVez && !force) return;

      $target.html('<div class="p-3 text-center">Carregando depósitos…</div>');
      $target.load(ROUTE_INDEX + "?partial=1&nocache=" + Date.now(), function (response, status, xhr) {
        if (status === "error") {
          $target.html('<div class="alert alert-danger">Erro ao carregar: ' + xhr.status + " " + xhr.statusText + "</div>");
          return;
        }
        carregadoUmaVez = true;
        initBindings($target);
      });
    }

    // ==========================================================
    // BOOT
    // ==========================================================
    // Se a tela NÃO usa tabs, apenas inicializa binds na página toda:
    initBindings($(document));

    // Se AINDA usa tabs/load ajax, mantém:
    $tabBtn.on("click", function () { carregarIndex(false); });
    if ($tabBtn.hasClass("active") || $("#deposito-pill").hasClass("show active")) carregarIndex(false);

    window.reloadLocaisIndex = function () { carregarIndex(true); };

    console.log("locaisarmazenamento.js pronto (rotas alinhadas).");
  });
})(jQuery, window, document);
