
<div class="page-header mb-3 em-header">
    <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <div class="d-flex align-items-center gap-3">
            <div class="ph-icon d-none d-sm-inline-flex me-2">
                <i class="bi bi-box-seam"></i>
            </div>
            <div>
                <h1 class="page-title mb-0">Entrada de Mercadorias</h1>
                <div class="page-subtitle text-muted small">
                    Registre e acompanhe entradas por pedido, sem pedido ou via XML.
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 ms-auto">

            <nav aria-label="breadcrumb" class="ms-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="<?php echo e(url('/')); ?>" class="text-decoration-none">Início</a>
                    </li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Entrada de Mercadorias</li>
                </ol>
            </nav>
        </div>
    </div>
</div>

<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header card-no-border">
                        <div class="card-header-right-icon">
                            <a class="btn btn-primary f-w-500" id="btn_entrada" onclick="CadEntradaMerc();">
                                Incluir Entrada de Mercadorias
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">
                                <table class="table table-sm align-middle" id="index_entradaMerc">
                                    <thead>
                                        <tr>
                                            <th>Id</th>
                                            <th>Nº Pedido Compra</th>
                                            <th>Produto</th>
                                            <th>SKU</th>
                                            <th>Fornecedor</th>
                                            <th>Data Entrada</th>
                                            <th>Quantidade</th>
                                            <th>Valor Unit.</th>
                                            <th>Valor Total</th>
                                            <th>Depósito</th>
                                            <th>Galpão</th>
                                            <th>Local</th>
                                            <th>Modo de Inclusão</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $__empty_1 = true; $__currentLoopData = $itens; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                            <tr id="entrada-row-<?php echo e($row->entrada_id); ?>">
                                                <td><?php echo e($row->entrada_id); ?></td>
                                                <td><?php echo e($row->pedido_id ?? ''); ?></td>
                                                <td><?php echo e($row->produto); ?></td>
                                                <td><?php echo e($row->sku); ?></td>
                                                <td><?php echo e($row->fornecedor); ?></td>
                                                <td><?php echo e(\Carbon\Carbon::parse($row->data_entrada)->format('d/m/Y H:i')); ?>

                                                </td>
                                                <td><?php echo e(number_format((float) $row->qtd, 0, ',', '.')); ?></td>
                                                <td>R$ <?php echo e(number_format((float) $row->valor_unit, 2, ',', '.')); ?></td>
                                                <td>R$ <?php echo e(number_format((float) $row->valor_total, 2, ',', '.')); ?></td>
                                                <td><?php echo e($row->deposito); ?></td>
                                                <td><?php echo e($row->galpao); ?></td>
                                                <td><?php echo e($row->local); ?></td>
                                                <td><?php echo e(ucfirst($row->modo_inclusao)); ?></td>
                                                <td>
                                                    <?php $st = strtolower($row->status); ?>
                                                    <?php if($st === 'aprovado'): ?>
                                                        <span class="badge bg-success">Aprovado</span>
                                                    <?php elseif($st === 'pendente'): ?>
                                                        <span class="badge bg-secondary">Pendente</span>
                                                    <?php elseif($st === 'cancelado'): ?>
                                                        <span class="badge bg-danger">Cancelado</span>
                                                    <?php else: ?>
                                                        <span
                                                            class="badge bg-warning text-dark"><?php echo e(ucfirst($st)); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                            <tr>
                                                <td colspan="14" class="text-center text-muted py-4">Sem registros.
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="mt-2">
                            <?php echo e($itens->links()); ?>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<div class="modal fade" id="modalItensEntrada" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Itens da Entrada <span id="mi-title"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="mi-header" class="mb-3 small text-muted"></div>

                <div class="table-responsive">
                    <table class="table table-striped table-sm" id="tblItensEntrada">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>ID Produto</th>
                                <th>Produto</th>
                                <th>NCM</th>
                                <th>Qtd</th>
                                <th>Vl. Unit</th>
                                <th>Vl. Total</th>
                                <th>Lote</th>
                                <th>Série</th>
                                <th>Depósito</th>
                                <th>Galpão</th>
                                <th>Local</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Totais:</th>
                                <th id="mi-t-qtd">0</th>
                                <th></th>
                                <th id="mi-t-vtot">0,00</th>
                                <th colspan="5"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button id="mi-export" class="btn btn-outline-primary btn-sm">Exportar CSV</button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<style>
    #index_entradaMerc thead th {
        color: #212529 !important;
        background-color: #f8f9fa !important;
        font-weight: 600;
    }

    div.dataTables_scrollHead thead th {
        color: #212529 !important;
        background-color: #f8f9fa !important;
        font-weight: 600;
    }

    /* DataTables v2 */
    div.dt-scroll-head thead th {
        color: #212529 !important;
        background-color: #f8f9fa !important;
        font-weight: 600;
    }

    /* ====== PAGE HEADER — Entrada de Mercadorias (escopo local) ====== */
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
    }

    /* Breadcrumb do header */
    .em-header .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
        margin: .25rem 0 0 0;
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

    /* Tornar sticky só o header de Entrada de Mercadorias em telas grandes */
    @media (min-width: 992px) {
        .em-header {
            position: sticky;
            top: 12px;
            z-index: 2;
        }
    }
</style>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/movimentacao/entrada_mercadoria/index.blade.php ENDPATH**/ ?>