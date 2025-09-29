//Grupo de Bens

$(function () {
    "use strict";

    $(document).ready(function () {

        console.log('aqui');

        const routeEditarGrupoBens = window.routeEditarGrupoBens;
        console.log(routeEditarGrupoBens);

        $("#sent-pill-tab").click(function () {

            console.log('grupo de bens');

            $("#retorno_grupo_bens").load('grupo_bens_index', function () {

                // Product report
                $("#grupo-bens-report-table").DataTable({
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

            $(document).on('click', '.link-editar-gbens', function () {

                //alert('link-editar-gbens');

                const idgbens = $(this).data('id');
                //console.log('idgbens' + idgbens);
                const url_edit = routeEditarGrupoBens.replace('__ID__', idgbens);

                $('#retorno_grupo_bens').load(url_edit, function (response, status, xhr) {
                    if (status === "error") {
                        alert("Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText);
                    }
                });
            });




        });

    });

});

function VoltarGbens() {
    //const routeEditarBase = "{{ route('edit_bens_imobilizados', ['id' => '__ID__']) }}";
    $("#retorno_grupo_bens").load('grupo_bens_index', function () {

        // Product report
        $("#grupo-bens-report-table").DataTable({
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

}

function CadGbens() {
    //alert('teste');
    $("#retorno_grupo_bens").load('grupo_bens_cad');
}

function cad_grupobens(element) {

    // Captura os valores dos campos
    var grupo = $("#grupo").val();
    var ccagrupado = $("#ccagrupado").val();
    var tipo_bens = $("#tipo_bens").val();
    var business_bens = $("#business_bens").val();
    var tx_anual = $("#tx_anual").val();
    var vida_util = $("#vida_util").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formgrupobens');
    if (!form[0].checkValidity()) {
        form.addClass('was-validated');
        return;
    }

    Swal.fire({
        title: "Tem certeza?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Salvar!",
    }).then((result) => {
        if (result.isConfirmed) {

            var formData = new FormData();

            // Adiciona todos os campos
            formData.append('_token', csrfToken);
            formData.append('grupo', grupo);
            formData.append('ccagrupado', ccagrupado);
            formData.append('tipo_bens', tipo_bens);
            formData.append('business_bens', business_bens);
            formData.append('tx_anual', tx_anual);
            formData.append('vida_util', vida_util);

            $.ajax({
                type: "POST",
                url: "create_grupo_bens",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Grupo de Bens Inserido com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarGbens();
                    });
                },
                error: function (error) {
                    Swal.fire({
                        title: "Erro!",
                        text: "Ocorreu um erro ao salvar os dados.",
                        icon: "error",
                        showConfirmButton: true
                    });
                }
            });
        }
    });
}

function editGrupobens(element) {

    var idgrupo = $("#id").val();
    var grupo = $("#grupo").val();
    var ccagrupado = $("#ccagrupado").val();
    var tipo_bens = $("#tipo_bens").val();
    var business_bens = $("#business_bens").val();
    var tx_anual = $("#tx_anual").val();
    var vida_util = $("#vida_util").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formeditgrupobens');
    if (!form[0].checkValidity()) {
        form.addClass('was-validated');
        return;
    }

    Swal.fire({
        title: "Tem certeza?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Salvar!",
    }).then((result) => {
        if (result.isConfirmed) {

            var formData = new FormData();

            // Adiciona todos os campos
            formData.append('_token', csrfToken);
            formData.append('id', idgrupo);
            formData.append('grupo', grupo);
            formData.append('ccagrupado', ccagrupado);
            formData.append('tipo_bens', tipo_bens);
            formData.append('business_bens', business_bens);
            formData.append('tx_anual', tx_anual);
            formData.append('vida_util', vida_util);


            $.ajax({
                type: "POST",
                url: "update_grupo_bens",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Grupo de Bens atualizado com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarGbens();
                    });
                },
                error: function (error) {
                    Swal.fire({
                        title: "Erro!",
                        text: "Ocorreu um erro ao salvar os dados.",
                        icon: "error",
                        showConfirmButton: true
                    });
                }
            });
        }

    });
}

function filtrogrupobens(element) {

    // Captura os valores dos campos
    var filtro_grupo = $("#filtro_grupo").val();
    var filtro_ccusto = $("#filtro_cc").val();
    var filtro_business = $("#filtro_business").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    var formData = new FormData();

    // Adiciona todos os campos
    formData.append('_token', csrfToken);
    formData.append('filtro_grupo', filtro_grupo);
    formData.append('filtro_business', filtro_business);
    formData.append('filtro_ccusto', filtro_ccusto);

    $.ajax({
        type: "POST",
        url: "filtro_grupo_bens",
        headers: {
            'X-CSRF-TOKEN': csrfToken
        },
        data: formData,
        processData: false,
        contentType: false,
        success: function (data) {

            var table = $('#grupo-bens-report-table').DataTable();
            table.clear().destroy(); // remove instância anterior

            // Substitui o conteúdo do tbody com o novo HTML
            //$('#grupo-bens-report-table tbody').html(data);           
            $('#grupo-bens-report-table tbody').html("");
            $('#grupo-bens-report-table tbody').html(data);

            let dom = $('<div>').html(data);
            dom.find('thead').remove(); // remove o thead
            $('#grupo-bens-report-table tbody').html(dom.html());


            console.log('sucess');
            //$("#retorno_grupo_bens").load('filtro_grupo_bens', function () {

            $("#grupo-bens-report-table").DataTable({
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

            //});

        },

        error: function (error) {

            console.log(error);
        }
    });


}

function getValueGrupo(element) {

    alert('grupo');

    var isChecked = document.getElementById("grupocheckbox").checked;
    var status;
    var textswal;

    if (isChecked) {
        status = 1;
        textswal = "Ativo";
    } else {
        status = 2;
        textswal = "Inativo";
    }

    const idgbensexcluir = element.getAttribute("data-id");
    var textswal;

    Swal.fire({
        title: "você tem Certeza ?",
        text: "Este Grupo de Bens ficará " + textswal,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#16C7F9",
        cancelButtonColor: "#FC4438",
        confirmButtonText: "Sim, " + textswal,
    }).then((result) => {
        if (result.isConfirmed) {

            $.ajax({
                type: "GET",
                data: {
                    id: idgbensexcluir,
                    status: status
                },
                url: "delete_grupo_bens",
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarGbens();
                    });
                    console.log(data.success);
                },
                error: function (error) {
                    Swal.fire({
                        title: "Erro!",
                        text: "Ocorreu um erro ao salvar os dados.",
                        icon: "error",
                        showConfirmButton: true
                    });
                    console.log(error);
                }
            });
        }
    });



}