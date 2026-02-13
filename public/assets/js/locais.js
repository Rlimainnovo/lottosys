// Locais de Armazenamento (versão namespaced, com fallbacks robustos)
// Depende de window.SC_ROUTES.locais.* definido no Blade
;(function ($, window, document) {
  "use strict";

  $(function () {
    const $tabBtn = $("#deposito-pill-tab");
    const $target = $("#retorno_deposito");
    let carregadoUmaVez = false;

    // ---------- Acesso centralizado às rotas ----------
    function RS() {
      const R = (window.SC_ROUTES && window.SC_ROUTES.locais) || {};
      return {
        index:                 R.index || null,
        galpoesPorDepositoTpl: R.galpoesPorDepositoTpl || null,
        locaisPorGalpaoTpl:    R.locaisPorGalpaoTpl    || null,
        storeGalpaoTpl:        R.storeGalpaoTpl        || null,
        storeLocalTpl:         R.storeLocalTpl         || null,
        depositoJsonTpl:       R.depositoJsonTpl       || null,
        depositoUpdateTpl:     R.depositoUpdateTpl     || null,
        galpaoJsonTpl:         R.galpaoJsonTpl         || null,
        galpaoUpdateTpl:       R.galpaoUpdateTpl       || null,
        localJsonTpl:          R.localJsonTpl          || null,
        localUpdateTpl:        R.localUpdateTpl        || null,
        // opcional: se existir no Blade
        storeDeposito:         R.storeDeposito || null
      };
    }

    // (opcional) “ver estoque do depósito” vem do namespace de produtos
    const ROUTE_CONS_DEP =
      (window.SC_ROUTES &&
       window.SC_ROUTES.produtos &&
       window.SC_ROUTES.produtos.consultarPorDepositoTpl) || null;

    // helpers de método spoof
    function ensureMethodSpoof($form, verb) {
      const cur = (($form.find('input[name="_method"]').val() || '') + '').toUpperCase();
      if (cur !== (verb + '').toUpperCase()) {
        $form.find('input[name="_method"]').remove();
        $form.append('<input type="hidden" name="_method" value="'+ String(verb).toUpperCase() +'">');
      }
    }
    function removeMethodSpoof($form){ $form.find('input[name="_method"]').remove(); }

    // ---------- refresh galpões do depósito (child-row) ----------
    function refreshGalpoesDeposito(depositoId) {
      const routes = RS();
      const route = routes.galpoesPorDepositoTpl;
      if (!route) return;

      const $tbl = $('#deposito-report-table');
      const dt = $.fn.DataTable.isDataTable($tbl) ? $tbl.DataTable() : null;
      const $a = $tbl.find('.link-galpoes-dep[data-id="' + depositoId + '"]');
      if (!$a.length || !dt) return;

      const $row = $a.closest('tr');
      const url  = route.replace('__ID__', depositoId) + '?partial=1&nocache=' + Date.now();

      if (!$row.hasClass('shown')) {
        dt.row($row).child('<div class="p-3">Carregando galpões…</div>').show();
        $row.addClass('shown');
      } else {
        dt.row($row).child('<div class="p-3">Atualizando…</div>').show();
      }

      $.get(url)
        .done(function (html) {
          dt.row($row).child(html).show();

          const $child = $row.next('tr').find('td > div');
          const $tbl   = $child.find('table').first();
          if ($tbl.length && !$tbl.nextAll('.placeholder-locais').length) {
            $('<div class="placeholder-locais"></div>').insertAfter($tbl);
          }

          if (window.bootstrap) {
            $row.next('tr').find('[data-bs-toggle="tooltip"]').each(function () {
              new bootstrap.Tooltip(this);
            });
          }
        })
        .fail(function (xhr) {
          dt.row($row).child('<div class="text-danger p-3">Erro: ' + xhr.status + ' ' + xhr.statusText + '</div>').show();
        });
    }
    window.refreshGalpoesDeposito = refreshGalpoesDeposito;

    // ---------- init tabela + binds ----------
    function initTableAndBindings(ctx) {
      const routes = RS();

      const $table = ctx.find("#deposito-report-table");
      if (!$table.length) return;
      if ($.fn.DataTable.isDataTable($table)) $table.DataTable().destroy();

      // tenta criar DataTable (mas evita quebrar se Buttons não estiverem carregados)
      let buttonsCfg = [];
      try {
        buttonsCfg = [
          { extend: "csv",   className: "btn btn-outline-primary", title: "Depósitos" },
          { extend: "excel", className: "btn btn-outline-primary", title: "Depósitos" },
          { extend: "pdf",   className: "btn btn-outline-primary", title: "Depósitos" },
          { extend: "print", className: "btn btn-outline-primary", title: "Depósitos" },
        ];
      } catch (_) {
        buttonsCfg = [];
      }

      const dt = $table.DataTable({
        columnDefs: [{ targets: "_all", className: "dt-body-left" }],
        order: [[0, "desc"]],
        scrollY: 500, scrollCollapse: true,
        searching: true, pageLength: 30, responsive: false,
        lengthMenu: [10, 15, 20, 25, 30, 50], autoWidth: false,
        layout: { topStart: { buttons: buttonsCfg },
                  topEnd:   { search: { placeholder: "Buscar..." } } },
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json" }
      });

      if (window.bootstrap) {
        ctx.find('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this); });
      }

      // -------- Ver estoque (se usar) --------
      ctx.off("click", ".link-consulte-dep").on("click", ".link-consulte-dep", function (e) {
        e.preventDefault();
        if (!ROUTE_CONS_DEP) return alert("Rota consultarPorDepositoTpl não definida.");
        const iddep = $(this).data("id");
        $target.load(ROUTE_CONS_DEP.replace("__ID__", iddep), function (res, status, xhr) {
          if (status === "error") alert("Erro ao carregar produtos: " + xhr.status + " " + xhr.statusText);
        });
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
        $form.attr("action", route.replace("__ID__", depositoId));
        $form[0].reset();
        $form.data("deposito-id", depositoId);
        removeMethodSpoof($form); // criar = POST

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off("submit", "#formCriarGalpao").on("submit", "#formCriarGalpao", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return;
        e.preventDefault();

        const action = $form.attr("action") || "";
        if (!action || action.indexOf('/depositos/') === -1) {
          alert('Action do formulário de galpão inválido.');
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
          // não forçar dataType para aceitar redirect/HTML
          headers: { "X-Requested-With": "XMLHttpRequest" }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCriarGalpao')).hide();
          if (depositoId) refreshGalpoesDeposito(depositoId);
        })
        .fail(function (xhr) {
          if (xhr.status === 422) {
            const rsp = xhr.responseJSON || {};
            const msg = (rsp.errors && rsp.errors.nome && rsp.errors.nome[0]) || rsp.message || 'Dados inválidos.';
            $nome.addClass('is-invalid').after('<div class="invalid-feedback nome">' + msg + '</div>');
            $nome.focus();
            return;
          }
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || xhr.responseText
                   || (xhr.status + ' ' + xhr.statusText);
          alert('Erro ao salvar galpão: ' + msg);
        })
        .always(function () {
          $btn.prop("disabled", false).text($btn.data("txt") || "Salvar");
        });
      });

      // ==================== VER GALPÕES (child-row) ====================
      ctx.off("click", ".link-galpoes-dep").on("click", ".link-galpoes-dep", function (e) {
        e.preventDefault();
        const route = routes.galpoesPorDepositoTpl;
        if (!route) return alert("galpoesPorDepositoTpl não definida.");
        const depositoId = $(this).data("id");
        const $row = $(this).closest("tr");

        if ($row.hasClass("shown")) {
          dt.row($row).child.hide();
          $row.removeClass("shown");
          return;
        }

        dt.row($row).child('<div class="p-3">Carregando galpões…</div>').show();
        $row.addClass("shown");

        const url = route.replace("__ID__", depositoId) + "?partial=1&nocache=" + Date.now();
        $.get(url)
          .done(function (html) {
            dt.row($row).child(html).show();

            const $child = $row.next("tr").find("td > div");
            const $tbl   = $child.find("table").first();
            if ($tbl.length && !$tbl.nextAll(".placeholder-locais").length) {
              $('<div class="placeholder-locais"></div>').insertAfter($tbl);
            }

            if (window.bootstrap) {
              $row.next("tr").find('[data-bs-toggle="tooltip"]').each(function () {
                new bootstrap.Tooltip(this);
              });
            }
          })
          .fail(function (xhr) {
            dt.row($row).child('<div class="text-danger p-3">Erro: ' + xhr.status + ' ' + xhr.statusText + '</div>').show();
          });
      });

      // ==================== VER LOCAIS (inline) ====================
      $(document).off("click", ".link-locais-galpao").on("click", ".link-locais-galpao", function (e) {
        e.preventDefault();
        const route = routes.locaisPorGalpaoTpl;
        if (!route) return alert("locaisPorGalpaoTpl não definida.");
        const galpaoId = $(this).data("galpao");

        const $tablePartial = $(this).closest("table");
        const $gRow  = $(this).closest("tr");
        const colSpan = $tablePartial.find("thead th").length || 6;

        let $rowLocais = $gRow.next('.row-locais[data-parent-galpao="' + galpaoId + '"]');
        if ($rowLocais.length) { $rowLocais.toggle(); return; }

        $tablePartial.find(".row-locais").remove();

        $rowLocais = $(
          '<tr class="row-locais" data-parent-galpao="'+ galpaoId +'">' +
            '<td colspan="'+ colSpan +'">' +
              '<div class="locais-holder p-2">Carregando locais…</div>' +
            '</td>' +
          '</tr>'
        ).insertAfter($gRow);

        const url = route.replace("__ID__", galpaoId) + "?partial=1&nocache=" + Date.now();
        $.get(url)
          .done(function (html) {
            $rowLocais.find(".locais-holder").html(html);
            if (window.bootstrap) {
              $rowLocais.find('[data-bs-toggle="tooltip"]').each(function () { new bootstrap.Tooltip(this); });
            }
          })
          .fail(function (xhr) {
            $rowLocais.find(".locais-holder").html('<div class="text-danger">Erro: ' + xhr.status + ' ' + xhr.statusText + '</div>');
          });
      });

      // ==================== CRIAR LOCAL ====================
      $(document).off("click", ".link-criar-local").on("click", ".link-criar-local", function (e) {
        e.preventDefault();
        const route = routes.storeLocalTpl;
        if (!route) return alert("storeLocalTpl não definida.");
        const galpaoId = $(this).data("galpao");
        const $modal = $("#modalCriarLocal");
        const $form  = $("#formCriarLocal");
        if (!$modal.length) return alert("Modal #modalCriarLocal não encontrada.");

        $form.attr("action", route.replace("__ID__", galpaoId));
        $form.data("galpao-id", galpaoId);
        $form[0].reset();
        removeMethodSpoof($form); // criar = POST

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off("submit", "#formCriarLocal").on("submit", "#formCriarLocal", function (e) {
        const $form = $(this);
        if (!$form.data("ajax")) return;
        e.preventDefault();

        const action  = $form.attr("action") || "";
        if (!action || action.indexOf('/galpoes/') === -1) {
          alert('Action do formulário de local inválido.');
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

            const $holder = $('.row-locais[data-parent-galpao="' + galpaoId + '"] .locais-holder');
            const route2 = RS().locaisPorGalpaoTpl;
            if ($holder.length && route2) {
              const url = route2.replace('__ID__', galpaoId) + '?partial=1&nocache=' + Date.now();
              $holder.html('<div class="p-2">Atualizando…</div>');
              $.get(url)
                .done(function (html) { $holder.html(html); })
                .fail(function(xhr){ $holder.html('<div class="text-danger p-2">Erro: '+xhr.status+' '+xhr.statusText+'</div>'); });
            }
          })
          .fail(function (xhr) {
            alert("Erro ao salvar local: " + ((xhr.responseText && xhr.responseText.substr(0, 300)) || (xhr.status + " " + xhr.statusText)));
          })
          .always(function () {
            $btn.prop("disabled", false).text($btn.data("txt") || "Salvar");
          });
      });

      // ==================== CRIAR DEPÓSITO (com fallback) ====================
      $(document).off('click', '#btnNovoDeposito').on('click', '#btnNovoDeposito', function () {
        const routes2 = RS();
        const $modal = $('#modalCriarDeposito');
        const $form  = $('#formCriarDeposito');
        if (!$modal.length) return alert("Modal #modalCriarDeposito não encontrada.");

        // usa SC_ROUTES.locais.storeDeposito se existir; senão, mantém o action já presente no form
        const route = routes2.storeDeposito || ($form.attr('action') || null);
        if (!route) return alert('Rota de criação de depósito não definida.');

        $form[0].reset();
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').remove();
        removeMethodSpoof($form); // criar = POST
        $form.attr('action', route);

        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
      });

      $(document).off('submit', '#formCriarDeposito').on('submit', '#formCriarDeposito', function (e) {
        const $form = $(this);
        if (!$form.data('ajax')) return;
        e.preventDefault();

        const action = $form.attr('action') || '';
        if (!action) {
          alert('Action do formulário de depósito inválido.');
          return;
        }

        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').remove();

        const $btn  = $form.find('button[type="submit"]');
        const $nome = $form.find('input[name="nome"]');
        const old   = $btn.text();
        $btn.prop('disabled', true).text('Salvando…');

        $.ajax({
          url: action,
          method: 'POST',
          data: $form.serialize(),
          // não forçar dataType para aceitar redirect/HTML
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCriarDeposito')).hide();
          window.reloadLocaisIndex && window.reloadLocaisIndex();
        })
        .fail(function (xhr) {
          if (xhr.status === 422 && xhr.responseJSON) {
            const errs = xhr.responseJSON.errors || {};
            if (errs.nome && errs.nome[0]) {
              $nome.addClass('is-invalid').after('<div class="invalid-feedback">'+ errs.nome[0] +'</div>').focus();
              $btn.prop('disabled', false).text(old);
              return;
            }
          }
          const msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.error))
                   || xhr.responseText
                   || (xhr.status + ' ' + xhr.statusText);
          alert('Erro ao salvar depósito: ' + msg);
        })
        .always(function () {
          $btn.prop('disabled', false).text(old);
        });
      });

      // ==================== EDITAR (Depósito, Galpão, Local) ====================
      // Editar Depósito
      $(document).off('click', '.link-editar-deposito').on('click', '.link-editar-deposito', function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.depositoJsonTpl, u = r.depositoUpdateTpl;
        if (!j || !u) { alert('Rotas de edição de depósito não definidas.'); return; }

        const id = $(this).data('id');
        $.get(j.replace('__ID__', id))
          .done(function (row) {
            $('#edit_dep_id').val(row.id);
            $('#edit_dep_nome').val(row.nome);
            $('#edit_dep_obs').val(row.obs || '');
            const $form = $('#formEditarDeposito');
            $form.attr('action', u.replace('__ID__', row.id));
            ensureMethodSpoof($form, 'PUT');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarDeposito')).show();
          })
          .fail(function () { alert('Falha ao carregar depósito.'); });
      });

      $(document).off('submit', '#formEditarDeposito').on('submit', '#formEditarDeposito', function (e) {
        const $form = $(this);
        if (!$form.data('ajax')) return;
        e.preventDefault();
        $.ajax({
          url: $form.attr('action'),
          method: 'POST',
          data: $form.serialize(),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarDeposito')).hide();
          window.reloadLocaisIndex && window.reloadLocaisIndex();
        })
        .fail(function (xhr) {
          alert('Erro ao atualizar depósito: ' + ((xhr.responseText && xhr.responseText.substr(0, 300)) || xhr.statusText));
        });
      });

      // Editar Galpão
      $(document).off('click', '.link-editar-galpao').on('click', '.link-editar-galpao', function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.galpaoJsonTpl, u = r.galpaoUpdateTpl;
        if (!j || !u) { alert('Rotas de edição de galpão não definidas.'); return; }

        const id  = $(this).data('galpao');
        const dep = $(this).data('deposito');
        $.get(j.replace('__ID__', id))
          .done(function (row) {
            $('#edit_galpao_id').val(row.id);
            $('#edit_galpao_dep').val(dep || row.deposito_id);
            $('#edit_galpao_nome').val(row.nome);
            $('#edit_galpao_obs').val(row.obs || '');
            const $form = $('#formEditarGalpao');
            $form.attr('action', u.replace('__ID__', row.id));
            ensureMethodSpoof($form, 'PUT');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarGalpao')).show();
          })
          .fail(function () { alert('Falha ao carregar galpão.'); });
      });

      $(document).off('submit', '#formEditarGalpao').on('submit', '#formEditarGalpao', function (e) {
        const $form = $(this);
        if (!$form.data('ajax')) return;
        e.preventDefault();
        const depId = $('#edit_galpao_dep').val();
        $.ajax({
          url: $form.attr('action'),
          method: 'POST',
          data: $form.serialize(),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarGalpao')).hide();
          if (depId) window.refreshGalpoesDeposito && window.refreshGalpoesDeposito(depId);
        })
        .fail(function (xhr) {
          alert('Erro ao atualizar galpão: ' + ((xhr.responseText && xhr.responseText.substr(0, 300)) || xhr.statusText));
        });
      });

      // Editar Local
      $(document).off('click', '.link-editar-local').on('click', '.link-editar-local', function (ev) {
        ev.preventDefault();
        const r = RS();
        const j = r.localJsonTpl, u = r.localUpdateTpl;
        if (!j || !u) { alert('Rotas de edição de local não definidas.'); return; }

        const id  = $(this).data('local');
        const gal = $(this).data('galpao');
        $.get(j.replace('__ID__', id))
          .done(function (row) {
            // na tabela 'locais', o campo do nome é 'local'
            $('#edit_local_id').val(row.id);
            $('#edit_local_galpao').val(gal || row.galpao_id);
            $('#edit_local_nome').val(row.local);
            $('#edit_local_rua').val(row.rua || '');
            $('#edit_local_obs').val(row.obs || '');
            const $form = $('#formEditarLocal');
            $form.attr('action', u.replace('__ID__', row.id));
            ensureMethodSpoof($form, 'PUT');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarLocal')).show();
          })
          .fail(function () { alert('Falha ao carregar local.'); });
      });

      $(document).off('submit', '#formEditarLocal').on('submit', '#formEditarLocal', function (e) {
        const $form = $(this);
        if (!$form.data('ajax')) return;
        e.preventDefault();
        const galId = $('#edit_local_galpao').val();
        $.ajax({
          url: $form.attr('action'),
          method: 'POST',
          data: $form.serialize(),
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .done(function () {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditarLocal')).hide();
          const route = RS().locaisPorGalpaoTpl;
          if (galId && route) {
            const $holder = $('.row-locais[data-parent-galpao="' + galId + '"] .locais-holder');
            if ($holder.length) {
              const url = route.replace('__ID__', galId) + '?partial=1&nocache=' + Date.now();
              $holder.html('<div class="p-2">Atualizando…</div>');
              $.get(url).done(html => $holder.html(html));
            }
          }
        })
        .fail(function (xhr) {
          alert('Erro ao atualizar local: ' + ((xhr.responseText && xhr.responseText.substr(0, 300)) || xhr.statusText));
        });
      });

      // QoL: limpar backdrop global
      $(document).on('hidden.bs.modal', '.modal', function () {
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css('padding-right', '');
      });
    }

    // ---------- carregar index ----------
    function carregarIndex(force = false) {
      const routes = RS();
      const ROUTE_INDEX = routes.index;
      if (!ROUTE_INDEX) {
        console.error("SC_ROUTES.locais.index não definido.", { SC_ROUTES: window.SC_ROUTES });
        $target.html('<div class="alert alert-danger m-3">Rota locais.index não configurada.</div>');
        return;
      }
      if (carregadoUmaVez && !force) return;

      $target.html('<div class="p-3 text-center">Carregando depósitos…</div>');
      $target.load(ROUTE_INDEX + "?partial=1&nocache=" + Date.now(), function (response, status, xhr) {
        if (status === "error") {
          $target.html('<div class="alert alert-danger">Erro ao carregar: ' + xhr.status + ' ' + xhr.statusText + '</div>');
          return;
        }
        carregadoUmaVez = true;
        initTableAndBindings($target);
      });
    }

    // eventos de entrada
    $tabBtn.on("click", function () { carregarIndex(false); });
    if ($tabBtn.hasClass("active") || $("#deposito-pill").hasClass("show active")) carregarIndex(false);

    // util público
    window.reloadLocaisIndex = function () { carregarIndex(true); };

    console.log("locais.js (namespaced) pronto.");
  });
})(jQuery, window, document);
