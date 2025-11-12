<div class="d-flex justify-content-between align-items-center mb-3">
  <h5 class="mb-0">Chamado #<?php echo e($chamado->numero_chamado); ?></h5>
  <a href="#" class="btn btn-outline-secondary" onclick="MANUT?.loadChamadosIndex(); return false;">
    <i class="fa fa-arrow-left"></i> Voltar
  </a>
</div>

<div class="card mb-3">
  <div class="card-body row g-3">
    <div class="col-md-3"><strong>Operador:</strong><br><?php echo e($chamado->operador?->name); ?></div>
    <div class="col-md-3"><strong>Prevista:</strong><br><?php echo e(\Carbon\Carbon::parse($chamado->data_exec_prevista)->format('d/m/Y')); ?></div>
    <div class="col-md-3"><strong>Status:</strong><br><span class="badge bg-info"><?php echo e(strtoupper($chamado->status)); ?></span></div>
    <div class="col-md-3"><strong>Equipamento:</strong><br><?php echo e($chamado->equipamento_nome ?? '-'); ?></div>
    <div class="col-12"><strong>Observações:</strong><br><?php echo e($chamado->observacoes ?? '-'); ?></div>
  </div>
</div>

<?php if(!empty($itens)): ?>
<div class="card">
  <div class="card-body table-responsive">
    <h6 class="mb-3">Materiais planejados</h6>
    <table class="table table-striped table-sm">
      <thead><tr><th>SKU</th><th>Produto</th><th>Un.</th><th>Qtd</th></tr></thead>
      <tbody>
        <?php $__currentLoopData = $itens; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
          <tr>
            <td><?php echo e($i->sku_cache); ?></td>
            <td><?php echo e($i->desc_cache); ?></td>
            <td><?php echo e($i->unidade); ?></td>
            <td><?php echo e(number_format($i->qtd_prevista, 3, ',', '.')); ?></td>
          </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if(($chamado->status ?? 'aberto') === 'aberto'): ?>
  <div class="d-flex justify-content-end gap-2 mt-3">
    <button class="btn btn-outline-success js-gerar-os" data-id="<?php echo e($chamado->id); ?>"><i class="fa fa-gears"></i> Gerar OS</button>
    <button class="btn btn-outline-danger js-cancelar-chamado" data-id="<?php echo e($chamado->id); ?>"><i class="fa fa-ban"></i> Cancelar</button>
  </div>
<?php endif; ?>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/manutencao/chamados/show.blade.php ENDPATH**/ ?>