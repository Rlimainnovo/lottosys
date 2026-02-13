/* assets/js/pedidoCompra.js */
(function ($) {
    "use strict";

    // ============== Utils de rota ==============
    function exists(x) { return typeof x === 'string' && x.length > 0; }
    function getCSRF() { return $('meta[name="csrf-token"]').attr('content'); }

    function urlIndexFull() {
        return '/supplychain/pedidos-compra';
    }
    function urlEdit(id) {
        if (window.SC_ROUTES && exists(window.SC_ROUTES.pedidosEditTpl)) {
            return window.SC_ROUTES.pedidosEditTpl.replace('__ID__', id);
        }
        return '/supplychain/pedidos-compra/' + id + '/edit';
    }
    function urlCreate() {
        return (window.SC_ROUTES && exists(window.SC_ROUTES.pedidosCreate))
            ? window.SC_ROUTES.pedidosCreate
            : '/supplychain/pedidos-compra/create';
    }
    function urlStore() {
        return (window.SC_ROUTES && exists(window.SC_ROUTES.pedidosStore))
            ? window.SC_ROUTES.pedidosStore
            : '/supplychain/pedidos-compra';
    }
    function urlUpdate(id) {
        if (window.SC_ROUTES && exists(window.SC_ROUTES.pedidosUpdateTpl)) {
            return window.SC_ROUTES.pedidosUpdateTpl.replace('__ID__', id);
        }
        return '/supplychain/pedidos-compra/' + id;
    }
    function urlStatus(id) {
        if (window.SC_ROUTES && exists(window.SC_ROUTES.pedidosStatus)) {
            return window.SC_ROUTES.pedidosStatus.replace('__ID__', id);
        }
        return '/supplychain/pedidos-compra/' + id + '/status';
    }
    // detalhes do produto via path param
    function urlDetalhesProduto(id) {
        if (window.SC_ROUTES && exists(window.SC_ROUTES.detalhesProdutoTpl)) {
            return window.SC_ROUTES.detalhesProdutoTpl.replace('__ID__', id);
        }
        return '/supplychain/pedidos-compra/detalhes/' + id;
    }

    // ============== Navegação da INDEX ==============
    function loadIndexIntoPane() {
        const u = urlIndexFull();
        console.log('[PC] carregando index em', u);
        $("#retorno_pedidos_compras").load(u, function () {
            initIndexTabs();
        });
    }

    $(document).on("click", "#pedidos-compras-tab", function () { loadIndexIntoPane(); });

    // Abre a tela de cadastro
    $(document).on("click", "#btn_grupo_bens, #btn_incluir_pedido_compra", function (e) {
        e.preventDefault();
        $("#retorno_pedidos_compras").load(urlCreate(), function () {
            $("#textoTituloPedidoCompra").text('Novo - Pedido de Compra');
            $('#btn_cadastrar_pedidoCompra').show();
            $('#btn_alterar_pedidoCompra').hide();
            disableTributosButtonsIn($(document));
        });
    });

    function initIndexTabs() {
        $('a[data-bs-toggle="tab"]').off('shown.bs.tab.pedidos')
            .on('shown.bs.tab.pedidos', function () { /* no-op */ });
    }

    // ============== Abrir EDIÇÃO (ícone olho) ==============
    $(document).on('click', '.link-editar-pedido', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const href = urlEdit(id);

        $('#retorno_pedidos_compras').load(href, function (response, status, xhr) {
            if (status === "error") {
                Swal.fire("Erro", "Não foi possível carregar a edição: " + xhr.status + " " + xhr.statusText, "error");
                return;
            }
            $("#textoTituloPedidoCompra").text('Visualizar - Pedido Compra');
            $('#btn_cadastrar_pedidoCompra').hide();
            $('.div_remove_produto').hide();
            disableTributosButtonsIn($('#retorno_pedidos_compras'));
        });
    });

    // ============== Ações de STATUS (Aprovar/Cancelar) ==============
    function patchStatus(idped, novoStatus) {
        const csrf = getCSRF();
        // sempre PATCH; fallback já aponta para /{id}/status
        return $.ajax({
            type: 'PATCH',
            url: urlStatus(idped),
            headers: { 'X-CSRF-TOKEN': csrf },
            data: { status: novoStatus }
        });
    }

    $(document).on('click', '#btn_apv, .btn-aprovar-pedido', function (e) {
        e.preventDefault();
        const idped = $(this).data('idped');
        const novo = $(this).data('aprovado') || 2;
        Swal.fire({
            title: "Deseja Aprovar Pedido?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#16C7F9",
            cancelButtonColor: "#FC4438",
            confirmButtonText: "Sim, Aprovar",
        }).then((res) => {
            if (!res.isConfirmed) return;
            patchStatus(idped, novo)
                .done(() => { Swal.fire({ title: "Sucesso!", icon: "success", timer: 900, showConfirmButton: false }); loadIndexIntoPane(); })
                .fail((xhr) => Swal.fire("Erro!", "Falha ao atualizar o status. " + (xhr?.responseText || ''), "error"));
        });
    });

    $(document).on('click', '#btn_canc, .btn-cancelar-pedido', function (e) {
        e.preventDefault();
        const idped = $(this).data('idped');
        const novo = $(this).data('cancelado') || 4;
        Swal.fire({
            title: "Deseja Cancelar Pedido?",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#16C7F9",
            cancelButtonColor: "#FC4438",
            confirmButtonText: "Sim, Cancelar",
        }).then((res) => {
            if (!res.isConfirmed) return;
            patchStatus(idped, novo)
                .done(() => { Swal.fire({ title: "Sucesso!", icon: "success", timer: 900, showConfirmButton: false }); loadIndexIntoPane(); })
                .fail((xhr) => Swal.fire("Erro!", "Falha ao atualizar o status. " + (xhr?.responseText || ''), "error"));
        });
    });

    // ============== Form: CRIAR/EDITAR Pedido ==============
    let _savingLock = false;

    window.cad_pedidosComprateste = function () {
        if (_savingLock) return;
        const $form = $('#formPedidoCompra');
        if (!$form[0]?.checkValidity()) { $form.addClass('was-validated'); return; }

        if (!hasAtLeastOneProduct($form)) {
            Swal.fire("Atenção", "Inclua ao menos um produto com quantidade e valor.", "warning");
            return;
        }

        Swal.fire({ title: "Deseja Incluir Pedido?", icon: "warning", showCancelButton: true, confirmButtonText: "Salvar!" })
            .then((r) => {
                if (!r.isConfirmed) return;
                _savingLock = true;
                $('#btn_cadastrar_pedidoCompra').prop('disabled', true);

                const fd = buildPedidoFormData($form);
                $.ajax({
                    type: "POST",
                    url: urlStore(),
                    headers: { 'X-CSRF-TOKEN': getCSRF() },
                    data: fd, processData: false, contentType: false,
                })
                    .done(() => {
                        Swal.fire({ title: "Sucesso!", text: "Pedido criado!", icon: "success", timer: 900, showConfirmButton: false })
                            .then(loadIndexIntoPane);
                    })
                    .fail((xhr) => {
                        console.warn('Erro store:', xhr?.status, xhr?.responseText);
                        Swal.fire("Erro!", "Ocorreu um erro ao salvar. " + (xhr?.responseJSON?.message || ''), "error");
                    })
                    .always(() => {
                        _savingLock = false;
                        $('#btn_cadastrar_pedidoCompra').prop('disabled', false);
                    });
            });
    };

    window.edit_pedidosCompra = function () {
        if (_savingLock) return;
        const $form = $('#formEditPedidoCompra');
        if (!$form[0]?.checkValidity()) { $form.addClass('was-validated'); return; }

        const id = $("#ped_id").val();
        Swal.fire({ title: "Tem certeza?", icon: "warning", showCancelButton: true, confirmButtonText: "Salvar!" })
            .then((r) => {
                if (!r.isConfirmed) return;
                _savingLock = true;

                const fd = buildPedidoFormData($form);
                $.ajax({
                    type: "POST",
                    url: urlUpdate(id),
                    headers: {
                        'X-CSRF-TOKEN': getCSRF(),
                        'X-HTTP-Method-Override': 'PUT' // força PUT para ambos (com/sem SC_ROUTES)
                    },
                    data: fd, processData: false, contentType: false,
                })
                    .done(() => {
                        Swal.fire({ title: "Sucesso!", text: "Pedido atualizado!", icon: "success", timer: 900, showConfirmButton: false })
                            .then(loadIndexIntoPane);
                    })
                    .fail((xhr) => {
                        console.warn('Erro update:', xhr?.status, xhr?.responseText);
                        Swal.fire("Erro!", "Ocorreu um erro ao salvar. " + (xhr?.responseJSON?.message || ''), "error");
                    })
                    .always(() => { _savingLock = false; });
            });
    };

    function buildPedidoFormData($form) {
        const fd = new FormData();
        function v(id) { return $form.find('#' + id).val(); }
        fd.append('dt_ped_compra', v('dt_ped_compra') || '');
        fd.append('tipo_compra', v('tipo_compra') || '');
        fd.append('cond_ped_compra', v('cond_ped_compra') || '');
        fd.append('frete_ped_compra', v('frete_ped_compra') || '');
        fd.append('prazo_ped_compra', v('prazo_ped_compra') || '');
        fd.append('ccagrupado', v('ccagrupado') || '');
        fd.append('depositos', v('depositos') || '');
        fd.append('forn_prod', v('forn_prod') || '');
        fd.append('validationNitens', v('validationNitens') || '');
        fd.append('validationSomaQtdes', v('validationSomaQtdes') || '');
        fd.append('validationimp', v('validationimp') || '');
        fd.append('validationTotalProds', v('validationTotalProds') || '');
        fd.append('validationTotalVenda', v('validationTotalVenda') || '');

        const produtos = [];
        $form.find('select[name="validationprodutos[]"]').each(function (idx) {
            const idProd = $(this).val();
            if (!idProd) return;
            produtos.push({
                idProduto: idProd,
                sku: $form.find('input[name="validationsku[]"]').eq(idx).val(),
                unid: $form.find('input[name="validationunid[]"]').eq(idx).val(),
                qtd: $form.find('input[name="validationQuant[]"]').eq(idx).val(),
                vlr_uni: $form.find('input[name="validationVlr_uni[]"]').eq(idx).val(),
                total: $form.find('input[name="validationTotal[]"]').eq(idx).val(),
                tributosprod: $form.find('input[name="valorTotalTributos[]"]').eq(idx).val(),
                icms_perc: $form.find('input[name="icms_prod_percent[]"]').eq(idx).val(),
                icms_vlr: $form.find('input[name="icms_prod[]"]').eq(idx).val(),
                ipi_perc: $form.find('input[name="ipi_prod_percent[]"]').eq(idx).val(),
                ipi_vlr: $form.find('input[name="ipi_prod[]"]').eq(idx).val(),
                pis_prod_percent: $form.find('input[name="pis_prod_percent[]"]').eq(idx).val(),
                pis_prod: $form.find('input[name="pis_prod[]"]').eq(idx).val(),
                cofins_prod_percent: $form.find('input[name="cofins_prod_percent[]"]').eq(idx).val(),
                cofins_prod: $form.find('input[name="cofins_prod[]"]').eq(idx).val()
            });
        });

        fd.append('produtos', JSON.stringify(produtos));
        return fd;
    }

    // =========================================================================
    // ==================  CÁLCULOS / FORMATADORES / FETCH PROD  ===============
    // =========================================================================
    window.formatarMoeda = function (input) {
        let value = String(input.value || '').replace(/\D/g, '');
        if (value.length === 0) { input.value = ''; return; }
        value = (parseInt(value, 10) / 100).toFixed(2).replace('.', ',');
        input.value = value;
    };
    window.removerPrefixoMoeda = function (input) {
        input.value = String(input.value || '').replace(/[^\d,.-]/g, '').replace(/\./g, '').replace(',', '');
    };
    window.finalizarMoeda = function (input) { window.formatarMoeda(input); };

    function toNumberBR(v) {
        if (v == null) return 0;
        if (typeof v !== 'string') v = String(v);
        return parseFloat(v.replace(/\./g, '').replace(',', '.')) || 0;
    }

    function calcularTotalItem(i) {
        const qtd = toNumberBR($('#validationQuant_' + i).val());
        const vlr = toNumberBR($('#validationVlr_uni_' + i).val());
        const total = (qtd * vlr);
        $('#validationTotal_' + i).val(total.toFixed(2).replace('.', ','));
    }

    window.updateSums = function () {
        const itens = $('select[name="validationprodutos[]"]').filter(function () { return $(this).val(); }).length;
        $('#validationNitens').val(itens);

        let sumQtd = 0;
        $('[id^="validationQuant_"]').each(function () { sumQtd += toNumberBR($(this).val()); });
        $('#validationSomaQtdes').val(sumQtd);

        let sumTot = 0;
        $('[id^="validationTotal_"]').each(function () { sumTot += toNumberBR($(this).val()); });
        $('#validationTotalProds').val(sumTot.toFixed(2).replace('.', ','));

        let sumTrib = 0;
        $('[id^="valorTotalTributos_"]').each(function () { sumTrib += toNumberBR($(this).val()); });
        $('#validationimp').val(sumTrib.toFixed(2).replace('.', ','));

        const totalPedido = sumTot + sumTrib;
        $('#validationTotalVenda').val(totalPedido.toFixed(2).replace('.', ','));
    };

    function hasAtLeastOneProduct($form) {
        let ok = false;
        $form.find('select[name="validationprodutos[]"]').each(function (idx) {
            const idProd = $(this).val();
            const qtd = toNumberBR($form.find('input[name="validationQuant[]"]').eq(idx).val());
            const vlr = toNumberBR($form.find('input[name="validationVlr_uni[]"]').eq(idx).val());
            if (idProd && qtd > 0 && vlr >= 0) ok = true;
        });
        return ok;
    }

    // Busca dados do produto
    window.pegaDadosProd = function (el, i) {
        const prodId = $(el).val();
        if (!prodId) { return; }

        $('#validationsku_' + i).val('');
        $('#validationunid_' + i).val('');
        $('#validationQuant_' + i).val('0');
        $('#validationVlr_uni_' + i).val('');
        $('#validationTotal_' + i).val('');

        $.getJSON(urlDetalhesProduto(prodId))
            .done(function (data) {
                $('#validationsku_' + i).val(data?.sku || '');
                $('#validationunid_' + i).val(data?.unidade_descricao || '');
                if (data?.preco != null) $('#validationVlr_uni_' + i).val(String(data.preco).replace('.', ','));
                $('#ncmprod_' + i).val(data?.ncm || '');
                $('#cestprod_' + i).val(data?.cest || '');
                $('#icms_prod_percent_' + i).val(data?.icms || '');
                $('#ipi_prod_percent_' + i).val(data?.ipi || '');
                $('#pis_prod_percent_' + i).val(data?.pis || '');
                $('#cofins_prod_percent_' + i).val(data?.cofins || '');
                $('#icmsst_prod_' + i).val(data?.icms_st || '');
                $('#piscoMonofasico_prod_' + i).val(data?.pisco_monofasico || '');

                calcularTotalItem(i);
                updateSums();
            })
            .fail(function (xhr) {
                console.warn('Falha ao buscar detalhes do produto.', xhr?.status, xhr?.responseText);
                Swal.fire("Atenção", "Não foi possível carregar dados do produto selecionado.", "warning");
            });
    };

    // Cálculo em tempo real (todas as linhas)
    $(document).on('input change', '[id^="validationQuant_"], [id^="validationVlr_uni_"]', function () {
        const m = this.id.match(/_(\d+)$/);
        if (!m) return;
        const i = parseInt(m[1], 10);
        calcularTotalItem(i);
        updateSums();
    });

    // =========================================================================
    // ===============  ADIÇÃO/REMOÇÃO DE ITENS (via TEMPLATE)  ================
    // =========================================================================
    let _addingRowLock = false;

    function disableTributosButtonsIn($ctx) {
        $ctx.find('.item-row .btn-outline-info-2x').each(function () {
            $(this)
                .removeAttr('data-bs-toggle data-bs-target onclick')
                .prop('disabled', true)
                .attr('title', 'Campos fiscais inativos no momento');
        });
    }

    window.cart_fields = function () {
        if (_addingRowLock) return;
        _addingRowLock = true;
        setTimeout(() => { _addingRowLock = false; }, 120);

        const tpl = document.getElementById('tpl-item-produto');
        if (!tpl) { console.warn('Template #tpl-item-produto não encontrado.'); return; }

        const $container = $('#itens-container');

        let next = 0;
        $('[id^="validationprodutos_"]').each(function () {
            const m = this.id.match(/_(\d+)$/);
            if (m) next = Math.max(next, parseInt(m[1], 10));
        });
        next += 1;

        const html = tpl.innerHTML.replaceAll('__I__', String(next));
        const $node = $(html);
        $container.append($node);

        disableTributosButtonsIn($node);

        $('#validationVlr_uni_' + next)
            .on('input', function () { formatarMoeda(this); })
            .on('blur', function () { finalizarMoeda(this); })
            .on('focus', function () { removerPrefixoMoeda(this); });

        calcularTotalItem(next);
        updateSums();
    };

    window.remove_cart_fields = function (idx) {
        $('[class^="bd-example-modal-lg_' + idx + '"]').remove();
        $('#item-row-' + idx).remove();
        updateSums();
    };

    // ============== Campos de edição liberados (legado) ==============
    window.AcessarEditpedidoCompra = function () {
        $("#forn_prod, #depositos, #ccagrupado, #frete_ped_compra, #tipo_compra").prop('disabled', false);
        $("#cond_ped_compra, #prazo_ped_compra, #validationQuant_0, #validationVlr_uni_0").prop('readonly', false);
        $("#validationprodutos_0").prop('disabled', false);

        $("#textoTituloPedidoCompra").remove();
        $("#textoTituloEditPedidoCompra").text('Editar - Pedido Compra');

        $('#btn_alterar_pedidoCompra').hide();
        $('#btn_ped_prod').show();
        $('.div_remove_produto').show();
        $('#btn_cadastrar_pedidoCompra').show();

        disableTributosButtonsIn($(document));
    };

    // ============== Remoção dentro da edição (outra view) ==============
    $(document).on('click', '.link-remover-pedido', function (e) {
        e.preventDefault();
        const idprod = $(this).data('idprod');
        const idped = $(this).data('ped');

        Swal.fire({
            title: "Tem certeza?",
            text: "Este produto será removido do pedido.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#16C7F9",
            cancelButtonColor: "#FC4438",
            confirmButtonText: "Sim, Remover",
        }).then((res) => {
            if (!res.isConfirmed) return;

            $.ajax({
                type: "GET",
                url: "delete_pedidocompra",
                data: { idprod: idprod, idped: idped },
            })
                .done((data) => {
                    $('#removeProd_' + idprod).remove();

                    if ($.fn.DataTable.isDataTable('#produtos_pedido_compra_edit')) {
                        const table = $('#produtos_pedido_compra_edit').DataTable();
                        table.clear().destroy();
                    }
                    $('#produtos_pedido_compra_edit').DataTable({
                        data: data,
                        searching: false, paging: false, info: false, lengthChange: false,
                        columns: [
                            { data: "nome_descricao" }, { data: "sku" }, { data: "unidade_descricao" },
                            { data: "det_quantidade" }, { data: "det_vlr_uni" },
                            { data: "det_valor_tot_tributos" }, { data: "det_valor_tot_prod" },
                            {
                                data: null,
                                createdCell: function (td, cellData, rowData) {
                                    $(td).html(
                                        `<div class="common-align gap-2 justify-content-start">
                      <a href="javascript:void(0)" class="link-remover-pedido"
                         data-idprod="${rowData.id}" data-ped="${rowData.det_id_pedido}">
                         <div class="div_remove_produto"><i class="fas fa-trash-alt"
                            style="font-size:20px;color:#fc564a" title="Remover Produto"></i></div>
                      </a>
                    </div>`
                                    );
                                }
                            }
                        ],
                        footerCallback: function () {
                            const api = this.api();
                            const asNum = (v) => (typeof v === 'string' ? v.replace(/[\$,]/g, '') * 1 : (typeof v === 'number' ? v : 0));
                            const somaCol = (idx) => api.column(idx).data().reduce((a, b) => asNum(a) + asNum(b), 0);
                            $('#valorQuantEdit').val(somaCol(3));
                            $('#valorTotalTri').val(somaCol(5));
                            $('#valorTotalEdit').val(somaCol(6));
                        },
                    });

                    if (typeof updateSums === 'function') updateSums();
                    Swal.fire({ title: "Sucesso!", icon: "success", timer: 900, showConfirmButton: false });
                })
                .fail((xhr) => Swal.fire("Erro!", "Falha ao remover item. " + (xhr?.responseText || ''), "error"));
        });
    });

    // ============== Helpers globais de navegação ==============
    window.CadPedidosCompra = function () {
        $("#retorno_pedidos_compras").load(urlCreate(), () => disableTributosButtonsIn($(document)));
    };
    window.VoltarPedidoCompraTeste = function () { loadIndexIntoPane(); };

    // ================== BIND ÚNICO do botão Adicionar ==================
    $(document)
        .off('click', '#btn-add-item')
        .on('click.pedAdd', '#btn-add-item', function (e) {
            e.preventDefault();
            e.stopPropagation();
            cart_fields();
        });

    // Desativa tributos na primeira renderização
    $(function () { disableTributosButtonsIn($(document)); });

})(jQuery);
