$(function () {
    "use strict";

    $(document).ready(function () {

        // alert("aqui");

        const routeEditarTransp = window.routeEditarTransp;
        //const routeViewPontoVenda = window.routeViewPontoVenda;

        $("#transp-pill-tab").click(function () {

            $("#retorno_transp").load('transportadora_index', function () {

                // Esse código só roda DEPOIS da view ser carregada
                $.ajax({
                    type: 'GET',
                    url: 'detalhes_transportadora',
                    dataType: 'json',
                    cache: false,
                    success: function (result) {
                        var newData = $.map(result.transp, function (el) {
                            return el;
                        });

                        var ct = $('#transportadora').DataTable({
                            data: newData,
                            columnDefs: [
                                {
                                    targets: [0, 1, 2, 3, 4], className: 'dt-body-left'

                                } // Alinha a segunda e terceira coluna à direita
                            ],
                            columns: [
                                { title: "Código", data: "id_fornecedor", className: 'dt-body-left' },
                                { title: "Nome", data: "nome_transp", className: 'dt-body-left' },
                                { title: "CNPJ", data: "cnpj", className: 'dt-body-left' },
                                { title: "Celular", data: "celular", className: 'dt-body-left' },
                                {
                                    title: "Status", data: "status",
                                    render: function (data) {
                                        return data == 2 ? "Inativo" : "Ativo";
                                    }
                                },
                                {
                                    data: null,
                                    createdCell: function (td, cellData, rowData, row, col) {

                                        if (rowData.status == 2) {

                                            $(td).html(`
                                              
                                                        <div class="common-align gap-2 justify-content-start">
                                                            <div class="d-flex">
                                                                <div class="text-end icon-state"><label class="switch mb-0"><input id="transpcheckbox" type="checkbox"  data-id="${rowData.id_fornecedor}" onclick="getValueTransp(this)"><span class="switch-state bg-primary"></span></label> </div>
                                                            </div>                                                           
                                                        </div>
                                                `)

                                        } else {

                                            $(td).html(`
                                                    
                                                    <div class="common-align gap-2 justify-content-start">
                                                        <a href="javascript:void(0)" class="link-editar-transp"   data-id="${rowData.id_fornecedor}"><i class="fa-solid fa-eye" style="font-size:20px;" data-bs-toggle="tooltip" data-bs-placement="top" title="Detalhes" style="font-size:20px;"></i></a>
                                                        <div class="d-flex">
                                                            <div class="text-end icon-state">
                                                                <label class="switch mb-0">
                                                                    <input id="transpcheckbox" type="checkbox"  data-id="${rowData.id_fornecedor}" onclick="getValueTransp(this)" checked>
                                                                    <span class="switch-state bg-primary"></span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                       
                                                    </div>
                                                   
                                                `)
                                        }

                                    }
                                },
                                // COLUNAS OCULTAS PARA EXPORTAÇÃO
                                { title: "Fantasia", data: "nome_fantasia", visible: false },
                                { title: "Tipo Pessoa", data: "tipo_fornecedor", visible: false },
                                { title: "Documento", data: "cpf", visible: false },
                                { title: "Inscrição Estadual", data: "inscricao_estadual", visible: false },
                                { title: "RG", data: "rg", visible: false },
                                { title: "Órgão Emissor", data: "orgao_emissor", visible: false },
                                { title: "CEP", data: "cep", visible: false },
                                { title: "Endereço", data: "endereco", visible: false },
                                { title: "Número", data: "numero", visible: false },
                                { title: "Bairro", data: "bairro", visible: false },
                                { title: "UF", data: "uf", visible: false },
                                { title: "Cidade", data: "cidade", visible: false },
                                { title: "Ponto Referência", data: "complemento", visible: false },
                                { title: "Nome Responsável", data: "informacao_contato", visible: false },
                                { title: "Telefone", data: "telefone", visible: false },
                                { title: "E-mail", data: "email", visible: false },
                                { title: "Celular", data: "celular", visible: false },
                                { title: "Nome Contato Adicional", data: "nomead", visible: false },
                                { title: "Telefone Adicional", data: "celularad", visible: false },
                                { title: "Email Adicional", data: "emailad", visible: false },
                                { title: "Observação", data: "obs", visible: false }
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
                                            title: 'Relatório Transportadore',
                                            exportOptions: {
                                                columns: ':not(:first-child)'
                                            }
                                        },
                                        {
                                            extend: "excel",
                                            className: "btn btn-outline-primary",
                                            title: 'Relatório Transportadore',
                                            exportOptions: {
                                                columns: ':not(:first-child)'
                                            }
                                        }
                                    ]
                                }
                            }
                        });



                        $("#transportadora tbody").on("click", "td.details-control", function () {
                            var tr = $(this).closest("tr");
                            var row = ct.row(tr);

                            if (row.child.isShown()) {
                                row.child.hide();
                                tr.removeClass("shown");
                            } else {
                                row.child(format_transp(row.data())).show();
                                tr.addClass("shown");
                            }
                        });
                    }
                });

            });
        });


        //aqui é para pegar o evento do link de editar ou delete
        $(document).on('click', '.link-editar-transp', function () {
            //alert('editar');
            const id_transp = $(this).data('id');
            const url_edit_transp = routeEditarTransp.replace('__ID__', id_transp);

            console.log(url_edit_transp);

            $('#retorno_transp').load(url_edit_transp, function (response, status, xhr) {
                $("#textoTituloViewTransp").append('Visualizar - Transportadora');
                document.getElementById('btn_cadastrar_transp').style.display = 'none';

                if (status === "error") {
                    alert("Erro ao carregar a edição: " + xhr.status + " " + xhr.statusText);
                }
            });
        });



    });

});

function getValueTransp(element) {

    //alert('entrou status');

    var isChecked = document.getElementById("transpcheckbox").checked;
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
        text: "Esta Transportadora ficará " + textswal,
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
                url: "delete_transportadora",
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarTransp();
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


function MaskCepTransp(element) {
    var cep = $('#validationCepTransp').val().replace(/\D/g, '');
    if (cep.length === 8) {
        $.getJSON('https://viacep.com.br/ws/' + cep + '/json/', function (data) {
            if (!data.erro) {
                $('#validationCepTransp').val(cep.slice(0, 5) + '-' + cep.slice(5));
                $('#validationEndTransp').val(data.logradouro);
                $('#validationBairroTransp').val(data.bairro);

                const valueUF = $('#validationUFTransp option').filter(function () {
                    return $(this).text().trim().startsWith(data.uf);
                }).val();

                if (valueUF) {
                    $('#validationUFTransp').val(valueUF);

                    selecionaUfCidTransp(function () {
                        const cidSelect = $('#validationCidTransp');
                        const localidade = data.localidade.trim().toLowerCase();


                        cidSelect.find('option').filter(function () {
                            return $(this).text().trim().toLowerCase() === localidade;
                        }).prop('selected', true);


                        cidSelect.trigger('change');
                    });

                } else {
                    console.warn('UF não encontrada:', data.uf);
                }

                $('#validationNumTransp').focus();
            } else {
                msnAlert('CEP não encontrado', 'warning');
            }
        });
    }
}


function mascararCNPJTransp(el) {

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


function mascararCEPTransp(el) {
    let valor = el.value.replace(/\D/g, '').slice(0, 8);
    el.value = valor.length > 5
        ? valor.slice(0, 5) + '-' + valor.slice(5)
        : valor;
}


function Cadtransportadora() {
    //alert('teste');
    $("#retorno_transp").load('transportadora_cad');
}

function format_transp(d) {
    // console.log(d);
    // d is the original data object for the row
    return `
            <table class="table table-inverse table-striped">
                 <thead>
                    <tr>                       
                        <th scope="col">Fantasia</th>
                        <th scope="col">Tipo Pessoa</th>    
                        <th scope="col">Documento</th>              
                        <th scope="col">Contribuinte</th>
                        <th scope="col">Inscrição Estadual</th>
                        <th scope="col">Rg</th>
                        <th scope="col">Orgão Emissor</th>
                         <th scope="col"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.nome}</td>
                        <td>${d.tipo_fornecedor}</td>
                        <td>${d.cnpj}</td>
                        <td>${d.indicadorie}</td>
                        <td>${d.inscricao_estadual}</td>
                        <td>${d.rg}</td>
                        <td>${d.orgao_emissor}</td>
                         <td></td>
                    </tr>
                </tbody>    
                 <thead>
                    <tr>                       
                        <th scope="col">Cep</th>
                        <th scope="col">Endereço</th>    
                        <th scope="col">Número</th>              
                        <th scope="col">Bairro</th>
                        <th scope="col">Uf</th>
                        <th scope="col">Cidade</th>
                        <th scope="col">Ponto Referência</th>
                        <th scope="col">Distrito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.cep}</td>
                        <td>${d.endereco}</td>
                        <td>${d.numero}</td>
                        <td>${d.bairro}</td>
                        <td>${d.uf}</td>
                        <td>${d.cidade}</td>
                        <td>${d.complemento}</td>
                        <td>${d.distrito}</td>
                    </tr>
                </tbody>  
                <thead>
                    <tr>                       
                        <th scope="col">Nome Responsável</th>
                        <th scope="col">Telefone</th>    
                        <th scope="col">E-mail</th>              
                        <th scope="col">Celular</th>
                        <th scope="col">Nome Contato Adicional</th>
                        <th scope="col">E-mail Adicional</th>
                        <th scope="col">Celular Adicional</th>
                        <th scope="col">Observação</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>${d.informacao_contato}</td>
                        <td>${d.telefone}</td>
                        <td>${d.email}</td>
                        <td>${d.celular}</td>
                        <td>${d.nomead}</td>
                        <td>${d.emailad}</td>
                        <td>${d.celularad}</td>
                        <td>${d.obs}</td>
                    </tr>
                </tbody>               
            </table>`;


}

function VoltarTransp() {

    const routeEditarTransp = "{{ route('edit_transportadora', ['id' => '__ID__']) }}";

    $("#retorno_transp").load('transportadora_index', function () {

        // Esse código só roda DEPOIS da view ser carregada
        $.ajax({
            type: 'GET',
            url: 'detalhes_transportadora',
            dataType: 'json',
            cache: false,
            success: function (result) {
                var newData = $.map(result.transp, function (el) {
                    return el;
                });

                var ct = $('#transportadora').DataTable({
                    data: newData,
                    columnDefs: [
                        {
                            targets: [0, 1, 2, 3, 4], className: 'dt-body-left'

                        } // Alinha a segunda e terceira coluna à direita
                    ],
                    columns: [
                        { title: "Código", data: "id_fornecedor" },
                        { title: "Nome", data: "nome_transp" },
                        { title: "CNPJ", data: "cnpj" },
                        { title: "Celular", data: "celular" },
                        {
                            title: "Status", data: "status",
                            render: function (data) {
                                return data == 2 ? "Inativo" : "Ativo";
                            }
                        },
                        {
                            data: null,
                            createdCell: function (td, cellData, rowData, row, col) {

                                if (rowData.status == 2) {

                                    $(td).html(`
                                              
                                                        <div class="common-align gap-2 justify-content-start">
                                                            <div class="d-flex">
                                                                <div class="text-end icon-state"><label class="switch mb-0"><input id="transpcheckbox" type="checkbox"  data-id="${rowData.id_fornecedor}" onclick="getValueTransp(this)"><span class="switch-state bg-primary"></span></label> </div>
                                                            </div>                                                           
                                                        </div>
                                                `)

                                } else {

                                    $(td).html(`
                                                    
                                                    <div class="common-align gap-2 justify-content-start">
                                                        <a href="javascript:void(0)" class="link-editar-transp"   data-id="${rowData.id_fornecedor}"><i class="fa-solid fa-eye" style="font-size:20px;" data-bs-toggle="tooltip" data-bs-placement="top" title="Detalhes" style="font-size:20px;"></i></a>
                                                        <div class="d-flex">
                                                            <div class="text-end icon-state">
                                                                <label class="switch mb-0">
                                                                    <input id="transpcheckbox" type="checkbox"  data-id="${rowData.id_fornecedor}" onclick="getValueTransp(this)" checked>
                                                                    <span class="switch-state bg-primary"></span>
                                                                </label>
                                                            </div>
                                                        </div>
                                                       
                                                    </div>
                                                   
                                                `)
                                }

                            }
                        },
                        // COLUNAS OCULTAS PARA EXPORTAÇÃO
                        { title: "Fantasia", data: "nome_fantasia", visible: false },
                        { title: "Tipo Pessoa", data: "tipo_fornecedor", visible: false },
                        { title: "Documento", data: "cpf", visible: false },
                        { title: "Inscrição Estadual", data: "inscricao_estadual", visible: false },
                        { title: "RG", data: "rg", visible: false },
                        { title: "Órgão Emissor", data: "orgao_emissor", visible: false },
                        { title: "CEP", data: "cep", visible: false },
                        { title: "Endereço", data: "endereco", visible: false },
                        { title: "Número", data: "numero", visible: false },
                        { title: "Bairro", data: "bairro", visible: false },
                        { title: "UF", data: "uf", visible: false },
                        { title: "Cidade", data: "cidade", visible: false },
                        { title: "Ponto Referência", data: "complemento", visible: false },
                        { title: "Nome Responsável", data: "informacao_contato", visible: false },
                        { title: "Telefone", data: "telefone", visible: false },
                        { title: "E-mail", data: "email", visible: false },
                        { title: "Celular", data: "celular", visible: false },
                        { title: "Nome Contato Adicional", data: "nomead", visible: false },
                        { title: "Telefone Adicional", data: "celularad", visible: false },
                        { title: "Email Adicional", data: "emailad", visible: false },
                        { title: "Observação", data: "obs", visible: false }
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
                                    title: 'Relatório Transportadore',
                                    exportOptions: {
                                        columns: ':not(:first-child)'
                                    }
                                },
                                {
                                    extend: "excel",
                                    className: "btn btn-outline-primary",
                                    title: 'Relatório Transportadore',
                                    exportOptions: {
                                        columns: ':not(:first-child)'
                                    }
                                }
                            ]
                        }
                    }
                });



                $("#transportadora tbody").on("click", "td.details-control", function () {
                    var tr = $(this).closest("tr");
                    var row = ct.row(tr);

                    if (row.child.isShown()) {
                        row.child.hide();
                        tr.removeClass("shown");
                    } else {
                        row.child(format_transp(row.data())).show();
                        tr.addClass("shown");
                    }
                });
            }
        });

    });

}



const handlePhonet = (event) => {
    let input = event.target
    input.value = phoneMaskt(input.value)
}

const phoneMaskt = (value) => {
    if (!value) return ""
    value = value.replace(/\D/g, '')
    value = value.replace(/(\d{2})(\d)/, "($1) $2")
    value = value.replace(/(\d)(\d{4})$/, "$1-$2")
    return value
}

function validacaoEmail_transp(field) {

    //console.log(field);
    usuario = field.value.substring(0, field.value.indexOf("@"));
    dominio = field.value.substring(field.value.indexOf("@") + 1, field.value.length);

    if ((usuario.length >= 1) &&
        (dominio.length >= 3) &&
        (usuario.search("@") == -1) &&
        (dominio.search("@") == -1) &&
        (usuario.search(" ") == -1) &&
        (dominio.search(" ") == -1) &&
        (dominio.search(".") != -1) &&
        (dominio.indexOf(".") >= 1) &&
        (dominio.lastIndexOf(".") < dominio.length - 1)) {
        document.getElementById("msgemail").innerHTML = "E-mail válido";
        console.log("E-mail valido");
    } else {
        document.getElementById("msgemail").innerHTML = "<font color='red'>E-mail inválido </font>";
        console.log("E-mail invalido");
    }
}


function ModuloTp_Pessoa_transp(id) {

    console.log('aqui');

    if (id == '1') {

        $('#validationCPF').val("");
        $('#div_cpf').show();
        $('#div_cnpj').hide();

    } else if (id == '2') {

        $('#validationCNPJ').val("");
        $('#div_cpf').hide();
        $('#div_cnpj').show();

    } else {

        $('#validationCPF').val("");
        $('#validationCNPJ').val("");
        console.log('ultimo esle');

    }
}

function handleInput_transp(e) {
    var ss = e.target.selectionStart;
    var se = e.target.selectionEnd;
    e.target.value = e.target.value.toUpperCase();
    e.target.selectionStart = ss;
    e.target.selectionEnd = se;
}


function cad_Transportadora(element) {

    // Captura os valores dos campos   
    var validationNomeTransp = $("#validationNomeTransp").val();
    var validationFantasiaTransp = $("#validationFantasiaTransp").val();
    var validationTipo_pessoaTransp = $("#validationTipo_pessoaTransp").val();
    var validationCPFTransp = $("#validationCPFTransp").val();
    var validationCNPJTransp = $("#validationCNPJTransp").val();
    var validationContribuinteTransp = $("#validationContribuinteTransp").val();
    var validationIETransp = $("#validationIETransp").val();
    var validationRGTransp = $("#validationRGTransp").val();
    var validationOETransp = $("#validationOETransp").val();
    var validationCepTransp = $("#validationCepTransp").val();
    var validationEndTransp = $("#validationEndTransp").val();
    var validationNumTransp = $("#validationNumTransp").val();
    var validationBairroTransp = $("#validationBairroTransp").val();
    var validationUFTransp = $("#validationUFTransp").val();
    var validationCidTransp = $("#validationCidTransp").val();
    var validationComplTransp = $("#validationComplTransp").val();
    var validationdistritoTransp = $("#validationdistritoTransp").val();
    var validationInfoCTransp = $("#validationInfoCTransp").val();
    var validationTelTransp = $("#validationTelTransp").val();
    var validationCelTransp = $("#validationCelTransp").val();
    var validationEmailTransp = $("#validationEmailTransp").val();
    var validationNomeAdTransp = $("#validationNomeAdTransp").val();
    var validationEmailAdTransp = $("#validationEmailAdTransp").val();
    var validationCelAdTransp = $("#validationCelAdTransp").val();
    var validationCelAdTransp = $("#validationCelAdTransp").val();
    var validationObsTransp = $("#validationObsTransp").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#transp_form');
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
            formData.append('validationNomeTransp', validationNomeTransp);
            formData.append('validationFantasiaTransp', validationFantasiaTransp);
            formData.append('validationTipo_pessoaTransp', validationTipo_pessoaTransp);
            formData.append('validationCPFTransp', validationCPFTransp);
            formData.append('validationCNPJTransp', validationCNPJTransp);
            formData.append('validationContribuinteTransp', validationContribuinteTransp);
            formData.append('validationIETransp', validationIETransp);
            formData.append('validationRGTransp', validationRGTransp);
            formData.append('validationOETransp', validationOETransp);
            formData.append('validationCepTransp', validationCepTransp);
            formData.append('validationEndTransp', validationEndTransp);
            formData.append('validationNumTransp', validationNumTransp);
            formData.append('validationBairroTransp', validationBairroTransp);
            formData.append('validationUFTransp', validationUFTransp);
            formData.append('validationCidTransp', validationCidTransp);
            formData.append('validationComplTransp', validationComplTransp);
            formData.append('validationdistritoTransp', validationdistritoTransp);
            formData.append('validationInfoCTransp', validationInfoCTransp);
            formData.append('validationTelTransp', validationTelTransp);
            formData.append('validationCelTransp', validationCelTransp);
            formData.append('validationEmailTransp', validationEmailTransp);
            formData.append('validationNomeAdTransp', validationNomeAdTransp);
            formData.append('validationEmailAdTransp', validationEmailAdTransp);
            formData.append('validationCelAdTransp', validationCelAdTransp);
            formData.append('validationObsTransp', validationObsTransp);

            // Adiciona imagem manualmente
            /*var contrato_pdv = $('#contrato_pdv')[0].files[0];
            if (contrato_pdv) {
                formData.append('contrato_pdv', contrato_pdv);
            }*/


            $.ajax({
                type: "POST",
                url: "create_transportadora",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Transportadora Inserida com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarTransp();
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

function EditTransp(element) {

    //alert("edit");

    // Captura os valores dos campos
    var idTransp = $("#idTransp").val();
    var id_endTransp = $("#id_endTransp").val();
    var id_cont_fornTransp = $("#id_cont_fornTransp").val();
    var id_cont_ad_fornTransp = $("#id_cont_ad_fornTransp").val();
    var validationNomeTransp = $("#validationNomeTransp").val();
    var validationFantasiaTransp = $("#validationFantasiaTransp").val();
    var validationTipo_pessoaTransp = $("#validationTipo_pessoaTransp").val();
    var validationCPFTransp = $("#validationCPFTransp").val();
    var validationCNPJTransp = $("#validationCNPJTransp").val();
    var validationContribuinteTransp = $("#validationContribuinteTransp").val();
    var validationIETransp = $("#validationIETransp").val();
    var validationRGTransp = $("#validationRGTransp").val();
    var validationOETransp = $("#validationOETransp").val();
    var validationCepTransp = $("#validationCepTransp").val();
    var validationEndTransp = $("#validationEndTransp").val();
    var validationNumTransp = $("#validationNumTransp").val();
    var validationBairroTransp = $("#validationBairroTransp").val();
    var validationUFTransp = $("#validationUFTransp").val();
    var validationCidTransp = $("#validationCidTransp").val();
    var validationComplTransp = $("#validationComplTransp").val();
    var validationdistritoTransp = $("#validationdistritoTransp").val();
    var validationInfoCTransp = $("#validationInfoCTransp").val();
    var validationTelTransp = $("#validationTelTransp").val();
    var validationCelTransp = $("#validationCelTransp").val();
    var validationEmailTransp = $("#validationEmailTransp").val();
    var validationNomeAdTransp = $("#validationNomeAdTransp").val();
    var validationEmailAdTransp = $("#validationEmailAdTransp").val();
    var validationCelAdTransp = $("#validationCelAdTransp").val();
    var validationCelAdTransp = $("#validationCelAdTransp").val();
    var validationObsTransp = $("#validationObsTransp").val();
    var csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Validação de formulário
    const form = $('#formeditransp');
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
            formData.append('idTransp', idTransp);
            formData.append('id_endTransp', id_endTransp);
            formData.append('id_cont_fornTransp', id_cont_fornTransp);
            formData.append('id_cont_ad_fornTransp', id_cont_ad_fornTransp);
            formData.append('_token', csrfToken);
            formData.append('validationNomeTransp', validationNomeTransp);
            formData.append('validationFantasiaTransp', validationFantasiaTransp);
            formData.append('validationTipo_pessoaTransp', validationTipo_pessoaTransp);
            formData.append('validationCPFTransp', validationCPFTransp);
            formData.append('validationCNPJTransp', validationCNPJTransp);
            formData.append('validationContribuinteTransp', validationContribuinteTransp);
            formData.append('validationIETransp', validationIETransp);
            formData.append('validationRGTransp', validationRGTransp);
            formData.append('validationOETransp', validationOETransp);
            formData.append('validationCepTransp', validationCepTransp);
            formData.append('validationEndTransp', validationEndTransp);
            formData.append('validationNumTransp', validationNumTransp);
            formData.append('validationBairroTransp', validationBairroTransp);
            formData.append('validationUFTransp', validationUFTransp);
            formData.append('validationCidTransp', validationCidTransp);
            formData.append('validationComplTransp', validationComplTransp);
            formData.append('validationdistritoTransp', validationdistritoTransp);
            formData.append('validationInfoCTransp', validationInfoCTransp);
            formData.append('validationTelTransp', validationTelTransp);
            formData.append('validationCelTransp', validationCelTransp);
            formData.append('validationEmailTransp', validationEmailTransp);
            formData.append('validationNomeAdTransp', validationNomeAdTransp);
            formData.append('validationEmailAdTransp', validationEmailAdTransp);
            formData.append('validationCelAdTransp', validationCelAdTransp);
            formData.append('validationObsTransp', validationObsTransp);

            $.ajax({
                type: "POST",
                url: "update_transportadora",
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                data: formData,
                processData: false,
                contentType: false,
                success: function (data) {
                    Swal.fire({
                        title: "Sucesso!",
                        text: "Transportadora atualizado com sucesso!",
                        icon: "success",
                        timer: 1000,
                        showConfirmButton: false
                    }).then(() => {
                        VoltarTransp();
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

function selecionaUfCidTransp(callback) {
    var uf = $("#validationUFTransp").val();
    var cidade = $("#validationCidTransp").val();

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
                var selectbox = $('#validationCidTransp');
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

function AcessarEditTransp(element) {

    // alert("readonly");

    $("#validationNomeTransp").prop('readonly', false);
    $("#validationFantasiaTransp").prop('readonly', false);
    $("#validationTipo_pessoaTransp").prop('disabled', false);
    $("#validationCPFTransp").prop('readonly', false);
    $("#validationCNPJTransp").prop('readonly', false);
    $("#validationContribuinteTransp").prop('disabled', false);
    $("#validationIETransp").prop('readonly', false);
    $("#validationRGTransp").prop('readonly', false);
    $("#validationOETransp").prop('readonly', false);
    $("#validationCepTransp").prop('readonly', false);
    $("#validationEndTransp").prop('readonly', false);
    $("#validationNumTransp").prop('readonly', false);
    $("#validationBairroTransp").prop('readonly', false);
    $("#validationUFTransp").prop('disabled', false);
    $("#validationCidTransp").prop('disabled', false);
    $("#validationComplTransp").prop('readonly', false);
    $("#validationdistritoTransp").prop('readonly', false);
    $("#validationInfoCTransp").prop('readonly', false);
    $("#validationTelTransp").prop('readonly', false);
    $("#validationCelTransp").prop('readonly', false);
    $("#validationEmailTransp").prop('readonly', false);
    $("#validationNomeAdTransp").prop('readonly', false);
    $("#validationEmailAdTransp").prop('readonly', false);
    $("#validationCelAdTransp").prop('readonly', false);
    $("#validationObsTransp").prop('readonly', false);

    $("#textoTituloViewTransp").remove();
    $("#textoTituloEditTransp").append('Editar - Transportadora');

    document.getElementById('btn_alterar_transp').style.display = 'none';
    document.getElementById('btn_cadastrar_transp').style.display = '';
}

