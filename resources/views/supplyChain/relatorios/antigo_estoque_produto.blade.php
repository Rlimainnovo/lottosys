@php
    // Flag enviada pelo controller; se não vier, assume false (primeiro load normal)
    $isAjax = $isAjax ?? false;
@endphp

{{-- WRAPPER / HEADER / FILTRO: só no load "normal" (não parcial) --}}
@if (!$isAjax)
<div class="container-fluid tp-page">
    {{-- HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Relatório de Estoque por Produto (E/S/Disponível)</h1>
                    <div class="page-subtitle text-muted small">
                        Somente lançamentos autorizados (autoriza = 1), a partir de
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
                    <li class="breadcrumb-item">Estoque</li>
                    <li class="breadcrumb-item active" aria-current="page">Por Produto</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- BARRA DE AÇÕES + FILTRO --}}
    <div class="card mb-2">
        <div class="card-body d-flex align-items-end justify-content-between flex-wrap gap-2">
            

            <form method="GET" action="{{ route('sc.rel.estoque_produto') }}"
                  class="d-flex align-items-end gap-2 flex-wrap">
                <div>
                    <label class="form-label mb-1 small">A partir de</label>
                    <input type="date" name="inicio" class="form-control form-control-sm"
                           value="{{ $inicio }}">
                </div>

                <button type="submit" id="btn-sm" class="btn btn-primary btn-sm">
                    <i class="bi bi-search"></i> Filtrar
                </button>
            </form>
        </div>
    </div>

    {{-- ÁREA QUE PODE SER SUBSTITUÍDA POR AJAX NO FUTURO --}}
    <div id="resultado_estoque_prod">
@endif

    {{-- TABELA (miolo) – renderiza sempre, tanto normal quanto parcial --}}
    <div class="card">
        <div class="card-body">

            {{-- TOOLBAR DO DATATABLE (botões Excel/CSV vão ser injetados aqui) --}}
            <div id="tb-estoque-prod-toolbar" class="mb-2"></div>

            <div class="table-wrap">
                <table id="tb-estoque-prod" class="table table-sm align-middle table-sticky">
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
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row->sku }}</td>
                                <td>{{ $row->produto_nome }}</td>
                                <td class="text-end">{{ number_format($row->entradas ?? 0, 0, ',', '.') }}</td>
                                <td class="text-end">{{ number_format($row->saidas ?? 0, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">
                                    {{ number_format($row->disponivel ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    Nenhum registro encontrado para o período informado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
                <div class="small text-muted">
                    Exibindo {{ $rows->count() }} linhas.
                </div>
            </div>
        </div>
    </div>

{{-- Fecha apenas no modo página completa --}}
@if (!$isAjax)
    </div> {{-- #resultado_estoque_prod --}}
</div> {{-- .container-fluid tp-page --}}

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

    .tp-page .page-header__inner > .d-flex.align-items-center {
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

    #tb-estoque-prod tbody td {
        background: #fff;
    }

    #tb-estoque-prod thead th {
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

    #tb-estoque-prod td,
    #tb-estoque-prod th {
        padding: .55rem .6rem;
        background-clip: padding-box;
    }

    #tb-estoque-prod tbody tr:hover {
        background: rgba(0, 148, 181, .06);
    }

    /* ==========================
       DataTables – toolbar / botões (tb-estoque-prod)
       ========================== */
    #tb-estoque-prod-toolbar .dt-buttons {
        flex-wrap: wrap;
        gap: .35rem;
    }

    #tb-estoque-prod-toolbar .dt-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: .25rem;

        padding: .25rem .75rem !important;
        font-size: .78rem !important;
        line-height: 1.2 !important;
        white-space: nowrap;

        border-radius: .5rem !important;
        border-width: 1px !important;
        border-style: solid !important;
        border-color: #0094B5 !important;

        background-color: transparent !important;
        color: #0094B5 !important;

        text-indent: 0 !important;
        box-shadow: none !important;
        cursor: pointer;
    }

    #tb-estoque-prod-toolbar .dt-button i {
        font-size: .9em;
        margin-right: .25rem;
        line-height: 1;
    }

    #tb-estoque-prod-toolbar .dt-button span {
        display: inline !important;
        font-size: inherit !important;
        color: inherit !important;
    }

    #tb-estoque-prod-toolbar .dt-button:hover {
        background-color: rgba(0, 148, 181, .06) !important;
    }

    #tb-estoque-prod-toolbar .dt-button:active {
        transform: translateY(1px);
    }

    #tb-estoque-prod-toolbar .dt-button:before,
    #tb-estoque-prod-toolbar .dt-button:after {
        content: none !important;
    }

    /* ==========================
       DataTables 2 – paginação (tb-estoque-prod)
       ========================== */
    #tb-estoque-prod_wrapper .dt-paging {
        display: flex !important;
        justify-content: flex-end;
        align-items: center;
        gap: .25rem;
        margin-top: .75rem;
        font-size: .78rem;
    }

    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;

        min-width: 1.9rem;
        padding: .25rem .55rem !important;
        margin: 0 !important;

        border-radius: 999px !important;
        border: 1px solid #dee2e6 !important;
        background-color: #fff !important;

        color: #495057 !important;
        text-decoration: none !important;
        cursor: pointer !important;

        box-shadow: 0 1px 2px rgba(0,0,0,.03);
    }

    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button:hover {
        background-color: rgba(0,148,181,.06) !important;
        border-color: #0094b5 !important;
        color: #0094b5 !important;
    }

    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button.current,
    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button.current:hover {
        background-color: #0094b5 !important;
        border-color: #0094b5 !important;
        color: #fff !important;
        box-shadow: 0 1px 3px rgba(0,0,0,.15);
    }

    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button.disabled,
    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button.disabled:hover {
        background-color: #f8f9fa !important;
        border-color: #e9ecef !important;
        color: #adb5bd !important;
        cursor: default !important;
        box-shadow: none !important;
    }

    #tb-estoque-prod_wrapper .dt-paging .dt-paging-button:active {
        outline: none !important;
        box-shadow: none !important;
    }
</style>
@endif
