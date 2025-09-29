$(function () {
    "use strict";

    $(document).ready(function () {

        const routeEditarPontoVenda = window.routeEditarPontoVenda;
        const routeViewPontoVenda = window.routeViewPontoVenda;

        $("#ponto-pill-tab").click(function () {

            $("#retorno_ponto_venda").load('ponto_venda_index', function () {

                // Esse código só roda DEPOIS da view ser carregada
                $.ajax({
                    type: 'GET',
                    url: 'detalhes_ponto_venda',
                    dataType: 'json',
                    cache: false,
                    success: function (result) {
                        var newData = $.map(result.dcpdv, function (el) {
                            return el;
                        });

                        var ct = $('#ponto_venda').DataTable({
                            data: newData,
                            columnDefs: [
                                {
                                    targets: '_all',
                                    className: 'dt-body-left'

                                } // Alinha a segunda e terceira coluna à direita
                            ],
                            columns: [
                                {
                                    data: "id_dados"
                                },
                                {
                                    data: "tipo_pdv"
                                },
                                {
                                    data: "nome"
                                    /* render: function (data, type, row, meta) {
                                         return ` <div class="light-product-box"><img src="/storage/bens/${data}" alt="Imagem" style="width: 50px; height: auto;"></div>`;
                                     }*/
                                },
                                {
                                    data: "business"
                                },
                                {
                                    data: "tp_estabelecimento"
                                },
                                {
                                    data: "cnpj"
                                },
                                {
                                    data: null,
                                    createdCell: function (td, cellData, rowData, row, col) {

                                        if (rowData.anexo == null) {


                                            $(td).html(`
                                                     <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-ponto" data-id="${rowData.id_dados}" data-pdv="${rowData.tipo_pdv}"><i data-bs-toggle="tooltip" data-bs-html="true"
                                                            data-bs-placement="top" data-bs-title="Notification" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                   
                                                   
                                                </div>
                                             `)

                                        } else {

                                            $(td).html(`
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-ponto" data-id="${rowData.id_dados}" data-pdv="${rowData.tipo_pdv}">
                                                    <i data-bs-toggle="tooltip" data-bs-placement="top" title="Editar PDV" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                  
                                                     <a href="/storage/bens/${rowData.anexo}" download ><i data-bs-toggle="tooltip" data-bs-placement="top" title="Download Contrato" class="fa-solid fa-download" style="font-size:20px;"></i></a>
                                                   
                                                   
                                                </div>
                                               
                                            `)
                                        }


                                        /*console.log(rowData.id);
                                        $(td).html('<a href="{{ route("edit_bens_imobilizados",["id" => ' + rowData.id + ']) }}">Editar</a> | <a href="javascript:void(0)">Excluir</a>');*/
                                    }
                                },
                                // COLUNAS OCULTAS PARA EXPORTAÇÃO
                                { title: "Contribuinte", data: "contribuinte", visible: false },
                                { title: "Inscrição Estadual", data: "i_estadual", visible: false },
                                { title: "RG", data: "rg", visible: false },
                                { title: "Orgão Emissor", data: "orgao_emissor", visible: false },
                                { title: "RG", data: "rg", visible: false },
                                { title: "Órgão Emissor", data: "orgao_emissor", visible: false },
                                { title: "CEP", data: "cep", visible: false },
                                { title: "Endereço", data: "logradouro", visible: false },
                                { title: "Número", data: "numero", visible: false },
                                { title: "Bairro", data: "bairro", visible: false },
                                { title: "UF", data: "uf", visible: false },
                                { title: "Cidade", data: "cidade", visible: false },
                                { title: "Ponto Referência", data: "referencia", visible: false },
                                { title: "Distrito", data: "distrito", visible: false },
                                { title: "Gerente Responsável", data: "gerente_resp", visible: false },
                                { title: "Telefone", data: "telefone", visible: false },
                                { title: "E-mail", data: "email", visible: false },
                                { title: "Nome Operador", data: "nome_operador", visible: false },
                                { title: "Nome Gerente", data: "nome_gerente", visible: false },
                                { title: "Nome Administrador", data: "nome_adm", visible: false },
                                { title: "Nome Administrador Rua", data: "nome_adm_rua", visible: false },
                                { title: "Comissão PDV", data: "pdv", visible: false },
                                { title: "Operador", data: "operador", visible: false },
                                { title: "Gerente", data: "gerente", visible: false }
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
                                            title: 'Relatorio ponto de Vendas',
                                            exportOptions: {
                                                columns: [0, 1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30]
                                            }
                                        },
                                        {
                                            extend: "excel",
                                            className: "btn btn-outline-primary",
                                            title: 'Relatorio ponto de Vendas',
                                            exportOptions: {
                                                columns: [0, 1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30]
                                            }
                                        },

                                    ],
                                },
                            },
                        });


                        $("#ponto_venda tbody").on("click", "td.details-control", function () {
                            var tr = $(this).closest("tr");
                            var row = ct.row(tr);

                            if (row.child.isShown()) {
                                row.child.hide();
                                tr.removeClass("shown");
                            } else {
                                row.child(format_PDV(row.data())).show();
                                tr.addClass("shown");
                            }
                        });
                    }
                });

            });
        });


        //aqui é para pegar o evento do link de editar ou delete
        $(document).on('click', '.link-editar-ponto', function () {
            const id_ponto = $(this).data('id');
            const url_edit = routeEditarPontoVenda.replace('__ID__', id_ponto);

            // console.log(url_edit);

            $('#retorno_ponto_venda').load(url_edit, function (response, status, xhr) {
                $("#textoTituloViewponto").append('Visualizar - Ponto de Venda');
                document.getElementById('btn_salvar_Ponto').style.display = 'none';

                document.querySelectorAll('.div_remove').forEach(function (el) {
                    el.style.display = 'none';
                });

                if (status === "error") {
                    alert("Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText);
                }
            });
        });



        $(document).on('click', '.link-remover-terminal', function () {

            const idterm = $(this).data('idterm');
            const iddisp = $(this).data('disp');
            //const status = $(this).data('status');

            Swal.fire({
                title: "você tem Certeza ?",
                text: "Este Terminal seré Removido",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#16C7F9",
                cancelButtonColor: "#FC4438",
                confirmButtonText: "Sim, Remover",
            }).then((result) => {
                if (result.isConfirmed) {

                    $.ajax({
                        type: "GET",
                        data: {
                            iddisp: iddisp,
                            idterm: idterm
                        },
                        url: "delete_terminais",
                        success: function (data) {
                            $('#removeTerminal_' + idterm).remove();
                            Swal.fire({
                                title: "Sucesso!",
                                text: "",
                                icon: "success",
                                timer: 1000,
                                showConfirmButton: false
                            });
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




        });

    });

});


function MaskCep(element) {

    // alert('cep');
    var cep = $('#Cep').val().replace(/\D/g, '');
    if (cep.length == 8) {
        $.getJSON('https://viacep.com.br/ws/' + cep + '/json/', function (data) {
            if (!data.erro) {
                // Aplica a máscara no CEP
                $('#Cep').val(cep.slice(0, 5) + '-' + cep.slice(5));

                $('#end').val(data.logradouro);
                $('#Bairro').val(data.bairro);

                const valueUF = $('#UF option').filter(function () {
                    return $(this).text().trim().startsWith(data.uf);
                }).val();


                if (valueUF) {
                    $('#UF').val(valueUF);

                    selecionaUfCidPonto(function () {
                        const cidSelect = $('#Cidade');
                        const localidade = data.localidade.trim().toLowerCase();


                        cidSelect.find('option').filter(function () {
                            return $(this).text().trim().toLowerCase() === localidade;
                        }).prop('selected', true);


                        cidSelect.trigger('change');
                    });

                } else {
                    console.warn('UF não encontrada:', data.uf);
                }

                $('#num').focus();


            } else {

                msnAlert('CEP não encontrado', 'warning');
            }
        });
    }
}


function mascararCNPJ(el) {

    let valor = el.value.replace(/\D/g, '');
    let match = valor.match(/^(\d{0,2})(\d{0,3})(\d{0,3})(\d{0,4})(\d{0,2})$/);

    if (match) {
        let formatado = match[1];
        if (match[2]) formatado += '.' + match[2];
        if (match[3]) formatado += '.' + match[3];
        if (match[4]) formatado += '/' + match[4];
        if (match[5]) formatado += '-' + match[5];
        el.value = formatado;
    }
}


function mascararCEP(el) {
    let valor = el.value.replace(/\D/g, '').slice(0, 8);
    el.value = valor.length > 5
        ? valor.slice(0, 5) + '-' + valor.slice(5)
        : valor;
}


function CadPonto() {
    //alert('teste');
    $("#retorno_ponto_venda").load('ponto_venda_cad');
}

function format_PDV(d) {
    console.log(d);

    const id_dados = d.id_dados;

    $.ajax({
        url: "view_ponto_venda",
        type: "GET",
        dataType: 'json',
        data: {
            id_dados: id_dados
        },
        success: function (data) {

            //console.log(data);

            let terminaisHtml = "";

            // Verifica se há terminais nesse registro
            //if (Array.isArray(data.terminais)) {

            if (!!data.terminais.length) {
                data.terminais.forEach(function (t) {
                    terminaisHtml += `
                                <tr>
                                    <td style="color: red;">${t.terminal}</td>
                                    <td style="color: red;">${t.gabinete}</td>
                                    <td style="color: red;">${t.dispositivo}</td>
                                    <td style="color: red;">${t.jogo}</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>`;
                });
            } else {

                terminaisHtml += `<tr><td colspan="8">Nenhum terminal Vinculado</td></tr>`;
            }



            //} else {


            // }

            // Insere na tabela
            $("#id_retorno").html(terminaisHtml);

        },
        error: function (error) {
            alert("error");
        }
    });

    let html = `
            <table class="table table-inverse table-striped">
                <thead>
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Business</th>
                        <th scope="col">Tipo Estabelecimento</th>
                        <th scope="col">Cnpj</th>
                        <th scope="col">Contribuinte</th>
                        <th scope="col">Inscrição Estadual</th>
                        <th scope="col">Rg</th>
                        <th scope="col">Orgão Emissor</th>
                    </tr>
                </thead> 
                <tbody>
                    <tr>
                        <td>${d.nome}</td> 
                        <td>${d.business}</td>
                        <td>${d.tp_estabelecimento}</td>
                        <td>${d.cnpj}</td>
                        <td>${d.contribuinte}</td>
                        <td>${d.i_estadual}</td>
                        <td>${d.rg}</td>
                        <td>${d.orgao_emissor}</td>
                    </tr>
                </tbody> `;

    // Exibe endereço sempre
    html += `
                <thead>
                    <tr>
                        <th scope="col">Cep</th>
                        <th scope="col">Logradouro</th>
                        <th scope="col">Número</th>
                        <th scope="col">Bairro</th>
                        <th scope="col">Uf</th>
                        <th scope="col">Cidade</th>
                        <th scope="col">Ponto Ref</th>
                        <th scope="col">Distrito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.cep}</td> 
                        <td>${d.logradouro}</td>
                        <td>${d.numero}</td>
                        <td>${d.bairro}</td>
                        <td>${d.uf}</td>
                        <td>${d.cidade}</td>
                        <td>${d.referencia}</td>
                        <td>${d.distrito}</td>
                    </tr>
                </tbody>`;

    // Mostra apenas se for próprio
    if (d.tipo_pdv === "proprio") {
        html += `
                <thead>
                    <tr>
                        <th scope="col">Gerente Responsável</th>
                        <th scope="col">Telefone</th>
                        <th scope="col">E-mail</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.gerente_resp}</td> 
                        <td>${d.telefone}</td>
                        <td>${d.email}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                </tbody>
                    `;
    }

    // Mostra se for operador
    if (d.tipo_pdv === "operadores" || d.tipo_pdv === "parceiros") {
        html += `
                        <thead>
                            <tr>
                                <th scope="col">Nome Operador</th>
                                <th scope="col">Nome Gerente</th>
                                <th scope="col">Nome Administrador</th>
                                <th scope="col">Nome Administrador Rua</th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${d.nome_operador}</td> 
                                <td>${d.nome_gerente}</td>
                                <td>${d.nome_adm}</td>
                                <td>${d.nome_adm_rua}</td>                                
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>     
                            </tr>
                        </tbody>
                            `;


        // Mostra se for parceiro

        html += `
                        <thead>
                            <tr>
                                <th scope="col">PDV</th>
                                <th scope="col">Operador</th>
                                <th scope="col">Gerente</th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${d.pdv}</td> 
                                <td>${d.operador}</td>
                                <td>${d.gerente}</td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        </tbody> `;
    }

    html += `<thead>
                    <tr>
                        <th>N° Terminal</th>
                        <th>Gabinete</th>
                        <th>Dispositivo</th>
                        <th>Jogo</th>
                        <th></th>
                        <th></th>
                        <th></th>
                        <th></th>                      
                        
                </thead> 
                <tbody id="id_retorno">
                  
                </tbody> `;



    html += `</table>`;

    return html;
}

function VoltarPonto() {
    const routeEditarPontoVenda = "{{ route('edit_ponto_venda', ['id' => '__ID__']) }}";
    $("#retorno_ponto_venda").load('ponto_venda_index', function () {

        // Esse código só roda DEPOIS da view ser carregada
        $.ajax({
            type: 'GET',
            url: 'detalhes_ponto_venda',
            dataType: 'json',
            cache: false,
            success: function (result) {
                var newData = $.map(result.dcpdv, function (el) {
                    return el;
                });

                var ct = $('#ponto_venda').DataTable({
                    data: newData,
                    columnDefs: [
                        {
                            targets: '_all', className: 'dt-body-left'

                        } // Alinha a segunda e terceira coluna à direita
                    ],
                    columns: [
                        {
                            data: "id_dados"
                        },
                        {
                            data: "tipo_pdv"
                        },
                        {
                            data: "nome"
                            /* render: function (data, type, row, meta) {
                                 return ` <div class="light-product-box"><img src="/storage/bens/${data}" alt="Imagem" style="width: 50px; height: auto;"></div>`;
                             }*/
                        },
                        {
                            data: "business"
                        },
                        {
                            data: "tp_estabelecimento"
                        },
                        {
                            data: "cnpj"
                        },
                        {
                            data: null,
                            createdCell: function (td, cellData, rowData, row, col) {

                                if (rowData.anexo == null) {


                                    $(td).html(`
                                                     <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-ponto" data-id="${rowData.id_dados}" data-pdv="${rowData.tipo_pdv}"><i data-bs-toggle="tooltip" data-bs-html="true"
                                data-bs-placement="top" data-bs-title="Notification" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                   
                                                   
                                                </div>
                                             `)

                                } else {

                                    $(td).html(`
                                                <div class="common-align gap-2 justify-content-start">
                                                    <a href="javascript:void(0)" class="link-editar-ponto" data-id="${rowData.id_dados}" data-pdv="${rowData.tipo_pdv}">
                                                    <i data-bs-toggle="tooltip" data-bs-placement="top" title="Editar PDV" class="fa-solid fa-eye" style="font-size:20px;"></i></a>
                                                  
                                                     <a href="/storage/bens/${rowData.anexo}" download ><i data-bs-toggle="tooltip" data-bs-placement="top" title="Download Contrato" class="fa-solid fa-download" style="font-size:20px;"></i></a>
                                                   
                                                   
                                                </div>
                                               
                                            `)
                                }


                                /*console.log(rowData.id);
                                $(td).html('<a href="{{ route("edit_bens_imobilizados",["id" => ' + rowData.id + ']) }}">Editar</a> | <a href="javascript:void(0)">Excluir</a>');*/
                            }
                        },
                        // COLUNAS OCULTAS PARA EXPORTAÇÃO
                        { title: "Contribuinte", data: "contribuinte", visible: false },
                        { title: "Inscrição Estadual", data: "i_estadual", visible: false },
                        { title: "RG", data: "rg", visible: false },
                        { title: "Orgão Emissor", data: "orgao_emissor", visible: false },
                        { title: "RG", data: "rg", visible: false },
                        { title: "Órgão Emissor", data: "orgao_emissor", visible: false },
                        { title: "CEP", data: "cep", visible: false },
                        { title: "Endereço", data: "logradouro", visible: false },
                        { title: "Número", data: "numero", visible: false },
                        { title: "Bairro", data: "bairro", visible: false },
                        { title: "UF", data: "uf", visible: false },
                        { title: "Cidade", data: "cidade", visible: false },
                        { title: "Ponto Referência", data: "referencia", visible: false },
                        { title: "Distrito", data: "distrito", visible: false },
                        { title: "Gerente Responsável", data: "gerente_resp", visible: false },
                        { title: "Telefone", data: "telefone", visible: false },
                        { title: "E-mail", data: "email", visible: false },
                        { title: "Nome Operador", data: "nome_operador", visible: false },
                        { title: "Nome Gerente", data: "nome_gerente", visible: false },
                        { title: "Nome Administrador", data: "nome_adm", visible: false },
                        { title: "Nome Administrador Rua", data: "nome_adm_rua", visible: false },
                        { title: "Comissão PDV", data: "pdv", visible: false },
                        { title: "Operador", data: "operador", visible: false },
                        { title: "Gerente", data: "gerente", visible: false }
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
                                    title: 'Relatorio ponto de Vendas',
                                    exportOptions: {
                                        columns: [0, 1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30]
                                    }
                                },
                                {
                                    extend: "excel",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatorio ponto de Vendas',
                                    exportOptions: {
                                        columns: [0, 1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28, 29, 30]
                                    }
                                },

                            ],
                        },
                    },
                });


                $("#ponto_venda tbody").on("click", "td.details-control", function () {
                    var tr = $(this).closest("tr");
                    var row = ct.row(tr);

                    if (row.child.isShown()) {
                        row.child.hide();
                        tr.removeClass("shown");
                    } else {
                        row.child(format_PDV(row.data())).show();
                        tr.addClass("shown");
                    }
                });
            }
        });

    });

}

function mostraCamposPontoVenda(element) {

    var ponto_venda = document.querySelector('input[name="ponto"]:checked').value;

    if (ponto_venda == 'proprio') {

        $('#contato_proprios').show();
        $('#gestao_parceiros_operadores').hide();
        $('#comissao_parceiros_operadores').hide();
        $("#nome_adm").removeAttr("required");
        $("#nome_operador").removeAttr("required");
        $("#com_ope").removeAttr("required");
        $("#com_pdv").removeAttr("required");

    } else if (ponto_venda == 'operadores' || ponto_venda == 'parceiros') {

        $('#contato_proprios').hide();
        $('#gestao_parceiros_operadores').show();
        $('#comissao_parceiros_operadores').show();
        $("#nome_adm").attr("required", "required");
        $("#nome_operador").attr("required", "required");
        $("#com_ope").attr("required", "required");
        $("#com_pdv").attr("required", "required");


    } else {

        alert('verificar erro ponto de venda');
    }


}

// Dynamic Form Field
//var room = 1;

function cad_pontovenda(element) {

    var term_gabinete = [];
    $("[name='n_terminal[]']").each(function () {
        term_gabinete.push($(this).val());
    })

    var dispositivo = [];
    $("[name='dispositivo[]']").each(function () {
        dispositivo.push($(this).val());
    });


    //var term_gabinete = $("#n_terminal_" + room).val();
    //var dispositivo = $("#dispositivo_" + room).val();

    //console.log("term_gabinete");
    //console.log(term_gabinete);
    //console.log("dispositivo");
    //console.log(dispositivo);
    // alert('aqui');

    var ponto_venda = document.querySelector('input[name="ponto"]:checked').value;

    // Captura os valores dos campos
    var nome = $("#nome").val();
    var business = $("#business").val();
    var estab = $("#estab").val();
    var cnpj_ponto_venda = $("#cnpj_ponto_venda").val();
    var Contribuinte = $("#Contribuinte").val();
    var iestadual = $("#iestadual").val();
    var rg = $("#rg").val();
    var oemissor = $("#oemissor").val();
    var Cep = $("#Cep").val();
    var end = $("#end").val();
    var num = $("#num").val();
    var Bairro = $("#Bairro").val();
    var UF = $("#UF").val();
    var Cidade = $("#Cidade").val();
    var ponto_ref = $("#ponto_ref").val();
    var distrito = $("#distrito").val();
    var nome_operador = $("#nome_operador").val();
    var nome_gerente = $("#nome_gerente").val();
    var nome_adm = $("#nome_adm").val();
    var adm_rua = $("#adm_rua").val();
    var gerente_resp = $("#gerente_resp").val();
    var telefone = $("#telefone").val();
    var email = $("#email").val();
    var com_pdv = $("#com_pdv").val();
    var com_ope = $("#com_ope").val();
    var gerente = $("#gerente").val();

    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formpontovenda');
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
            formData.append('ponto_venda', ponto_venda);
            formData.append('term_gabinete', term_gabinete);
            formData.append('dispositivo', dispositivo);
            formData.append('Contribuinte', Contribuinte);
            formData.append('nome', nome);
            formData.append('business', business);
            formData.append('estab', estab);
            formData.append('cnpj_ponto_venda', cnpj_ponto_venda);
            formData.append('iestadual', iestadual);
            formData.append('rg', rg);
            formData.append('oemissor', oemissor);
            formData.append('Cep', Cep);
            formData.append('end', end);
            formData.append('num', num);
            formData.append('Bairro', Bairro);
            formData.append('UF', UF);
            formData.append('Cidade', Cidade);
            formData.append('ponto_ref', ponto_ref);
            formData.append('distrito', distrito);
            formData.append('nome_operador', nome_operador);
            formData.append('nome_gerente', nome_gerente);
            formData.append('nome_adm', nome_adm);
            formData.append('adm_rua', adm_rua);
            formData.append('gerente_resp', gerente_resp);
            formData.append('telefone', telefone);
            formData.append('email', email);
            formData.append('com_pdv', com_pdv);
            formData.append('com_ope', com_ope);
            formData.append('gerente', gerente);

            // Adiciona imagem manualmente
            var contrato_pdv = $('#contrato_pdv')[0].files[0];
            if (contrato_pdv) {
                formData.append('contrato_pdv', contrato_pdv);
            }


            $.ajax({
                type: "POST",
                url: "create_ponto_venda",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Ponto de Venda Inserido com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarPonto();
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

function EditPdv(element) {

    var term_gabinete = [];
    $("[name='n_terminal[]']").each(function () {
        term_gabinete.push($(this).val());
    })

    var dispositivo = [];
    $("[name='dispositivo[]']").each(function () {
        dispositivo.push($(this).val());
    });


    var ponto_venda = document.querySelector('input[name="ponto"]:checked').value;

    // Captura os valores dos campos
    var id_dados = $("#id_dados").val();
    var id_enderecopdv = $("#id_enderecopdv").val();
    var id_contatopdv = $("#id_contatopdv").val();
    var id_gestaopdv = $("#id_gestaopdv").val();
    var id_comissaopdv = $("#id_comissaopdv").val();
    var nome = $("#nome").val();
    var business = $("#business").val();
    var estab = $("#estab").val();
    var cnpj_ponto_venda = $("#cnpj_ponto_venda").val();
    var Contribuinte = $("#Contribuinte").val();
    var iestadual = $("#iestadual").val();
    var rg = $("#rg").val();
    var oemissor = $("#oemissor").val();
    var Cep = $("#Cep").val();
    var end = $("#end").val();
    var num = $("#num").val();
    var Bairro = $("#Bairro").val();
    var UF = $("#UF").val();
    var Cidade = $("#Cidade").val();
    var ponto_ref = $("#ponto_ref").val();
    var distrito = $("#distrito").val();
    var nome_operador = $("#nome_operador").val();
    var nome_gerente = $("#nome_gerente").val();
    var nome_adm = $("#nome_adm").val();
    var adm_rua = $("#adm_rua").val();
    var gerente_resp = $("#gerente_resp").val();
    var telefone = $("#telefone").val();
    var email = $("#email").val();
    var com_pdv = $("#com_pdv").val();
    var com_ope = $("#com_ope").val();
    var gerente = $("#gerente").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formeditpontovenda');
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
            formData.append('id_dados', id_dados);
            formData.append('id_enderecopdv', id_enderecopdv);
            formData.append('id_contatopdv', id_contatopdv);
            formData.append('id_gestaopdv', id_gestaopdv);
            formData.append('id_comissaopdv', id_comissaopdv);
            formData.append('term_gabinete', term_gabinete);
            formData.append('dispositivo', dispositivo);
            formData.append('ponto_venda', ponto_venda);
            formData.append('Contribuinte', Contribuinte);
            formData.append('nome', nome);
            formData.append('business', business);
            formData.append('estab', estab);
            formData.append('cnpj_ponto_venda', cnpj_ponto_venda);
            formData.append('iestadual', iestadual);
            formData.append('rg', rg);
            formData.append('oemissor', oemissor);
            formData.append('Cep', Cep);
            formData.append('end', end);
            formData.append('num', num);
            formData.append('Bairro', Bairro);
            formData.append('UF', UF);
            formData.append('Cidade', Cidade);
            formData.append('ponto_ref', ponto_ref);
            formData.append('distrito', distrito);
            formData.append('nome_operador', nome_operador);
            formData.append('nome_gerente', nome_gerente);
            formData.append('nome_adm', nome_adm);
            formData.append('adm_rua', adm_rua);
            formData.append('gerente_resp', gerente_resp);
            formData.append('telefone', telefone);
            formData.append('email', email);
            formData.append('com_pdv', com_pdv);
            formData.append('com_ope', com_ope);
            formData.append('gerente', gerente);

            var contrato_pdv = $('#contrato_pdv')[0].files[0];
            if (contrato_pdv) {
                formData.append('contrato_pdv', contrato_pdv);
            }

            $.ajax({
                type: "POST",
                url: "update_ponto_venda",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "PDV atualizado com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarPonto();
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

function AcessarEditPonto(element) {

    $("#n_terminal_0").prop('disabled', false);
    $("#dispositivo_0").prop('disabled', false);
    $("#proprio").prop('disabled', false);
    $("#operadores").prop('disabled', false);
    $("#parceiros").prop('disabled', false);
    $("#nome").prop('readonly', false);
    $("#business").prop('readonly', false);
    $("#estab").prop('disabled', false);
    $("#contrato_pdv").prop('disabled', false);
    $("#cnpj_ponto_venda").prop('readonly', false);
    $("#Contribuinte").prop('readonly', false);
    $("#iestadual").prop('readonly', false);
    $("#rg").prop('readonly', false);
    $("#oemissor").prop('readonly', false);
    $("#Cep").prop('readonly', false);
    $("#end").prop('readonly', false);
    $("#num").prop('readonly', false);
    $("#Bairro").prop('readonly', false);
    $("#UF").prop('disabled', false);
    $("#Cidade").prop('disabled', false);
    $("#ponto_ref").prop('readonly', false);
    $("#distrito").prop('readonly', false);
    $("#nome_operador").prop('readonly', false);
    $("#nome_gerente").prop('readonly', false);
    $("#nome_adm").prop('readonly', false);
    $("#adm_rua").prop('readonly', false);
    $("#gerente_resp").prop('readonly', false);
    $("#telefone").prop('readonly', false);
    $("#email").prop('readonly', false);
    $("#com_pdv").prop('readonly', false);
    $("#com_ope").prop('readonly', false);
    $("#gerente").prop('readonly', false);

    $("#textoTituloViewponto").remove();
    $("#textoTituloEdiponto").append('Editar - Ponto de Venda');

    document.getElementById('btn_alterar_ponto').style.display = 'none';
    document.getElementById('btn_item_ponto').style.display = '';
    //document.getElementById('div_remove').style.display = '';
    document.querySelectorAll('.div_remove').forEach(function (el) {
        el.style.display = '';
    });
    document.getElementById('btn_salvar_Ponto').style.display = '';


}

function selecionaUfCidPonto(callback) {
    var uf = $("#UF").val();
    var cidade = $("#Cidade").val();

    $.ajax({
        url: "pegar_uf_cidade",
        type: "GET",
        dataType: 'json',
        data: {
            uf: uf,
            cidade: cidade
        },
        success: function (data) {
            if (data != null) {
                var resultcid = data.resultcid;
                var selectbox = $('#Cidade');
                selectbox.find('option').remove();
                $.each(resultcid, function (i, d) {
                    $('<option>').val(d.cod_cidades).text(d.nome).appendTo(selectbox);
                });
            }

            if (typeof callback === 'function') {
                callback(); // Executa o callback após carregar cidades
            }

        },
        error: function () {
            alert("Erro ao buscar cidades.");
        }
    });
}

