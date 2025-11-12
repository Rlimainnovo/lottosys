
<?php $__env->startSection('title', 'Novo Chamado'); ?>

<?php $__env->startPush('vendor_css'); ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
<?php $__env->stopPush(); ?>

<style>
    .form-control,
    .form-select {
        border: 1px solid var(--bs-border-color, #dee2e6);
        background: #fff;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--bs-primary, #0d6efd);
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .15);
    }

    .select2-container {
        width: 100% !important;
    }

    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--bs-border-color, #dee2e6);
        background: #fff;
        border-radius: .5rem;
        min-height: calc(2.5rem + 2px);
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: var(--bs-primary, #0d6efd);
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .15);
    }

    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        line-height: calc(2.5rem);
        padding: 0 .75rem;
    }

    .select2-container--bootstrap-5 .select2-selection__arrow {
        height: calc(2.5rem);
        right: .5rem;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple {
        min-height: calc(2.5rem + 2px);
        padding: .25rem .5rem;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__rendered {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        margin: 0;
        padding: .125rem .375rem;
        border-radius: .35rem;
    }

    .select2-container--bootstrap-5 .select2-dropdown {
        border-radius: .75rem;
        box-shadow: 0 12px 28px rgba(0, 0, 0, .12);
    }

    .select2-container--open .select2-dropdown--below {
        margin-top: .35rem;
    }

    .select2-container--open .select2-dropdown--above {
        margin-bottom: .35rem;
    }

    .select2-container.select2-container--open {
        z-index: 2055;
    }

    .card,
    .card-body,
    .container-fluid,
    .product-report-wrapper {
        overflow: visible;
    }
</style>

<?php $__env->startSection('main_content'); ?>
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper">

            <?php if(View::exists('components.sc-page-header')): ?>
                <?php if (isset($component)) { $__componentOriginalb041584673505c7d3e86f9f899281202 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb041584673505c7d3e86f9f899281202 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sc-page-header','data' => ['title' => 'Abrir Chamado','subtitle' => 'Cadastre um novo chamado.','icon' => 'fa-circle-plus','sticky' => 'true','skin' => 'panel','breadcrumbs' => [
                        ['label' => 'Chamados', 'href' => route('supplychain.chamados.index')],
                        ['label' => 'Abrir', 'active' => true],
                    ]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sc-page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Abrir Chamado','subtitle' => 'Cadastre um novo chamado.','icon' => 'fa-circle-plus','sticky' => 'true','skin' => 'panel','breadcrumbs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                        ['label' => 'Chamados', 'href' => route('supplychain.chamados.index')],
                        ['label' => 'Abrir', 'active' => true],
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

            <div class="card">
                <div class="card-body">
                    <form id="frm-chamado">
                        <?php echo csrf_field(); ?>

                        
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Categoria</label>
                                <select name="categoria" id="f_categoria" class="form-select" required>
                                    <option value="">— selecione —</option>
                                </select>
                                <div class="form-text">Vem da tabela <code>tipo_chamado</code>.</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Tipo</label>
                                <select name="tipo" id="f_tipo" class="form-select" required>
                                    <option value="">Selecione a categoria...</option>
                                </select>
                                <div class="form-text">Flags do tipo controlam os campos abaixo.</div>
                            </div>

                            <div class="col-md-4">
                                <div class="row g-3">
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label d-block">Gerar OS?</label>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" id="f_precisa_os"
                                                name="precisa_os" value="1">
                                            <label class="form-check-label" for="f_precisa_os">precisa_os = 1</label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label">Prioridade</label>
                                        <select name="prioridade" class="form-select">
                                            <option value="">—</option>
                                            <option value="baixa">Baixa</option>
                                            <option value="media" selected>Média</option>
                                            <option value="alta">Alta</option>
                                            <option value="critica">Crítica</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Data prevista</label>
                                <input type="date" class="form-control" name="data_exec_prevista">
                            </div>
                        </div>

                        <hr class="my-3">

                        
                        <div id="box-ext" class="row g-3" style="display:none">
                            <div class="col-md-4">
                                <label class="form-label">Operador (API Gecko)</label>
                                <select id="f_operador_id" name="operador_id" class="form-select"
                                    data-url="<?php echo e(route('supplychain.chamados.s2.operadores')); ?>"></select>
                                <div class="form-text">Busca em <?php echo e('api_dados_operadores.php'); ?>.</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">Local do operador</label>
                                <select id="f_operador_local_id" name="local_operador_id" class="form-select"
                                    data-url="<?php echo e(route('supplychain.chamados.s2.locais')); ?>"></select>
                                <input type="hidden" name="local_operador_nome" id="f_operador_local_nome">
                                <div class="form-text">Filtra por operador quando selecionado.</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label" for="f_equipamentos">Equipamentos</label>
                                <select id="f_equipamentos" name="equipamentos[]" class="form-select" multiple
                                    data-url="<?php echo e(route('supplychain.chamados.s2.maquinas')); ?>"></select>
                                <div class="form-text">Selecione 1 ou mais máquinas.</div>
                            </div>
                        </div>

                        <hr class="my-3">

                        
                        <div id="box-endereco" class="row g-3" style="display:none">
                            <div class="col-md-4">
                                <label class="form-label">Depósito</label>
                                <select name="deposito_id" id="f_dep" class="form-select">
                                    <option value="">— selecione —</option>
                                    <?php $__currentLoopData = $depositos ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <option value="<?php echo e($d->id); ?>"><?php echo e($d->nome); ?></option>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Galpão</label>
                                <select name="galpao_id" id="f_galp" class="form-select" disabled>
                                    <option value="">— selecione —</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Local</label>
                                <select name="local_id" id="f_local" class="form-select" disabled>
                                    <option value="">— selecione —</option>
                                </select>
                            </div>
                        </div>

                        
                        <div id="box-materiais" style="display:none">
                            <hr class="my-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <h6 class="mb-0">Materiais planejados</h6>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddItem">
                                    <i class="fa fa-plus"></i> Adicionar item
                                </button>
                            </div>

                            <div class="table-responsive mt-2">
                                <table class="table table-sm align-middle mb-0" id="tblItens">
                                    <thead>
                                        <tr>
                                            <th style="width:110px">Produto ID</th>
                                            <th>Unid.</th>
                                            <th style="width:120px">Qtd</th>
                                            <th style="width:180px">Depósito</th>
                                            <th style="width:180px">Galpão</th>
                                            <th style="width:220px">Local</th>
                                            <th class="text-end" style="width:70px">Ação</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr id="rowEmpty">
                                            <td colspan="7" class="text-center text-muted py-3">Nenhum material
                                                adicionado.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="form-text">Itens serão copiados para a OS/reservas ao gerar a OS.</div>
                        </div>

                        <hr class="my-3">

                        
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Executor (nome opcional)</label>
                                <input type="text" name="executor_nome" class="form-control" maxlength="150">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Observações</label>
                                <textarea name="observacoes" class="form-control" rows="2" maxlength="2000"></textarea>
                            </div>
                        </div>

                        <div class="mt-3 text-end">
                            <a href="<?php echo e(route('supplychain.chamados.index')); ?>"
                                class="btn btn-outline-secondary">Cancelar</a>
                            <button type="submit" class="btn btn-primary">Salvar</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('vendor_js'); ?>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?php $__env->stopPush(); ?>

<script>
    (function() {
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.chamados = {
            index: <?php echo json_encode(route('supplychain.chamados.index'), 15, 512) ?>,
            lista: <?php echo json_encode(route('supplychain.chamados.lista'), 15, 512) ?>,
            show: <?php echo json_encode(route('supplychain.chamados.show', ['id' => '__ID__']), 512) ?>,
            store: <?php echo json_encode(route('supplychain.chamados.store'), 15, 512) ?>,

            // Select2 (APIs Gecko)
            s2Operadores: <?php echo json_encode(route('supplychain.chamados.s2.operadores'), 15, 512) ?>,
            s2Locais: <?php echo json_encode(route('supplychain.chamados.s2.locais'), 15, 512) ?>,
            s2Maquinas: <?php echo json_encode(route('supplychain.chamados.s2.maquinas'), 15, 512) ?>,

            // Encadeamentos
            galpoesByDeposito: <?php echo json_encode(route('supplychain.chamados.galpoes', ['deposito_id' => '__ID__']), 512) ?>,
            locaisByGalpao: <?php echo json_encode(route('supplychain.chamados.locais', ['galpao_id' => '__ID__']), 512) ?>,

            // NOVOS (data-driven)
            tiposCategorias: <?php echo json_encode(route('supplychain.chamados.tipos.categorias'), 15, 512) ?>,
            tiposListar: <?php echo json_encode(route('supplychain.chamados.tipos.listar'), 15, 512) ?>,
        };
    })();
</script>

<script src="<?php echo e(asset('assets/js/chamados.js')); ?>?v=<?php echo e(filemtime(public_path('assets/js/chamados.js'))); ?>"></script>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/chamados/create.blade.php ENDPATH**/ ?>