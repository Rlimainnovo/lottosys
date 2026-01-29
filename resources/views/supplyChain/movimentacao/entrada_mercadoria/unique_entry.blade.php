<div class="col-sm-12">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">

                {{-- PAGE HEADER - Lançamento com ID Único --}}
                <div class="page-header mb-3 em-header">
                    <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                        <div class="d-flex align-items-center gap-3">
                            <div class="ph-icon d-none d-sm-inline-flex me-2">
                                <i class="bi bi-box-seam"></i>
                            </div>
                            <div>
                                <h1 class="page-title mb-0">Lançamento de Produtos com ID Único</h1>
                                <div class="page-subtitle text-muted small">
                                    Informe o produto, endereço de estoque (depósito/galpão/local), quantidade e os IDs
                                    únicos (noteiros/seriais) para entrada em estoque.
                                </div>
                            </div>
                        </div>

                        <nav aria-label="breadcrumb" class="ms-auto">
                            <ol class="breadcrumb mb-0 small">
                                <li class="breadcrumb-item">
                                    <a href="{{ url('/') }}" class="text-decoration-none">Início</a>
                                </li>
                                <li class="breadcrumb-item">Supply Chain</li>
                                <li class="breadcrumb-item active" aria-current="page">Lançamento ID Único</li>
                            </ol>
                        </nav>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header card-no-border">
                        <h5>Incluir Lançamento com Identificação Única</h5>
                    </div>

                    <div class="card-body">

                        {{-- Mensagens de sucesso --}}
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        {{-- Mensagens de erro --}}
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <div class="fw-bold mb-1">Atenção:</div>
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form id="frm-unique" method="POST" action="{{ route('sc.estoque.unique.store') }}">
                            @csrf

                            {{-- L1: Produto + Quantidade + Depósito + Galpão + Local --}}
                            <div class="row g-3 mb-3 align-items-center unique-row-1">
                                <div class="col-md-4">
                                    <label class="form-label">Produto (ID Único)</label>
                                    <select name="produto_id" id="produto_id" class="form-select select2" required>
                                        <option value="">Selecione...</option>
                                        @foreach ($produtos as $p)
                                            <option value="{{ $p->id }}" @selected(old('produto_id') == $p->id)>
                                                {{ $p->sku }} - {{ $p->nome_descricao }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Quantidade</label>
                                    <input type="number" name="qtd" id="qtd" class="form-control"
                                        min="1" value="{{ old('qtd', 1) }}" required>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Depósito</label>
                                    {{-- IDs exclusivos para não colidir com outros módulos --}}
                                    <select name="deposito_id" id="unique_deposito_id" class="form-select" required>
                                        <option value="">Selecione...</option>
                                        @foreach ($depositos as $d)
                                            <option value="{{ $d->id }}" @selected(old('deposito_id') == $d->id)>
                                                {{ $d->nome }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Galpão</label>
                                    <select name="galpao_id" id="unique_galpao_id" class="form-select">
                                        <option value="">Selecione o depósito primeiro...</option>
                                        {{-- opções via JS (loader_estoque_unique.js) --}}
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label">Local</label>
                                    <select name="local_id" id="unique_local_id" class="form-select">
                                        <option value="">Selecione o galpão primeiro...</option>
                                        {{-- opções via JS (loader_estoque_unique.js) --}}
                                    </select>
                                </div>
                            </div>

                            {{-- L2: Observação --}}
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Observação</label>
                                    <input type="text" name="obs" id="obs" class="form-control"
                                        value="{{ old('obs') }}" placeholder="Obs. do lançamento (opcional)">
                                </div>

                                <div class="col-md-6 d-flex align-items-end">
                                    <small class="text-muted">
                                        Se não selecionar galpão e local, o lançamento ficará apenas no nível de
                                        depósito.
                                    </small>
                                </div>
                            </div>

                            {{-- ===================== IDs ÚNICOS (NOTEIROS / SERIAIS) ===================== --}}
                            <div class="card mb-3">
                                <div class="card-header">
                                    <h6 class="mb-0">IDs únicos (noteiros/seriais)</h6>
                                </div>
                                <div class="card-body p-2">
                                    <small class="text-muted d-block mb-2">
                                        Será criada 1 entrada de estoque com a quantidade informada
                                        e múltiplos registros em <code>produto_noteiros</code>,
                                        um para cada ID abaixo. A quantidade de linhas deve ser igual à quantidade.
                                    </small>

                                    <div id="noteiros-container" class="mt-2">
                                        {{-- Linhas geradas via JS pelo loader_estoque_unique.js com base em #qtd --}}
                                    </div>
                                </div>
                            </div>

                            {{-- Botões --}}
                            <div class="mt-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary" id="btn-unique">
                                    Salvar lançamento
                                </button>
                                <a href="{{ url()->previous() }}" class="btn btn-light">
                                    Voltar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
    /* ===== Header (mesmo estilo da Entrada) ===== */
    .em-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
        overflow: hidden;
        position: relative;
    }

    .em-header .page-header__inner {
        width: 100%;
        max-width: 100%;
        padding: 0;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .em-header .page-header__inner>* {
        min-width: 0;
    }

    .em-header .ph-icon {
        display: none !important;
    }

    .em-header .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800;
        letter-spacing: .2px;
        margin: 0 !important;
        padding: 0 !important;
        line-height: 1.15;
        background: transparent !important;
    }

    .em-header .page-title::before,
    .em-header .page-title::after {
        content: none !important;
        display: none !important;
    }

    .em-header .page-subtitle {
        margin-top: .25rem;
        color: #6c757d;
        background: transparent;
        font-size: .875rem;
    }

    .em-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
        margin: .25rem 0 0 0;
        background: transparent;
    }

    .em-header .breadcrumb .breadcrumb-item a {
        color: var(--ph-accent);
        text-decoration: none;
    }

    .em-header .breadcrumb .breadcrumb-item.active {
        color: #6c757d;
    }

    .em-header .breadcrumb .breadcrumb-item+.breadcrumb-item::before {
        color: rgba(0, 0, 0, .35);
    }

    @media (min-width: 992px) {
        .em-header {
            position: sticky;
            top: 12px;
            z-index: 2;
        }
    }

    /* Altura padrão de controles */
    :root {
        --ctrl-h: 44px;
    }

    .form-control,
    .form-select {
        height: var(--ctrl-h) !important;
        padding: .375rem .75rem !important;
        line-height: 1.5 !important;
        font-size: .95rem !important;
        box-sizing: border-box !important;
    }

    /* Select2 – base */
    .select2-container {
        width: 100% !important;
    }

    .select2-container--bootstrap-5 .select2-selection {
        min-height: var(--ctrl-h) !important;
        height: var(--ctrl-h) !important;
        display: flex !important;
        align-items: center !important;
        padding: 0 .75rem !important;
        border: 1px solid var(--bs-border-color, #ced4da) !important;
        border-radius: .375rem !important;
        background: #fff !important;
        box-sizing: border-box !important;
    }

    .select2-container--bootstrap-5 .select2-selection__rendered {
        line-height: normal !important;
        padding-left: 0 !important;
        font-size: .95rem !important;
    }

    .select2-container--bootstrap-5 .select2-selection__arrow {
        height: 100% !important;
        right: .5rem !important;
    }

    /* Estilo das linhas de IDs únicos */
    #noteiros-container .row {
        margin-bottom: .25rem;
    }

    #noteiros-container .noteiro-index {
        width: 36px;
        text-align: right;
        color: #6c757d;
        font-size: .85rem;
    }
</style>
