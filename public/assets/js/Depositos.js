//Grupo de Bens

$(function () {
    "use strict";

    $(document).ready(function () {

        console.log('aqui deposito');

        const routeConsulteProdDep = window.routeConsulteProdDep;
        //console.log(routeEditarGrupoBens);

        $("#deposito-pill-tab").click(function () {

           // alert('dep');

            $("#retorno_deposito").load('deposito_index', function () {

                // Product report
                $("#deposito-report-table").DataTable({
                    columnDefs: [{
                        targets: [0, 1, 2, 3, 4], className: 'dt-body-left'
                    }, {
                        orderable: false,
                        render: $.fn.dataTable.render.select(),
                    },
                    ],

                    order: [
                        [0, "desc"]
                    ],
                    scrollY: 500,
                    scrollCollapse: true,
                    searchable: true,
                    pageLength: 30,
                    responsive: false,
                    lengthMenu: [10, 15, 20, 25],
                    details: false,
                    autoWidth: false,
                    layout: {
                        topStart: {
                            buttons: [
                                {
                                    extend: "csv",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Grupo de Bens',
                                    exportOptions: {
                                        columns: [
                                            0, 1, 2, 3, 4, 5, 6, 7
                                        ]
                                    }
                                },
                                {
                                    extend: "excel",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Grupo de Bens',
                                    exportOptions: {
                                        columns: [
                                            0, 1, 2, 3, 4, 5, 6, 7
                                        ]
                                    }
                                },
                                {
                                    extend: "pdf",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Grupo de Bens',
                                },
                                {
                                    extend: "print",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Grupo de Bens',
                                },
                            ],
                        },
                        topEnd: {
                            search: {
                                placeholder: "Search here...",
                            },
                        },
                    },
                });

            });

             $(document).on('click', '.link-consulte-dep', function () {

                //alert('link-consulte-dep');

                const iddep = $(this).data('id');
                //console.log('idgbens' + idgbens);
                const url_edit_dep = routeConsulteProdDep.replace('__ID__', iddep);

                $('#retorno_deposito').load(url_edit_dep, function (response, status, xhr) {
                    if (status === "error") {
                        alert("Erro ao carregar visualização dos produtos no déposito: " + xhr.status + " " + xhr.statusText);
                    }
                });
            });

            
        });

    });

});
