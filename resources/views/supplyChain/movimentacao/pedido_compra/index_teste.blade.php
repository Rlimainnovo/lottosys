<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card p-3">
                    <div class="common-space project-tabs">
                        <!-- <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-id='0'  data-bs-toggle="tab" href="#top-home" role="tab" aria-controls="top-home" aria-selected="true"><i class="fa-solid fa-bullseye"></i>Todos</a></li>
                            <li class="nav-item"><a class="nav-link" id="progress-top-tab" data-id='1' data-bs-toggle="tab" href="#top-progress" role="tab" aria-controls="top-progress" aria-selected="false"><i class="fa-solid fa-bars-progress"></i>Em Aberto</a></li>
                            <li class="nav-item"><a class="nav-link" id="pending-top-tab" data-id='2'
                                    data-bs-toggle="tab" href="#top-pending" role="tab" aria-controls="top-pending"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Pendente</a></li>
                            <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-id='3'
                                    data-bs-toggle="tab" href="#top-completed" role="tab"
                                    aria-controls="top-completed" aria-selected="false"><i
                                        class="fa-solid fa-circle-check"></i>Aprovado</a></li>
                        </ul>-->
                        <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-id='0'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-home"
                                    aria-selected="true"><i class="fa-solid fa-bullseye"></i>Todos</a></li>
                            <li class="nav-item"><a class="nav-link" id="progress-top-tab" data-id='1'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-progress"
                                    aria-selected="false"><i class="fa-solid fa-bars-progress"></i>Em Aberto</a></li>
                            <!--  <li class="nav-item"><a class="nav-link" id="pending-top-tab" data-id='3'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-pending"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Pendente</a></li>-->
                            <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-id='2'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Aprovado</a></li>
                            <li class="nav-item"><a class="nav-link" id="cancel-top-tab" data-id='4'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-cancel"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Cancelado</a></li>
                        </ul><a class="btn btn-primary f-w-500" id="btn_grupo_bens"
                            onclick="CadPedidosCompra();">Incluir Pedido Compra</a>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-body projects-wrapper">
                        <div class="tab-content" id="top-tabContent">
                            <!--<div class="tab-pane fade show active" id="top-home" role="tabpanel"
                                aria-labelledby="top-home-tab">
                                <div class="card-body">
                                    <div class="product-report">
                                        <div class="recent-table table-responsive custom-scrollbar">
                                            <table class="table" id="row-grouping-table1">
                                                <thead>
                                                    <tr>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Pedido</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Sku</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Descrição</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">NCM</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Tipo de Deposito</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">C.C Agrupado</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Solicitante</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Unitário</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Qtd</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%ICMS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">ICMS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%IPI</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">IPI</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%PIS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">PIS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%COFINS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">COFINS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Total Tributos</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Total Produtos</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Total Pedido</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Status</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Ações</th>

                                                    </tr>
                                                </thead>
                                                <tbody class="main-task-wrapper">

                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="tab-pane fade" id="top-progress" role="tabpanel" aria-labelledby="progress-top-tab">

                                 <table class="table" id="row-grouping-table1">
                                                <thead>
                                                    <tr>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Pedido</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Sku</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Descrição</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">NCM</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Tipo de Deposito</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">C.C Agrupado</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Solicitante</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Unitário</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Qtd</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%ICMS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">ICMS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%IPI</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">IPI</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%PIS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">PIS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">%COFINS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">COFINS</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Total Tributos</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Total Produtos</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Valor Total Pedido</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Status</th>
                                                        <th style="text-align: left;"><span
                                                                class="c-o-light f-w-600">Ações</th>

                                                    </tr>
                                                </thead>
                                                <tbody class="main-task-wrapper">

                                                </tbody>
                                            </table>
                            </div>-->

                            <div class="tab-content">
                                <div class="tab-pane fade show active" id="top-home" role="tabpanel"
                                    aria-labelledby="top-home-tab">
                                    <!-- TABELA -->
                                    <table class="table" id="row-grouping-table1">
                                        <thead>
                                            <tr>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Pedido
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Sku</th>
                                                <th style="text-align: left;"><span
                                                        class="c-o-light f-w-600">Descrição</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">NCM</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Tipo de
                                                        Deposito</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">C.C
                                                        Agrupado</th>
                                                <th style="text-align: left;"><span
                                                        class="c-o-light f-w-600">Solicitante</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Valor
                                                        Unitário</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Qtd</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">%ICMS
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">ICMS
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">%IPI
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">IPI</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">%PIS
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">PIS</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">%COFINS
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">COFINS
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Total
                                                        Tributos</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Valor
                                                        Total Produtos</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Valor
                                                        Total Pedido</th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Status
                                                </th>
                                                <th style="text-align: left;"><span class="c-o-light f-w-600">Ações
                                                </th>

                                            </tr>
                                        </thead>
                                        <tbody class="main-task-wrapper">

                                        </tbody>
                                    </table>
                                </div>
                            </div>



                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {

        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {

            var table = $('#row-grouping-table1').DataTable();
            table.clear().destroy();

            const $tab = $(e.target); // aba clicada
            const dataId = $tab.data('id'); // pega o valor do data-id



            // Mostra o valor do data-id no alert
            //alert("ID da aba clicada: " + dataId);

            $.ajax({
                type: 'GET',
                url: 'detalhes_pedidocompra',
                data: {
                    dataId: dataId
                },
                success: function(result) {

                    var table = $('#row-grouping-table1').DataTable();
                    table.clear().destroy();

                    var newData = $.map(result.pedidos, function(el) {
                        return el;
                    });

                    console.log(newData);
                    var groupColumn = 0;
                    var table = $('#row-grouping-table1').DataTable({
                        data: newData,
                        columnDefs: [{
                            visible: false,
                            targets: groupColumn,
                            className: 'dt-body-left'
                        }],
                        columns: [{
                                data: "ped_id"
                            },
                            {
                                data: "prod_sku"
                            },
                            {
                                data: "prod_nome_descricao"
                            },
                            {
                                data: "prod_ncm"
                            },
                            {
                                data: "prod_ncm"
                            },
                            {
                                data: "centro_custo_codigo"
                            },
                            {
                                data: "prod_ncm"
                            },
                            {
                                data: "pdc_det_vlr_uni"
                            },
                            {
                                data: "pdc_det_quantidade"
                            },
                            {
                                data: "det_icms_perc"
                            },
                            {
                                data: "det_icms_vlr"
                            },
                            {
                                data: "det_ipi_perc"
                            },
                            {
                                data: "det_ipi_vlr"
                            },
                            {
                                data: "det_pis_perc"
                            },
                            {
                                data: "det_pis_vlr"
                            },
                            {
                                data: "det_cofins_perc"
                            },
                            {
                                data: "det_cofins_vlr"
                            },
                            {
                                data: "ped_valor_total_tributos"
                            },
                            {
                                data: "ped_valor_total_produtos"
                            },
                            {
                                data: "ped_valor_total_pedido"
                            },
                            {
                                data: null,
                                createdCell: function(td, cellData, rowData,
                                    row, col) {

                                    if (rowData.ped_status == 1) {

                                        $(td).html(`<button class="btn button-light-warning txt-warning">Em Aberto</button>`)

                                    } else if (rowData.ped_status == 2) {

                                        $(td).html(`<button class="btn button-light-success txt-success">Aprovado</button>`)


                                    } else if (rowData.ped_status == 4) {

                                        $(td).html(`<button class="btn button-light-danger txt-danger f-w-500">Cancelado</button>
                                            `)
                                    }


                                }
                            },
                            {
                                data: null,
                                createdCell: function(td, cellData, rowData,
                                    row, col) {

                                    if (rowData.ped_status == 2) {

                                        $(td).html(`
                                                     <div class="common-align gap-2 justify-content-start">
                                                              
                                                                    <div class="dropdown icon-dropdown">
                                                                        <button class="btn dropdown-toggle"
                                                                            id="interactionDropdown" type="button"
                                                                            data-bs-toggle="dropdown"
                                                                            aria-expanded="false"
                                                                            style="width: 40px;"><i
                                                                                class="icon-more-alt"></i></button>
                                                                        <div class="dropdown-menu dropdown-menu-end"
                                                                            aria-labelledby="interactionDropdown"
                                                                            style="background-color: #FFF;">
                                                                            <a class="dropdown-item" href="#"
                                                                                style="color: #000;">Entrada de
                                                                                Mercadorias</a>
                                                                            <div class="dropdown-divider"></div>                                                                           
                                                                           
                                                                            <a id="btn_canc" data-idped="${rowData.ped_id}"  data-cancelado="4" class="dropdown-item" href="#"
                                                                                style="color: #000;"><i style="color: red;" class="fa-solid fa-caret-right"></i> Cancelado</a>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                            `)

                                    } else if (rowData.ped_status == 4) {

                                        $(td).html(``)


                                    } else {

                                        $(td).html(`
                                                     <div class="common-align gap-2 justify-content-start">
                                                                    <a id="edit_button" style="display:" href="javascript:void(0)"
                                                                        class="link-editar-pedido"
                                                                        data-id="${rowData.ped_id}"><i
                                                                            data-bs-toggle="tooltip"
                                                                            data-bs-placement="top" title="Visualizar/Editar"
                                                                            class="fa-solid fa-eye"
                                                                            style="font-size:20px;"></i></a>
                                                                    <div class="dropdown icon-dropdown">
                                                                        <button class="btn dropdown-toggle"
                                                                            id="interactionDropdown" type="button"
                                                                            data-bs-toggle="dropdown"
                                                                            aria-expanded="false"
                                                                            style="width: 40px;"><i
                                                                                class="icon-more-alt"></i></button>
                                                                        <div class="dropdown-menu dropdown-menu-end"
                                                                            aria-labelledby="interactionDropdown"
                                                                            style="background-color: #FFF;">
                                                                            <a class="dropdown-item" href="#"
                                                                                style="color: #000;">Entrada de
                                                                                Mercadorias</a>
                                                                            <div class="dropdown-divider"></div>
                                                                            <a id="btn_apv" data-idped="${rowData.ped_id}"  data-aprovado="2" class="dropdown-item" href="javascript:void(0)"
                                                                                style="color: #000;"><i style="color: green;" class="fa-solid fa-caret-right"></i> Aprovado</a>                                                                            
                                                                            <a id="btn_canc" data-idped="${rowData.ped_id}"  data-cancelado="4" class="dropdown-item"  href="javascript:void(0)"
                                                                                style="color: #000;"><i style="color: red;" class="fa-solid fa-caret-right"></i> Cancelado</a>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                            `)


                                    }


                                }
                            }
                        ],
                        order: [
                            [groupColumn, "asc"]
                        ],
                        scrollCollapse: true,
                        searchable: true,
                        pageLength: 30,
                        responsive: false,
                        lengthMenu: [10, 15, 20, 25],
                        details: false,
                        autoWidth: false,
                        layout: {
                            topStart: {
                                buttons: [{
                                        extend: "csv",
                                        className: "btn btn-outline-primary",
                                        title: 'Relatorio Pedidos',
                                        exportOptions: {
                                            columns: [0, 2, 3, 4, 5, 6, 8, 9,
                                                10, 11, 12, 13, 14, 15, 16,
                                                17, 18, 19, 20, 21
                                            ]
                                        }
                                    },
                                    {
                                        extend: "excel",
                                        className: "btn btn-outline-primary",
                                        title: 'Relatorio Pedidos',
                                        exportOptions: {
                                            columns: [0, 2, 3, 4, 5, 6, 8, 9,
                                                10, 11, 12, 13, 14, 15, 16,
                                                17, 18, 19, 20, 21
                                            ]
                                        }
                                    },
                                ],
                            },
                            topEnd: {
                                search: {
                                    placeholder: "Search here...",
                                },
                            },
                        },
                        drawCallback: function(settings) {
                            var api = this.api();
                            var rows = api.rows({
                                page: "current"
                            }).nodes();
                            var last = null;

                            api
                                .column(groupColumn, {
                                    page: "current"
                                })
                                .data()
                                .each(function(group, i) {
                                    if (last !== group) {
                                        $(rows)
                                            .eq(i)
                                            .before(
                                                '<tr class="group"style="background-color: #a7a7af59;" ><td colspan="21">' +
                                                group + "</td></tr>");

                                        last = group;
                                    }
                                });
                        },
                    });


                    // Order by the grouping
                    $("#row-grouping-table1 tbody").on("click", "tr.group", function() {
                        var currentOrder = table.order()[0];
                        if (currentOrder[0] === groupColumn && currentOrder[1] ===
                            "asc") {
                            table.order([groupColumn, "desc"]).draw();
                        } else {
                            table.order([groupColumn, "asc"]).draw();
                        }
                    });



                },

                error: function(error) {

                    console.log(error);
                }
            });
        });


        // Carrega a aba ativa inicialmente
        $('a[data-bs-toggle="tab"].active').trigger('shown.bs.tab');
    });
</script>
