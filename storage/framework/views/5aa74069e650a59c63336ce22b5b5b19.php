<!-- Supply Chain Novo Sidebar -->
<div class="sidebar-wrapper" data-sidebar-layout="stroke-svg">
    <div>
        <div class="logo-wrapper px-3 py-2">
            <svg class="stroke-icon" style="width:20px;height:20px">
              <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#stroke-project')); ?>"></use>
            </svg>
            <strong class="ms-2">Supply Chain</strong>
        </div>

        <nav class="sidebar-main">
            <div id="sidebar-menu">
                <ul class="sidebar-links" id="simple-bar">

                    <li class="sidebar-main-title"><div><h6>Módulo</h6></div></li>

                    
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav" href="#">
                            <svg class="stroke-icon">
                                <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#stroke-layout')); ?>"></use>
                            </svg>
                            <span>Movimentação</span>
                        </a>
                        <ul class="sidebar-submenu">
                            <li><a href="#">Entrada de Mercadorias</a></li>
                            <li><a href="#">Pedido de Saída</a></li>
                            <li><a href="#">Transferência de Produtos</a></li>
                        </ul>
                    </li>

                    
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav" href="#">
                            <svg class="stroke-icon">
                                <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#stroke-file')); ?>"></use>
                            </svg>
                            <span>Relatórios</span>
                        </a>
                        <ul class="sidebar-submenu">
                            <li><a href="#">Movimentação de Mercadorias</a></li>
                        </ul>
                    </li>

                    
                    <li class="sidebar-list">
                        <a class="sidebar-link sidebar-title link-nav" href="#">
                            <svg class="stroke-icon">
                                <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#stroke-board')); ?>"></use>
                            </svg>
                            <span>Manutenção</span>
                        </a>
                        <ul class="sidebar-submenu">
                            <li><a href="#">Chamados</a></li>
                            <li><a href="#">Ordens de Serviço</a></li>
                        </ul>
                    </li>

                </ul>
            </div>
        </nav>
    </div>
</div>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain_novo/partials/sidebar.blade.php ENDPATH**/ ?>