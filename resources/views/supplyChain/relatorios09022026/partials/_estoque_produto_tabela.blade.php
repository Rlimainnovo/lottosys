{{-- resources/views/estoque/relatorios/partials/_estoque_produto_tabela.blade.php --}}

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted">
        @if (count($rows))
            Mostrando <strong>{{ count($rows) }}</strong> produtos com movimentação.
        @else
            Nenhum produto com movimentação no período selecionado.
        @endif
    </div>

    {{-- Aqui o DataTables Buttons vai injetar os botões Excel / CSV --}}
    <div id="tb-estoque-prod-toolbar" class="d-flex gap-2"></div>
</div>

<div class="table-responsive">
    <table id="tb-estoque-prod" class="table table-sm table-hover align-middle rel-estoque-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Produto</th>
                <th>Entradas</th>
                <th>Saídas</th>
                <th>Disponível</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $r->sku }}</td>
                    <td>{{ $r->produto_nome }}</td>
                    <td class="text-success fw-bold">
                        {{ number_format($r->entradas, 0, ',', '.') }}
                    </td>
                    <td class="text-danger fw-bold">
                        {{ number_format($r->saidas, 0, ',', '.') }}
                    </td>
                    <td class="fw-bold {{ $r->disponivel > 0 ? 'text-primary' : 'text-danger' }}">
                        {{ number_format($r->disponivel, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-muted py-4">
                        Nenhum registro encontrado.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
