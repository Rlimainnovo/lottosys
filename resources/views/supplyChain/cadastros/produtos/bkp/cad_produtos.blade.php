{{-- resources/views/supplyChain/cadastros/produtos/cad_produtos.blade.php --}}

@extends('layouts.simple.master')

@section('title', isset($produto) ? 'Editar Produto' : 'Cadastrar Produto')

@push('vendor_css')
    {{-- Select2 + SweetAlert --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select2.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/sweetalert2.css') }}">
@endpush

@section('css')
    @include('estoque.partials.styles')

    <style>
        /* =========================================================
           CADASTRO DE PRODUTOS – ESTILOS
        ========================================================== */

        /* Container principal sem overflow escondido */
        #retorno_produtos,
        #retorno_produtos .cm-card,
        #retorno_produtos .rel-card {
            overflow: visible !important;
            height: auto !important;
            min-height: 0 !important;
        }

        /* Separadores de seção */
        .section-divider {
            border: none;
            border-top: 1px solid #e9ecef;
            margin: 1.5rem 0 0;
        }

        .section-label {
            margin-bottom: .75rem;
        }
        .section-label__text {
            font-size: .8125rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #495057;
        }

        /* =========================================================
           GALERIA DE IMAGENS
        ========================================================== */
        .img-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            background: #f8f9fa;
            transition: border-color .2s, box-shadow .2s;
        }
        .img-card:hover {
            border-color: #adb5bd;
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
        }
        .img-card--principal {
            border-color: #198754;
            box-shadow: 0 0 0 2px rgba(25,135,84,.15);
        }
        .img-card__thumb {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #fff;
        }
        .img-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .img-card__empty {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
        }
        .img-card__badge {
            position: absolute;
            bottom: 4px;
            left: 50%;
            transform: translateX(-50%);
            background: #198754;
            color: #fff;
            font-size: .68rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 20px;
            white-space: nowrap;
            letter-spacing: .03em;
        }
        .img-card__actions {
            display: flex;
            justify-content: center;
            gap: .4rem;
            padding: .5rem;
            background: #fff;
            border-top: 1px solid #f0f0f0;
        }
        .img-card__actions .btn {
            flex: 1;
            max-width: 80px;
            padding: .2rem .4rem;
            font-size: .78rem;
        }

        /* =========================================================
           BLOCO DE FORNECEDOR
        ========================================================== */
        .fornecedor-item {
            background: #fafbfc;
            transition: border-color .2s;
        }
        .fornecedor-item:focus-within {
            border-color: #86b7fe !important;
        }

        /* Select2 z-index */
        .select2-container { z-index: 20050 !important; }
        .select2-dropdown  { z-index: 20060 !important; }

        /* Campo obrigatório */
        .req { font-size: .8em; }

        @media (max-width: 768px) {
            .img-card__actions .btn { max-width: none; }
        }
    </style>
@endsection

@section('main_content')
    {{-- =========================================================
         PÁGINA COMPLETA (normal)
         ========================================================= --}}
    <div class="container-fluid mt-3">
        <div class="row">
            <div class="col-lg-3 col-xl-2">
                @include('estoque.partials.sidebar')
            </div>

            <div class="col-lg-9 col-xl-10">
                <div id="retorno_produtos">
                    {{-- ✅ Aqui entra SEMPRE o miolo (partial), pra suportar AJAX também --}}
                    @include('supplyChain.cadastros.produtos.partials.cad')
                </div>
            </div>
        </div>
    </div>
@endsection

@push('vendor_script')
    <script src="{{ asset('assets/js/select2/select2.full.min.js') }}"></script>
    <script src="{{ asset('assets/js/sweet-alert/app.js') }}"></script>
    {{-- se o app.js já carrega o SweetAlert2, remova a CDN pra evitar conflito --}}
@endpush

@section('scripts')
    <script>
        /**
         * ✅ Regras:
         * - O controller agora pode retornar apenas o partial (?partial=1)
         * - Esse blade (página completa) sempre inclui o partial dentro de #retorno_produtos
         * - Rotas ficam centralizadas em SC_ROUTES
         */

        const _baseProdutos = @json(url('estoque/produtos'));
        const _baseImgs     = @json(url('estoque/produtos/imagens'));

        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            produtosIndex:   @json(route('estoque.produtos.index')),
            produtosCad:     @json(route('estoque.produtos.cad')),
            produtosCreate:  @json(route('estoque.produtos.create')),
            pegarFornecedor: @json(route('estoque.produtos.pegar_fornecedor')),
            ncmList:         @json(route('estoque.produtos.ncm.list')),

            produtosEditTpl:      _baseProdutos + '/__ID__/edit',
            produtosUpdateTpl:    _baseProdutos + '/__ID__',
            produtosViewTpl:      _baseProdutos + '/__ID__/view',
            produtosDesativarTpl: _baseProdutos + '/__ID__/desativar',

            imgPrincipalTpl: _baseImgs + '/__ID__/principal',
            imgRemoverTpl:   _baseImgs + '/__ID__',
        });
    </script>

    {{-- ✅ SweetAlert2: escolha UM (CDN OU vendor). Recomendo CDN somente se não existir no bundle --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="{{ asset('assets/js/produtos.js') }}"></script>
@endsection
