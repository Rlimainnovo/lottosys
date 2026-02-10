{{-- resources/views/estoque/relatorios/partials/_estoque_produto_tabela.blade.php --}}

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted">
        @if ($rows->count())
            Mostrando <strong>{{ $rows->firstItem() }}</strong> a <strong>{{ $rows->lastItem() }}</strong>
            de <strong>{{ $rows->total() }}</strong> produtos com movimentação.
        @else
            Nenhum produto com movimentação no período selecionado.
        @endif
    </div>

    {{-- Aqui o DataTables Buttons vai injetar os botões Excel / CSV --}}
    <div class="d-flex gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn btn-sm btn-outline-success js-export-relatorio">
            <i class="fa-regular fa-file-excel me-1"></i> Excel
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-sm btn-outline-primary js-export-relatorio">
            <i class="fa-solid fa-file-csv me-1"></i> CSV
        </a>
    </div>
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

@if ($rows->hasPages())
    <div class="d-flex justify-content-end mt-3">
        {{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}
    </div>
@endif