

<?php
    // Só dígitos
    function sc_digits($v)
    {
        return $v !== null ? preg_replace('/\D+/', '', (string) $v) : null;
    }

    function sc_fmt_cpf($v)
    {
        $d = sc_digits($v);
        if (strlen($d) !== 11) {
            return $v ?: null;
        }
        return sprintf(
            '%s%s%s.%s%s%s.%s%s%s-%s%s',
            $d[0],
            $d[1],
            $d[2],
            $d[3],
            $d[4],
            $d[5],
            $d[6],
            $d[7],
            $d[8],
            $d[9],
            $d[10],
        );
    }

    function sc_fmt_cnpj($v)
    {
        $d = sc_digits($v);
        if (strlen($d) !== 14) {
            return $v ?: null;
        }
        return sprintf(
            '%s%s.%s%s%s.%s%s%s/%s%s%s%s-%s%s',
            $d[0],
            $d[1],
            $d[2],
            $d[3],
            $d[4],
            $d[5],
            $d[6],
            $d[7],
            $d[8],
            $d[9],
            $d[10],
            $d[11],
            $d[12],
            $d[13],
        );
    }

    function sc_fmt_phone($v)
    {
        if (!$v) {
            return null;
        }
        // preserva internacional já com '+'
        if (is_string($v) && str_starts_with($v, '+')) {
            return $v;
        }
        $d = sc_digits($v);
        if (strlen($d) === 11) {
            // (99) 99999-9999
            return sprintf(
                '(%s%s) %s%s%s%s%s-%s%s%s%s',
                $d[0],
                $d[1],
                $d[2],
                $d[3],
                $d[4],
                $d[5],
                $d[6],
                $d[7],
                $d[8],
                $d[9],
                $d[10],
            );
        }
        if (strlen($d) === 10) {
            // (99) 9999-9999
            return sprintf(
                '(%s%s) %s%s%s%s-%s%s%s%s',
                $d[0],
                $d[1],
                $d[2],
                $d[3],
                $d[4],
                $d[5],
                $d[6],
                $d[7],
                $d[8],
                $d[9],
            );
        }
        return $v; // fallback
    }
?>


<div class="sc-page sc-page--forn">
    <div class="col-sm-12">
        <div class="container-fluid product-report-wrapper">
            <div class="page-header mb-3">
                <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ph-icon d-none d-sm-inline-flex me-2">
                            <i class="bi bi-people"></i>
                        </div>
                        <div>
                            <h1 class="page-title mb-0">Fornecedores</h1>
                            <div class="page-subtitle text-muted small">
                                Cadastre, consulte e gerencie seus fornecedores.
                            </div>
                        </div>
                    </div>

                    <nav aria-label="breadcrumb" class="ms-auto">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="<?php echo e(url('/')); ?>"
                                    class="text-decoration-none">Início</a></li>
                            <li class="breadcrumb-item">Supply Chain</li>
                            <li class="breadcrumb-item active" aria-current="page">Fornecedores</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header card-no-border">
                            <div class="card-header-right-icon">
                                <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadFonnecedores();">
                                    Incluir Fornecedor
                                </a>
                            </div>
                        </div>

                        
                        <div class="card-body">
                            <div class="product-report">
                                <?php if(session('success')): ?>
                                    <div class="alert alert-success"><?php echo e(session('success')); ?></div>
                                <?php endif; ?>
                                <?php if(session('error')): ?>
                                    <div class="alert alert-danger"><?php echo e(session('error')); ?></div>
                                <?php endif; ?>

                                <div class="recent-table table-responsive custom-scrollbar">
                                    <table class="table" id="fornecedores">
                                        <thead>
                                            <tr>
                                                <th class="text-start" style="width: 80px">Código</th>
                                                <th class="text-start">Fornecedor</th>
                                                <th class="text-start" style="width: 170px">CNPJ / CPF</th>
                                                <th class="text-start" style="width: 150px">Celular</th>
                                                <th class="text-start" style="width: 160px">Cidade / UF</th>
                                                <th class="text-start" style="width: 110px">Status</th>
                                                <th class="text-start" style="width: 220px">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $__empty_1 = true; $__currentLoopData = $fornecedores; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                <tr>
                                                    <td><?php echo e($f->id); ?></td>

                                                    <td>
                                                        <div class="fw-semibold"><?php echo e($f->nome ?? '-'); ?></div>
                                                        <div class="text-muted small"><?php echo e($f->nome_fantasia ?? ''); ?>

                                                        </div>

                                                        
                                                        <?php if($f->telefone || $f->email_principal): ?>
                                                            <div class="text-muted small mt-1">
                                                                <?php if($f->telefone): ?>
                                                                    Tel: <?php echo e(sc_fmt_phone($f->telefone)); ?>

                                                                <?php endif; ?>
                                                                <?php if($f->telefone && $f->email_principal): ?>
                                                                    •
                                                                <?php endif; ?>
                                                                <?php if($f->email_principal): ?>
                                                                    <?php echo e($f->email_principal); ?>

                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <?php
                                                            $doc = null;
                                                            if ($f->tipo_pessoa === 'PJ') {
                                                                $doc = sc_fmt_cnpj($f->cnpj);
                                                            } elseif ($f->tipo_pessoa === 'PF') {
                                                                $doc = sc_fmt_cpf($f->cpf);
                                                            }
                                                        ?>
                                                        <?php echo e($doc ?? '-'); ?>

                                                    </td>

                                                    <td><?php echo e(sc_fmt_phone($f->celular) ?? '-'); ?></td>

                                                    <td>
                                                        <?php echo e($f->cidade ? $f->cidade . ' / ' : ''); ?><?php echo e($f->uf ?? ''); ?>

                                                        <?php if($f->endereco || $f->numero || $f->bairro): ?>
                                                            <div class="text-muted small">
                                                                <?php echo e($f->endereco); ?>

                                                                <?php echo e($f->numero ? ', ' . $f->numero : ''); ?>

                                                                <?php echo e($f->bairro ? ' - ' . $f->bairro : ''); ?>

                                                                <?php if($f->cep): ?>
                                                                    • CEP: <?php echo e($f->cep); ?>

                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>

                                                    <td>
                                                        <?php if((int) $f->ativo === 1): ?>
                                                            <span class="badge bg-success">Ativo</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger">Inativo</span>
                                                        <?php endif; ?>
                                                    </td>

                                                    
                                                    <td class="td-actions text-nowrap">
                                                        <div class="common-align gap-2 flex-nowrap">
                                                            <a href="javascript:void(0)" class="link-editar-forn"
                                                                data-id="<?php echo e($f->id); ?>" title="Editar">
                                                                <i class="fa-solid fa-pen-to-square"
                                                                    style="font-size:18px;"></i>
                                                            </a>

                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted py-4">
                                                        Nenhum fornecedor cadastrado.
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* tabela respeita as larguras e fica mais compacta */
        #fornecedores {
            table-layout: fixed;
            width: 100%;
        }

        /* compacta padding das células (horizontal menor) */
        #fornecedores th,
        #fornecedores td {
            padding: .5rem .6rem;
            /* antes ~.75/.95 */
            vertical-align: middle;
        }

        /* Fornecedor ainda menor + quebra de linha */
        #fornecedores th:nth-child(2),
        #fornecedores td:nth-child(2),
        #fornecedores .wrap-col {
            max-width: 240px;
            /* ↓ estava 320, depois 280; agora 240 */
            white-space: normal !important;
            word-break: break-word;
        }

        /* CNPJ/CPF e Celular sempre em uma linha (encurta visualmente) */
        #fornecedores td:nth-child(3),
        #fornecedores td:nth-child(4),
        #fornecedores th:nth-child(3),
        #fornecedores th:nth-child(4) {
            white-space: nowrap;
        }

        /* Ações mais estreito */
        #fornecedores td:nth-child(7),
        #fornecedores th:nth-child(7) {
            width: 120px;
            white-space: nowrap;
        }

        /* Opcional: títulos menores nos thead para ganhar espaço */
        #fornecedores thead th {
            font-size: .92rem;
        }
    </style>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/cadastros/fornecedores/index_fornecedores.blade.php ENDPATH**/ ?>