<?php use Illuminate\Support\Carbon; ?>
<style>
    #deposito-report-table thead th {
        text-align: left !important;
    }

    /* (opcional) força em todas as DataTables da página */
    table.dataTable thead th {
        text-align: left !important;
    }

    .prod-dep {
        /* variáveis locais (não poluem o site todo) */
        --sc-accent: #0094B5;
        --sc-accent-900: #077e97;
        --sc-accent-12: rgba(0, 148, 181, .12);
        --sc-accent-30: rgba(0, 148, 181, .30);
        --sc-header-grad: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
    }

    /* PAGE HEADER – escopo apenas aqui */
    .prod-dep .page-header {
        background: var(--sc-header-grad);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03);
        overflow: hidden;
        position: relative;
        /* não vira sticky globalmente */
    }

    .prod-dep .page-header__inner>* {
        min-width: 0
    }

    .prod-dep .ph-icon {
        display: none !important
    }

    .prod-dep .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800;
        letter-spacing: .2px;
        margin: 0 !important;
        line-height: 1.15;
        background: transparent !important;
        padding: 0 !important;
    }

    .prod-dep .page-subtitle {
        margin-top: .25rem;
        color: #495057
    }

    .prod-dep .breadcrumb {
        --bs-breadcrumb-divider: "/";
        --bs-breadcrumb-divider-color: #adb5bd;
        margin: .25rem 0 0;
    }

    .prod-dep .breadcrumb .breadcrumb-item a {
        color: var(--sc-accent);
        text-decoration: none
    }

    .prod-dep .breadcrumb .breadcrumb-item.active {
        color: #6c757d
    }

    .prod-dep .breadcrumb .breadcrumb-item+.breadcrumb-item::before {
        color: rgba(0, 0, 0, .35)
    }

    /* (Opcional) tornar sticky SOMENTE aqui */
    @media (min-width:992px) {
        .prod-dep .page-header {
            position: sticky;
            top: 12px;
            z-index: 2
        }
    }
</style>

<div class="prod-dep">
    <div class="col-sm-12">
        <div class="container-fluid product-report-wrapper">
            
            <div class="page-header mb-3">
                <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ph-icon d-none d-sm-inline-flex me-2">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <h1 class="page-title mb-0">Locais de Armazenamento</h1>
                            <div class="page-subtitle text-muted small">
                                Cadastre, consulte e gerencie seus Locais de Armazenamento.
                            </div>
                        </div>
                    </div>

                    <nav aria-label="breadcrumb" class="ms-auto">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item">
                                <a href="<?php echo e(url('/')); ?>" class="text-decoration-none">Supply Chain</a>
                            </li>
                            <li class="breadcrumb-item">Cadastros</li>
                            <li class="breadcrumb-item active" aria-current="page">Locais de Armazenamento</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header card-no-border d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-primary" id="btnNovoDeposito">
                                <i class="fa-solid fa-plus me-1"></i> Novo Armazenamento
                            </button>
                        </div>

                        <div class="card-body">
                            <div class="product-report">
                                <div class="recent-table table-responsive custom-scrollbar">
                                    <table class="table" id="deposito-report-table">
                                        <thead>
                                            <tr>
                                                <th><span class="c-o-light f-w-600">Id</span></th>
                                                <th><span class="c-o-light f-w-600">Depósito</span></th>
                                                <th><span class="c-o-light f-w-600">N° Galpões</span></th>
                                                <th><span class="c-o-light f-w-600">Observação</span></th>
                                                <th><span class="c-o-light f-w-600">Criado em</span></th>
                                                <th><span class="c-o-light f-w-600">Ações</span></th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            <?php $__empty_1 = true; $__currentLoopData = $depositos; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dp): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                                <tr>
                                                    <td><?php echo e($dp->id); ?></td>
                                                    <td><?php echo e($dp->nome); ?></td>
                                                    <td>
                                                        <?php echo e($dp->galpoes_total ?? 0); ?>

                                                    </td>
                                                    <td><?php echo e($dp->obs); ?></td>
                                                    <td><?php echo e($dp->created_at ? Carbon::parse($dp->created_at)->format('d/m/Y H:i') : '-'); ?>

                                                    </td>
                                                    <td class="text-start">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <a href="javascript:void(0)" class="link-editar-deposito"
                                                                data-id="<?php echo e($dp->id); ?>" title="Editar depósito"
                                                                data-bs-toggle="tooltip">
                                                                <i class="fa-solid fa-pen-to-square"
                                                                    style="font-size:20px;"></i>
                                                            </a>

                                                            
                                                            <a href="javascript:void(0)" class="link-galpoes-dep"
                                                                data-id="<?php echo e($dp->id); ?>"
                                                                aria-label="Ver galpões do depósito #<?php echo e($dp->id); ?>">
                                                                <i class="fa-solid fa-folder-tree"
                                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                                    title="Ver Galpões" style="font-size:20px;"></i>
                                                            </a>

                                                            
                                                            <a href="javascript:void(0)" class="link-criar-galpao"
                                                                data-id="<?php echo e($dp->id); ?>"
                                                                aria-label="Criar galpão no depósito #<?php echo e($dp->id); ?>">
                                                                <i class="fa-solid fa-circle-plus text-success"
                                                                    data-bs-toggle="tooltip" data-bs-placement="top"
                                                                    title="Criar Galpão" style="font-size:20px;"></i>
                                                            </a>

                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted">Nenhum depósito
                                                        cadastrado.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div> <!-- card -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- EDITAR DEPÓSITO -->
<div class="modal fade" id="modalEditarDeposito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditarDeposito" method="POST" data-ajax="1">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <input type="hidden" id="edit_dep_id" name="id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Depósito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" class="form-control" id="edit_dep_nome" name="nome" required
                            maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Observação</label>
                        <textarea class="form-control" id="edit_dep_obs" name="obs" maxlength="200"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-success" type="submit">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditarGalpao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditarGalpao" method="POST" data-ajax="1">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <input type="hidden" id="edit_galpao_id" name="id">
            <input type="hidden" id="edit_galpao_dep" name="deposito_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Galpão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" class="form-control" id="edit_galpao_nome" name="nome" required
                            maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Observação</label>
                        <textarea class="form-control" id="edit_galpao_obs" name="obs" maxlength="200"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-success" type="submit">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>


<div class="modal fade" id="modalEditarLocal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditarLocal" method="POST" data-ajax="1">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <input type="hidden" id="edit_local_id" name="id">
            <input type="hidden" id="edit_local_galpao" name="galpao_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Local</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome</label>
                        <input type="text" class="form-control" id="edit_local_nome" name="nome" required
                            maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rua/Setor</label>
                        <input type="text" class="form-control" id="edit_local_rua" name="rua"
                            maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Observação</label>
                        <textarea class="form-control" id="edit_local_obs" name="obs" maxlength="200"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-success" type="submit">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>




<div class="modal fade" id="modalCriarGalpao" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formCriarGalpao" method="POST" autocomplete="off" data-ajax="1">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="deposito_id" id="deposito_id">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Galpão</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="nome_galpao">Nome do Galpão</label>
                        <input id="nome_galpao" type="text" class="form-control" name="nome" required
                            maxlength="80">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="obs_galpao">Observação</label>
                        <textarea id="obs_galpao" class="form-control" name="obs" maxlength="200"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>



<div class="modal fade" id="modalCriarLocal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formCriarLocal" method="POST" data-ajax="1">
            <?php echo csrf_field(); ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Local</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome do Local</label>
                        <input type="text" class="form-control" name="local" required maxlength="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Rua/Setor</label>
                        <input type="text" class="form-control" name="rua" maxlength="100">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Observação</label>
                        <textarea class="form-control" name="obs" maxlength="200"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalCriarDeposito" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formCriarDeposito" method="POST" data-ajax="1" autocomplete="off"
            action="<?php echo e(route('supplychain.depositos.store')); ?>">
            <?php echo csrf_field(); ?>
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Novo Depósito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="dep_nome">Nome do Depósito</label>
                        <input id="dep_nome" type="text" class="form-control" name="nome" required
                            maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="dep_obs">Observação</label>
                        <textarea id="dep_obs" class="form-control" name="obs" maxlength="200"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Salvar</button>
                </div>
            </div>
        </form>
    </div>
</div>



<script>
    (function() {
        // Abre modal de GALPÃO sem criar instâncias duplicadas
        document.addEventListener('click', function(ev) {
            const a = ev.target.closest('.link-criar-galpao');
            if (!a) return;

            const depositoId = a.getAttribute('data-id');
            const form = document.getElementById('formCriarGalpao');
            const modalEl = document.getElementById('modalCriarGalpao');

            // Preenche hidden
            document.getElementById('deposito_id').value = depositoId;

            // Define action dinâmico
            if (window.routeStoreGalpao) {
                form.setAttribute('action', window.routeStoreGalpao.replace('__ID__', depositoId));
            } else {
                console.error('window.routeStoreGalpao não definido.');
            }

            // Limpa campos
            form.reset();

            // MOSTRA usando getOrCreateInstance (evita múltiplas instâncias/backdrop preso)
            if (window.bootstrap) {
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }
        });

        // (Opcional) Envio AJAX do galpão
        const formGalpao = document.getElementById('formCriarGalpao');
        formGalpao?.addEventListener('submit', function(e) {
            if (!this.hasAttribute('data-ajax')) return; // só se você colocar data-ajax="1"
            e.preventDefault();

            const action = this.getAttribute('action');
            const data = new FormData(this);

            // bloqueia botão
            const btn = this.querySelector('button[type="submit"]');
            const old = btn?.textContent;
            btn && (btn.disabled = true, btn.textContent = 'Salvando…');

            fetch(action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: data
                })
                .then(r => {
                    if (!r.ok) throw r;
                    // sua controller pode voltar JSON OU redirect/html; seguimos adiante mesmo assim
                    return Promise.resolve();
                })
                .then(() => {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCriarGalpao'))
                        .hide();
                    window.reloadLocaisIndex && window.reloadLocaisIndex();
                })
                .catch(async (err) => {
                    let msg = 'Erro ao salvar galpão.';
                    try {
                        msg += '\n' + await err.text();
                    } catch (_) {}
                    alert(msg);
                })
                .finally(() => {
                    btn && (btn.disabled = false, btn.textContent = old || 'Salvar');
                });
        });

        // ======= FIX universal: limpar backdrop/classe quando QUALQUER modal fecha =======
        $(document).on('hidden.bs.modal', '.modal', function() {
            // remove possíveis sobras
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css('padding-right', '');
        });
    })();
</script>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/cadastros/depositos/index_deposito.blade.php ENDPATH**/ ?>