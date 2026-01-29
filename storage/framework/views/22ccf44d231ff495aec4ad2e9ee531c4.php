

<?php $__env->startSection('title', 'Transferência de Produtos'); ?>

<?php $__env->startSection('css'); ?>
    <?php echo $__env->make('estoque.partials.styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/jquery.dataTables.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/dataTables.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/buttons.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/sweetalert2.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/select2.css')); ?>">
<?php $__env->stopSection(); ?>

<?php $__env->startSection('main_content'); ?>
    <div class="container-fluid mt-3">
        <div class="row">

            <div class="col-lg-3 col-xl-2">
                <?php echo $__env->make('estoque.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>

            <div class="col-lg-9 col-xl-10">
                <div id="retorno_transferencias">
                    <?php echo $__env->make('supplyChain.movimentacao.transferencia.partials.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </div>
            </div>

        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/jquery.dataTables.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/dataTables.bootstrap5.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.buttons.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/jszip.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.html5.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.print.min.js')); ?>"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?php echo e(asset('assets/js/select2/select2.full.min.js')); ?>"></script>

    <script>
        window.SC_ROUTES = Object.assign({}, window.SC_ROUTES || {}, {
            transfIndex: <?php echo json_encode(route('estoque.transferencias.index'), 15, 512) ?>,
            transfStore: <?php echo json_encode(route('estoque.transferencias.store'), 15, 512) ?>,

            transfBuscarProd: <?php echo json_encode(route('estoque.transferencias.buscar_produtos'), 15, 512) ?>,
            transfResumo: <?php echo json_encode(route('estoque.transferencias.resumo_produto'), 15, 512) ?>,
            transfDepositos: <?php echo json_encode(route('estoque.transferencias.depositos'), 15, 512) ?>,

            // ✅ NOMES QUE O JS USA COMO FALLBACK:
            transfEnderecosDep: <?php echo json_encode(route('estoque.transferencias.enderecos_por_deposito', ['depositoId' => '__ID__']), 512) ?>,
            transfGalpoesDep: <?php echo json_encode(route('estoque.transferencias.galpoes_por_deposito', ['depositoId' => '__ID__']), 512) ?>,
            transfLocaisGalp: <?php echo json_encode(route('estoque.transferencias.locais_por_galpao', ['galpaoId' => '__ID__']), 512) ?>,

            transfHistorico: <?php echo json_encode(route('estoque.transferencias.historico_produto'), 15, 512) ?>,

            transfNoteiros: <?php echo json_encode(route('estoque.transferencias.noteiros'), 15, 512) ?>,
            transfNoteirosEndereco: <?php echo json_encode(route('estoque.transferencias.noteiros_por_endereco'), 15, 512) ?>,
        });
    </script>


    
    <script src="<?php echo e(asset('assets/js/transferencia.js')); ?>"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/movimentacao/transferencia/index.blade.php ENDPATH**/ ?>