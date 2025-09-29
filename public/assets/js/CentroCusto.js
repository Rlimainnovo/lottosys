//Centro de Custo

$(function () {
    "use strict";

    $(document).ready(function () {

        const routeEditarCCustoBase = window.routeEditarCCustoBase;
        console.log(routeEditarCCustoBase);

        $("#starred-pill-tab").click(function () {

            //console.log('centro de custo');

            $("#retorno_centro_custo").load('centro_custo_index', function () {

                // Product report
                $("#centro-custo-report-table").DataTable({
                    columnDefs: [{ 
                                    targets: [0, 1, 2, 3, 4], className: 'dt-body-left' 

                                },{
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
                                title: 'Relatorio Centro de Custo',
                                exportOptions: {
                                    columns:[
                                        0,1,2,3,4,5
                                    ]
                                }
                            },
                            {
                                extend: "excel",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
                                exportOptions: {
                                    columns:[
                                        0,1,2,3,4,5
                                    ]
                                }
                            },
                            {
                                extend: "print",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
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

        });

        $(document).on('click', '.link-editar-custo', function () {
           
            const idcusto = $(this).data('id');
            console.log(idcusto);
            const url_edit = routeEditarCCustoBase.replace('__ID__', idcusto);

            $('#retorno_centro_custo').load(url_edit, function (response, status, xhr) {
                if (status === "error") {
                    alert("Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText);
                }
            });
        });
   

    });

});

function VoltarCentro() {
    
    //const routeEditarBase = "{{ route('edit_bens_imobilizados', ['id' => '__ID__']) }}";
    $("#retorno_centro_custo").load('centro_custo_index', function () {

        // Product report
        $("#centro-custo-report-table").DataTable({
            columnDefs: [{
                orderable: false,
                render: $.fn.dataTable.render.select(),
            },
        ],               

            order: [
                [1, "desc"]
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
                        title: 'Relatorio Centro de Custo',
                    },
                    {
                        extend: "excel",
                        className: "btn btn-outline-primary",
                        title: 'Relatorio Centro de Custo',
                        exportOptions: {
                            columns:[
                                0,1,2,3,4,5
                            ]
                        }
                    },
                    {
                        extend: "print",
                        className: "btn btn-outline-primary",
                        title: 'Relatorio Centro de Custo',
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

function CadCentroCusto() {
    //alert('teste');
    $("#retorno_centro_custo").load('centro_custo_cad');
}

function cad_centrocusto(element) {

    // Captura os valores dos campos
    var codigo = $("#codigo").val();
    var nome = $("#nome").val();
    var tipo = $("#tipo").val();
    var business = $("#business").val();
    var responsavel = $("#responsavel").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formcentrocusto');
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
            formData.append('codigo', codigo);
            formData.append('nome', nome);
            formData.append('tipo', tipo);
            formData.append('business', business);
            formData.append('responsavel', responsavel);

            $.ajax({
                type: "POST",
                url: "create_centrocusto",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Centro de Custo Inserido com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarCentro();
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

function editCentroCusto(element) {

    var id = $("#id").val();
    var codigo = $("#codigo").val();
    var nome = $("#nome").val();
    var tipo = $("#tipo").val();
    var business = $("#business").val();
    var responsavel = $("#responsavel").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formeditcentrocusto');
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
            formData.append('id', id);
            formData.append('codigo', codigo);
            formData.append('nome', nome);
            formData.append('tipo', tipo);
            formData.append('business', business);
            formData.append('responsavel', responsavel);

           
            $.ajax({
                type: "POST",
                url: "update_centro_custo",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Centro de Custo atualizado com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarCentro();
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

function filtroccusto(element) {

    // Captura os valores dos campos
    var filtro_tipo = $("#filtro_tipo").val();
    var filtro_cc_cc = $("#filtro_cc_cc").val();
    var filtro_business_cc = $("#filtro_business_cc").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    var formData = new FormData();

    // Adiciona todos os campos
    formData.append('_token', csrfToken);
    formData.append('filtro_tipo', filtro_tipo);
    formData.append('filtro_business_cc', filtro_business_cc);
    formData.append('filtro_cc_cc', filtro_cc_cc);

    $.ajax({
        type: "POST",
        url: "filtro_centro_custo",
        headers: {
            'X-CSRF-TOKEN': csrfToken
        },
        data: formData,
        processData: false,
        contentType: false,
        success: function (data) {

            var tablec = $('#centro-custo-report-table').DataTable();
            tablec.clear().destroy(); // remove instância anterior
             

            // Substitui o conteúdo do tbody com o novo HTML
            $('#centro-custo-report-table tbody').html("");
            $('#centro-custo-report-table tbody').html(data);

            let dom = $('<div>').html(data);
            dom.find('thead').remove(); // remove o thead
            $('#centro-custo-report-table tbody').html(dom.html());


            
            console.log('sucess');
            //$("#retorno_grupo_bens").load('filtro_grupo_bens', function () {

                $("#centro-custo-report-table").DataTable({
                    columnDefs: [{
                        orderable: false,
                        render: $.fn.dataTable.render.select(),
                    },],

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
                            buttons: [{
                                extend: "copy",
                                className: "btn btn-outline-primary", // Ensure only btn-secondary is applied
                            },
                            {
                                extend: "csv",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
                            },
                            {
                                extend: "excel",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
                            },
                            {
                                extend: "pdf",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
                            },
                            {
                                extend: "print",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Centro de Custo',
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

function getValue(element) {

    var isChecked = document.getElementById("omycheckbox").checked;
    var status;
    var textswal;
     
    if(isChecked){
        status = 1;
        textswal = "Ativo";
    } else {
        status = 2;
        textswal = "Inativo";
    }

    const idcustoexcluir = element.getAttribute("data-teste"); 
    var textswal;

    Swal.fire({
        title: "você tem Certeza ?",
        text: "Este Centro de Custo ficará " + textswal,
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
                    id: idcustoexcluir,
                    status: status
                },
                url: "delete_centro_custo",
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarCentro();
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