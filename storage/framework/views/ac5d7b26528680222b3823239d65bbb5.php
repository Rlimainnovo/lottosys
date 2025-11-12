<div class="table-responsive">
    <table class="table table-bordered align-middle" id="locais-table-<?php echo e($galpao->id ?? $galpaoId); ?>">
        <thead class="table-light">
            <tr>
                <th class="text-dark fw-bold">ID</th>
                <th class="text-dark fw-bold">Locais</th>
                <th class="text-dark fw-bold">Rua</th>
                <th class="text-dark fw-bold">Observação</th>
                <th class="text-dark fw-bold">Criado em</th>
                <th class="text-dark fw-bold">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $locais; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $local): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($local->id); ?></td>
                    <td><?php echo e($local->local); ?></td>
                    <td><?php echo e($local->rua); ?></td>
                    <td><?php echo e($local->obs); ?></td>
                    <td><?php echo e($local->created_at ? \Illuminate\Support\Carbon::parse($local->created_at)->format('d/m/Y H:i') : '-'); ?>

                    </td>
                    <td><a href="javascript:void(0)" class="link-editar-local" data-local="<?php echo e($local->id); ?>"
                            data-galpao="<?php echo e($galpao->id); ?>" title="Editar local" data-bs-toggle="tooltip">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">Nenhum local cadastrado.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/cadastros/depositos/locais.blade.php ENDPATH**/ ?>