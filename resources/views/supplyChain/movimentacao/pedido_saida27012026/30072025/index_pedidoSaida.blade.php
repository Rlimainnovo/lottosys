<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card p-3">
                    <div class="common-space project-tabs">
                        <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-id='0'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-home"
                                    aria-selected="true"><i class="fa-solid fa-bullseye"></i>Todos</a></li>
                            <li class="nav-item"><a class="nav-link" id="progress-top-tab" data-id='1'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-progress"
                                    aria-selected="false"><i class="fa-solid fa-bars-progress"></i>Em Aberto</a></li>
                            <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-id='2'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Aprovados</a></li>
                            <li class="nav-item"><a class="nav-link" id="producao-top-tab" data-id='3'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-producao"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Produção</a></li>
                            <li class="nav-item"><a class="nav-link" id="produtos-top-tab" data-id='4'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-produtos"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Produtos
                                    Acabados</a></li>
                            <li class="nav-item"><a class="nav-link" id="faturado-top-tab" data-id='5'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-faturado"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Faturados</a></li>
                            <li class="nav-item"><a class="nav-link" id="logistica-top-tab" data-id='6'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-logistica"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Logística</a></li>
                            <li class="nav-item"><a class="nav-link" id="entregue-top-tab" data-id='7'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-entregue"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Entregue</a></li>
                            <li class="nav-item"><a class="nav-link" id="cancel-top-tab" data-id='8'
                                    data-bs-toggle="tab" href="#" role="tab" aria-controls="top-cancel"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Cancelado</a></li>
                        </ul><a class="btn btn-primary f-w-500" id="btn_grupo_bens"
                            onclick="CadPedidosSaida();">Incluir Pedido Saída</a>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-body projects-wrapper">
                        <div class="tab-pane fade show active" id="top-home" role="tabpanel"
                            aria-labelledby="top-home-tab">
                            <table class="table" id="pedidoSaida">
                                <thead>
                                    <tr>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Pedido</span>
                                        </th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">SKU</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Descrição</span>
                                        </th>
                                        <th style="text-align: left;"><span
                                                class="c-o-light f-w-600">Solicitante</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">C.C
                                                Agrupado</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Valor
                                                Unidade</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Qtd</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Valor Total
                                                Produtos</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">NCM</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Total
                                                Tributos</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Total
                                                Pedido</span></th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Status</span>
                                        </th>
                                        <th style="text-align: left;"><span class="c-o-light f-w-600">Ações</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="main-task-wrapper"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalVerificaEstoque" tabindex="-1" aria-labelledby="modalVerificaEstoqueLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalVerificaEstoqueLabel">Verificação de Estoque</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div id="conteudoModalEstoque"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalChecklistProducao" tabindex="-1" aria-labelledby="modalChecklistProducaoLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Checklist de Produção</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div id="conteudoChecklistProducao"></div>
            </div>
            <div class="modal-footer">
                <button id="salvarChecklistProducao" type="button" class="btn btn-primary" onclick="salvarChecklistProducao()">
                    💾 Salvar Checklist de Produção
                </button>
            </div>
        </div>
    </div>
</div>


<script>
    $(document).ready(function() {
        $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {

            // Verifica se já existe o DataTable
            if ($.fn.DataTable.isDataTable('#pedidoSaida')) {
                var table = $('#pedidoSaida').DataTable();
                table.clear().destroy();
            }

            const $tab = $(e.target);
            const dataId = $tab.data('id');

            //alert("ID da aba clicada: " + dataId);

            $.ajax({
                type: 'GET',
                url: 'detalhes_pedidosaida',
                data: {
                    dataId: dataId
                },
                success: function(result) {

                    var newData = $.map(result.pedidos_saida, function(el) {
                        return el;
                    });

                    console.log('Dados recebidos:', newData);

                    var groupColumn = 0;

                    var table = $('#pedidoSaida').DataTable({
                        data: newData,
                        columnDefs: [{
                            visible: false,
                            targets: groupColumn,
                            className: 'dt-body-left'
                        }],
                        columns: [{
                                data: "ped_id_saida"
                            }, // 0
                            {
                                data: "prod_sku"
                            }, // 1
                            {
                                data: "prod_nome_descricao"
                            }, // 2
                            {
                                data: "nome"
                            }, // 3
                            {
                                data: "cc_nome_centro_custo"
                            }, // 4
                            {
                                data: "pds_det_vlr_uni"
                            }, // 5
                            {
                                data: "pds_det_quantidade"
                            }, // 6
                            {
                                data: "pds_det_valor_tot_prod"
                            }, // 7
                            {
                                data: "prod_ncm"
                            }, // 8
                            {
                                data: "saida_valor_total_tributos"
                            }, // 9
                            {
                                data: "ped_valor_total_pedido"
                            }, // 10
                            {
                                data: "ped_status"
                            }, // 11
                            {
                                data: null,
                                createdCell: function(td, cellData, rowData,
                                    row, col) {
                                    let acoes = `
                                            <div class="common-align gap-2 justify-content-start">
                                                <a href="javascript:void(0)"
                                                    class="link-editar-pedido"
                                                    data-id="${rowData.ped_id_saida}">
                                                    <i class="fa-solid fa-eye"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-placement="top"
                                                        title="Visualizar/Editar"
                                                        style="font-size:20px;"></i>
                                                </a>
                                        `;

                                    if (rowData.ped_status !== '2') {
                                        acoes += `
                                            <a href="javascript:void(0)"
                                                class="link-verificar-estoque"
                                                data-id="${rowData.ped_id_saida}"
                                                onclick="verificarEstoquePedido(${rowData.ped_id_saida})">
                                                <i class="fa-solid fa-warehouse"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    title="Verificar Estoque"
                                                    style="font-size:20px; color: #0d6efd;"></i>
                                            </a>
                                        `;
                                    } else {
                                        acoes += `
                                            <a href="javascript:void(0)"
                                                class="link-checklist-producao"
                                                data-id="${rowData.ped_id_saida}">
                                                <i class="fa-solid fa-clipboard-check"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top"
                                                    title="Enviar para Produção"
                                                    style="font-size:20px; color: green;" onclick="abrirChecklistProducao(${rowData.ped_id_saida})"></i>
                                            </a>
                                        `;
                                    }

                                    acoes += `</div>`;
                                    $(td).html(acoes);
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
                        autoWidth: false,

                        // Para DataTables 1.x:
                        dom: 'Bfrtip',
                        buttons: [{
                                extend: "csv",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Pedidos',
                                exportOptions: {
                                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10,
                                        11
                                    ]
                                }
                            },
                            {
                                extend: "excel",
                                className: "btn btn-outline-primary",
                                title: 'Relatorio Pedidos',
                                exportOptions: {
                                    columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10,
                                        11
                                    ]
                                }
                            }
                        ],

                        drawCallback: function(settings) {
                            var api = this.api();
                            var rows = api.rows({
                                page: "current"
                            }).nodes();
                            var last = null;

                            api.column(groupColumn, {
                                page: "current"
                            }).data().each(function(group, i) {
                                if (last !== group) {
                                    $(rows).eq(i).before(
                                        '<tr class="group" style="background-color: #a7a7af59;"><td colspan="13">' +
                                        group + "</td></tr>"
                                    );
                                    last = group;
                                }
                            });
                        }
                    });

                    // Clique na linha de agrupamento para inverter a ordenação
                    $("#pedidoSaida tbody").on("click", "tr.group", function() {
                        var currentOrder = table.order()[0];
                        if (currentOrder[0] === groupColumn && currentOrder[1] ===
                            "asc") {
                            table.order([groupColumn, "desc"]).draw();
                        } else {
                            table.order([groupColumn, "asc"]).draw();
                        }
                    });
                },
                error: function(xhr, status, error) {
                    console.error("Erro na requisição:", error);
                    alert("Erro ao carregar os dados da tabela.");
                }
            });
        });

        // Dispara aba ativa ao carregar a página
        $('a[data-bs-toggle="tab"].active').trigger('shown.bs.tab');
    });


    function verificarEstoquePedido(pedidoId) {
        $.ajax({
            url: `verificar-estoque-pedido/${pedidoId}`,
            type: 'GET',
            dataType: 'json',
            success: function(dados) {
                let html = '';
                let agrupado = {};
                let podeAprovar = true;

                // Agrupa por terminal
                dados.forEach(item => {
                    if (!agrupado[item.terminal_nome]) {
                        agrupado[item.terminal_nome] = {
                            quantidade: item.det_quantidade,
                            componentes: []
                        };
                    }
                    agrupado[item.terminal_nome].componentes.push(item);
                });

                // Geração de conteúdo
                for (const terminal in agrupado) {
                    const grupo = agrupado[terminal];
                    html +=
                        `<h5 class="mt-3">Terminal: <strong>${terminal}</strong> | Quantidade Solicitada: <strong>${grupo.quantidade}</strong></h5>`;
                    html += '<table class="table table-bordered table-sm">';
                    html +=
                        '<thead><tr><th>Componente</th><th>Necessário</th><th>Estoque</th><th>Status</th></tr></thead><tbody>';

                    grupo.componentes.forEach(comp => {
                        const statusOk = comp.qtd_estoque >= comp.qtd_necessaria;
                        if (!statusOk) podeAprovar = false;

                        html += `<tr>
            <td>${comp.nome_componente}</td>
            <td>${comp.qtd_necessaria}</td>
            <td>${comp.qtd_estoque}</td>
            <td style="color: ${statusOk ? 'green' : 'red'}">${statusOk ? 'OK' : 'Falta'}</td>
          </tr>`;
                    });

                    html += '</tbody></table>';
                }

                if (podeAprovar) {
                    html += `
          <div class="text-end mt-3">
            <button class="btn btn-success" onclick="aprovarPedido(${pedidoId})">
              ✅ Aprovar Pedido e Reservar Componentes
            </button>
          </div>
        `;
                }

                $('#conteudoModalEstoque').html(html);
                $('#modalVerificaEstoque').modal('show');
            },
            error: function(xhr) {
                alert("Erro na verificação de estoque.");
                console.error(xhr.responseText);
            }
        });
    }

    function aprovarPedido(pedidoId) {
        if (!confirm("Deseja aprovar este pedido e reservar os componentes?")) return;

        $.ajax({
            url: `aprovar-pedido/${pedidoId}`,
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function() {
                alert("Pedido aprovado e componentes reservados com sucesso!");
                location.reload();
            },
            error: function() {
                alert("Erro ao aprovar pedido.");
            }
        });
    }

    function abrirChecklistProducao(pedidoId) {
        $.ajax({
            url: `checklist-producao/${pedidoId}`,
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                let html = `
        <table class="table table-bordered">
          <thead>
            <tr>
              <th>Código</th>
              <th>Material</th>
              <th>Esperado</th>
              <th>Tipo</th>
              <th>Consumido</th>
              <th>Separado Produção</th>
              <th>Check Produzido</th>
              <th>Double Check</th>
            </tr>
          </thead>
          <tbody>
      `;

                data.forEach(item => {
                    html += `
          <tr>
            <td>${item.codigo}</td>
            <td>${item.material}</td>
            <td>${item.qtd_esperada}</td>
            <td>${item.tipo}</td>
            <td>${item.qtd_consumida}</td>
            <td><input type="checkbox" /></td>
            <td><input type="checkbox" /></td>
            <td><input type="checkbox" /></td>
          </tr>
        `;
                });

                html += `</tbody></table>`;
                $('#conteudoChecklistProducao').html(html);
                $('#modalChecklistProducao').modal('show');
            },
            error: function() {
                alert("Erro ao carregar checklist.");
            }
        });
    }

    function salvarChecklistProducao() {
  const pedidoId = $('#modalChecklistProducao').data('pedido-id');

  // Aqui você pode coletar valores dos inputs/checks caso tenha
  // Exemplo: const status = $('#status_check_' + compId).val();

  $.ajax({
    url: '/salvar-checklist/' + pedidoId,
    method: 'POST',
    data: {
      _token: $('meta[name="csrf-token"]').attr('content'),
      // outros dados, se houver
    },
    success: function(response) {
      alert('Checklist salvo com sucesso!');
      $('#modalChecklistProducao').modal('hide');
    },
    error: function(xhr) {
      console.error(xhr.responseText);
      alert('Erro ao salvar checklist.');
    }
  });
}
</script>
