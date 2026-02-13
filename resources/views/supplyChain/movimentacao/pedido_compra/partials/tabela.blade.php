<div class="product-report">
    <div class="recent-table table-responsive custom-scrollbar">
        <table class="table table-bordered table-hover align-middle text-dark">
            <thead>
                <tr>
                    <th>Nº Pedido</th>
                    <th>Fornecedor</th>
                    <th>Data</th>
                    <th>Total Produtos</th>
                    <th>Total Tributos</th>
                    <th>Total Pedido</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pedidos as $ped)
                    <tr>
                        <td>{{ $ped->ped_id }}</td>
                        <td>{{ $ped->fornecedor_nome }}</td>
                        <td>{{ \Carbon\Carbon::parse($ped->ped_data)->format('d/m/Y') }}</td>
                        <td>R$ {{ number_format($ped->valor_total_produtos, 2, ',', '.') }}</td>
                        <td>R$ {{ number_format($ped->valor_total_tributos, 2, ',', '.') }}</td>
                        <td>R$ {{ number_format($ped->valor_total_pedido, 2, ',', '.') }}</td>
                        <td>{{ $ped->ped_status }}</td>
                        <td>
                            <a href="javascript:void(0)" class="link-editar-pedido" data-id="{{ $ped->ped_id }}">
                                <i class="fa-solid fa-eye" title="Visualizar"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted">Nenhum pedido encontrado</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>


