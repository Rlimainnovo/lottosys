{{-- resources/views/supplyChain/relatorios/partials/_estoque_produto_tabela.blade.php --}}

{{--
    ⚠️  Esta partial é renderizada em dois contextos:
        1) Diretamente na view completa (estoque_produto.blade.php) — sem AJAX
        2) Retornada via AJAX quando o usuário filtra — modo partial

    Em ambos os casos o DataTables é iniciado pelo rel_estoque.js (initTabelaProduto).
    NÃO use paginação server-side aqui; o DT cuida de tudo client-side.
--}}

<div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">

    <div class="small text-muted">
        @if ($rows->isNotEmpty())
            Mostrando <strong>{{ $rows->count() }}</strong>
            produto{{ $rows->count() !== 1 ? 's' : '' }} com estoque.
        @else
            Nenhum produto com estoque no período selecionado.
        @endif
    </div>

    {{--
        Toolbar onde o DT vai injetar os botões Excel / CSV.
        O JS faz: dt.buttons().container().appendTo('#tb-estoque-prod-toolbar')
    --}}
    <div id="tb-estoque-prod-toolbar"></div>

</div>

<div class="table-responsive">
    <table id="tb-estoque-prod"
           class="table table-sm table-hover align-middle w-100">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Produto</th>
                <th class="text-end">Entradas</th>
                <th class="text-end">Saídas</th>
                <th class="text-end">Disponível</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="text-nowrap">{{ $r->sku }}</td>
                    <td>{{ $r->produto_nome }}</td>

                    <td class="text-end text-success fw-bold">
                        {{ number_format($r->entradas, 0, ',', '.') }}
                    </td>

                    <td class="text-end text-danger fw-bold">
                        {{ number_format($r->saidas, 0, ',', '.') }}
                    </td>

                    <td class="text-end fw-bold {{ $r->disponivel > 0 ? 'text-primary' : 'text-danger' }}">
                        {{ number_format($r->disponivel, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        Nenhum registro encontrado.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>