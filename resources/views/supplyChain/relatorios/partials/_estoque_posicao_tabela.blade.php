<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted">
        @if (count($rows))
            Mostrando <strong>{{ count($rows) }}</strong> posições com estoque.
            <span class="ms-2 text-muted fst-italic" style="font-size: 0.85em;">
                (Mov. Entrada = E + TE | Mov. Saída = TS + S)
            </span>
        @else
            Nenhuma posição com estoque no período selecionado.
        @endif
    </div>

    <div id="tb-estoque-pos-toolbar" class="d-flex gap-2"></div>
</div>

<div class="table-responsive">
    <table id="tb-estoque-pos" class="table table-sm table-hover align-middle rel-estoque-table">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Produto</th>
                <th>Depósito</th>
                <th>Galpão</th>
                <th>Local</th>
                <th title="Entradas + Transfers Entrada (E + TE)">Mov. Entrada</th>
                <th title="Transfers Saída + Saídas Diretas (TS + S)">Mov. Saída</th>
                <th>Disponível</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($rows as $r)
                @php
                    $movEntrada = ($r->entradas ?? 0) + ($r->transfers_entrada ?? 0);
                    $movSaida = ($r->transfers_saida ?? 0) + ($r->saidas ?? 0);
                @endphp

                <tr>
                    <td>{{ $r->sku }}</td>
                    <td>{{ $r->produto_nome }}</td>
                    <td>{{ $r->deposito }}</td>
                    <td>{{ $r->galpao }}</td>
                    <td>
                        @if ($r->local_rua && $r->local)
                            Rua: {{ $r->local_rua }} / Local: {{ $r->local }}
                        @elseif($r->local_rua)
                            Rua: {{ $r->local_rua }}
                        @elseif($r->local)
                            Local: {{ $r->local }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-success fw-bold">{{ number_format($movEntrada, 0, ',', '.') }}</td>
                    <td class="text-danger fw-bold">{{ number_format($movSaida, 0, ',', '.') }}</td>
                    <td class="fw-bold {{ $r->disponivel > 0 ? 'text-primary' : 'text-danger' }}">
                        {{ number_format($r->disponivel, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
