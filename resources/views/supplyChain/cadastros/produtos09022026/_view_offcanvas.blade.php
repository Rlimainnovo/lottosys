{{-- resources/views/supplychain/produtos/_view_offcanvas.blade.php --}}
<div class="prod-view">

    {{-- HEADER --}}
    <div class="p-3 border-bottom d-flex align-items-center gap-3">
        <div class="rounded bg-light d-flex align-items-center justify-content-center"
            style="width:56px;height:56px; background-color: #003689bf!important;">
            <i class="fa-solid fa-box fs-4"></i>
        </div>

        <div class="flex-grow-1">
            <div class="fw-semibold text-truncate" title="{{ $produto->nome_descricao ?? '' }}">
                {{ $produto->nome_descricao ?? '—' }}
            </div>
            <div class="small text-muted">
                SKU: {{ $produto->sku ?? '—' }}
                @if (!empty($produto->ncm_label))
                    • NCM: {{ $produto->ncm_label }} {{-- Ex.: 3926.90.90 - Outras obras de plástico --}}
                @endif
                @if (isset($saldoDisponivelHeader))
                    • Disponível: {{ number_format($saldoDisponivelHeader ?? 0, 0, ',', '.') }}
                @endif
            </div>

            <div class="mt-1 d-flex flex-wrap gap-2">
                @php $ativo = property_exists($produto, 'ativo') ? $produto->ativo : (property_exists($produto,'id_status') ? $produto->id_status == 1 : true); @endphp
                @if ($ativo)
                    <span class="badge text-bg-success">Ativo</span>
                @else
                    <span class="badge text-bg-secondary">Inativo</span>
                @endif
            </div>
        </div>
    </div>

    {{-- TABS --}}
    <ul class="nav nav-tabs px-3 pt-2" id="pvTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pv-dados" type="button"
                role="tab">
                Dados
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pv-forn" type="button" role="tab">
                Fornecedores
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pv-estoque" type="button" role="tab">
                Estoque por Local
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pv-movs" type="button" role="tab">
                Movimentações
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pv-img" type="button" role="tab">
                Imagens
            </button>
        </li>
    </ul>

    <div class="tab-content">

        {{-- DADOS --}}
        <div class="tab-pane fade show active" id="pv-dados" role="tabpanel">
            <div class="p-3">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <div class="small text-muted">Descrição</div>
                        <div class="fw-medium text-break">{{ $produto->nome_descricao ?? '—' }}</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="small text-muted">SKU</div>
                        <div>{{ $produto->sku ?? '—' }}</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="small text-muted">Apelido</div>
                        <div class="text-break">{{ $produto->apelido ?? '—' }}</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="small text-muted">NCM</div>
                        <div>{{ $produto->ncm_label ?? '—' }}</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="small text-muted">Unidade</div>
                        <div>{{ $produto->unidade ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="small text-muted">Categoria</div>
                        <div>{{ $produto->categoria ?? '—' }}</div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="small text-muted">Custo Médio</div>
                        <div>
                            R$ {{ number_format($produto->custo_medio ?? 0, 2, ',', '.') }}
                        </div>
                    </div>

                    <div class="col-6 col-md-3">
                        <div class="small text-muted">Preço</div>
                        <div>
                            R$ {{ number_format($produto->preco ?? 0, 2, ',', '.') }}
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="small text-muted">Observações</div>
                        <div class="text-break">{{ $produto->observacoes ?? '—' }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- FORNECEDORES --}}
        <div class="tab-pane fade" id="pv-forn" role="tabpanel">
            <div class="p-3">
                @if (empty($fornecedores) || $fornecedores->isEmpty())
                    <div class="text-muted">Nenhum fornecedor vinculado.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:60px;">Prio</th>
                                    <th>Fornecedor</th>
                                    <th>CNPJ</th>
                                    <th>Vendedor</th>
                                    <th class="text-end">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($fornecedores as $f)
                                    <tr>
                                        <td>{{ $f->prioridade }}</td>
                                        <td>{{ $f->id }} - {{ $f->nome }}</td>
                                        <td>{{ $f->cnpj }}</td>
                                        <td>{{ $f->vendedor }}</td>
                                        <td class="text-end">R$ {{ number_format($f->valor ?? 0, 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- ESTOQUE POR LOCAL --}}
        <div class="tab-pane fade" id="pv-estoque" role="tabpanel">
            <div class="p-3">
                @if (empty($estoque) || $estoque->isEmpty())
                    <div class="text-muted">Sem saldos para este produto.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th>Depósito</th>
                                    <th>Galpão</th>
                                    <th>Local</th>
                                    <th class="text-end">Físico</th>
                                    <th class="text-end">Reservado</th>
                                    <th class="text-end">Disponível</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($estoque as $e)
                                    <tr>
                                        <td>{{ $e->deposito }}</td>
                                        <td>{{ $e->galpao }}</td>
                                        <td>{{ $e->local }}</td>
                                        <td class="text-end">{{ number_format($e->saldo_fisico ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end">
                                            {{ number_format($e->saldo_reservado ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td class="text-end fw-semibold">
                                            {{ number_format($e->saldo_disponivel ?? 0, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- MOVIMENTAÇÕES --}}
        <div class="tab-pane fade" id="pv-movs" role="tabpanel">
            <div class="p-3">
                @if (empty($movs) || $movs->isEmpty())
                    <div class="text-muted">Sem movimentações recentes.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Data</th>
                                    <th>Tipo</th>
                                    <th class="text-end">Qtd</th>
                                    <th>Documento</th>
                                    <th>Usuário</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movs as $m)
                                    <tr>
                                        <td>
                                            @php
                                                try {
                                                    $dt = \Carbon\Carbon::parse($m->data_lanc)->format('d/m/Y H:i');
                                                } catch (\Throwable $e) {
                                                    $dt = $m->data_lanc;
                                                }
                                            @endphp
                                            {{ $dt }}
                                        </td>
                                        <td>
                                            @if (($m->tipo ?? '') === 'E')
                                                <span class="badge text-bg-success">Entrada</span>
                                            @elseif(($m->tipo ?? '') === 'S')
                                                <span class="badge text-bg-danger">Saída</span>
                                            @else
                                                <span class="badge text-bg-secondary">{{ $m->tipo ?? '—' }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ number_format($m->quantidade ?? 0, 0, ',', '.') }}
                                        </td>
                                        <td>{{ $m->documento ?? '—' }}</td>
                                        <td>{{ $m->usuario ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- IMAGENS --}}
        <div class="tab-pane fade" id="pv-img" role="tabpanel">
            <div class="p-3">
                @if ($imagens->isEmpty())
                    <div class="text-muted">Sem imagens.</div>
                @else
                    <div class="row g-2">
                        @foreach ($imagens as $img)
                            <div class="col-6 col-md-4">
                                <div class="border rounded p-2 h-100 d-flex flex-column align-items-center">

                                    <div class="ratio ratio-1x1 mb-2 w-100">
                                        <img src="{{ $img->url }}" alt="Imagem do produto"
                                            class="img-fluid object-fit-cover rounded"
                                            onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                        <div
                                            class="d-none text-muted d-flex align-items-center justify-content-center">
                                            <i class="fa-solid fa-image fa-2xl"></i>
                                        </div>
                                    </div>

                                    {{-- Ações só se vier do banco --}}
                                    @if ($img->is_db)
                                        <div class="d-flex gap-2 flex-wrap mt-auto">
                                            @if (!empty($img->principal) && (int) $img->principal === 1)
                                                <span class="badge bg-success align-self-center">Principal</span>
                                            @else
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-secondary js-tornar-principal"
                                                    data-url="{{ route('supplychain.produtos.imagens.principal', $img->id) }}">
                                                    Tornar principal
                                                </button>
                                            @endif

                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger js-excluir-imagem"
                                                data-url="{{ route('supplychain.produtos.imagens.remover', $img->id) }}">
                                                Excluir
                                            </button>
                                        </div>
                                    @endif

                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>


    </div>
</div>

{{-- Opcional: pequenos ajustes visuais só para este parcial --}}
<style>
    .prod-view .nav-tabs .nav-link {
        padding: .5rem .75rem;
    }

    .prod-view .table thead th {
        white-space: nowrap;
    }
</style>
