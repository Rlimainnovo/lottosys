@extends('layouts.simple.master')

@section('title', 'Materiais e Produtos')

@section('css')
    @include('estoque.partials.styles')

    {{-- ✅ DataTables (CSS) — Bootstrap 5 --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">

    {{-- Select2 + SweetAlert --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">

    <style>
        /* =========================================================
           PRODUTOS — AJUSTES (DT + Offcanvas)
        ========================================================== */

        /* Evita corte de paginação (tema) */
        #retorno_produtos,
        #retorno_produtos .cm-card,
        #retorno_produtos .rel-card,
        #retorno_produtos .card,
        #retorno_produtos .card-body { overflow: visible !important; }

        #retorno_produtos .cm-card,
        #retorno_produtos .rel-card {
            height: auto !important;
            min-height: 0 !important;
        }

        /* Toolbar (botões) */
        #produtos-dt-toolbar { min-height: 34px; }
        .dt-buttons{ display:flex; gap:.5rem; flex-wrap:wrap; }
        .dt-buttons .btn{ margin:0 !important; }

        /* wrappers */
        .dataTables_wrapper{ padding-bottom: 1rem; }

        #produtos_wrapper .dataTables_length,
        #produtos_wrapper .dataTables_filter{ margin-bottom: 1rem; }

        #produtos_wrapper .dataTables_filter input{
            margin-left:.5rem;
            padding:.375rem .75rem;
            border:1px solid #ced4da;
            border-radius:.5rem;
        }

        #produtos_wrapper .dataTables_info{
            padding-top:.5rem;
            display:block;
        }

        /* =========================================================
           ✅ PAGINAÇÃO — BASE (vai pegar quando o tema não brigar)
        ========================================================== */

        #produtos_wrapper .dataTables_paginate,
        #produtos_paginate{
            width:100% !important;
            display:flex !important;
            justify-content:center !important; /* troque para flex-end se quiser à direita */
            align-items:center !important;
            gap:.35rem !important;
            float:none !important;
            clear:both !important;
            text-align:center !important;
            padding-top:.75rem !important;
            margin-top:.75rem !important;
        }

        /* ----- DataTables default (a.paginate_button) ----- */
        #produtos_paginate a.paginate_button{
            border:1px solid #dee2e6 !important;
            background:#fff !important;
            background-image:none !important;
            color:#0d6efd !important;
            padding:.35rem .65rem !important;
            margin:0 !important;
            border-radius:.6rem !important;
            font-weight:600 !important;
            line-height:1.1 !important;
            text-decoration:none !important;
            box-shadow:none !important;
            outline:none !important;
        }
        #produtos_paginate a.paginate_button:hover{
            background:#f8f9fa !important;
            border-color:#adb5bd !important;
            color:#0b5ed7 !important;
        }
        #produtos_paginate a.paginate_button.current{
            background:#0d6efd !important;
            border-color:#0d6efd !important;
            color:#fff !important;
            box-shadow:0 4px 10px rgba(13,110,253,.18) !important;
        }
        #produtos_paginate a.paginate_button.disabled{
            opacity:.45 !important;
            cursor:not-allowed !important;
            color:#6c757d !important;
            background:#fff !important;
            border-color:#dee2e6 !important;
        }

        /* ----- Bootstrap renderer (ul.pagination / .page-link) ----- */
        #produtos_paginate ul.pagination{ margin:0 !important; gap:.35rem !important; }
        #produtos_paginate .page-item .page-link{
            border:1px solid #dee2e6 !important;
            background:#fff !important;
            color:#0d6efd !important;
            padding:.35rem .65rem !important;
            border-radius:.6rem !important;
            font-weight:600 !important;
            line-height:1.1 !important;
            box-shadow:none !important;
        }
        #produtos_paginate .page-item .page-link:hover{
            background:#f8f9fa !important;
            border-color:#adb5bd !important;
            color:#0b5ed7 !important;
        }
        #produtos_paginate .page-item.active .page-link{
            background:#0d6efd !important;
            border-color:#0d6efd !important;
            color:#fff !important;
        }
        #produtos_paginate .page-item.disabled .page-link{
            opacity:.45 !important;
            cursor:not-allowed !important;
        }

        /* Tabela */
        #produtos thead th,
        #produtos tbody td{
            text-align:left !important;
            white-space:nowrap;
            vertical-align:middle;
        }
        #produtos thead th{
            color:#212529 !important;
            background-color:#f8f9fa !important;
            font-weight:700;
        }

        /* Foto do produto */
        .photo-box{
            width:56px; height:56px;
            border:1px solid #e9ecef;
            border-radius:12px;
            overflow:hidden;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            background:#fff;
        }
        .photo-img{ width:100%; height:100%; object-fit:cover; display:block; }
        .photo-empty{ font-size:18px; color:#9aa0a6; }

        /* =========================================================
           ✅ OFFCANVAS — fix viewport + sem transparência
        ========================================================== */
        html, body { height:100% !important; }

        .offcanvas-backdrop{
            z-index:19998 !important;
            opacity:.55 !important;
        }

        #offcanvasProdutoView{
            width:520px !important;
            max-width:92vw;
            position:fixed !important;
            top:0 !important; bottom:0 !important;
            right:0 !important; left:auto !important;
            margin:0 !important;
            z-index:19999 !important;
            background:#fff !important;
            opacity:1 !important;
            box-shadow:-12px 0 32px rgba(0,0,0,.12);
            border-left:1px solid #e9ecef;
        }

        #offcanvasProdutoView.offcanvas-end{ transform:translateX(100%) !important; }
        #offcanvasProdutoView.offcanvas-end.show{ transform:none !important; }

        #offcanvasProdutoView.offcanvas{
            display:flex !important;
            flex-direction:column !important;
            height:100vh !important;
        }

        #offcanvasProdutoView .offcanvas-header,
        #offcanvasProdutoView .offcanvas-body,
        #offcanvasProdutoViewBody{
            background:#fff !important;
            opacity:1 !important;
        }

        #offcanvasProdutoView .offcanvas-body{
            padding:0 !important;
            overflow:hidden !important;
            min-height:0 !important;
            flex:1 1 auto !important;
        }

        /* Select2 z-index */
        .select2-container{ z-index:20050 !important; }
        .select2-dropdown{ z-index:20060 !important; }

        @media (max-width:768px){
            #offcanvasProdutoView{ width:100% !important; max-width:100vw; }
            #produtos_wrapper .dataTables_paginate{ flex-wrap:wrap; }
            #produtos thead th, #produtos tbody td{ font-size:.875rem; padding:.5rem .25rem; }
            .photo-box{ width:40px; height:40px; }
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

    {{-- Offcanvas fixo fora do partial --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasProdutoView"
         aria-labelledby="offcanvasProdutoViewLabel"
         data-bs-scroll="false" data-bs-backdrop="true">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title" id="offcanvasProdutoViewLabel">Detalhes do Produto</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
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

    {{-- SweetAlert2 (uma vez só) --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        const _baseProdutos = @json(url('estoque/produtos'));
        const _baseImgs     = @json(url('estoque/produtos/imagens'));

        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            produtosIndex: @json(route('estoque.produtos.index')),
            produtosCad:   @json(route('estoque.produtos.cad')),
            produtosCreate:@json(route('estoque.produtos.create')),

            pegarFornecedor: @json(route('estoque.produtos.pegar_fornecedor')),
            ncmList:         @json(route('estoque.produtos.ncm.list')),

            produtosEditTpl:     _baseProdutos + '/__ID__/edit',
            produtosUpdateTpl:   _baseProdutos + '/__ID__',
            produtosViewTpl:     _baseProdutos + '/__ID__/view',
            produtosDesativarTpl:_baseProdutos + '/__ID__/desativar',

            imgPrincipalTpl: _baseImgs + '/__ID__/principal',
            imgRemoverTpl:   _baseImgs + '/__ID__',
            imgParcialTpl:   _baseImgs + '/__ID__',
        });

        // Blindagem: garante que o offcanvas está no <body>
        (function () {
            const el = document.getElementById('offcanvasProdutoView');
            if (!el) return;
            if (el.parentElement !== document.body) document.body.appendChild(el);
            el.setAttribute('data-bs-scroll', 'false');
            el.setAttribute('data-bs-backdrop', 'true');
        })();
    </script>

    <script src="{{ asset('assets/js/produtos.js') }}"></script>

    {{-- ✅ CSS FINAL (prioridade máxima, vence tema que carrega depois) --}}
    <style>
        #produtos_paginate,
        #produtos_wrapper .dataTables_paginate{
            display:flex !important;
            justify-content:center !important;
            gap:.35rem !important;
            padding-top:.75rem !important;
            margin-top:.75rem !important;
            float:none !important;
            width:100% !important;
        }

        #produtos_paginate .paginate_button{
            border:1px solid #dee2e6 !important;
            background:#fff !important;
            color:#0d6efd !important;
            padding:.35rem .65rem !important;
            border-radius:.6rem !important;
            margin:0 !important;
            text-decoration:none !important;
            box-shadow:none !important;
            background-image:none !important;
        }

        #produtos_paginate .paginate_button:hover{
            background:#f8f9fa !important;
            border-color:#adb5bd !important;
        }

        #produtos_paginate .paginate_button.current{
            background:#0d6efd !important;
            border-color:#0d6efd !important;
            color:#fff !important;
        }

        #produtos_paginate .paginate_button.disabled{
            opacity:.45 !important;
        }
    </style>
@endsection
