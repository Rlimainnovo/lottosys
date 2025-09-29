$(function () {
    "use strict";

    $(document).ready(function () {

        const routeEditarBase = window.routeEditarBase;

        $("#inbox-pill-tab").click(function () {

            $("#retorno_cad_bens").load('bens_imobilizados_index', function () {

                // Esse código só roda DEPOIS da view ser carregada
                $.ajax({
                    type: 'GET',
                    url: 'detalhes-bensimobilizados',
                    dataType: 'json',
                    cache: false,
                    success: function (result) {
                        var newData = $.map(result.bensImob, function (el) {
                            return el;
                        });

                        console.log(newData);

                        var ct = $('#bens_imobilizados').DataTable({
                            data: newData,
                            columnDefs: [
                                {
                                    targets: [0, 1, 2, 3, 4], className: 'dt-body-left'

                                } // Alinha a segunda e terceira coluna à direita
                            ],
                            columns: [{
                                orderable: false,
                                data: null,
                                defaultContent: "",
                            },
                            {
                                data: "id"
                            },
                            {
                                data: "anexo",
                                render: function (data, type, row, meta) {
                                    return ` <div class="light-product-box"><img class="img-fluid" src="/storage/bens/${data}" alt="Imagem" style="width: 30%;"></div>`;
                                }
                            },
                            {
                                data: "num_patrimonio"
                            },
                            {
                                data: "desc_produto"
                            },
                            {
                                data: "grupo"
                            },
                            {
                                data: "created_at"
                            },
                            {
                                data: "status",
                                render: function (data, type, row, meta) {
                                    if (data == 2) {
                                        return `Inativo`;
                                    } else {
                                        return `Ativo`;
                                    }
                                    //console.log(data);                                       
                                }
                            },
                            {
                                data: null,
                                createdCell: function (td, cellData, rowData, row, col) {

                                    if (rowData.status == 2) {

                                        $(td).html(`
                                                    <div class="common-align gap-2 justify-content-start">
                                                        <div class="d-flex">
                                                            <div class="text-end icon-state"><label class="switch mb-0"><input id="benscheckbox" type="checkbox"  data-id="${rowData.id}" onclick="getValueBEns(this)"><span class="switch-state bg-primary"></span></label> </div>
                                                        </div>
                                                    </div>
                                            `)

                                    } else {

                                        $(td).html(`
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar"   data-id="${rowData.id}"><i data-bs-toggle="tooltip" data-bs-placement="top" title="Visualizar" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state">
                                                            <label class="switch mb-0">
                                                                <input id="benscheckbox" type="checkbox"  data-id="${rowData.id}" onclick="getValueBEns(this)" checked>
                                                                <span class="switch-state bg-primary"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                               
                                            `)
                                    }


                                    /*console.log(rowData.id);
                                    $(td).html('<a href="{{ route("edit_bens_imobilizados",["id" => ' + rowData.id + ']) }}">Editar</a> | <a href="javascript:void(0)">Excluir</a>');*/
                                }
                            },
                            // COLUNAS OCULTAS PARA EXPORTAÇÃO
                            { title: "Medida", data: "medida", visible: false },
                            { title: "Qtd Peças", data: "qtd_pcs", visible: false },
                            { title: "Valor Unidade", data: "valo_unid", visible: false },
                            { title: "Valor Total", data: "valor_total", visible: false },
                            { title: "Data da Aquisição", data: "data_aquisicao", visible: false },
                            { title: "Data Ativação", data: "data_ativacao", visible: false },
                            { title: "Documento Fiscal", data: "doc_fiscal", visible: false },
                            { title: "Xml Fiscal", data: "xml_fiscal", visible: false },
                            { title: "Uso do bem", data: "uso_do_bem", visible: false },
                            { title: "Centro de Custo", data: "nome_centro_custo", visible: false },
                            { title: "Local Inicial", data: "local_inicial", visible: false },
                            { title: "Local Atual", data: "local_atual", visible: false },
                            { title: "Observação", data: "obs", visible: false }
                            ],
                            order: [
                                [1, "asc"]
                            ],
                            scrollCollapse: true,
                            searchable: true,
                            pageLength: 10,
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
                                            title: 'Relatorio Bens Imobilizados',
                                            exportOptions: {
                                                columns: [0, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21]
                                            }
                                        },
                                        {
                                            extend: "excel",
                                            className: "btn btn-outline-primary",
                                            title: 'Relatorio Bens Imobilizados',
                                            exportOptions: {
                                                columns: [0, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21]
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
                        });


                        $("#bens_imobilizados tbody").on("click", "td.details-control", function () {
                            var tr = $(this).closest("tr");
                            var row = ct.row(tr);

                            if (row.child.isShown()) {
                                row.child.hide();
                                tr.removeClass("shown");
                            } else {
                                row.child(format_bens(row.data())).show();
                                tr.addClass("shown");
                            }
                        });
                    }
                });

            });
        });


        $("#trash-pill-tab").click(function () {
            console.log('produtos');
            $("#retorno_prods").load('produtos_index');

        });


        //aqui é para pegar o evento do link de editar ou delete


        $(document).on('click', '.link-editar', function () {

            //alert('link-editarbens');
            const id = $(this).data('id');
            const url_edit = routeEditarBase.replace('__ID__', id);

            $('#retorno_cad_bens').load(url_edit, function (response, status, xhr) {
                $("#textoTituloViewBens").append('Visualizar - Bens Imobilizados');
                document.getElementById('btn_bens').style.display = 'none';
                if (status === "error") {
                    alert("Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText);
                }
            });
        });



    });


});


function getValueBEns(element) {

    //alert('entrou status');

    var isChecked = document.getElementById("benscheckbox").checked;
    // alert(isChecked);
    var status;
    var textswal;

    if (isChecked) {
        status = 1;
        textswal = "Ativo";
    } else {
        status = 2;
        textswal = "Inativo";
    }

    const id = element.getAttribute("data-id");
    var textswal;

    Swal.fire({
        title: "você tem Certeza ?",
        text: "Este Bem ficará " + textswal,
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
                    id: id,
                    status: status
                },
                url: "delete_bensimobilizados",
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarBens();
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

function CadBens() {
    //alert('teste');
    $("#retorno_cad_bens").load('bens_imobilizados_cad');
}

function format_bens(d) {
    //console.log(d);
    // d is the original data object for the row
    return `
                <table class="table table-inverse table-striped">
                 <thead>
                    <tr>
                        <th scope="col">Medida</th>
                        <th scope="col">Qtd Peças</th>
                        <th scope="col">Valor Unidade</th>
                        <th scope="col">Valor Total</th>
                        <th scope="col">Data Aquisição</th>
                        <th scope="col">Data Ativação</th>
                        <th scope="col">Documento Fiscal</th>
                        <th scope="col">XML Fiscal</th>
                        <th scope="col">Uso do Bem</th>
                        <th scope="col">Centro de Custo</th>
                        <th scope="col">Local Inicial</th>
                        <th scope="col">Local Atual</th>
                        <th scope="col">Observação</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.medida}</td>
                        <td>${d.qtd_pcs}</td>
                        <td>${d.valo_unid}</td>
                        <td>${d.valor_total}</td>
                        <td>${d.data_aquisicao}</td>
                        <td>${d.data_ativacao}</td>
                        <td>${d.doc_fiscal}</td>
                        <td>${d.xml_fiscal}</td>
                        <td>${d.uso_do_bem}</td>
                        <td>${d.centro_custo}</td>
                        <td>${d.local_inicial}</td>
                        <td>${d.local_atual}</td>
                        <td>${d.obs}</td>
                    </tr>
                </tbody>
               
            </table>`;
}


function VoltarBens() {
    const routeEditarBase = "{{ route('edit_bens_imobilizados', ['id' => '__ID__']) }}";
    $("#retorno_cad_bens").load('bens_imobilizados_index', function () {

        // Esse código só roda DEPOIS da view ser carregada
        $.ajax({
            type: 'GET',
            url: 'detalhes-bensimobilizados',
            dataType: 'json',
            cache: false,
            success: function (result) {
                var newData = $.map(result.bensImob, function (el) {
                    return el;
                });

                var ct = $('#bens_imobilizados').DataTable({
                    data: newData,
                    columnDefs: [
                        {
                            targets: [0, 1, 2, 3, 4], className: 'dt-body-left'

                        } // Alinha a segunda e terceira coluna à direita
                    ],
                    columns: [{
                        orderable: false,
                        data: null,
                        defaultContent: "",
                    },
                    {
                        data: "id"
                    },
                    {
                        data: "anexo",
                        render: function (data, type, row, meta) {
                            return ` <div class="light-product-box"><img class="img-fluid" src="/storage/bens/${data}" alt="Imagem" style="width: 30%;"></div>`;
                        }
                    },
                    {
                        data: "num_patrimonio"
                    },
                    {
                        data: "desc_produto"
                    },
                    {
                        data: "grupo"
                    },
                    {
                        data: "created_at"
                    },
                    {
                        data: "status",
                        render: function (data, type, row, meta) {
                            if (data == 2) {
                                return `Inativo`;
                            } else {
                                return `Ativo`;
                            }
                            //console.log(data);                                       
                        }
                    },
                    {
                        data: null,
                        createdCell: function (td, cellData, rowData, row, col) {

                            if (rowData.status == 2) {

                                $(td).html(`
                                                    <div class="common-align gap-2 justify-content-start">
                                                        <div class="d-flex">
                                                            <div class="text-end icon-state"><label class="switch mb-0"><input id="benscheckbox" type="checkbox"  data-id="${rowData.id}" onclick="getValueBEns(this)"><span class="switch-state bg-primary"></span></label> </div>
                                                        </div>
                                                    </div>
                                            `)

                            } else {

                                $(td).html(`
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar"   data-id="${rowData.id}"><i data-bs-toggle="tooltip" data-bs-placement="top" title="Visualizar" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                    <div class="d-flex">
                                                        <div class="text-end icon-state">
                                                            <label class="switch mb-0">
                                                                <input id="benscheckbox" type="checkbox"  data-id="${rowData.id}" onclick="getValueBEns(this)" checked>
                                                                <span class="switch-state bg-primary"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                               
                                            `)
                            }


                            /*console.log(rowData.id);
                            $(td).html('<a href="{{ route("edit_bens_imobilizados",["id" => ' + rowData.id + ']) }}">Editar</a> | <a href="javascript:void(0)">Excluir</a>');*/
                        }
                    },
                    // COLUNAS OCULTAS PARA EXPORTAÇÃO
                    { title: "Medida", data: "medida", visible: false },
                    { title: "Qtd Peças", data: "qtd_pcs", visible: false },
                    { title: "Valor Unidade", data: "valo_unid", visible: false },
                    { title: "Valor Total", data: "valor_total", visible: false },
                    { title: "Data da Aquisição", data: "data_aquisicao", visible: false },
                    { title: "Data Ativação", data: "data_ativacao", visible: false },
                    { title: "Documento Fiscal", data: "doc_fiscal", visible: false },
                    { title: "Xml Fiscal", data: "xml_fiscal", visible: false },
                    { title: "Uso do bem", data: "uso_do_bem", visible: false },
                    { title: "Centro de Custo", data: "nome_centro_custo", visible: false },
                    { title: "Local Inicial", data: "local_inicial", visible: false },
                    { title: "Local Atual", data: "local_atual", visible: false },
                    { title: "Observação", data: "obs", visible: false }
                    ],
                    order: [
                        [0, "desc"]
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
                            buttons: [
                                {
                                    extend: "csv",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Bens Imobilizados',
                                    exportOptions: {
                                        columns: [0, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21]
                                    }
                                },
                                {
                                    extend: "excel",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio Bens Imobilizados',
                                    exportOptions: {
                                        columns: [0, 2, 3, 4, 5, 6, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21]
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
                });


                $("#bens_imobilizados tbody").on("click", "td.details-control", function () {
                    var tr = $(this).closest("tr");
                    var row = ct.row(tr);

                    if (row.child.isShown()) {
                        row.child.hide();
                        tr.removeClass("shown");
                    } else {
                        row.child(format_bens(row.data())).show();
                        tr.addClass("shown");
                    }
                });
            }
        });

    });

}

// pega o evento das quantidades
document.addEventListener("input", function (event) {
    //console.log('jsdhj');
    if (event.target.matches("[id^='qtdpecas'], [id^='valoruni']")) {
        calcularTotalItem(event.target);
    }
});


function selecionacusto(element) {

    var uso_do_bem = document.querySelector('input[name="rdo-ani"]:checked').value;

    //alert(uso_do_bem);

    $.ajax({
        url: "pegar_centro_custo",
        type: "GET",
        dataType: 'json',
        data: {
            uso_do_bem: uso_do_bem
        },
        success: function (data) {

            var ccusto = data.ccusto;
            var selectbox = $('#centro_custo');
            selectbox.find('option').remove();

            if (ccusto.length === 0) {

                $('<option>').val(0).text('Não possui Centro de Custo Cadastrado').appendTo(selectbox);

            } else {

                $.each(ccusto, function (i, d) {
                    $('<option>').val(d.id).text(d.codigo + ' - ' + d.nome_centro_custo).appendTo(selectbox);
                });

            }


        },
        error: function (error) {
            alert("error");
        }
    });

}

function limparValor(valor) {
    return parseFloat(valor.replace(/\./g, '').replace(',', '.')) || 0;
}

function calcularTotalItem(element) {

    let qtd  = parseFloat(document.getElementById('qtdpecas').value) || 0;
    const valorStr = document.getElementById('valoruni').value;
    const valorUnit = limparValor(valorStr)

    //let total = document.getElementById('valortot');

    // let qtd = parseFloat(quantidade.value.replace(',', '.')) || 0;

    // Remove "R$" e substitui vírgula por ponto
    //let valorLimpo = valorUnitario.value.replace(/[^\d,]/g, '').replace(',', '.');
    //let vlr = parseFloat(valorLimpo) || 0;

    //let resultado = qtd * vlr;

    const total = qtd * valorUnit;

    //console.log('teste');

        if (!isNaN(total)) {
            document.getElementById('valortot').value = total.toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            }).replace('R$', '').trim();
        }

    //total.value = resultado.toLocaleString();
}



function cad_bensimobilizados(element) {

    const form = $('#formbensImobilizados');
    if (!form[0].checkValidity()) {
        form.addClass('was-validated');
        return;
    }

    var uso_do_bem = document.querySelector('input[name="rdo-ani"]:checked').value;

    //alert(uso_do_bem);

    // Captura os valores dos campos
    var id = $("#id").val();
    var num_patrimonio = $("#npatrimonio").val();
    var imagem = $("#imagem").val();
    var desc_produto = $("#desc_produto").val();
    var tipo_produto = $("#tipo_produto").val();
    var medida = $("#medida").val();
    var qtd_pcs = $("#qtdpecas").val();
    var valo_unid = $("#valoruni").val();
    var valor_total = $("#valortot").val();
    var data_aquisicao = $("#data_aquisicao").val();
    var data_ativacao = $("#data_ativ").val();
    var doc_fiscal = $("#doc_fiscal").val();
    var xml_fiscal = $("#xml_fiscal").val();
    var centro_custo = $("#centro_custo").val();
    var local_inicial = $("#local_inicial").val();
    var local_atual = $("#local_atual").val();
    var obs = $("#obs").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário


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
            formData.append('num_patrimonio', num_patrimonio);
            formData.append('uso_do_bem', uso_do_bem);
            formData.append('desc_produto', desc_produto);
            formData.append('tipo_produto', tipo_produto);
            formData.append('medida', medida);
            formData.append('qtd_pcs', qtd_pcs);
            formData.append('valo_unid', valo_unid);
            formData.append('valor_total', valor_total);
            formData.append('data_aquisicao', data_aquisicao);
            formData.append('data_ativacao', data_ativacao);
            formData.append('doc_fiscal', doc_fiscal);
            formData.append('xml_fiscal', xml_fiscal);
            formData.append('centro_custo', centro_custo);
            formData.append('local_inicial', local_inicial);
            formData.append('local_atual', local_atual);
            formData.append('obs', obs);

            // Adiciona imagem manualmente
            var imagem = $('#imagem')[0].files[0];
            if (imagem) {
                formData.append('imagem', imagem);
            }

            $.ajax({
                type: "POST",
                url: "create_bensimobilizados",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    alert(response.message); // sucesso
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        let mensagens = '';
                        $.each(errors, function (campo, mensagensArray) {
                            mensagens += mensagensArray[0] + '\n';
                        });
                        alert('Erros de validação:\n' + mensagens);
                    }
                }
            });
        }
    });
}

function inicializarEditValidacao(element) {

    // Validação de formulário
    const form = $('#formeditbensImobilizados');
    if (!form[0].checkValidity()) {
        form.addClass('was-validated');
        return;
    }

    var uso_do_bem = document.querySelector('input[name="rdo-ani"]:checked').value;

    // Captura os valores dos campos
    var id = $("#id").val();
    var num_patrimonio = $("#npatrimonio").val();
    var imagem = $("#imagem").val();
    var desc_produto = $("#desc_produto").val();
    var tipo_produto = $("#tipo_produto").val();
    var medida = $("#medida").val();
    var qtd_pcs = $("#qtdpecas").val();
    var valo_unid = $("#valoruni").val();
    var valor_total = $("#valortot").val();
    var data_aquisicao = $("#data_aquisicao").val();
    var data_ativacao = $("#data_ativ").val();
    var doc_fiscal = $("#doc_fiscal").val();
    var xml_fiscal = $("#xml_fiscal").val();
    var centro_custo = $("#centro_custo").val();
    var local_inicial = $("#local_inicial").val();
    var local_atual = $("#local_atual").val();
    var obs = $("#obs").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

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
            formData.append('num_patrimonio', num_patrimonio);
            formData.append('uso_do_bem', uso_do_bem);
            formData.append('desc_produto', desc_produto);
            formData.append('tipo_produto', tipo_produto);
            formData.append('medida', medida);
            formData.append('qtd_pcs', qtd_pcs);
            formData.append('valo_unid', valo_unid);
            formData.append('valor_total', valor_total);
            formData.append('data_aquisicao', data_aquisicao);
            formData.append('data_ativacao', data_ativacao);
            formData.append('doc_fiscal', doc_fiscal);
            formData.append('xml_fiscal', xml_fiscal);
            formData.append('centro_custo', centro_custo);
            formData.append('local_inicial', local_inicial);
            formData.append('local_atual', local_atual);
            formData.append('obs', obs);

            // Adiciona imagem manualmente
            var imagem = $('#imagem')[0].files[0];
            if (imagem) {
                formData.append('imagem', imagem);
            }

            $.ajax({
                type: "POST",
                url: "update_bens_imobilizados",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Bem atualizado com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarBens();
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

function AcessarEditBens(element) {

    $("#npatrimonio").prop('readonly', false);
    $("#uso_do_bem").prop('readonly', false);
    $("#tipo_produto").prop('disabled', false);
    $("#desc_produto").prop('readonly', false);
    $("#imagem").prop('disabled', false);
    $("#medida").prop('disabled', false);
    $("#qtdpecas").prop('readonly', false);
    $("#valoruni").prop('readonly', false);
    $("#valortot").prop('readonly', false);
    $("#data_aquisicao").prop('readonly', false);
    $("#data_ativ").prop('readonly', false);
    $("#doc_fiscal").prop('readonly', false);
    $("#xml_fiscal").prop('readonly', false);
    $("#local_inicial").prop('readonly', false);
    $("#centro_custo").prop('disabled', false);
    $("#local_atual").prop('readonly', false);
    $("#obs").prop('readonly', false);
    $("#edo-ani").prop('disabled', false);
    $("#edo-ani1").prop('disabled', false);
    $("#edo-ani2").prop('disabled', false);


    $("#textoTituloViewBens").remove();
    $("#textoTituloEditBEns").append('Editar - Bens Imobilizados');

    document.getElementById('btn_altera_bens').style.display = 'none';
    document.getElementById('btn_bens').style.display = '';
}

