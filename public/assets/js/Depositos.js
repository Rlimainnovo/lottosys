// Locais de Armazenamento
;(function ($, window, document) {
  "use strict";

  $(function () {
    const $tabBtn = $("#deposito-pill-tab");       // item de menu "Locais de Armazenamento"
    const $target = $("#retorno_deposito");        // onde renderiza a index
    const R = window.SC_ROUTES || {};

    // rotas auxiliares (opcionais)
    const ROUTE_CONSULTE_PROD_DEP = window.routeConsulteProdDep || null; // se você usa o "ver estoque"
    const ROUTE_INDEX = R.locaisIndex || null;       // rota que retorna a partial da index de Locais

    let carregadoUmaVez = false;

    function initTableAndBindings(ctx) {
      const $table = ctx.find("#locais-report-table"); // <- use este ID na partial

      // evita dupla inicialização
      if ($.fn.DataTable.isDataTable($table)) {
        $table.DataTable().destroy();
      }

      $table.DataTable({
        columnDefs: [{ targets: "_all", className: "dt-body-left" }],
        order: [[0, "desc"]],
        scrollY: 500,
        scrollCollapse: true,
        searching: true,
        pageLength: 30,
        responsive: false,
        lengthMenu: [10, 15, 20, 25, 30, 50],
        autoWidth: false,
        layout: {
          topStart: {
            buttons: [
              { extend: "csv",   className: "btn btn-outline-primary", title: "Locais", exportOptions:{columns:":visible"} },
              { extend: "excel", className: "btn btn-outline-primary", title: "Locais", exportOptions:{columns:":visible"} },
              { extend: "pdf",   className: "btn btn-outline-primary", title: "Locais", exportOptions:{columns:":visible"} },
              { extend: "print", className: "btn btn-outline-primary", title: "Locais", exportOptions:{columns:":visible"} },
            ],
          },
          topEnd: { search: { placeholder: "Buscar..." } },
        },
        language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json" }
      });

      // tooltips bootstrap
      if (window.bootstrap) {
        ctx.find('[data-bs-toggle="tooltip"]').each(function () {
          new bootstrap.Tooltip(this);
        });
      }

      // (opcional) ver estoque do depósito
      ctx.off("click", ".link-consulte-dep").on("click", ".link-consulte-dep", function (e) {
        e.preventDefault();
        if (!ROUTE_CONSULTE_PROD_DEP) return alert("Rota 'routeConsulteProdDep' não definida.");
        const iddep = $(this).data("id");
        const url = ROUTE_CONSULTE_PROD_DEP.replace("__ID__", iddep);
        $target.load(url, function (response, status, xhr) {
          if (status === "error") {
            alert("Erro ao carregar produtos do depósito: " + xhr.status + " " + xhr.statusText);
          }
        });
      });

      // (opcional) criar galpão via modal
      ctx.off("click", ".link-criar-galpao").on("click", ".link-criar-galpao", function (e) {
        e.preventDefault();
        const depositoId = $(this).data("id");
        const $modal = $("#modalCriarGalpao");
        if (!$modal.length) return alert("Modal #modalCriarGalpao não encontrada.");
        $modal.find("#deposito_id").val(depositoId);
        new bootstrap.Modal($modal[0]).show();
      });
    }

    function carregarIndex(force = false) {
      if (!ROUTE_INDEX) {
        console.error("SC_ROUTES.locaisIndex não definido.");
        return;
      }
      if (carregadoUmaVez && !force) return;

      $target.html('<div class="p-3 text-center">Carregando Locais de Armazenamento…</div>');
      $target.load(ROUTE_INDEX + '?partial=1', function (response, status, xhr) {
        if (status === "error") {
          $target.html('<div class="alert alert-danger">Erro ao carregar: ' + xhr.status + ' ' + xhr.statusText + '</div>');
          return;
        }
        carregadoUmaVez = true;
        initTableAndBindings($target);
      });
    }

    // clique no menu
    $tabBtn.on("click", function () { carregarIndex(false); });

    // se já vier ativo, carrega
    if ($tabBtn.hasClass("active") || $("#deposito-pill").hasClass("show active")) {
      carregarIndex(false);
    }

    // utilitário para recarregar após criar/editar
    window.reloadLocaisIndex = function () { carregarIndex(true); };

    console.log("JS Locais de Armazenamento pronto.");
  });
})(jQuery, window, document);
