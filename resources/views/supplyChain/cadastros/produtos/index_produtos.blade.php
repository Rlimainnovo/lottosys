@extends('layouts.simple.master')

@section('title', 'Materiais e Produtos')

@section('css')
    @include('estoque.partials.styles')

    {{-- DataTables (CSS) – Bootstrap 5 --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">

    {{-- Select2 + SweetAlert --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">

    <style>
        /* =========================================================
         PRODUTOS – LAYOUT GERAL (safe)
      ========================================================== */
        #retorno_produtos {
            overflow: visible !important;
        }

        #retorno_produtos .cm-card,
        #retorno_produtos .rel-card {
            overflow: visible !important;
            height: auto !important;
            min-height: 0 !important;
        }

        /* =========================================================
         DATATABLE – TOOLBAR E ESTRUTURA
      ========================================================== */
        #produtos-dt-toolbar {
            min-height: 34px;
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            margin-bottom: .5rem;
        }

        .dt-buttons {
            display: flex !important;
            gap: .5rem !important;
            flex-wrap: wrap !important;
        }

        .dt-buttons .btn {
            margin: 0 !important;
        }

        #produtos_wrapper .dataTables_filter {
            text-align: right;
            margin-bottom: .75rem;
        }

        #produtos_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .5rem;
            font-weight: 500;
        }

        #produtos_wrapper .dataTables_filter input {
            padding: .375rem .75rem;
            border: 1px solid #ced4da;
            border-radius: .5rem;
            outline: none;
            transition: border-color .2s;
            min-width: 220px;
        }

        #produtos_wrapper .dataTables_filter input:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .15);
        }

        #produtos_wrapper .dataTables_info {
            padding-top: .35rem;
            font-size: .85rem;
            color: #6c757d;
        }

        #produtos_wrapper .dataTables_length select {
            padding: .25rem .5rem;
            border: 1px solid #ced4da;
            border-radius: .4rem;
        }

        /* =========================================================
         PAGINAÇÃO – CENTRALIZADA (sem conflito)
      ========================================================== */
        #produtos_wrapper .dataTables_paginate {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            flex-wrap: wrap !important;
            gap: .3rem !important;
            padding-top: .75rem !important;
            margin-top: .5rem !important;
            float: none !important;
            clear: both !important;
            width: 100% !important;
            text-align: center !important;
        }

        #produtos_wrapper .dataTables_paginate span {
            display: inline-flex !important;
            gap: .3rem !important;
        }

        #produtos_wrapper .dataTables_paginate .paginate_button {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 34px !important;
            height: 34px !important;
            padding: 0 .6rem !important;
            margin: 0 !important;
            border: 1px solid #dee2e6 !important;
            border-radius: .5rem !important;
            background: #fff !important;
            background-image: none !important;
            color: #0d6efd !important;
            font-weight: 600 !important;
            font-size: .875rem !important;
            line-height: 1 !important;
            text-decoration: none !important;
            cursor: pointer !important;
            box-shadow: none !important;
            outline: none !important;
            transition: background .15s, border-color .15s, color .15s !important;
        }

        #produtos_wrapper .dataTables_paginate .paginate_button:hover:not(.disabled):not(.current) {
            background: #f0f4ff !important;
            border-color: #86b7fe !important;
            color: #0b5ed7 !important;
        }

        #produtos_wrapper .dataTables_paginate .paginate_button.current {
            background: #0d6efd !important;
            background-image: none !important;
            border-color: #0d6efd !important;
            color: #fff !important;
            box-shadow: 0 3px 10px rgba(13, 110, 253, .25) !important;
        }

        #produtos_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #0b5ed7 !important;
            border-color: #0b5ed7 !important;
            color: #fff !important;
        }

        #produtos_wrapper .dataTables_paginate .paginate_button.disabled,
        #produtos_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            opacity: .4 !important;
            cursor: not-allowed !important;
            background: #f8f9fa !important;
            color: #adb5bd !important;
        }

        /* se o tema usar ul.pagination */
        #produtos_wrapper .dataTables_paginate ul.pagination {
            margin: 0 !important;
            gap: .3rem !important;
        }

        #produtos_wrapper .dataTables_paginate .page-item .page-link {
            border-radius: .5rem !important;
            font-weight: 600 !important;
        }

        #produtos_wrapper .dataTables_paginate .page-item.active .page-link {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        /* =========================================================
         TABELA DE PRODUTOS
      ========================================================== */
        #produtos_wrapper .dataTables_scrollBody,
        .produtos-table-wrap {
            overflow-x: auto !important;
        }

        #produtos {
            min-width: 760px;
        }

        #produtos thead th {
            background-color: #f8f9fa !important;
            color: #212529 !important;
            font-weight: 700 !important;
            font-size: .8125rem !important;
            text-transform: uppercase !important;
            letter-spacing: .03em !important;
            white-space: nowrap !important;
            vertical-align: middle !important;
            padding: .6rem .75rem !important;
            border-bottom: 2px solid #dee2e6 !important;
        }

        #produtos tbody td {
            white-space: nowrap;
            vertical-align: middle;
            padding: .55rem .75rem;
            font-size: .875rem;
        }

        #produtos .col-img,
        #produtos th.col-img,
        #produtos td.col-img {
            width: 72px !important;
            min-width: 72px !important;
            max-width: 72px !important;
            text-align: center !important;
        }

        .photo-box {
            width: 48px;
            height: 48px;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            margin: 0 auto;
        }

        .photo-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .photo-empty {
            font-size: 16px;
            color: #adb5bd;
        }

        #produtos .badge {
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .02em;
        }

        #produtos .link-visualizar-prod,
        #produtos .link-editar-prod,
        #produtos .link-desativar-prod {
            color: #6c757d;
            transition: color .15s, transform .15s;
            display: inline-flex;
            align-items: center;
        }

        #produtos .link-visualizar-prod:hover {
            color: #0d6efd;
            transform: scale(1.15);
        }

        #produtos .link-editar-prod:hover {
            color: #198754;
            transform: scale(1.15);
        }

        #produtos .link-desativar-prod:hover {
            color: #dc3545;
            transform: scale(1.15);
        }

        /* =========================================================
         OFFCANVAS – FIX + SCROLL OK
         (IMPORTANTE: body do offcanvas não pode ficar overflow:hidden,
          senão TAB/IMAGENS quebra em alguns layouts)
      ========================================================== */
        .offcanvas-backdrop {
            z-index: 19998 !important;
        }

        .offcanvas-backdrop.show {
            opacity: .5 !important;
        }

        #offcanvasProdutoView {
            width: 520px !important;
            max-width: 92vw !important;
            position: fixed !important;
            top: 0 !important;
            bottom: 0 !important;
            right: 0 !important;
            left: auto !important;
            margin: 0 !important;
            z-index: 19999 !important;
            background: #fff !important;
            opacity: 1 !important;
            box-shadow: -8px 0 28px rgba(0, 0, 0, .12) !important;
            border-left: 1px solid #e9ecef !important;
            display: flex !important;
            flex-direction: column !important;
            height: 100vh !important;
            height: 100dvh !important;
        }

        #offcanvasProdutoView.offcanvas-end {
            transform: translateX(100%) !important;
        }

        #offcanvasProdutoView.offcanvas-end.show {
            transform: none !important;
        }

        #offcanvasProdutoView .offcanvas-header {
            background: #fff !important;
            opacity: 1 !important;
            flex-shrink: 0 !important;
        }

        /* ✅ CHAVE: deixa o body rolar e evita "cortar" tabs/galeria */
        #offcanvasProdutoView .offcanvas-body {
            background: #fff !important;
            opacity: 1 !important;
            padding: 0 !important;
            overflow: auto !important;
            /* era hidden */
            flex: 1 1 auto !important;
            min-height: 0 !important;
        }

        /* se você usa esse wrapper, ele só completa altura (sem travar scroll) */
        #offcanvasProdutoViewBody {
            background: #fff !important;
            opacity: 1 !important;
            height: 100% !important;
            overflow: visible !important;
            /* era overflow-y:auto */
        }

        /* Select2 acima do offcanvas */
        .select2-container {
            z-index: 20050 !important;
        }

        .select2-dropdown {
            z-index: 20060 !important;
        }

        /* =========================================================
         ✅ ABA "IMAGENS" – GRID ESTÁVEL (corrige o “quebrar”)
         Use com o seu HTML atual (img-fluid etc.) ou com o thumb-box
      ========================================================== */

        /* wrapper da aba */
        #offcanvasProdutoView .tab-content {
            overflow: visible !important;
        }

        #offcanvasProdutoView .tab-pane {
            overflow: visible !important;
        }

        /* grade da galeria (use no container da aba, ex: <div id="galeria-imagens-grid" class="row g-2"> ) */
        #galeria-imagens-grid {
            --thumb: 130px;
        }

        /* card */
        #galeria-imagens-grid .img-card {
            border: 1px solid #e9ecef;
            border-radius: .75rem;
            padding: .5rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            gap: .5rem;
            background: #fff;
            overflow: hidden;
            /* evita estouro interno */
        }

        /* slot fixo do thumb */
        #galeria-imagens-grid .thumb-box {
            width: 100%;
            height: var(--thumb);
            border-radius: .6rem;
            background: #f8f9fa;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #galeria-imagens-grid .thumb-box img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            display: block;
        }

        /* ações */
        #galeria-imagens-grid .img-actions {
            margin-top: auto;
            display: flex;
            gap: .5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        #galeria-imagens-grid .img-actions form {
            margin: 0;
        }

        /* =========================================================
         RESPONSIVIDADE
      ========================================================== */
        @media (max-width: 768px) {
            #offcanvasProdutoView {
                width: 100% !important;
                max-width: 100vw !important;
            }

            #produtos thead th,
            #produtos tbody td {
                font-size: .8rem !important;
                padding: .4rem .5rem !important;
            }

            .photo-box {
                width: 36px !important;
                height: 36px !important;
            }

            #produtos_wrapper .dataTables_filter input {
                min-width: 150px !important;
            }

            #galeria-imagens-grid {
                --thumb: 110px;
            }

            #galeria-imagens-grid .img-actions .btn {
                width: 100%;
            }

            #galeria-imagens-grid .img-actions form {
                flex: 1 1 100%;
            }
        }
    </style>

@endsection

@section('main_content')
    <div class="container-fluid mt-3">
        <div class="row">
            <div class="col-lg-3 col-xl-2">
                @include('estoque.partials.sidebar')
            </div>

            <div class="col-lg-9 col-xl-10">
                <div id="retorno_produtos">
                    @include('supplyChain.cadastros.produtos.partials.index')
                </div>
            </div>
        </div>
    </div>

    {{-- Offcanvas fora do partial, diretamente no body --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasProdutoView"
        aria-labelledby="offcanvasProdutoViewLabel" data-bs-scroll="false" data-bs-backdrop="true">

        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-semibold" id="offcanvasProdutoViewLabel">
                <i class="fa-solid fa-box-open me-2 text-primary"></i>Detalhes do Produto
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>

        <div class="offcanvas-body">
            <div id="offcanvasProdutoViewBody">
                <div class="p-3 text-muted small">Carregando…</div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="{{ asset('assets/js/prism/prism.min.js') }}"></script>
    <script src="{{ asset('assets/js/clipboard/clipboard.min.js') }}"></script>
    <script src="{{ asset('assets/js/custom-card/custom-card.js') }}"></script>
    <script src="{{ asset('assets/js/sweet-alert/app.js') }}"></script>
    <script src="{{ asset('assets/js/tooltip-init.js') }}"></script>
    <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>

    <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/dataTables.bootstrap5.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const _baseProdutos = @json(url('estoque/produtos'));
        const _baseImgs = @json(url('estoque/produtos/imagens'));

        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            produtosIndex: @json(route('estoque.produtos.index')),
            produtosCad: @json(route('estoque.produtos.cad')),
            produtosCreate: @json(route('estoque.produtos.create')),
            pegarFornecedor: @json(route('estoque.produtos.pegar_fornecedor')),
            ncmList: @json(route('estoque.produtos.ncm.list')),

            produtosEditTpl: _baseProdutos + '/__ID__/edit',
            produtosUpdateTpl: _baseProdutos + '/__ID__',
            produtosViewTpl: _baseProdutos + '/__ID__/view',
            produtosDesativarTpl: _baseProdutos + '/__ID__/desativar',

            imgPrincipalTpl: _baseImgs + '/__ID__/principal',
            imgRemoverTpl: _baseImgs + '/__ID__',
            imgParcialTpl: _baseImgs + '/__ID__',
        });

        // Garante que o offcanvas está no <body> (fora de qualquer overflow:hidden)
        (function() {
            const el = document.getElementById('offcanvasProdutoView');
            if (!el) return;
            if (el.parentElement !== document.body) document.body.appendChild(el);
        })();
    </script>

    <script src="{{ asset('assets/js/produtos.js') }}"></script>
@endsection
