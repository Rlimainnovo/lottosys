<div class="table-responsive">
    <table class="table table-sm mb-3" id="galpoes-dep-table-<?php echo e($deposito->id); ?>">
        <thead class="table-light">
            <tr>
                <th class="text-dark fw-bold">ID</th>
                <th class="text-dark fw-bold">Galpões</th>
                <th class="text-dark fw-bold">Obs</th>
                <th class="text-start">N° Locais</th>
                <th class="text-dark fw-bold">Criado</th>
                <th class="text-dark fw-bold">Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $galpoes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($g->id); ?></td>
                    <td><?php echo e($g->nome); ?></td>
                    <td><?php echo e($g->obs); ?></td>
                    <td>
                        
                        <?php echo e($g->locais_total); ?>

                    </td>
                    <td><?php echo e($g->created_at ? \Illuminate\Support\Carbon::parse($g->created_at)->format('d/m/Y H:i') : '-'); ?>

                    </td>
                    <td class="text-start">
                        <a href="javascript:void(0)" class="link-editar-galpao" data-galpao="<?php echo e($g->id); ?>"
                            data-deposito="<?php echo e($deposito->id); ?>" title="Editar galpão" data-bs-toggle="tooltip">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <a href="javascript:void(0)" class="link-locais-galpao" data-galpao="<?php echo e($g->id); ?>"
                            title="Ver Locais">
                            <i class="fa-solid fa-sitemap" data-bs-toggle="tooltip"></i>
                        </a>
                        <a href="javascript:void(0)" class="link-criar-local" data-galpao="<?php echo e($g->id); ?>"
                            title="Criar Local">
                            <i class="fa-solid fa-circle-plus text-success" data-bs-toggle="tooltip"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
</div>


<div class="placeholder-locais"></div>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/cadastros/depositos/galpoes.blade.php ENDPATH**/ ?>