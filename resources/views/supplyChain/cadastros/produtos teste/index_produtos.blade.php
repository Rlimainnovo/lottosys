<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">

                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Materiais e Produtos</h5>
                        <a class="btn btn-primary f-w-500" id="btn_cad_prod" href="{{ route('produtos.cad') }}">Incluir Produtos</a>
                    </div>

                    <div class="card-body">
                        {{-- filtros (opcional). Deixe aqui inputs/selects se quiser --}}
                        <div class="top-body mb-3">
                            <div class="row g-2">
                                {{-- exemplo:
                <div class="col-md-3">
                  <input type="text" class="form-control" placeholder="Buscar por SKU/nome…" id="filtro_q">
                </div>
                --}}
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="produtos" class="table table-striped table-hover align-middle w-100">
                                <thead class="table-light">
                                    <tr>
                                        <th>ID</th>
                                        <th>SKU</th>
                                        <th>Descrição</th>
                                        <th>Apelido</th>
                                        <th>Unid.</th>
                                        <th class="text-end">Preço</th>
                                        <th class="text-end">Estoque Físico</th>
                                        <th class="text-end">Reservado</th>
                                        <th class="text-end">Disponível</th>
                                        <th class="text-center">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($produtos as $p)
                                        <tr>
                                            <td>{{ $p->id }}</td>
                                            <td>{{ $p->sku }}</td>
                                            <td>{{ $p->nome_descricao }}</td>
                                            <td>{{ $p->apelido }}</td>
                                            <td>{{ $p->unidade }}</td>
                                            <td class="text-end">
                                                {{ is_numeric($p->preco) ? number_format($p->preco, 2, ',', '.') : $p->preco }}
                                            </td>
                                            <td class="text-end">{{ $p->estoque_fisico }}</td>
                                            <td class="text-end">{{ $p->estoque_reservado }}</td>
                                            <td class="text-end fw-semibold">{{ $p->estoque_disponivel }}</td>

                                            <td class="text-center">
                                                <a href="{{ route('produtos.view', $p->id) }}"
                                                    class="btn btn-sm btn-info btn-view-prod" data-pjax>
                                                    <i class="fa fa-eye"></i>
                                                </a>
                                                <a href="{{ route('produtos.edit', $p->id) }}"
                                                    class="btn btn-sm btn-warning btn-edit-prod" data-pjax>
                                                    <i class="fa fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger btn-delete-prod"
                                                    data-url="{{ route('produtos.delete', $p->id) }}">
                                                    <i class="fa fa-trash"></i>
                                                </button>

                                                {{-- 
                          Se estiver usando os nomes antigos de rota, troque por:
                          data-url="{{ route('supplychain.delete_produtos', ['id' => $p->id]) }}"
                          href="{{ route('supplychain.view_produtos', ['id' => $p->id]) }}"
                          href="{{ route('supplychain.edit_produtos', ['id' => $p->id]) }}"
                        --}}
                                            </td>

                                            {{-- Caso precise carregar campos “ocultos” para usar em modal/edição rápida, pode mantê-los como colunas escondidas:
                      <td style="display:none;">{{ $p->ncm }}</td>
                      <td style="display:none;">{{ $p->cest }}</td>
                      <td style="display:none;">{{ $p->ean }}</td>
                      --}}
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                    </div> <!-- /card-body -->
                </div> <!-- /card -->
            </div>
        </div>
    </div>
</div>
