
<?php $__env->startSection('title','Chamados'); ?>

<?php $__env->startSection('css'); ?>
  <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/jquery.dataTables.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/buttons.bootstrap5.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/select.bootstrap5.css')); ?>">
  <style>
    .sc-page { --sc-accent:#0094B5; }
    .badge-status{font-size:.75rem}
  </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="sc-page">
  <div class="container-fluid product-report-wrapper">

    
    <?php if(View::exists('components.sc-page-header')): ?>
      <?php if (isset($component)) { $__componentOriginalb041584673505c7d3e86f9f899281202 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb041584673505c7d3e86f9f899281202 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sc-page-header','data' => ['title' => 'Chamados','subtitle' => 'Registro e acompanhamento de chamados.','icon' => 'fa-screwdriver-wrench','sticky' => 'true','skin' => 'panel','breadcrumbs' => [
          ['label'=>'Início','href'=>route('supplychain.novo.index') ?? '#'],
          ['label'=>'Supply Chain'],
          ['label'=>'Chamados', 'active'=>true]
        ]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sc-page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Chamados','subtitle' => 'Registro e acompanhamento de chamados.','icon' => 'fa-screwdriver-wrench','sticky' => 'true','skin' => 'panel','breadcrumbs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
          ['label'=>'Início','href'=>route('supplychain.novo.index') ?? '#'],
          ['label'=>'Supply Chain'],
          ['label'=>'Chamados', 'active'=>true]
        ])]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb041584673505c7d3e86f9f899281202)): ?>
<?php $attributes = $__attributesOriginalb041584673505c7d3e86f9f899281202; ?>
<?php unset($__attributesOriginalb041584673505c7d3e86f9f899281202); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb041584673505c7d3e86f9f899281202)): ?>
<?php $component = $__componentOriginalb041584673505c7d3e86f9f899281202; ?>
<?php unset($__componentOriginalb041584673505c7d3e86f9f899281202); ?>
<?php endif; ?>
    <?php endif; ?>

    
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select id="f-status" class="form-select">
              <option value="">Todos</option>
              <option>aberto</option>
              <option>em_andamento</option>
              <option>aguardando_peca</option>
              <option>aguardando_aprovacao</option>
              <option>finalizado</option>
              <option>cancelado</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Prioridade</label>
            <select id="f-prioridade" class="form-select">
              <option value="">Todas</option>
              <option>baixa</option>
              <option>media</option>
              <option>alta</option>
              <option>critica</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label">Tipo</label>
            <select id="f-tipo" class="form-select">
              <option value="">Todos</option>
              <option>manutencao_interna</option>
              <option>manutencao_externa</option>
              <option>suporte</option>
              <option>solicitacao</option>
              <option>instalacao</option>
              <option>calibracao</option>
              <option>preventiva</option>
              <option>corretiva</option>
              <option>outros</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label">Busca</label>
            <input id="f-q" class="form-control" placeholder="Nº chamado / cliente">
          </div>
          <div class="col-md-3 text-end">
            <a href="<?php echo e(route('supplychain.chamados.create')); ?>" class="btn btn-primary">
              <i class="fa fa-plus"></i> Novo Chamado
            </a>
          </div>
        </div>
      </div>
    </div>

    
    <div class="card">
      <div class="card-body">
        <table id="tb-chamados" class="display table table-striped" style="width:100%">
          <thead>
            <tr>
              <th>Nº</th>
              <th>Status</th>
              <th>Prior.</th>
              <th>Tipo</th>
              <th>Cliente</th>
              <th>Técnico</th>
              <th>Abertura</th>
              <th>Horas</th>
              <th>Ações</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>

  </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('script'); ?>
  <script>
    window.SC_ROUTES = window.SC_ROUTES || {};
    window.SC_ROUTES.chamados = <?php echo json_encode($routes, 15, 512) ?>;
  </script>
  <script src="<?php echo e(asset('assets/js/jquery.dataTables.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/dataTables.bootstrap5.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/dataTables.buttons.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/buttons.bootstrap5.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/jszip.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/pdfmake.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/vfs_fonts.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/buttons.html5.min.js')); ?>"></script>
  <script src="<?php echo e(asset('assets/js/buttons.print.min.js')); ?>"></script>

  <script src="<?php echo e(asset('assets/js/chamados.js')); ?>"></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/chamados/index.blade.php ENDPATH**/ ?>