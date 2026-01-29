

<?php $__env->startSection('title', 'Entrada de Mercadorias'); ?>

<?php $__env->startSection('css'); ?>
  <?php echo $__env->make('estoque.partials.styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

  <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/jquery.dataTables.css')); ?>">
  <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/dataTables.bootstrap5.css')); ?>">
  <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/buttons.bootstrap5.css')); ?>">
   <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/sweetalert2.css')); ?>">

  
  <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/select2.css')); ?>">

  <style>
    #index_entradaMerc thead th,
    #index_entradaMerc tbody td {
      text-align: left !important;
      white-space: nowrap;
      vertical-align: middle;
    }
    #index_entradaMerc thead th {
      color: #212529 !important;
      background-color: #f8f9fa !important;
      font-weight: 700;
    }
    .dt-buttons .btn { margin-right: .35rem; }
  </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('main_content'); ?>
<div class="container-fluid mt-3">
  <div class="row">
    <div class="col-lg-3 col-xl-2">
      <?php echo $__env->make('estoque.partials.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </div>

    <div class="col-lg-9 col-xl-10">
      <div id="retorno_entrada_mercadorias">
        <?php echo $__env->make('supplychain.movimentacao.entrada_mercadoria.partials.index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
      entradaIndex:  <?php echo json_encode(route('estoque.entrada.index'), 15, 512) ?>,
      entradaCreate: <?php echo json_encode(route('estoque.entrada.create'), 15, 512) ?>,
      entradaStore:  <?php echo json_encode(route('estoque.entrada.store'), 15, 512) ?>,

      entradaAprovar:     <?php echo json_encode(route('estoque.entrada.aprovar', ['id' => '__ID__']), 512) ?>,
      entradaPedidoItens: <?php echo json_encode(route('estoque.entrada.pedido.itens', ['id' => '__ID__']), 512) ?>,
      itensEntrada:       <?php echo json_encode(route('estoque.entrada.itensEntrada', ['id' => '__ID__']), 512) ?>,

      galpoesPorDepositoEntrada: <?php echo json_encode(route('estoque.entrada.galpoesPorDeposito', ['deposito' => '__ID__']), 512) ?>,
      locaisPorGalpaoEntrada:    <?php echo json_encode(route('estoque.entrada.locaisPorGalpao', ['galpao' => '__ID__']), 512) ?>,

      localQuickStore: <?php echo json_encode(route('estoque.entrada.locais.quickStore'), 15, 512) ?>,

      fornecedoresSelect2: <?php echo json_encode(route('fornecedores.select2'), 15, 512) ?>,
      produtosSelect2:     <?php echo json_encode(route('produtos.select2.semNoteiro'), 15, 512) ?>,
      produtosSaldo:       <?php echo json_encode(route('produtos.saldo'), 15, 512) ?>,
    });

    window.SC_DATA = Object.assign({}, window.SC_DATA || {}, {
      userName:  <?php echo json_encode(auth()->user()->name ?? '', 15, 512) ?>,
      depositos: <?php echo json_encode($depositos ?? [], 15, 512) ?>,
    });
  </script>

  <script src="<?php echo e(asset('assets/js/entrada_mercadoria.js')); ?>"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/movimentacao/entrada_mercadoria/index.blade.php ENDPATH**/ ?>