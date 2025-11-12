<div class="product-report">
    <div class="recent-table table-responsive custom-scrollbar">
        <table class="table table-bordered table-hover align-middle text-dark">
            <thead>
                <tr>
                    <th>Nº Pedido</th>
                    <th>Fornecedor</th>
                    <th>Data</th>
                    <th>Total Produtos</th>
                    <th>Total Tributos</th>
                    <th>Total Pedido</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $pedidos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ped): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($ped->ped_id); ?></td>
                        <td><?php echo e($ped->fornecedor_nome); ?></td>
                        <td><?php echo e(\Carbon\Carbon::parse($ped->ped_data)->format('d/m/Y')); ?></td>
                        <td>R$ <?php echo e(number_format($ped->valor_total_produtos, 2, ',', '.')); ?></td>
                        <td>R$ <?php echo e(number_format($ped->valor_total_tributos, 2, ',', '.')); ?></td>
                        <td>R$ <?php echo e(number_format($ped->valor_total_pedido, 2, ',', '.')); ?></td>
                        <td><?php echo e($ped->ped_status); ?></td>
                        <td>
                            <a href="javascript:void(0)" class="link-editar-pedido" data-id="<?php echo e($ped->ped_id); ?>">
                                <i class="fa-solid fa-eye" title="Visualizar"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">Nenhum pedido encontrado</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/movimentacao/pedido_compra/partials/tabela.blade.php ENDPATH**/ ?>