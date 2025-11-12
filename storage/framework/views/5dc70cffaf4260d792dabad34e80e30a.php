
<?php $__env->startSection('title', 'Supply Chain — Novo'); ?>


<?php $__env->startSection('css'); ?>
    <style>
        /* =========================================================
                             SUPPLY CHAIN NOVO – LAYOUT & NAV
               (mantido como estava)
            ========================================================= */

        /* ===== 0) Layout colado à esquerda ===== */
        .scn-edge .container-fluid {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        .scn-edge .row {
            --bs-gutter-x: 0;
        }

        .scn-edge .col-left {
            padding-left: 0 !important;
        }

        .page-body {
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        /* ===== 1) Tokens do módulo ===== */
        .scn-menu {
            --sc-accent: #0094B5;
            --sc-accent-12: rgba(0, 148, 181, .12);
            --sc-sep: #eef0f4;
        }

        /* ===== 2) Rail lateral ===== */
        .scn-rail {
            --sc-sticky-top: 84px;
            position: sticky;
            top: var(--sc-sticky-top);
            background: linear-gradient(180deg, #f9fbfd 0%, #f5f7fb 100%);
            border-right: 1px solid #e6ebf1;
            padding: 12px;
            min-height: calc(100vh - var(--sc-sticky-top));
        }

        /* ===== 3) Painel do menu ===== */
        .scn-menu {
            background: #fff;
            border: 1px solid #e6ebf1;
            border-radius: 14px;
            box-shadow: 0 2px 6px rgba(16, 24, 40, .05);
            padding: 1.25rem .75rem;
        }

        .scn-menu .menu-header {
            font-weight: 700;
            text-transform: uppercase;
            font-size: .95rem;
            color: #2b3035;
            padding: .25rem .5rem .9rem .5rem;
            border-bottom: 1px solid var(--sc-sep);
            margin: 0 .25rem .75rem;
        }

        /* ===== 4) Títulos de grupos ===== */
        .scn-menu .menu-title {
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
            font-size: .82rem;
            color: #7a8796;
            margin: 1rem .5rem .35rem .75rem;
        }

        /* ===== 5) Itens ===== */
        .scn-menu .menu-items {
            list-style: none;
            margin: 0;
            padding: 0 .5rem;
        }

        .scn-menu .menu-link {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .75rem .9rem;
            border-radius: .75rem;
            color: #1f2937;
            text-decoration: none;
            transition: background .18s ease, color .18s ease, box-shadow .18s ease;
        }

        .scn-menu .menu-link:hover {
            background: #f1f5f9;
            color: #0b1520;
        }

        .scn-menu .menu-link i.fa-solid {
            font-size: 1.05rem;
            width: 1.25rem;
            text-align: center;
            opacity: .9;
            flex-shrink: 0;
        }

        .scn-menu .menu-link.active {
            background: var(--sc-accent);
            color: #fff !important;
            box-shadow: 0 2px 6px rgba(0, 0, 0, .08);
        }

        .scn-menu .menu-link.active i.fa-solid {
            color: #fff;
            opacity: 1;
        }

        .scn-menu .menu-group+.menu-group {
            border-top: 1px solid var(--sc-sep);
            padding-top: .75rem;
        }

        /* ===== 6) Scroll seguro ===== */
        .scn-menu .scn-scroll {
            max-height: calc(100vh - 170px);
            overflow: auto;
            overscroll-behavior: contain;
        }

        /* ===== 7) Mobile ===== */
        @media (max-width:991.98px) {
            .scn-rail {
                border-right: 0;
                padding: 8px;
            }

            .scn-menu .menu-link {
                padding: .9rem 1rem;
            }
        }
    </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('main_content'); ?>
    <?php
        $scMenu = [
            [
                'title' => 'Dashboard',
                'items' => [
                    ['key' => 'painel-producao', 'label' => 'Painel Produção', 'href' => '#', 'fa' => 'fa-industry'],
                ],
            ],
            [
                'title' => 'Cadastros',
                'items' => [
                    ['key' => 'cad-bens', 'label' => 'Bens Imobilizados', 'href' => '#', 'fa' => 'fa-building-columns'],
                    ['key' => 'cad-grupo-bens', 'label' => 'Grupo de Bens', 'href' => '#', 'fa' => 'fa-layer-group'],
                    [
                        'key' => 'cad-centros-custo',
                        'label' => 'Centro de Custos',
                        'href' => '#',
                        'fa' => 'fa-diagram-project',
                    ],
                    ['key' => 'cad-fornecedores', 'label' => 'Fornecedores', 'href' => '#', 'fa' => 'fa-truck'],
                    [
                        'key' => 'cad-transportadoras',
                        'label' => 'Transportadoras',
                        'href' => '#',
                        'fa' => 'fa-truck-fast',
                    ],
                    [
                        'key' => 'cad-materiais',
                        'label' => 'Materiais e Produtos',
                        'href' => '#',
                        'fa' => 'fa-boxes-stacked',
                    ],
                    [
                        'key' => 'cad-locais',
                        'label' => 'Locais de Armazenamento',
                        'href' => '#',
                        'fa' => 'fa-warehouse',
                    ],
                ],
            ],
            [
                'title' => 'Movimentação',
                'items' => [
                    [
                        'key' => 'pedidos-compra',
                        'label' => 'Pedidos de Compra',
                        'href' => '#',
                        'fa' => 'fa-cart-shopping',
                    ],
                    ['key' => 'entrada', 'label' => 'Entradas de Mercadoria', 'href' => '#', 'fa' => 'fa-warehouse'],
                    [
                        'key' => 'saida',
                        'label' => 'Pedido de Saída',
                        'href' => '#',
                        'fa' => 'fa-arrow-right-from-bracket',
                    ],
                    [
                        'key' => 'transferencia',
                        'label' => 'Transferências de Produtos',
                        'href' => '#',
                        'fa' => 'fa-right-left',
                    ],
                    [
                        'key' => 'agrupamentos',
                        'label' => 'Agrupamentos de Produtos',
                        'href' => '#',
                        'fa' => 'fa-boxes-stacked',
                    ],
                ],
            ],
            [
                'title' => 'Relatórios',
                'items' => [
                    [
                        'key' => 'rel-movimentacao',
                        'label' => 'Movimentação de Mercadorias',
                        'href' => '#',
                        'fa' => 'fa-file-lines',
                    ],
                ],
            ],
            [
                'title' => 'Manutenção',
                'items' => [
                    [
                        'key' => 'manut-chamados',
                        'label' => 'Chamados',
                        'href' => route('sc.manut.chamados.index'),
                        'fa' => 'fa-screwdriver-wrench',
                        'ajax' => true,
                    ],
                    [
                        'key' => 'manut-os',
                        'label' => 'Ordens de Serviço',
                        'href' => route('sc.manut.os.index'),
                        'fa' => 'fa-list-check',
                        'ajax' => true,
                    ],
                ],
            ],
        ];
        $scActive = $scActive ?? 'entrada';
    ?>

    <div class="scn-edge">
        <div class="container-fluid">
            <div class="row">
                
                <div class="col-12 col-lg-3 col-xl-3 col-xxl-3 col-left">
                    <div class="scn-rail sticky-top">
                        <?php echo $__env->make('supplychain_novo.partials.nav', compact('scMenu', 'scActive'), array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    </div>
                </div>

                
                <div class="col-12 col-lg-9 col-xl-9 col-xxl-9 ps-lg-3">
                    <div id="sc-content">
                        <?php if(isset($contentView)): ?>
                            <?php echo $__env->make($contentView, $contentData ?? [], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <?php else: ?>
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="mb-1">Dashboard Supply Chain Novo</h5>
                                    <div class="text-muted">Conteúdo inicial aqui…</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('#sc-content');
            const loadingHTML = `
    <div class="text-center p-5">
      <div class="spinner-border text-primary"></div>
      <p class="mt-2 mb-0">Carregando…</p>
    </div>`;

            // --- util: decide se devemos tratar via AJAX
            function shouldHandleAjax(href) {
                if (!href || href === '#' || href.startsWith('javascript:')) return false;
                try {
                    const url = new URL(href, window.location.origin);
                    const sameOrigin = (url.origin === window.location.origin);
                    const isFile = /\.(pdf|xls|xlsx|csv|doc|docx|zip|rar|7z|png|jpg|jpeg|gif|svg)$/i.test(url
                        .pathname);
                    return sameOrigin && !isFile;
                } catch (e) {
                    return false;
                }
            }

            function setActive(link) {
                document.querySelectorAll('.scn-menu .menu-link.active').forEach(el => el.classList.remove(
                    'active'));
                if (link && link.classList.contains('menu-link')) {
                    link.classList.add('active');
                    link.setAttribute('aria-current', 'page');
                }
            }

            async function loadIntoContent(url, push = true) {
                if (!container) return;
                container.innerHTML = loadingHTML;
                try {
                    const resp = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const html = await resp.text();
                    container.innerHTML = html;

                    // Rebind de links AJAX internos (qualquer <a class="js-load"> dentro do conteúdo)
                    container.querySelectorAll('a.js-load[href]').forEach(a => {
                        a.addEventListener('click', function(ev) {
                            const href = a.getAttribute('href');
                            if (shouldHandleAjax(href)) {
                                ev.preventDefault();
                                loadIntoContent(href, true);
                            }
                        });
                    });

                    if (push) window.history.pushState({
                        ajax: true
                    }, '', url);
                } catch (e) {
                    container.innerHTML = `<div class="alert alert-danger">Falha ao carregar o conteúdo.</div>`;
                }
            }

            // Intercepta cliques do MENU (sempre que possível)
            document.body.addEventListener('click', function(e) {
                const a = e.target.closest('.scn-menu .menu-link');
                if (!a) return;
                const href = a.getAttribute('href') || '#';

                // Só AJAX se fizer sentido (mesma origem e não arquivo)
                if (!shouldHandleAjax(href)) return;

                e.preventDefault();
                setActive(a);
                loadIntoContent(href, true);
            });

            // Intercepta cliques em qualquer <a class="js-load"> que esteja fora do menu (ex.: dentro do #sc-content)
            document.body.addEventListener('click', function(e) {
                const a = e.target.closest('a.js-load[href]');
                if (!a) return;
                // Evita duplicar com o handler do menu
                if (a.closest('.scn-menu')) return;
                const href = a.getAttribute('href') || '#';
                if (!shouldHandleAjax(href)) return;

                e.preventDefault();
                loadIntoContent(href, true);
            });

            // Navegação do histórico
            window.addEventListener('popstate', function(ev) {
                // Em back/forward, tenta recarregar a URL atual via AJAX
                if (shouldHandleAjax(location.href)) {
                    loadIntoContent(location.href, false);
                }
            });
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain_novo/index.blade.php ENDPATH**/ ?>