<div class="container-fluid tp-page">
    {{-- HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-arrow-left-right"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Relatório de Movimentos por Produto</h1>
                    <div class="page-subtitle text-muted small">
                        Somente tipos E/S, lançamentos autorizados, a partir de
                        {{ \Carbon\Carbon::parse($inicio)->format('d/m/Y') }}.
                    </div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ url('/') }}" class="text-decoration-none">Início</a>
                    </li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item">Movimentações</li>
                    <li class="breadcrumb-item active" aria-current="page">Por Produto</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- BARRA DE AÇÕES + FILTRO --}}
    <div class="card mb-2">
        <div class="card-body d-flex align-items-end justify-content-between flex-wrap gap-2">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-light border" onclick="window.print()">
                    <i class="bi bi-printer"></i> Imprimir
                </button>
            </div>

            <form method="GET" action="{{ route('sc.rel.mov_produto') }}"
                  class="d-flex align-items-end gap-2 flex-wrap">
                <div>
                    <label class="form-label mb-1 small">A partir de</label>
                    <input type="date" name="inicio" class="form-control form-control-sm"
                           value="{{ $inicio }}">
                </div>

                <div>
                    <label class="form-label mb-1 small">Produto (ID)</label>
                    <input type="number" name="produto_id" class="form-control form-control-sm"
                           value="{{ $produtoId }}">
                </div>

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search"></i> Filtrar
                </button>
            </form>
        </div>
    </div>

    {{-- TABELA --}}
    <div class="card">
        <div class="card-body">

            <div class="table-wrap table-scroll-y">
                <table id="tb-mov-prod" class="table table-sm align-middle table-sticky">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>SKU</th>
                            <th>Produto</th>
                            <th>Tipo</th>
                            <th class="text-end">Quantidade</th>
                            <th>Depósito</th>
                            <th>Galpão</th>
                            <th>Local</th>
                            <th>Rua</th>
                            <th>Criação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($row->data_movimento)->format('d/m/Y') }}</td>
                                <td>{{ $row->sku }}</td>
                                <td>{{ $row->produto_nome }}</td>
                                <td>{{ $row->tipo }}</td>
                                <td class="text-end">
                                    {{ number_format($row->qtd ?? 0, 0, ',', '.') }}
                                </td>
                                <td>{{ $row->deposito }}</td>
                                <td>{{ $row->galpao }}</td>
                                <td>{{ $row->local }}</td>
                                <td>{{ $row->local_rua }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">
                                    Nenhum movimento encontrado para os filtros informados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                <div class="small text-muted">
                    Exibindo {{ $rows->count() }} movimentos.
                </div>
            </div>

            <div class="mt-2 small text-muted">
                <i class="bi bi-info-circle"></i>
                Considerando apenas tipos <strong>E</strong> (Entrada) e <strong>S</strong> (Saída).
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --tp-accent: #0094b5;
        --tp-head: #eaf7fb;
        --tp-head-border: rgba(0, 148, 181, .30);
    }

    .tp-page .page-header {
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 1rem 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
    }

    .tp-page .page-header__inner {
        background: transparent !important;
        box-shadow: none !important;
        align-items: flex-start;
        gap: .25rem 1rem;
    }

    .tp-page .page-header__inner>.d-flex.align-items-center {
        align-items: flex-start !important;
    }

    .tp-page .ph-icon {
        display: none !important;
    }

    .tp-page .page-header .page-title {
        margin: 0;
        padding: 0;
        background: transparent !important;
        line-height: 1.25;
        font-weight: 800;
        font-size: clamp(1.1rem, 1rem + .6vw, 1.4rem);
    }

    .tp-page .page-header .page-subtitle {
        margin: .25rem 0 0 0 !important;
        padding: 0;
        background: transparent !important;
        color: #6c757d;
        line-height: 1.2;
    }

    .tp-page .page-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
    }

    .table-wrap {
        position: relative;
    }

    .table-scroll-y {
        max-height: 60vh;
        overflow: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-gutter: stable both-edges;
        border-radius: .5rem;
    }

    #tb-mov-prod tbody td {
        background: #fff;
    }

    #tb-mov-prod thead th {
        background-color: var(--tp-head) !important;
        border-color: var(--tp-head-border) !important;
        font-weight: 600;
        padding: .55rem .6rem;
    }

    .table-sticky thead th {
        position: sticky;
        top: 0;
        z-index: 30;
        background-color: var(--tp-head) !important;
        border-bottom: 1px solid var(--tp-head-border) !important;
        box-shadow: 0 2px 0 rgba(0, 0, 0, .05);
    }

    #tb-mov-prod td,
    #tb-mov-prod th {
        padding: .55rem .6rem;
        background-clip: padding-box
    }

    #tb-mov-prod tbody tr:hover {
        background: rgba(0, 148, 181, .06)
    }
</style>
