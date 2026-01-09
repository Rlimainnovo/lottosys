@php
    /**
     * Detecta se é "modo parcial" (Ajax):
     * - usa a flag vinda do controller, SE existir
     * - OU usa request()->ajax()
     * - OU usa o query param ?partial=1
     */
    if (isset($isAjax)) {
        $isAjax = (bool) $isAjax;
    } else {
        $isAjax = request()->ajax() || request()->boolean('partial');
    }

    // Garantir arrays para seleção múltipla
    $galpoesSelecionados = $galpoesSelecionados ?? (array) request()->input('galpoes', []);
    $locaisSelecionados = $locaisSelecionados ?? (array) request()->input('locais', []);
@endphp


@if (!$isAjax)
    <div class="container-fluid tp-page">
        {{-- HEADER --}}
        <div class="page-header mb-3">
            <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                <div class="d-flex align-items-center gap-3">
                    <div class="ph-icon d-none d-sm-inline-flex me-2">
                        <i class="bi bi-hdd-network"></i>
                    </div>
                    <div>
                        <h1 class="page-title mb-0">Relatório de Noteiros</h1>
                        <div class="page-subtitle text-muted small">
                            Baseado em <code>produto_noteiros</code> + <code>lancamento_estoque_nv</code> (somente
                            lançamentos autorizados: <code>autoriza = 1</code>).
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
                        <li class="breadcrumb-item active" aria-current="page">Noteiros</li>
                    </ol>
                </nav>
            </div>
        </div>

        {{-- BARRA DE AÇÕES + FILTRO (AJAX) --}}
        <div class="card mb-2">
            <div class="card-body">
                <form id="form-filtro-noteiros" class="row g-2 align-items-end">

                    {{-- Buscar Produto (autocomplete) --}}
                    <div class="col-12 col-lg-3 col-xl-3" id="campo-busca-produto-pos">
                        <label class="form-label mb-1 small">
                            Buscar Produto (SKU, Nome ou Apelido)
                        </label>
                        <input type="text" id="busca_produto_pos" class="form-control form-control-sm"
                            placeholder="Digite para pesquisar..." value="{{ $produtoNome ?? '' }}">
                        <input type="hidden" name="produto_id" id="produto_id_pos" value="{{ $produtoId ?? '' }}">
                        {{-- popup de autocomplete é criado via JS dentro deste wrapper --}}
                    </div>

                    {{-- Depósito --}}
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small">Depósito</label>
                        <select name="deposito_id" id="filtro-deposito" class="form-select form-select-sm">
                            <option value="">Todos os depósitos</option>
                            @isset($depositos)
                                @foreach ($depositos as $dep)
                                    <option value="{{ $dep->id }}"
                                        {{ (string) $dep->id === (string) ($depositoId ?? '') ? 'selected' : '' }}>
                                        {{ $dep->id }} - {{ $dep->nome ?? 'Depósito ' . $dep->id }}
                                    </option>
                                @endforeach
                            @endisset
                        </select>
                    </div>

                    {{-- Galpões --}}
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small">Galpões</label>
                        <select name="galpoes[]" id="filtro-galpoes" class="form-select form-select-sm">
                            <option value="">Todos os galpões</option>
                            @isset($galpoes)
                                @foreach ($galpoes as $g)
                                    <option value="{{ $g->id }}"
                                        {{ in_array($g->id, $galpoesSelecionados ?? []) ? 'selected' : '' }}>
                                        {{ $g->id }} - {{ $g->nome ?? 'Galpão ' . $g->id }}
                                    </option>
                                @endforeach
                            @endisset
                        </select>
                    </div>

                    {{-- Locais --}}
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small">Locais</label>
                        <select name="locais[]" id="filtro-locais" class="form-select form-select-sm">
                            <option value="">Todos os locais</option>
                            @isset($locais)
                                @foreach ($locais as $l)
                                    <option value="{{ $l->id }}"
                                        {{ in_array($l->id, $locaisSelecionados ?? []) ? 'selected' : '' }}>
                                        {{ $l->id }} - {{ $l->descricao ?? 'Local ' . $l->id }}
                                    </option>
                                @endforeach
                            @endisset
                        </select>
                    </div>

                    {{-- Noteiro (ID) --}}
                    <div class="col-6 col-lg-1">
                        <label class="form-label mb-1 small">Identificação</label>
                        <input type="text" name="noteiro" class="form-control form-control-sm"
                            value="{{ $noteiro ?? '' }}">
                    </div>

                    {{-- Status (select) --}}
                    <div class="col-6 col-lg-2">
                        <label class="form-label mb-1 small">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Todos os status</option>
                            <option value="em_estoque" {{ ($status ?? '') === 'em_estoque' ? 'selected' : '' }}>
                                em_estoque</option>
                            <option value="reservado" {{ ($status ?? '') === 'reservado' ? 'selected' : '' }}>
                                reservado</option>
                            <option value="alocado" {{ ($status ?? '') === 'alocado' ? 'selected' : '' }}>alocado
                            </option>
                            <option value="baixado" {{ ($status ?? '') === 'baixado' ? 'selected' : '' }}>baixado
                            </option>
                            <option value="sucateado" {{ ($status ?? '') === 'sucateado' ? 'selected' : '' }}>
                                sucateado</option>
                            <option value="devolvido" {{ ($status ?? '') === 'devolvido' ? 'selected' : '' }}>
                                devolvido</option>
                        </select>
                    </div>

                    {{-- Botão filtrar --}}
                    <div class="col-12 col-lg-auto text-end">
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" id="btn-limpar-noteiros" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-x-circle"></i> Limpar
                            </button>

                            <button type="button" id="btn-filtrar-noteiros" class="btn btn-primary btn-sm">
                                <i class="bi bi-search"></i> Filtrar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- ÁREA QUE O AJAX VAI SUBSTITUIR --}}
        <div id="resultado_noteiros">
@endif

{{-- === TABELA (renderiza SEMPRE) === --}}
<div class="card">
    <div class="card-body">

        {{-- TOOLBAR DO DATATABLE (botões Excel/CSV vão ser injetados aqui) --}}
        <div id="tb-noteiros-toolbar" class="mb-2"></div>

        <div class="table-wrap">
            <table id="tb-noteiros" class="table table-sm align-middle table-sticky">
                <thead>
                    <tr>
                        <th>SKU</th>
                        <th>Produto</th>
                        <th>Identificação</th>
                        <th>Status</th>
                        <th>Depósito</th>
                        <th>Galpão</th>
                        <th>Local</th>
                        <th>Rua</th>
                        <th>Tipo Mov.</th>
                        <th>Data Mov.</th>
                        <th>Obs Lançamento</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>{{ $row->sku }}</td>
                            <td>{{ $row->produto_nome }}</td>
                            <td>{{ $row->id_noteiro }}</td>
                            <td>{{ $row->status }}</td>
                            <td>{{ $row->deposito ?? '-' }}</td>
                            <td>{{ $row->galpao ?? '-' }}</td>
                            <td>{{ $row->local ?? '-' }}</td>
                            <td>{{ $row->rua ?? '-' }}</td>
                            <td>{{ $row->lancamento_tipo ?? '-' }}</td>

                            {{-- Data Mov. --}}
                            <td>
                                @if (!empty($row->lancamento_data))
                                    {{ \Carbon\Carbon::parse($row->lancamento_data)->format('d/m/Y') }}
                                @else
                                    -
                                @endif
                            </td>

                            {{-- Obs Lançamento --}}
                            <td class="text-break" style="max-width: 260px;">
                                {{ $row->lancamento_obc ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center text-muted">
                                Nenhum registro encontrado para os filtros informados.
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

@if (!$isAjax)
    </div> {{-- #resultado_noteiros --}}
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

        /* ====== Busca de produto (popup autocomplete) ====== */
        #campo-busca-produto-pos {
            position: relative;
        }

        #busca_produto_pos.form-control-sm {
            font-size: .875rem;
        }

        .tp-page #campo-busca-produto-pos .produto-popup {
            position: absolute;
            z-index: 2500;
            top: 100%;
            left: 0;
            right: 0;
            margin-top: 2px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: .25rem;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .08);
            max-height: 260px;
            overflow-y: auto;
        }

        .tp-page #campo-busca-produto-pos .produto-popup button {
            display: block;
            width: 100%;
            text-align: left;
            border: 0;
            background: transparent;
            padding: .35rem .5rem;
            font-size: .82rem;
            color: #212529;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tp-page #campo-busca-produto-pos .produto-popup button:hover {
            background: rgba(0, 148, 181, .06);
        }

        /* ====== Tabela ====== */
        .table-wrap {
            position: relative;
        }

        #tb-noteiros tbody td {
            background: #fff;
        }

        #tb-noteiros thead th {
            background-color: var(--tp-head) !important;
            border-color: var(--tp-head-border) !important;
            font-weight: 600;
            padding: .55rem .6rem;
            text-align: left !important;
            /* cabeçalhos à esquerda */
        }

        .table-sticky thead th {
            position: sticky;
            top: 0;
            z-index: 30;
            background-color: var(--tp-head) !important;
            border-bottom: 1px solid var(--tp-head-border) !important;
            box-shadow: 0 2px 0 rgba(0, 0, 0, .05);
        }

        #tb-noteiros td,
        #tb-noteiros th {
            padding: .55rem .6rem;
            background-clip: padding-box;
            text-align: left !important;
            /* força TODAS as colunas à esquerda */
        }

        #tb-noteiros tbody tr:hover {
            background: rgba(0, 148, 181, .06);
        }

        /* ==========================
           DataTables – toolbar / botões
           ========================== */
        #tb-noteiros-toolbar .dt-buttons {
            flex-wrap: wrap;
            gap: .35rem;
        }

        #tb-noteiros-toolbar .dt-button {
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

        #tb-noteiros-toolbar .dt-button i {
            font-size: .9em;
            margin-right: .25rem;
            line-height: 1;
        }

        #tb-noteiros-toolbar .dt-button span {
            display: inline !important;
            font-size: inherit !important;
            color: inherit !important;
        }

        #tb-noteiros-toolbar .dt-button:hover {
            background-color: rgba(0, 148, 181, .06) !important;
        }

        #tb-noteiros-toolbar .dt-button:active {
            transform: translateY(1px);
        }

        #tb-noteiros-toolbar .dt-button:before,
        #tb-noteiros-toolbar .dt-button:after {
            content: none !important;
        }

        /* paginação estilo pill */
        #tb-noteiros_wrapper .dt-paging {
            display: flex !important;
            justify-content: flex-end;
            align-items: center;
            gap: .25rem;
            margin-top: .75rem;
            font-size: .78rem;
        }

        #tb-noteiros_wrapper .dt-paging .dt-paging-button {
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

            box-shadow: 0 1px 2px rgba(0, 0, 0, .03);
        }

        #tb-noteiros_wrapper .dt-paging .dt-paging-button:hover {
            background-color: rgba(0, 148, 181, .06) !important;
            border-color: #0094b5 !important;
            color: #0094b5 !important;
        }

        #tb-noteiros_wrapper .dt-paging .dt-paging-button.current,
        #tb-noteiros_wrapper .dt-paging .dt-paging-button.current:hover {
            background-color: #0094b5 !important;
            border-color: #0094b5 !important;
            color: #fff !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .15);
        }

        #tb-noteiros_wrapper .dt-paging .dt-paging-button.disabled,
        #tb-noteiros_wrapper .dt-paging .dt-paging-button.disabled:hover {
            background-color: #f8f9fa !important;
            border-color: #e9ecef !important;
            color: #adb5bd !important;
            cursor: default !important;
            box-shadow: none !important;
        }

        #tb-noteiros_wrapper .dt-paging .dt-paging-button:active {
            outline: none !important;
            box-shadow: none !important;
        }
    </style>
@endif
