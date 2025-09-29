<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card p-3">
                    <div class="common-space project-tabs">
                        <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
                            <li class="nav-item"><a class="nav-link active" id="top-home-tab" data-bs-toggle="tab"
                                    href="#top-home" role="tab" aria-controls="top-home" aria-selected="true"><i
                                        class="fa-solid fa-bullseye"></i>Todos</a></li>
                            <li class="nav-item"><a class="nav-link" id="progress-top-tab" data-bs-toggle="tab"
                                    href="#top-progress" role="tab" aria-controls="top-progress"
                                    aria-selected="false"><i class="fa-solid fa-bars-progress"></i>Em Aberto</a></li>
                            <li class="nav-item"><a class="nav-link" id="pending-top-tab" data-bs-toggle="tab"
                                    href="#top-pending" role="tab" aria-controls="top-pending"
                                    aria-selected="false"><i class="fa-regular fa-hourglass-half"></i>Pendente</a></li>
                            <li class="nav-item"><a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                                    href="#top-completed" role="tab" aria-controls="top-completed"
                                    aria-selected="false"><i class="fa-solid fa-circle-check"></i>Aprovado</a></li>
                        </ul> <a class="btn btn-primary f-w-500" id="btn_grupo_bens"
                            onclick="CadPedidosCompra();">Incluir Pedido Compra</a>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-body projects-wrapper">
                        <div class="tab-content" id="top-tabContent">
                        <div class="tab-content mt-3" id="top-tabContent">
                            <div class="tab-pane fade show active" id="top-home" role="tabpanel" aria-labelledby="top-home-tab"></div>
                            <div class="tab-pane fade" id="top-progress" role="tabpanel" aria-labelledby="progress-top-tab"></div>
                            <div class="tab-pane fade" id="top-pending" role="tabpanel" aria-labelledby="pending-top-tab"></div>
                            <div class="tab-pane fade" id="top-completed" role="tabpanel" aria-labelledby="completed-top-tab"></div>
                        </div>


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
                                                    @foreach ($pedidos as $ped)
                                                        <tr>
                                                            <td>N° Pedido: {{ $ped->ped_id }}
                                                            </td>
                                                            <td>{{ $ped->prod_sku }}</td>
                                                            <td>{{ $ped->prod_nome_descricao }}</td>
                                                            <td>{{ $ped->prod_ncm }}</td>
                                                            <td></td>
                                                            <td>{{ $ped->centro_custo_codigo }} -
                                                                {{ $ped->cc_nome_centro_custo }}</td>
                                                            <td></td>
                                                            <td>{{ $ped->pdc_det_vlr_uni }}</td>
                                                            <td>{{ $ped->pdc_det_quantidade }}</td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td></td>
                                                            <td>R${{ $ped->ped_valor_total_tributos }}</td>
                                                            <td>R${{ $ped->ped_valor_total_produtos }}</td>
                                                            <td>R${{ $ped->ped_valor_total_pedido }}</td>
                                                            @if ($ped->ped_status == '1')
                                                                <td>Em Aberto</td>
                                                            @endif
                                                            <td class="icons-box-2 ps-0">
                                                                <div class="common-align gap-2 justify-content-start">
                                                                    <a href="javascript:void(0)"
                                                                        class="link-editar-pedido"
                                                                        data-id="{{ $ped->ped_id }}"><i
                                                                            data-bs-toggle="tooltip"
                                                                            data-bs-placement="top" title="Visualizar"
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
                                                                            <a class="dropdown-item" href="#"
                                                                                style="color: #000;">Aprovado</a>
                                                                            <a class="dropdown-item" href="#"
                                                                                style="color: #000;">Em Andamento</a>
                                                                            <a class="dropdown-item" href="#"
                                                                                style="color: #000;">Cancelado</a>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div> -->


                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    
    const tabUrls = {
        "#top-home": "/ajax/pedidos/todos",
        "#top-progress": "/ajax/pedidos/aberto",
        "#top-pending": "/ajax/pedidos/pendente",
        "#top-completed": "/ajax/pedidos/aprovado"
    };

    
    function loadTabContent(tabId, url) {
        $(tabId).html('<div class="p-3 text-center">Carregando...</div>');
        $.get(url, function (data) {
            $(tabId).html(data);
        }).fail(function () {
            $(tabId).html('<div class="p-3 text-danger">Erro ao carregar conteúdo.</div>');
        });
    }

    // Evento ao trocar de aba
    $('a[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        const tabId = $(e.target).attr('href'); // tipo "#top-progress"
        if ($(tabId).is(':empty')) {
            loadTabContent(tabId, tabUrls[tabId]);
        }
    });

    // Carrega o conteúdo da aba ativa inicialmente
    loadTabContent("#top-home", tabUrls["#top-home"]);
});
</script>