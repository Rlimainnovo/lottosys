<!--@php-->
    // Se o controller não passar $isAjax, decide aqui pela flag ?partial=1
    $isAjax = $isAjax ?? request()->boolean('partial');
@endphp

@extends('layouts.simple.master')

@section('title', 'Relatório — Estoque por Produto')

@section('css')
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/animate.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/select.bootstrap5.css') }}">

    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/dataTables.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/autoFill.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/keyTable.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/fixedHeader.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/responsive.bootstrap5.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/css/vendors/rowReorder.bootstrap5.css') }}">

    <style>
        /* Deixa todas as colunas do relatório alinhadas à esquerda */
        #tb-estoque-prod th,
        #tb-estoque-prod td {
            text-align: left !important;
        }
    </style>
    {{-- Reaproveita o mesmo CSS do menu_estoque (sidebar + cards) --}}
    @include('estoque.partials.styles')
@endsection

@section('main_content')

    @if (!$isAjax)
        {{-- =========================
             MODO COMPLETO (com layout, sidebar, filtros, etc)
           ========================= --}}
        <div class="container-fluid mt-3">
            <div class="row">

                {{-- SIDEBAR ESQUERDA --}}
                <div class="col-lg-3 col-xl-2">
                    @include('estoque.partials.sidebar')
                </div>

                {{-- CONTEÚDO PRINCIPAL --}}
                <div class="col-lg-9 col-xl-10">

                    {{-- Pode usar cm-card + rel-card pra herdar estilos dos dois --}}
                    <div class="cm-card rel-card">

                        <div class="rel-title">Estoque por Produto</div>
                        <div class="rel-sub">
                            Entradas, saídas e saldo disponível consolidado por produto.
                        </div>

                        {{-- FILTROS --}}
                        <form method="GET" action="{{ route('estoque.relatorios.estoque_produto') }}"
                            class="row g-3 mb-3">

                            <div class="col-md-3">
                                <label class="form-label">Data inicial</label>
                                <input type="date" name="inicio" class="form-control" value="{{ $inicio }}">
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <button class="btn btn-primary w-100" id="btn-sm">
                                    Filtrar
                                </button>
                            </div>

                        </form>

                        {{-- AQUI ENTREGA A TABELA --}}
                        <div id="relatorio-container">
                             @include('supplychain.relatorios.partials._estoque_produto_tabela', [
                                'rows' => $rows,
                            ])
                            {{-- se preferir continuar usando a pasta antiga:
                                 @include('supplychain.relatorios.partials._estoque_produto_tabela', ['rows' => $rows])
                             --}}
                        </div>

                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- =========================
             MODO PARCIAL (AJAX)
             Só entrega a tabela, para o JS plugar no container
           ========================= --}}
         @include('supplychain.relatorios.partials._estoque_produto_tabela', [
            'rows' => $rows,
        ])
        {{-- idem observação acima sobre o caminho antigo, se ainda estiver usando supplychain/... --}}
    @endif

@endsection

@section('scripts')
    @if (!$isAjax)
        <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatables/dataTables1.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatables/dataTables.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.autoFill.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/autoFill.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.keyTable.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/keyTable.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.buttons.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.colVis.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.fixedHeader.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/fixedHeader.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/jszip.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/pdfmake.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/vfs_fonts.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.html5.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.print.min.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.responsive.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/responsive.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.rowReorder.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/rowReorder.bootstrap5.js') }}"></script>
        <script src="{{ asset('assets/js/datatable/datatable-extension/custom.js') }}"></script>
        {{-- JS dos relatórios de estoque (DataTables, exportar, etc.) --}}
        <script src="{{ asset('assets/js/rel_estoque.js') }}"></script>
        <script>
            (function() {
                function showFallbackOverlay() {
                    if (document.getElementById('export-loading-overlay')) {
                        return;
                    }

                    const overlay = document.createElement('div');
                    overlay.id = 'export-loading-overlay';
                    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px;';
                    overlay.innerHTML = '<div style="background:#fff;border-radius:10px;min-width:280px;max-width:92vw;padding:20px 24px;text-align:center;box-shadow:0 8px 24px rgba(0,0,0,.2)"><div style="font-size:18px;font-weight:700;margin-bottom:6px;">Aguarde</div><div style="font-size:14px;color:#555;">Gerando seu export...</div></div>';
                    document.body.appendChild(overlay);
                }

                function showExportAlert() {
                    if (window.Swal && typeof window.Swal.fire === 'function') {
                        window.Swal.fire({
                            title: 'Aguarde',
                            text: 'Gerando seu export...',
                            allowEscapeKey: false,
                            allowOutsideClick: false,
                            showConfirmButton: false,
                            didOpen: function() {
                                window.Swal.showLoading();
                            }
                        });
                        return;
                    }

                    if (typeof window.swal === 'function') {
                        window.swal({
                            title: 'Aguarde',
                            text: 'Gerando seu export...',
                            buttons: false,
                            closeOnClickOutside: false,
                            closeOnEsc: false
                        });
                        return;
                    }

                    showFallbackOverlay();
                }
                
                function hideExportAlert() {
                    if (window.Swal && typeof window.Swal.close === 'function') {
                        window.Swal.close();
                    }

                    if (typeof window.swal === 'function' && typeof window.swal.close === 'function') {
                        window.swal.close();
                    }

                    const overlay = document.getElementById('export-loading-overlay');
                    if (overlay) {
                        overlay.remove();
                    }
                }

                function getFileNameFromResponse(response) {
                    const disposition = response.headers.get('Content-Disposition') || '';
                    const utf8Match = disposition.match(/filename\*=UTF-8''([^;]+)/i);

                    if (utf8Match && utf8Match[1]) {
                        return decodeURIComponent(utf8Match[1]).replace(/"/g, '').trim();
                    }

                    const fallbackMatch = disposition.match(/filename=([^;]+)/i);
                    if (fallbackMatch && fallbackMatch[1]) {
                        return fallbackMatch[1].replace(/"/g, '').trim();
                    }

                    return null;
                }

                function triggerDownload(blob, fileName) {
                    const objectUrl = window.URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = objectUrl;
                    link.download = fileName || 'relatorio-estoque-produto';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    window.URL.revokeObjectURL(objectUrl);
                }

                $(document).on('click', '.js-export-relatorio', function(e) {
                    e.preventDefault();

                    const $btn = $(this);
                    const url = this.href;

                    $btn.addClass('disabled').attr('aria-disabled', 'true');
                    showExportAlert();
                    
                    fetch(url, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(function(response) {
                            if (!response.ok) {
                                throw new Error('Falha ao gerar exportação.');
                            }

                            return Promise.all([response.blob(), getFileNameFromResponse(response)]);
                        })
                        .then(function(result) {
                            const blob = result[0];
                            const fileName = result[1];
                            triggerDownload(blob, fileName);
                        })
                        .catch(function() {
                            window.location.href = url;
                        })
                        .finally(function() {
                            hideExportAlert();
                            $btn.removeClass('disabled').removeAttr('aria-disabled');
                    
                });
            })();
        </script>
    @endif
@endsection
