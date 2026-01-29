
<?php $__env->startSection('title', 'Chamados'); ?>


<?php $__env->startSection('css'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/jquery.dataTables.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/buttons.bootstrap5.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/vendors/select.bootstrap5.css')); ?>">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">

    <style>
        .sc-page {
            --sc-accent: #0094B5;
        }

        /* cor base do botão INICIAR (ajuste se tiver um HEX exato) */
        :root {
            --status-iniciar: #F26A08;
        }

        /* Badge base */
        .badge-status {
            font-size: .75rem;
            padding: .4rem .6rem;
            border: 1px solid rgba(0, 0, 0, .08);
            border-radius: 999px;
            line-height: 1;
        }

        /* em_andamento: laranja contornado (igual ao INICIAR) */
        .badge-status.is-em-andamento {
            background: var(--status-iniciar);
            color: #fff;
            border-radius: var(--bs-border-radius-pill) !important;
            /* leve realce */
        }

        /* Select2 dentro de modal */
        .select2-container.select2-container--open {
            z-index: 2055 !important;
        }

        /* Ajustes de contraste (opcionais) para variantes Bootstrap */
        .badge-status.bg-warning {
            color: #8a5b00;
        }

        /* laranja legível */
        .badge-status.bg-info {
            color: #0b4d6e;
        }

        .badge-status.bg-success {
            color: #0d5e2b;
        }

        .badge-status.bg-danger {
            color: #7a1a1a;
        }

        .badge-status.bg-primary {
            color: #0a2f6e;
        }

        /* Wrapper dos botões do DataTable */
        .sc-page .dt-buttons {
            gap: .5rem;
            margin-bottom: .5rem;
        }

        /* Botões (Bootstrap integration e vanilla DT) */
        .sc-page .dt-buttons .btn,
        .sc-page .dt-buttons .dt-button {
            --dt-orange: #0094b5;
            /* ajuste aqui se mudar o tom */
            background: #fff !important;
            color: var(--dt-orange) !important;
            border: 1px solid var(--dt-orange) !important;
            border-radius: 12px !important;
            padding: .4rem .75rem !important;
            line-height: 1.2 !important;
            font-weight: 500 !important;
            box-shadow: none !important;
            background-image: none !important;
            /* remove gradiente padrão DT */
        }

        /* Hover / focus */
        .sc-page .dt-buttons .btn:hover,
        .sc-page .dt-buttons .dt-button:hover,
        .sc-page .dt-buttons .btn:focus,
        .sc-page .dt-buttons .dt-button:focus {
            background: var(--dt-orange) !important;
            color: #fff !important;
            box-shadow: 0 0 0 .2rem rgba(242, 106, 8, .18) !important;
        }

        /* Active */
        .sc-page .dt-buttons .btn:active,
        .sc-page .dt-buttons .dt-button:active {
            background: var(--dt-orange) !important;
            color: #fff !important;
            box-shadow: none !important;
        }

        /* Disabled/processing */
        .sc-page .dt-buttons .dt-button.disabled,
        .sc-page .dt-buttons .dt-button:disabled {
            opacity: .45 !important;
            pointer-events: none !important;
        }
    </style>
<?php $__env->stopSection(); ?>


<?php $__env->startSection('main_content'); ?>
    <div class="sc-page">
        <div class="container-fluid product-report-wrapper">

            <?php if(View::exists('components.sc-page-header')): ?>
                <?php if (isset($component)) { $__componentOriginalb041584673505c7d3e86f9f899281202 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb041584673505c7d3e86f9f899281202 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.sc-page-header','data' => ['title' => 'Chamados','subtitle' => 'Registro e acompanhamento de chamados.','icon' => 'fa-screwdriver-wrench','sticky' => 'true','skin' => 'panel','breadcrumbs' => [
                        [
                            'label' => 'Início',
                            'href' => Route::has('supplychain.novo.index') ? route('supplychain.novo.index') : '#',
                        ],
                        ['label' => 'Supply Chain'],
                        ['label' => 'Chamados', 'active' => true],
                    ]]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('sc-page-header'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'Chamados','subtitle' => 'Registro e acompanhamento de chamados.','icon' => 'fa-screwdriver-wrench','sticky' => 'true','skin' => 'panel','breadcrumbs' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute([
                        [
                            'label' => 'Início',
                            'href' => Route::has('supplychain.novo.index') ? route('supplychain.novo.index') : '#',
                        ],
                        ['label' => 'Supply Chain'],
                        ['label' => 'Chamados', 'active' => true],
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

                        <div class="col-md-4">
                            <label class="form-label">Busca</label>
                            <input id="f-q" class="form-control" placeholder="Nº chamado / cliente">
                        </div>

                        <div class="col-md-2 text-end">
                            <button type="button" class="btn btn-primary w-100" id="btn_open_mdl_chamado"
                                data-bs-toggle="modal" data-bs-target="#mdlChamado">
                                <i class="fa fa-plus"></i> Novo Chamado
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            
            <div class="card">
                <div class="card-body">
                    <table id="tb-chamados" class="display table table-striped w-100">
                        <thead>
                            <tr>
                                <th>Nº</th>
                                <th>Categoria</th>
                                <th>Tipo</th>
                                <th>Operador</th>
                                <th>Local</th>
                                <th>Equipamento</th>
                                <th>Data Abertura</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

        </div>
    </div>

    
    <div class="modal fade" id="mdlChamado" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-circle-plus me-2"></i> Abrir Chamado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <form id="frm-chamado"><?php echo csrf_field(); ?>
                        
                        <div class="row g-3">
                            <div class="col-md-2">
                                <label class="form-label">Nº chamado</label>
                                <input class="form-control" value="<?php echo e($numero_preview ?? '(automático)'); ?>" disabled>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Data de abertura</label>
                                <input class="form-control" value="<?php echo e($data_preview ?? '(automático)'); ?>" disabled>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Solicitante (login)</label>
                                <input class="form-control" value="<?php echo e(auth()->user()->first_name ?? 'Usuário'); ?>" disabled>
                                <input type="hidden" name="solicitante_id" value="<?php echo e(auth()->id()); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Prioridade</label>
                                <select name="prioridade" class="form-select">
                                    <option value="baixa">Baixa</option>
                                    <option value="media" selected>Média</option>
                                    <option value="alta">Alta</option>
                                    <option value="critica">Crítica</option>
                                </select>
                            </div>
                        </div>

                        
                        <div class="row g-3 mt-1">
                            <div class="col-md-5">
                                <label class="form-label">Categoria</label>
                                <select name="categoria" id="f_categoria" class="form-select" required>
                                    <option value="">— selecione —</option>
                                </select>
                                <div class="form-text">Vem da tabela <code>tipo_chamado</code>.</div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Tipo</label>
                                <select name="tipo" id="f_tipo" class="form-select" required>
                                    <option value="">Selecione a categoria…</option>
                                </select>
                                <div class="form-text">O tipo controla os campos abaixo.</div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Gerar OS?</label>
                                <select name="precisa_os" id="f_precisa_os" class="form-select">
                                    <option value="0">Não</option>
                                    <option value="1">Sim</option>
                                </select>
                            </div>
                        </div>

                        
                        <div class="mt-3">
                            <label class="form-label">Descrição</label>
                            <textarea name="descricao" class="form-control" rows="3" maxlength="2000" required></textarea>
                        </div>

                        
                        <div id="box-ext" class="row g-3 mt-3" style="display:none">
                            <div class="col-md-4">
                                <label class="form-label">Operador</label>
                                <select id="f_operador_id" name="operador_id" class="form-select"
                                    data-url="<?php echo e(route('supplychain.chamados.s2.operadores')); ?>"></select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Local do operador</label>
                                <select id="f_operador_local_id" name="local_operador_id" class="form-select"
                                    data-url="<?php echo e(route('supplychain.chamados.s2.locais')); ?>"></select>
                                <input type="hidden" name="local_operador_nome" id="f_operador_local_nome">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Equipamentos</label>
                                <select id="f_equipamentos" name="equipamentos[]" multiple class="form-select"
                                    data-url="<?php echo e(route('supplychain.chamados.s2.maquinas')); ?>"></select>
                            </div>
                        </div>

                        
                    </form>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button id="salvar_chamados" type="submit" form="frm-chamado"
                        class="btn btn-primary">Salvar</button>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>


<?php $__env->startPush('scripts'); ?>
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.chamados = {
            lista: <?php echo json_encode(route('supplychain.chamados.lista'), 15, 512) ?>,
            show: <?php echo json_encode(route('supplychain.chamados.show', ['id' => '__ID__']), 512) ?>,
            index: <?php echo json_encode(route('supplychain.chamados.index'), 15, 512) ?>,
            store: <?php echo json_encode(route('supplychain.chamados.store'), 15, 512) ?>,
            tiposCategorias: <?php echo json_encode(route('supplychain.chamados.tipos.categorias'), 15, 512) ?>,
            tiposListar: <?php echo json_encode(route('supplychain.chamados.tipos.listar'), 15, 512) ?>,
            s2Operadores: <?php echo json_encode(route('supplychain.chamados.s2.operadores'), 15, 512) ?>,
            s2Locais: <?php echo json_encode(route('supplychain.chamados.s2.locais'), 15, 512) ?>,
            s2Maquinas: <?php echo json_encode(route('supplychain.chamados.s2.maquinas'), 15, 512) ?>,
            galpoesByDeposito: <?php echo json_encode(route('supplychain.chamados.galpoes', ['deposito_id' => '__ID__']), 512) ?>,
            locaisByGalpao: <?php echo json_encode(route('supplychain.chamados.locais', ['galpao_id' => '__ID__']), 512) ?>,
            // comentários (caso tenha as rotas registradas)
            comentarios: <?php echo \Route::has('supplychain.chamados.comentarios')
                ? json_encode(route('supplychain.chamados.comentarios', ['id' => '__ID__']))
                : 'null'; ?>,

            comentar: <?php echo \Route::has('supplychain.chamados.comentar')
                ? json_encode(route('supplychain.chamados.comentar', ['id' => '__ID__']))
                : 'null'; ?>

        };
    </script>
<?php $__env->stopPush(); ?>


<?php $__env->startPush('vendor_js'); ?>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<?php $__env->stopPush(); ?>


<?php $__env->startPush('scripts'); ?>
    <script src="<?php echo e(asset('assets/js/chamados.js')); ?>?v=<?php echo e(filemtime(public_path('assets/js/chamados.js'))); ?>"></script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/chamados/index.blade.php ENDPATH**/ ?>