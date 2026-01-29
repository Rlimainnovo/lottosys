<?php $__env->startSection('title', 'Default Dashboard'); ?>

<?php $__env->startSection('css'); ?>

    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/jquery.dataTables.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/select.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/autoFill.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/keyTable.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/buttons.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/fixedHeader.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/responsive.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/rowReorder.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/flatpickr/flatpickr.min.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/select/bootstrap-select.min.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/sc-pages.css')); ?>">

    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/animate.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/prism.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/intltelinput.min.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/tagify.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/dataTables.bootstrap5.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/swiper/swiper-bundle.min.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/quill.snow.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/sweetalert2.css')); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/owlcarousel.css')); ?>">

    <link rel="stylesheet" type="text/css" href="<?php echo e(asset('assets/css/vendors/photoswipe.css')); ?>">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .left-menu {
            position: relative;
            right: 1rem;
            height: 100%;
            background-image: linear-gradient(#fff);
        }

        ul {
            list-style: none;
        }

        a {
            text-decoration: none;
        }

        .left-menu ul {
            height: 100%;
            width: 100%;
        }

        .left-menu ul li {
            line-height: 6rem;
            border-bottom: 0.1rem solid rgb(0 148 181 / 1);
        }

        .left-menu ul li a {
            position: relative;
            display: block;
            color: #767676;
            width: 100%;
            font-size: 0.875rem;
            text-transform: capitalize;
            font-weight: 500;
            padding-left: 4rem;
            border-left: 0.3rem solid transparent;
            transition: all .5s cubic-bezier(0.075, 0.82, 0.165, 1);
        }

        .left-menu ul li a:hover,
        .left-menu ul li.active>a {

            color: #FFF;
            background-color: #003689bf;
            border-color: green;

        }

        .left-menu ul li.active ul {
            height: 100%;
            visibility: visible;
            opacity: 1;
        }

        .left-menu ul ul li {
            line-height: 4.2rem;
            border-bottom: none;
        }

        .left-menu ul ul li a {
            font-size: 0.875rem;
            padding-left: 2rem;
        }

        .left-menu ul ul li a i {
            position: relative;
            top: 50%;
            left: 8rem !important;
            transform: translateY(-50%);
            font-size: 2.2rem;
            transition: all .5s cubic-bezier(0.075, 0.82, 0.165, 1);
        }

        .left-menu ul li:active a i {
            transform: rotate(180deg);
        }

        .left-menu ul li a {
            display: flex;
            align-items: center;
            color: #000;
            width: 100%;
            font-size: 0.875rem;
            text-transform: capitalize;
            font-weight: 500;
            padding: 0 1rem 0 1rem;
            border-left: 0.3rem solid transparent;
            transition: all .5s cubic-bezier(0.075, 0.82, 0.165, 1);
            gap: 0.5rem;
        }

        .left-menu ul li a .teste {
            margin-left: auto;
        }

        .fa-sort-down {
            transition: transform 0.3s ease;
        }

        .fa-sort-down.rotate {
            transform: rotate(180deg);
        }
    </style>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('main_content'); ?>

    <div class="container-fluid">
        <div class="email-wrap email-main-wrapper">
            <div class="row">
                <div class="col-xxl-2 col-xl-3 box-col-12">
                    <nav class="left-menu">
                        <ul role="tablist">
                            <li id="dash">
                                <a href="#submenu2" data-bs-toggle="collapse">
                                    <i class="icon-dashboard" style="font-size: 20px;"></i> Dashboard<i
                                        class="fa-solid fa-sort-down teste"></i></a>
                                <ul class="collapse" id="submenu2" data-bs-parent="#menu">
                                    <li>
                                        <a id="painel-producao-tab" data-bs-toggle="pill" href="#painel_producao"
                                            role="tab" aria-controls="painel_producao" aria-selected="false">
                                            Painel Produção
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#">Painel Produção</a>
                                    </li>
                                </ul>
                            </li>
                            <li id="cadastro">
                                <a href="#submenu3" data-bs-toggle="collapse">
                                    <i class="icon-write " style="font-size: 20px;"></i> Cadastro<i
                                        class="fa-solid fa-sort-down teste"></i></a>
                                <ul class="collapse" id="submenu3" data-bs-parent="#menu">
                                    <li>
                                        <a id="inbox-pill-tab" data-bs-toggle="pill" href="#inbox-pill" role="tab"
                                            aria-controls="inbox-pill" aria-selected="false">
                                            Bens Imobilizados
                                        </a>
                                    </li>
                                    <li>
                                        <a id="sent-pill-tab" data-bs-toggle="pill" href="#sent-pill" role="tab"
                                            aria-controls="sent-pill" aria-selected="false">
                                            Grupo de Bens
                                        </a>
                                    </li>
                                    <li>
                                        <a id="starred-pill-tab" data-bs-toggle="pill" href="#starred-pill"
                                            role="tab" aria-controls="starred-pill" aria-selected="false">
                                            Centro de Custos
                                        </a>
                                    </li>
                                    <li>
                                        <a id="ponto-pill-tab" data-bs-toggle="pill" href="#ponto-pill" role="tab"
                                            aria-controls="ponto-pill" aria-selected="false">
                                            Ponto de Vendas
                                        </a>
                                    </li>
                                    <li>
                                        <a id="fornecedores-pill-tab" data-bs-toggle="pill" href="#fornecedores-pill"
                                            role="tab" aria-controls="fornecedores-pill" aria-selected="false">
                                            Fornecedores
                                        </a>
                                    </li>
                                    <li>
                                        <a id="transp-pill-tab" data-bs-toggle="pill" href="#transp-pill" role="tab"
                                            aria-controls="transp-pill" aria-selected="false">
                                            Transportadora
                                        </a>
                                    </li>
                                    <li>
                                        <a id="produtos-pill-tab" data-bs-toggle="pill" href="#produtos-pill"
                                            role="tab" aria-controls="produtos-pill" aria-selected="false">
                                            Materiais e Produtos
                                        </a>
                                    </li>
                                    <li>
                                        <a id="deposito-pill-tab" data-bs-toggle="pill" href="#deposito-pill"
                                            role="tab" aria-controls="deposito-pill" aria-selected="false">
                                            Locais de Armazenamento
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li id="movimentacao">
                                <a href="#submenu4" data-bs-toggle="collapse">
                                    <i class="icon-package" style="font-size: 20px;"></i> Movimentação <i
                                        class="fa-solid fa-sort-down teste"></i></a>
                                <ul class="collapse" id="submenu4" data-bs-parent="#menu">
                                    <li>
                                        <a id="pedidos-compras-tab" data-bs-toggle="pill" href="#pedidos_compras"
                                            role="tab" aria-controls="pedidos_compras" aria-selected="false">
                                            Pedidos de Compras
                                        </a>
                                    </li>
                                    <li>
                                        <a id="entradas-merc-tab" data-bs-toggle="pill" href="#entrada_mercadorias"
                                            role="tab" aria-controls="entrada_mercadorias" aria-selected="false">
                                            Entrada de Mercadorias
                                        </a>
                                    </li>

                                    
                                    <li>
                                        <a id="lanc-idunico-tab" data-bs-toggle="pill" href="#lanc_idunico"
                                            role="tab" aria-controls="lanc_idunico" aria-selected="false">
                                            Lançamento c/ ID Único
                                        </a>
                                    </li>
                                    <li>
                                        <a id="pedidos-saida-tab" data-bs-toggle="pill" href="#pedidos_saida"
                                            role="tab" aria-controls="pedidos_saida" aria-selected="false">
                                            Pedidos de Saida
                                        </a>
                                    </li>
                                    <li>
                                        <a id="transf-prod-tab" data-bs-toggle="pill" href="#transf_prod" role="tab"
                                            aria-controls="transf_prod" aria-selected="false">
                                            Tranferência de Produtos
                                        </a>
                                    </li>
                                    <li>
                                        <a id="ag-prod-tab" data-bs-toggle="pill" href="#agrupamento_prod"
                                            role="tab" aria-controls="agrupamento_prod" aria-selected="false">
                                            Agrupamento de Produtos
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li id="relatorios">
                                <a href="#submenu5" data-bs-toggle="collapse">
                                    <i class="icon-package" style="font-size: 20px;"></i> Relatórios
                                    <i class="fa-solid fa-sort-down teste"></i>
                                </a>
                                <ul class="collapse" id="submenu5" data-bs-parent="#menu">
                                    
                                    <li>
                                        <a id="rel-movmerc-tab" data-bs-toggle="pill" href="#movi_mercadorias"
                                            role="tab" aria-controls="movi_mercadorias" aria-selected="false">
                                            Movimentação de Mercadorias
                                        </a>
                                    </li>

                                    
                                    <li>
                                        <a id="rel-estoque-prod-tab" data-bs-toggle="pill" href="#rel_estoque_prod"
                                            role="tab" aria-controls="rel_estoque_prod" aria-selected="false">
                                            Estoque por Produto (E/S/Disponível)
                                        </a>
                                    </li>

                                    
                                    <li>
                                        <a id="rel-estoque-pos-tab" data-bs-toggle="pill" href="#rel_estoque_pos"
                                            role="tab" aria-controls="rel_estoque_pos" aria-selected="false">
                                            Estoque por Posição (Dep./Galpão/Local)
                                        </a>
                                    </li>

                                    
                                    <li>
                                        <a id="rel-movprod-tab" data-bs-toggle="pill" href="#rel_mov_prod"
                                            role="tab" aria-controls="rel_mov_prod" aria-selected="false">
                                            Movimentos por Produto (Detalhado)
                                        </a>
                                    </li>
                                    <li>
                                        <a id="rel-noteiros-tab" data-bs-toggle="pill" href="#rel_noteiros"
                                            role="tab" aria-controls="rel_noteiros" aria-selected="false">
                                            Relatório de Identificações Únicas (ID Único) 
                                        </a>
                                    </li>
                                </ul>
                            </li>

                            <li id="manutencao">
                                <a href="#submenu6" data-bs-toggle="collapse">
                                    <i class="icon-settings" style="font-size: 20px;"></i> Manutenção
                                    <i class="fa-solid fa-sort-down teste"></i>
                                </a>
                                <ul class="collapse" id="submenu6" data-bs-parent="#menu">
                                    <li>
                                        <a id="rel-chamados-tab" data-bs-toggle="pill" href="#manu_chamados"
                                            role="tab" aria-controls="manu_chamados" aria-selected="false">
                                            Chamados
                                        </a>
                                    </li>
                                    <li>
                                        <a id="rel-os-tab" data-bs-toggle="pill" href="#manu_os" role="tab"
                                            aria-controls="manu_os" aria-selected="false">
                                            Ordens de Serviço
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </nav>
                </div>
                <div class="col-xxl-10 col-xl-9 box-col-12">
                    <div class="email-right-aside">
                        <div class="card email-body email-list">
                            <div class="tab-content block-wrapper position-relative" id="email-pills-tabContent">
                                <div class="tab-pane fade show active" id="inbox-pill" role="tabpanel"
                                    aria-labelledby="inbox-pill-tab">
                                    <div id="retorno_cad_bens"></div>
                                </div>
                                <div class="tab-pane fade" id="sent-pill" role="tabpanel"
                                    aria-labelledby="sent-pill-tab">
                                    <div id="retorno_grupo_bens"></div>
                                </div>
                                <div class="tab-pane fade" id="starred-pill" role="tabpanel"
                                    aria-labelledby="starred-pill-tab">
                                    <div id="retorno_centro_custo"></div>
                                </div>
                                <div class="tab-pane fade" id="ponto-pill" role="tabpanel"
                                    aria-labelledby="ponto-pill-tab">
                                    <div id="retorno_ponto_venda"></div>
                                </div>
                                <div class="tab-pane fade" id="fornecedores-pill" role="tabpanel"
                                    aria-labelledby="fornecedores-pill-tab">
                                    <div id="retorno_fornecedores"></div>
                                </div>
                                <div class="tab-pane fade" id="transp-pill" role="tabpanel"
                                    aria-labelledby="transp-pill-tab">
                                    <div id="retorno_transp"></div>
                                </div>
                                <div class="tab-pane fade" id="produtos-pill" role="tabpanel"
                                    aria-labelledby="produtos-pill-tab">
                                    <div id="retorno_prods"></div>
                                </div>
                                <div class="tab-pane fade" id="deposito-pill" role="tabpanel"
                                    aria-labelledby="deposito-pill-tab">
                                    <div id="retorno_deposito"></div>
                                </div>
                                <div class="tab-pane fade" id="pedidos_compras" role="tabpanel"
                                    aria-labelledby="pedidos-compras-tab">
                                    <div id="retorno_pedidos_compras"></div>
                                </div>
                                <div class="tab-pane fade" id="entrada_mercadorias" role="tabpanel"
                                    aria-labelledby="entradas-merc-tab">
                                    <div id="retorno_entrada_mercadorias"></div>
                                </div>
                                
                                <div class="tab-pane fade" id="lanc_idunico" role="tabpanel"
                                    aria-labelledby="lanc-idunico-tab">
                                    <div id="retorno_lanc_idunico"></div>
                                </div>
                                <div class="tab-pane fade" id="pedidos_saida" role="tabpanel"
                                    aria-labelledby="pedidos-saida-tab">
                                    <div id="retorno_pedidos_saida"></div>
                                </div>
                                <div class="tab-pane fade" id="painel_producao" role="tabpanel"
                                    aria-labelledby="painel-producao-tab">
                                    <div id="retorno_painel_producao"></div>
                                </div>
                                <div class="tab-pane fade" id="transf_prod" role="tabpanel"
                                    aria-labelledby="transf-prod-tab">
                                    <div id="retorno_transf_produtos"></div>
                                </div>
                                <div class="tab-pane fade" id="movi_mercadorias" role="tabpanel"
                                    aria-labelledby="rel-movmerc-tab">
                                    <div id="retorno_movmerc"></div>
                                </div>
                                
                                <div class="tab-pane fade" id="rel_estoque_prod" role="tabpanel"
                                    aria-labelledby="rel-estoque-prod-tab">
                                    <div id="retorno_rel_estoque_prod"></div>
                                </div>

                                
                                <div class="tab-pane fade" id="rel_estoque_pos" role="tabpanel"
                                    aria-labelledby="rel-estoque-pos-tab">
                                    <div id="retorno_rel_estoque_pos"></div>
                                </div>

                                
                                <div class="tab-pane fade" id="rel_mov_prod" role="tabpanel"
                                    aria-labelledby="rel-movprod-tab">
                                    <div id="retorno_rel_mov_prod"></div>
                                </div>
                                
                                <div class="tab-pane fade" id="rel_noteiros" role="tabpanel"
                                    aria-labelledby="rel-noteiros-tab">
                                    <div id="retorno_rel_noteiros"></div>
                                </div>
                                <div class="tab-pane fade" id="agrupamento_prod" role="tabpanel"
                                    aria-labelledby="ag-prod-tab">
                                    <div id="retorno_agrupamento_prod"></div>
                                </div>
                                <div class="tab-pane fade" id="manu_chamados" role="tabpanel"
                                    aria-labelledby="rel-chamados-tab">
                                    <div id="retorno_chamados"></div>
                                </div>
                                <div class="tab-pane fade" id="manu_os" role="tabpanel" aria-labelledby="rel-os-tab">
                                    <div id="retorno_os"></div>
                                </div>
                            </div>
                        </div>
                        <div class="card email-body email-read">
                            <div class="mail-header-wrapper header-wrapper1">
                                <div class="mail-header1">
                                    <div class="light-square"> <svg class="btn-email">
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#back-arrow')); ?>"></use>
                                        </svg></div><span>Interview Mail</span>
                                </div>
                                <div class="mail-body1">
                                    <div class="light-square" data-bs-toggle="tooltip" data-bs-placement="top"
                                        data-bs-title="Achieve"><svg>
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#sms')); ?>"></use>
                                        </svg></div>
                                    <div class="light-square" data-bs-toggle="tooltip" data-bs-placement="top"
                                        data-bs-title="Bookmark"><svg class="bookmark-box">
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#bookmark')); ?>"></use>
                                        </svg></div>
                                    <div class="light-square" data-bs-toggle="tooltip" data-bs-placement="top"
                                        data-bs-title="Spam"><svg>
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#spam')); ?>"></use>
                                        </svg></div>
                                    <div class="light-square bg-light-danger" data-bs-toggle="tooltip"
                                        data-bs-placement="top" data-bs-title="Trash"><svg class="stroke-danger">
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#mail')); ?>-trash"></use>
                                        </svg></div>
                                    <div class="light-square" data-bs-toggle="tooltip" data-bs-placement="top"
                                        data-bs-title="Settings"><svg>
                                            <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#setting')); ?>"></use>
                                        </svg></div>
                                </div>
                            </div>
                            <div class="mail-body-wrapper">
                                <div class="user-mail-wrapper">
                                    <div class="user-title">
                                        <div>
                                            <div class="rounded-border"> <img class="img-fluid"
                                                    src="<?php echo e(asset('assets/images/user/12.png')); ?>" alt="user">
                                            </div>
                                            <div class="dropdown-subtitle">
                                                <p>Jacob Jones</p>
                                                <div class="onhover-dropdown"><button class="btn p-0 dropdown-button">To
                                                        me <i data-feather="chevron-down"> </i></button>
                                                    <div class="inbox-security onhover-show-div">
                                                        <p>From: <span>jones
                                                                &lt;jacobjones3@gmail.com&gt;</span></p>
                                                        <p>to: <span>donut.horry@gmail.com</span></p>
                                                        <p>reply-to:<span>&lt;jacobjones3@gmail.com&gt;</span>
                                                        </p>
                                                        <p>date: <span>Jul 12, 2024, 7:10 AM</span></p>
                                                        <p>subject: <span>Important Account Security
                                                                Update</span></p>
                                                        <p>security: <span>standard encryption (TLS)</span>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="inbox-options"> <span>Friday 07 Apr (4 hours ago)</span>
                                            <div class="light-square"> <svg class="important-mail">
                                                    <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#mail')); ?>-star">
                                                    </use>
                                                </svg></div>
                                            <div class="light-square" onclick="myFunction()"><svg>
                                                    <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#print')); ?>"></use>
                                                </svg></div>
                                            <div class="light-square btn-group">
                                                <div class="dropdown-toggle" role="main" data-bs-toggle="dropdown"
                                                    aria-expanded="false"><svg>
                                                        <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#menubar')); ?>">
                                                        </use>
                                                    </svg></div>
                                                <div class="dropdown-menu dropdown-block"><a class="dropdown-item"
                                                        href="#!"><i class="fa fa-mail-reply"></i>Reply</a><a
                                                        class="dropdown-item" href="#!"> <i
                                                            class="fa fa-mail-forward"></i>Forward</a></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="user-body">
                                        <p>Dear Customer,</p>
                                        <p>We regret to notify you that an unauthorized attempt was made to
                                            access your account. Our system discovered suspicious activity,
                                            and we acted right away to safeguard your personal data.</p>
                                        <p>Please change your login information by clicking the following
                                            link in order to safeguard your account:</p>
                                        <p>Please be aware that your account may be temporarily suspended if
                                            no action is taken within 24 hours. We urge you to take
                                            immediate action to prevent any inconvenience.</p>
                                        <p>We sincerely apologize for any inconvenience this may cause and
                                            thank you for your immediate attention to this matter.</p>
                                        <div class="mail-subcontent">
                                            <p>Yours faithfully,</p>
                                            <p>Account Security Team</p>
                                        </div>
                                    </div>
                                    <div class="user-footer">
                                        <div> <svg>
                                                <use href="<?php echo e(asset('assets/svg/icon-sprite.svg#attchment')); ?>"></use>
                                            </svg><span class="f-light">Attachments</span></div>
                                        <div class="d-inline-block">
                                            <div class="attachment-file common-flex">
                                                <div class="common-flex align-items-center"><img
                                                        src="<?php echo e(asset('assets/images/email-template/pdfs.png')); ?>"
                                                        alt="pdf">
                                                    <div class="d-block">
                                                        <p>Offer_Letter.pdf</p>
                                                        <p>200KB</p>
                                                    </div>
                                                </div><a href="<?php echo e(asset('assets/pug/pages/template/text_file.pdf')); ?>"
                                                    download> <i class="fa fa-download f-light"></i></a>
                                            </div>
                                        </div>
                                        <div class="toolbar-box">
                                            <div id="toolbar"><button class="ql-bold">Bold </button><button
                                                    class="ql-italic">Italic </button><button
                                                    class="ql-underline">underline</button><button
                                                    class="ql-strike">Strike </button><button class="ql-list"
                                                    value="ordered">List </button><button class="ql-list" value="bullet">
                                                </button><button class="ql-indent" value="-1">
                                                </button><button class="ql-indent" value="+1"></button><button
                                                    class="ql-link"></button><button class="ql-image"></button></div>
                                            <div id="editor"></div>
                                        </div>
                                    </div>
                                    <div class="send-btn"><button class="btn btn-primary">Send<i
                                                class="fa-solid fa-paper-plane"></i></button></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal fade" id="compose_mail" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h4 class="modal-title fs-5">Compose Message</h4><button class="btn-close"
                                            type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body compose-modal">
                                        <form>
                                            <div class="row mb-lg-3 g-1 mb-2"><label class="col-lg-2 col-form-label"
                                                    for="composeTo">To
                                                    :</label>
                                                <div class="col-lg-10"><input class="form-control" id="composeTo"
                                                        type="email">
                                                    <div class="add-bcc">
                                                        <div class="d-flex gap-2"><a class="btn"
                                                                data-bs-toggle="collapse" href="#collapseCc"
                                                                role="button" aria-expanded="false"
                                                                aria-controls="collapseCc">Cc </a><a class="btn"
                                                                data-bs-toggle="collapse" href="#collapseBcc"
                                                                role="button" aria-expanded="false"
                                                                aria-controls="collapseBcc">Bcc</a></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="collapse row mb-lg-3 mb-2" id="collapseCc"><label
                                                    class="col-lg-2 col-form-label" for="composeCc">Cc:</label>
                                                <div class="col-lg-10"><input class="form-control" id="composeCc"
                                                        type="email" placeholder="elanarob@gmail.com"></div>
                                            </div>
                                            <div class="collapse row mb-lg-3 mb-2" id="collapseBcc"><label
                                                    class="col-lg-2 col-form-label" for="composeBcc">Bcc:</label>
                                                <div class="col-lg-10"><input class="form-control" id="composeBcc"
                                                        type="email" placeholder="stiphen@yahoo.com"></div>
                                            </div>
                                            <div class="row mb-lg-3 g-1 mb-2"><label class="col-lg-2 col-form-label"
                                                    for="composeSubject">Subject :</label>
                                                <div class="col-lg-10"><input class="form-control" id="composeSubject"
                                                        type="email"></div>
                                            </div>
                                            <div class="toolbar-box mb-lg-3 mb-2">
                                                <div id="toolbar1"><button class="ql-bold">Bold
                                                    </button><button class="ql-italic">Italic
                                                    </button><button class="ql-underline">underline</button><button
                                                        class="ql-strike">Strike </button><button class="ql-list"
                                                        value="ordered">List
                                                    </button><button class="ql-list" value="bullet">
                                                    </button><button class="ql-indent" value="-1">
                                                    </button><button class="ql-indent" value="+1"></button><button
                                                        class="ql-link"></button><button class="ql-image"></button>
                                                </div>
                                                <div id="editor1"></div>
                                            </div>
                                            <div class="row mb-3 align-items-center g-1"><label
                                                    class="col-lg-2 col-form-label" for="composeSubject">Attachments
                                                    :</label>
                                                <div class="col-lg-10"><input class="form-control" id="formFileMultiple"
                                                        type="file" multiple=""></div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="modal-footer"><button class="btn button-light-primary"
                                            type="button">Save As Draft</button><button class="btn btn-primary"
                                            type="button" data-bs-dismiss="modal">Send</button></div>
                                </div>
                            </div>
                        </div>
                        <div class="modal fade" id="label-pill" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h4 class="modal-title fs-5">Add Label</h4><button class="btn-close"
                                            type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body add-label-modal">
                                        <form class="custom-input row">
                                            <div class="col">
                                                <div class="row"><label class="col-lg-2 col-form-label"
                                                        for="Label_Modal">Label Name :</label>
                                                    <div class="col-lg-10"><input class="form-control" id="Label_Modal"
                                                            type="email" placeholder="Enter label name"></div>
                                                </div>
                                                <div class="row"><label class="col-lg-2 col-form-label"
                                                        for="Email_Modal">Email :</label>
                                                    <div class="col-lg-10"><input class="form-control" id="Email_Modal"
                                                            type="email" placeholder="Enter your email"></div>
                                                </div>
                                                <div class="row"><label class="form-label col-lg-2 col-sm-3"
                                                        for="exampleColorInput">Label Color :</label>
                                                    <div class="col-2"><input class="form-control form-control-color"
                                                            id="exampleColorInput" type="color" value="#7366FF"
                                                            title="Choose your color"></div>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="modal-footer"><button class="btn button-light-primary" type="button"
                                            data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary"
                                            type="button">Add</button></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


<?php $__env->stopSection(); ?>


<?php $__env->startSection('scripts'); ?>

    <script src="<?php echo e(asset('assets/js/prism/prism.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/clipboard/clipboard.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-card/custom-card.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/sweet-alert/app.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/tooltip-init.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/select2/tagify.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select2/tagify.polyfills.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select2/intltelinput.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select2/telephone-input.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select2/custom-inputsearch.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select2/select3-custom.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/form-validation-custom.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/height-equal.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-animated-form.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-pwd-validation.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/bootstrap-maxlength.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/bootstrap-multiselectsplitter.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/base-input/custom-inputs.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/base-input/maxlength-input.js')); ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="<?php echo e(asset('assets/js/flat-pickr/flatpickr.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/flat-pickr/custom-flatpickr.js')); ?>"></script>
    <script>
        //mascara para moeda
        function initMascaraMoeda(selector = '.mascaraMoeda') {
            //alert('entrou moeda');
            const inputs = document.querySelectorAll(selector);

            inputs.forEach(function(input) {
                input.addEventListener('input', function() {
                    let value = input.value;

                    // Remove tudo que não for número
                    value = value.replace(/\D/g, '');

                    // Divide por 100 e aplica duas casas decimais
                    value = (value / 100).toFixed(2);

                    // Converte ponto para vírgula
                    value = value.replace('.', ',');

                    input.value = value;
                });

                input.addEventListener('focus', function() {
                    input.value = input.value.replace('R$ ', '');
                });

                input.addEventListener('blur', function() {
                    if (input.value !== '') {
                        input.value = input.value;
                    }
                });
            });
        }

        function initMascaraNumerica(selector = '.mascaraNumerica') {
            const inputs = document.querySelectorAll(selector);

            inputs.forEach(function(input) {
                input.addEventListener('input', function() {
                    let value = input.value;

                    // Remove caracteres não numéricos, exceto o ponto
                    value = value.replace(/[^0-9.]/g, '');

                    // Garante que tenha apenas um ponto decimal
                    const parts = value.split('.');
                    if (parts.length > 2) {
                        value = parts[0] + '.' + parts[1];
                    }

                    // Limita a precisão para três casas decimais
                    if (parts[1]?.length > 3) {
                        parts[1] = parts[1].substring(0, 3);
                        value = parts.join('.');
                    }

                    // Adiciona o zero inicial se começar com um ponto
                    if (value.startsWith('.')) {
                        value = '0' + value;
                    }

                    input.value = value;
                });
            });
        }

        function initMascaraKg(selector = '.mascaraKg') {
            const inputs = document.querySelectorAll(selector);

            function formatarKg(input) {
                let value = input.value;

                // Remove qualquer caractere que não seja número
                value = value.replace(/\D/g, '');

                // Adiciona casas decimais (três dígitos)
                value = (value / 1000).toFixed(3);

                // Substitui o ponto pelo formato com vírgula
                value = value.replace('.', ',');

                // Atualiza o valor do input
                input.value = value;
            }

            inputs.forEach(function(input) {
                // Formata valor inicial se já existir
                if (input.value.trim() !== '') {
                    formatarKg(input);
                }

                // Formata durante a digitação
                input.addEventListener('input', function() {
                    let value = input.value.replace(' kg', '');
                    input.value = value;
                    formatarKg(input);
                });

                // Remove 'kg' ao focar
                input.addEventListener('focus', function() {
                    input.value = input.value.replace(' kg', '');
                });

                // Pode adicionar lógica aqui para adicionar 'kg' ao desfocar, se necessário
                input.addEventListener('blur', function() {
                    if (input.value !== '') {
                        input.value = input.value; // aqui poderia anexar " kg" se quiser
                    }
                });
            });
        }

        function initCampoEspecificoTributo({
            selectId = 'especifico_tributoprod',
            campo1Id = 'campoEspecifico',
            campo2Id = 'campoEspecifico2'
        } = {}) {
            const campoEspecifico = document.getElementById(campo1Id);
            const campoEspecifico2 = document.getElementById(campo2Id);
            const selectEspecifico = document.getElementById(selectId);

            if (!campoEspecifico || !campoEspecifico2 || !selectEspecifico) return;

            function toggleCampos() {
                const valor = selectEspecifico.value;
                const mostrar = valor !== 'N';

                campoEspecifico.style.display = mostrar ? '' : 'none';
                campoEspecifico2.style.display = mostrar ? '' : 'none';
            }

            selectEspecifico.addEventListener('change', toggleCampos);

            // Executa a lógica inicial
            toggleCampos();
        }


        function initCampoFator({
            selectId = 'id_und_medida_tributoprod',
            campoFatorId = 'campofator'
        } = {}) {
            const campoFator = document.getElementById(campoFatorId);
            const selectUnidadeTributada = document.getElementById(selectId);

            if (!campoFator || !selectUnidadeTributada) return;

            function toggleCampoFator() {
                const mostrar = selectUnidadeTributada.value !== '';
                campoFator.style.display = mostrar ? '' : 'none';
            }

            selectUnidadeTributada.addEventListener('change', toggleCampoFator);

            // Executa a lógica inicial
            toggleCampoFator();
        }


        $(document).on('click', '#btn_filtrar_grupo_bens', function() {
            filtrogrupobens(this);
        });


        document.addEventListener('DOMContentLoaded', function() {
            const el = document.getElementById('cnpj_ponto_venda');
            if (el) {
                el.addEventListener('input', function() {
                    mascararCNPJ(el);
                });
            }

        });

        $(document).on('click', '.link-editar', function() {

            //console.log('sjdjs');

            setTimeout(function() {

                var uso_do_bem = document.querySelector('input[name="rdo-ani"]:checked').value;

                //alert(uso_do_bem);

                selecionacusto(uso_do_bem);

            }, 3000);


        });

        $(document).on('click', '.link-editar-ponto', function() {

            setTimeout(function() {

                var checkedRadio = document.querySelector('input[name="ponto"]:checked');

                if (checkedRadio) {
                    mostraCamposPontoVenda(checkedRadio);
                } else {
                    console.warn('Nenhum radio está marcado como checked.');
                }
            }, 3000);

            // Atraso de 3000ms, mas ainda assim permite o DOM atualizar antes
        });

        $(document).on('click', '#btn_filtrar_cc', function() {
            filtroccusto(this);
        });
    </script>

    <script src="<?php echo e(asset('assets/js/datatable/datatables/jquery.dataTables.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/dataTables1.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/dataTables.bootstrap5.js')); ?>"></script>


    <script src="<?php echo e(asset('assets/js/datatable/datatables/dataTables.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/dataTables.select.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/select.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatables/datatable.custom.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.autoFill.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/autoFill.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.keyTable.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/keyTable.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.buttons.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.colVis.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.fixedHeader.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/fixedHeader.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/jszip.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/pdfmake.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/vfs_fonts.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.html5.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/buttons.print.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.responsive.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/responsive.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/dataTables.rowReorder.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/rowReorder.bootstrap5.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/datatable/datatable-extension/custom.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/flat-pickr/moment.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/flat-pickr/custom-range-btn.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/modalpage/validation-modal.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/select/bootstrap-select.min.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/form-validation-custom.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/height-equal.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-animated-form.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-pwd-validation.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/touchspin_2/custom_touchspin.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/owlcarousel/owl.carousel.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/ecommerce.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/form-validation-custom.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom_zoom_magnifier.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/isotope.pkgd.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/photoswipe/photoswipe.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/photoswipe/photoswipe-ui-default.min.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/photoswipe/photoswipe.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/masonry-gallery.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/custom-skeleton.js')); ?>"></script>

    <script>
        let dashBtn = document.querySelector('#dash');
        let cadBtn = document.querySelector('#cadastro');
        let movBtn = document.querySelector('#movimentacao');
        let manutBtn = document.querySelector('#manutencao');

        manutBtn && manutBtn.addEventListener("click", () => {
            manutBtn.classList.toggle('active');
        });



        dashBtn.addEventListener("click", () => {
            dashBtn.classList.toggle('active');
        });

        cadBtn.addEventListener("click", () => {
            cadBtn.classList.toggle('active');
        });

        movBtn.addEventListener("click", () => {
            movBtn.classList.toggle('active');
        });

        document.querySelectorAll('.collapse').forEach(submenu => {
            submenu.addEventListener('shown.bs.collapse', function() {
                const icon = this.previousElementSibling.querySelector('.fa-sort-down');
                if (icon) icon.classList.add('rotate');
            });

            submenu.addEventListener('hidden.bs.collapse', function() {
                const icon = this.previousElementSibling.querySelector('.fa-sort-down');
                if (icon) icon.classList.remove('rotate');
            });
        });

        document.querySelectorAll('.left-menu ul > li > a').forEach(link => {
            link.addEventListener('click', function() {
                document.querySelectorAll('.left-menu ul > li').forEach(item => item.classList.remove(
                    'active'));
                this.parentElement.classList.add('active');
            });
        });
    </script>

    <script src="<?php echo e(asset('assets/js/datatable/datatable_advance.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/tooltip-init.js')); ?>"></script>
    <script>
        window.routeEditarBase = "<?php echo e(route('supplychain.edit_bens_imobilizados', ['id' => '__ID__'])); ?>";
    </script>
    <script src="<?php echo e(asset('assets/js/bemImobilizados.js')); ?>"></script>

    <script src="<?php echo e(asset('assets/js/painel_producao.js')); ?>"></script>


    <script>
        window.routeEditarCCustoBase = "<?php echo e(route('supplychain.edit_centro_custo', ['id' => '__ID__'])); ?>";
    </script>
    <script src="<?php echo e(asset('assets/js/CentroCusto.js')); ?>"></script>

    <script>
        window.routeEditarGrupoBens = "<?php echo e(route('supplychain.edit_grupo_bens', ['id' => '__ID__'])); ?>";
    </script>
    <script src="<?php echo e(asset('assets/js/GrupoBens.js')); ?>"></script>

    <script>
        window.routeEditarPontoVenda = "<?php echo e(route('supplychain.edit_ponto_venda', ['id' => '__ID__'])); ?>";
        window.routeViewPontoVenda = "<?php echo e(route('supplychain.view_ponto_venda', ['id' => '__ID__'])); ?>";
    </script>
    <script src="<?php echo e(asset('assets/js/pontoVenda.js')); ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        function pegarDadosFornGEral(element) {

            var idforn_prod = $('#forn_prod').val();

            $.ajax({
                url: "pegar_fornecedor",
                type: "GET",
                dataType: 'json',
                data: {
                    idforn_prod: idforn_prod
                },
                success: function(data) {

                    //console.log('fornecedor');
                    console.log(data);

                    if (data != null) {

                        var data = data.dadosFornecedor;
                        // var doc = data.retorno_doc;

                        console.log(data.retorno_doc);

                        $('#id_forn_prod').val(data.id_fornecedor);
                        $('#nome_forn_prod').val(data.nome);
                        $('#cnpj_prod').val(data.cnpj);
                        $('#insc_prod').val(data.inscricao_estadual);

                        $('#end_forn_prod').val(data.endereco);
                        $('#cep_forn_prod').val(data.cep);
                        $('#bairro_forn_prod').val(data.bairro);
                        $('#tel_forn_prod').val(data.telefone);
                    }

                    //console.log(data);

                },
                error: function(error) {
                    alert("error");
                }
            });
        }

        $("#terminal_disp").DataTable({
            columnDefs: [{
                orderable: false,
                render: $.fn.dataTable.render.select(),
            }, ],

            order: [
                [1, "asc"]
            ],
            scrollCollapse: true,
            searchable: true,
            pageLength: 10,
            responsive: false,
            lengthMenu: [10, 15, 20, 25],
            details: false,
            autoWidth: false,
            layout: {
                topStart: {
                    buttons: [{
                            extend: "copy",
                            className: "btn btn-outline-primary", // Ensure only btn-secondary is applied
                        },
                        {
                            extend: "csv",
                            className: "btn btn-outline-primary",
                            title: 'Relatorio Grupo de Bens',
                        },
                        {
                            extend: "excel",
                            className: "btn btn-outline-primary",
                            title: 'Relatorio Grupo de Bens',
                        },
                        {
                            extend: "pdf",
                            className: "btn btn-outline-primary",
                            title: 'Relatorio Grupo de Bens',
                        },
                        {
                            extend: "print",
                            className: "btn btn-outline-primary",
                            title: 'Relatorio Grupo de Bens',
                        },
                    ],
                },
                topEnd: {
                    search: {
                        placeholder: "Search here...",
                    },
                },
            },
        });
    </script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.transfer = Object.assign({}, window.SC_ROUTES.transfer, {
            index: "<?php echo e(route('sc.transferencias.index')); ?>",
            store: "<?php echo e(route('sc.transferencias.store')); ?>",
            depositos: "<?php echo e(route('sc.transferencias.depositos')); ?>",
            enderecosPorDepositoTpl: "<?php echo e(route('sc.transferencias.enderecos_por_deposito', ['depositoId' => '__ID__'])); ?>",
            buscarProdutos: "<?php echo e(route('sc.transferencias.buscar_produtos')); ?>",
            resumoProduto: "<?php echo e(route('sc.transferencias.resumo_produto')); ?>",
            galpoesPorDepositoTpl: "<?php echo e(route('sc.transferencias.galpoes_por_deposito', ['depositoId' => '__ID__'])); ?>",
            locaisPorGalpaoTpl: "<?php echo e(route('sc.transferencias.locais_por_galpao', ['galpaoId' => '__ID__'])); ?>",
            historicoProduto: "<?php echo e(route('sc.transferencias.historico_produto')); ?>",
            noteirosSelect2: "<?php echo e(route('sc.transferencias.noteiros')); ?>",
            noteirosPorEndereco: "<?php echo e(route('sc.transferencias.noteirosPorEndereco')); ?>",
        });
    </script>
    <script src="<?php echo e(asset('assets/js/transferencia.js')); ?>"></script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.locais = Object.assign({}, window.SC_ROUTES.locais, {
            index: "<?php echo e(route('supplychain.locais.index')); ?>",
            galpoesPorDepositoTpl: "<?php echo e(route('supplychain.galpoes.por_deposito', ['deposito' => '__ID__'])); ?>",
            locaisPorGalpaoTpl: "<?php echo e(route('supplychain.locais.por_galpao', ['galpao' => '__ID__'])); ?>",
            storeGalpaoTpl: "<?php echo e(route('supplychain.galpoes.store', ['deposito' => '__ID__'])); ?>",
            storeLocalTpl: "<?php echo e(route('supplychain.locais.store_vinculado', ['galpao' => '__ID__'])); ?>",
            depositoJsonTpl: "<?php echo e(route('supplychain.depositos.json', ['id' => '__ID__'])); ?>",
            depositoUpdateTpl: "<?php echo e(route('supplychain.depositos.update', ['id' => '__ID__'])); ?>",
            galpaoJsonTpl: "<?php echo e(route('supplychain.galpoes.json', ['id' => '__ID__'])); ?>",
            galpaoUpdateTpl: "<?php echo e(route('supplychain.galpoes.update', ['id' => '__ID__'])); ?>",
            localJsonTpl: "<?php echo e(route('supplychain.locais.json', ['id' => '__ID__'])); ?>",
            localUpdateTpl: "<?php echo e(route('supplychain.locais.update', ['id' => '__ID__'])); ?>",
            storeDeposito: <?php echo json_encode(route('supplychain.depositos.store'), 15, 512) ?>
        });
    </script>
    <script src="<?php echo e(asset('assets/js/locais.js')); ?>"></script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.produtos = Object.assign({}, window.SC_ROUTES.produtos, {
            index: <?php echo json_encode(route('supplychain.produtos_index'), 15, 512) ?>,
            create: <?php echo json_encode(route('supplychain.produtos_cad'), 15, 512) ?>,
            status: <?php echo json_encode(route('supplychain.delete_produtos'), 15, 512) ?>,
            viewTpl: "<?php echo e(route('supplychain.produtos.view', ['id' => '__ID__'])); ?>",
            editarTpl: <?php echo json_encode(route('supplychain.edit_produtos', ['id' => '__ID__']), 512) ?>,
            consultarPorDepositoTpl: <?php echo json_encode(route('supplychain.deposito_view_produtos', ['id' => '__ID__']), 512) ?>,
            desativarTpl: "/supplychain/produtos/__ID__/desativar"
        });
    </script>
    <script src="<?php echo e(asset('assets/js/produtos.js')); ?>"></script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.fornecedores = Object.assign({}, window.SC_ROUTES.fornecedores, {
            index: <?php echo json_encode(route('fornecedores.index'), 15, 512) ?>,
            create: <?php echo json_encode(route('fornecedores.create'), 15, 512) ?>,
            editTpl: <?php echo json_encode(route('fornecedores.edit', ['id' => '__ID__']), 512) ?>,
            store: <?php echo json_encode(route('fornecedores.store'), 15, 512) ?>,
            update: null, // no index não existe fornecedor em edição
            ufCidade: <?php echo json_encode(route('supplychain.pegar_uf_cidade'), 15, 512) ?>
        });
    </script>
    <script src="<?php echo e(asset('assets/js/fornecedores.js')); ?>"></script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.pedidos = Object.assign({}, window.SC_ROUTES.pedidos, {
            index: <?php echo json_encode(route('pedidoscompra.index'), 15, 512) ?>,
            create: <?php echo json_encode(route('pedidoscompra.create'), 15, 512) ?>,
            store: <?php echo json_encode(route('pedidoscompra.store'), 15, 512) ?>,
            editTpl: <?php echo json_encode(route('pedidoscompra.edit', ['id' => '__ID__']), 512) ?>,
            updateTpl: <?php echo json_encode(route('pedidoscompra.update', ['id' => '__ID__']), 512) ?>,
            statusTpl: <?php echo json_encode(route('pedidoscompra.status', ['id' => '__ID__']), 512) ?>,
            detalhesProdutoTpl: <?php echo json_encode(route('pedidoscompra.detalhes', ['id' => '__ID__']), 512) ?>
        });
        console.log('[PC] SC_ROUTES (blade)', window.SC_ROUTES);
    </script>
    <script src="<?php echo e(asset('assets/js/pedidoCompra.js')); ?>"></script>

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.entradas = Object.assign({}, window.SC_ROUTES.entradas, {
            index: <?php echo json_encode(route('entrada.index'), 15, 512) ?>,
            create: <?php echo json_encode(route('entrada.create'), 15, 512) ?>,
            store: <?php echo json_encode(route('entrada.store'), 15, 512) ?>,
            pedidoItensTpl: <?php echo json_encode(route('entrada.pedido.itens', ['id' => '__ID__']), 512) ?>,
            // ajax cascata (namespace próprio para não colidir com locais/transfer)
            //galpoesPorDeposito: <?php echo json_encode(route('supplychain.galpoes.por_deposito', ['deposito' => '__ID__']), 512) ?>,
            //locaisPorGalpao: <?php echo json_encode(route('supplychain.locais.por_galpao', ['galpao' => '__ID__']), 512) ?>,
            fornecedoresSelect2: <?php echo json_encode(route('fornecedores.select2'), 15, 512) ?>, // GET ?q=
            produtosSelect2: <?php echo json_encode(route('produtos.select2.semNoteiro'), 15, 512) ?>,
            aprovarTpl: <?php echo json_encode(route('entrada.aprovar', ['id' => '__ID__']), 512) ?>,
            itensEntradaTpl: <?php echo json_encode(route('entrada.itensEntrada', ['id' => '__ID__']), 512) ?>,
            produtosSaldo: <?php echo json_encode(route('produtos.saldo'), 15, 512) ?>,
            localQuickStore: <?php echo json_encode(route('entrada.locais.quickStore'), 15, 512) ?>,

        });

        // Dados dinâmicos
        window.SC_DATA = Object.assign({}, window.SC_DATA, {
            depositos: <?php echo json_encode($depositos ?? [], 15, 512) ?>
        });
    </script>
    <script src="<?php echo e(asset('assets/js/entrada_mercadoria.js')); ?>"></script>

    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.mov = Object.assign({}, window.SC_ROUTES.mov, {
            index: <?php echo json_encode(route('sc.mov.index'), 15, 512) ?>,
            data: <?php echo json_encode(route('sc.mov.data'), 15, 512) ?>,
            export: <?php echo json_encode(route('sc.mov.export'), 15, 512) ?>
        });
        window.SC_ASSETS = Object.assign({}, window.SC_ASSETS, {
            relMovJs: <?php echo json_encode(asset('assets/js/rel_movimerc.js'), 15, 512) ?>
        });
    </script>

    <script src="<?php echo e(asset('assets/js/loader_relmovmerc.js')); ?>"></script>

    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.mov = Object.assign({}, window.SC_ROUTES.mov, {
            selects: {
                depositos: <?php echo json_encode(route('sc.mov.selects.depositos'), 15, 512) ?>,
                galpoesAll: <?php echo json_encode(route('sc.mov.selects.galpoes'), 15, 512) ?>,
                locaisAll: <?php echo json_encode(route('sc.mov.selects.locais'), 15, 512) ?>,
                galpoesPorDepositoTpl: <?php echo json_encode(route('sc.mov.selects.galpoes_por_deposito', ['id' => '__ID__']), 512) ?>,
                locaisPorGalpaoTpl: <?php echo json_encode(route('sc.mov.selects.locais_por_galpao', ['id' => '__ID__']), 512) ?>,
                resolvePorGalpaoTpl: <?php echo json_encode(route('sc.mov.selects.resolve_galpao', ['id' => '__ID__']), 512) ?>,
                resolvePorLocalTpl: <?php echo json_encode(route('sc.mov.selects.resolve_local', ['id' => '__ID__']), 512) ?>
            }
        });
    </script>

  

    
    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.agrupamentos = Object.assign({}, window.SC_ROUTES.agrupamentos, {
            // página (HTML) que o loader baixa e injeta
            index: <?php echo json_encode(route('agrupamentos.index'), 15, 512) ?>,

            // CRUD / ações
            store: <?php echo json_encode(route('agrupamentos.store'), 15, 512) ?>,
            confirmarTpl: <?php echo json_encode(route('agrupamentos.confirmar', ['id' => '__ID__']), 512) ?>,
            cancelarTpl: <?php echo json_encode(route('agrupamentos.cancelar', ['id' => '__ID__']), 512) ?>,

            // itens
            itensListTpl: <?php echo json_encode(route('agrupamentos.itens.list', ['id' => '__ID__']), 512) ?>,
            itensAddTpl: <?php echo json_encode(route('agrupamentos.itens.add', ['id' => '__ID__']), 512) ?>,
            itensRemTpl: <?php echo json_encode(route('agrupamentos.itens.remove', ['id' => '__ID__', 'itemId' => '__ITEM__'])) ?>,

            // histórico
            historicoTpl: <?php echo json_encode(route('agrupamentos.historico', ['id' => '__ID__']), 512) ?>,

            // select2 de produtos
            produtosSel2: <?php echo json_encode(route('agrupamentos.produtos.select2'), 15, 512) ?>,

            // Apoio: depósitos / galpões / locais
            // (damos três nomes para o JS aceitar qualquer um)
            depositosListTpl: <?php echo json_encode(route('agrupamentos.depositos'), 15, 512) ?>,
            depositosSelTpl: <?php echo json_encode(route('agrupamentos.depositos'), 15, 512) ?>,

            galpoesPorDepositoTpl: <?php echo json_encode(route('agrupamentos.galpoes', ['deposito' => '__ID__']), 512) ?>,
            galpoesSelTpl: <?php echo json_encode(route('agrupamentos.galpoes', ['deposito' => '__ID__']), 512) ?>,

            locaisPorGalpaoTpl: <?php echo json_encode(route('agrupamentos.locais', ['galpao' => '__ID__']), 512) ?>,
            locaisSelTpl: <?php echo json_encode(route('agrupamentos.locais', ['galpao' => '__ID__']), 512) ?>,
            // (opcional) Produtos por endereço, usados no Select2 das linhas
            confirmarAll: <?php echo json_encode(route('agrupamentos.confirmarAll'), 15, 512) ?>, // NOVA

            produtosPorEndereco: <?php echo json_encode(route('agrupamentos.produtos.no_endereco'), 15, 512) ?>,
        });
    </script>
    <script src="<?php echo e(asset('assets/js/agrupamento_loader.js')); ?>"></script>
    <script src="<?php echo e(asset('assets/js/agrupamento.js')); ?>"></script>


    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.manut = Object.assign({}, window.SC_ROUTES.manut, {
            // Chamados
            chamadosIndex: <?php echo json_encode(route('sc.manut.chamados.index'), 15, 512) ?>,
            chamadosCreate: <?php echo json_encode(route('sc.manut.chamados.create'), 15, 512) ?>,
            chamadosStore: <?php echo json_encode(route('sc.manut.chamados.store'), 15, 512) ?>,
            // ações do chamado (mini-esteira + utilitários)
            chamadosShowTpl: "<?php echo e(route('sc.manut.chamados.show', ['id' => '__ID__'])); ?>",
            chamadosGerarOsTpl: "<?php echo e(route('sc.manut.chamados.gerarOS', ['id' => '__ID__'])); ?>",
            chamadosCancelarTpl: "<?php echo e(route('sc.manut.chamados.cancelar', ['id' => '__ID__'])); ?>",
            chamadosIniciarTpl: "<?php echo e(route('sc.manut.chamados.iniciar', ['id' => '__ID__'])); ?>",
            chamadosQATpl: "<?php echo e(route('sc.manut.chamados.qa', ['id' => '__ID__'])); ?>",
            chamadosFinalizarTpl: "<?php echo e(route('sc.manut.chamados.finalizar', ['id' => '__ID__'])); ?>",


            // OS
            osIndex: <?php echo json_encode(route('sc.manut.os.index'), 15, 512) ?>,
            osShowTpl: "<?php echo e(route('sc.manut.os.show', ['id' => '__ID__'])); ?>",
            osPrintTpl: "<?php echo e(route('sc.manut.os.imprimir', ['id' => '__ID__'])); ?>",
            osFinalizarTpl: "<?php echo e(route('sc.manut.os.finalizar', ['id' => '__ID__'])); ?>", // <- finalizar
            osRetornoStoreTpl: "<?php echo e(route('sc.manut.os.retorno.store', ['id' => '__ID__'])); ?>", // <- salvar retorno
            osDefinirExecutorNomeTpl: <?php echo json_encode(route('sc.manut.os.definirExecutorNome', ['id' => '__ID__']), 512) ?>,

            // NOVO fluxo de revisão antes de concluir
            osDevolvidosPendentesTpl: "<?php echo e(route('sc.manut.os.devolvidosPendentes', ['id' => '__ID__'])); ?>", // GET
            osFinalizarRevisaoTpl: "<?php echo e(route('sc.manut.os.finalizarRevisao', ['id' => '__ID__'])); ?>", // POST

            // Select2 / cadeias
            sel2Equip: <?php echo json_encode(route('sc.manut.sel2.equip'), 15, 512) ?>,
            sel2Prod: <?php echo json_encode(route('sc.manut.sel2.prod_estoque'), 15, 512) ?>,
            sel2Oper: <?php echo json_encode(route('sc.manut.sel2.operadores'), 15, 512) ?>,
            sel2LocaisOper: <?php echo json_encode(route('sc.manut.sel2.locais_operador'), 15, 512) ?>,
            sel2MaqLocal: <?php echo json_encode(route('sc.manut.sel2.maquinas_por_local'), 15, 512) ?>,

            // Endereçamento interno
            galpoesByDeposito: <?php echo json_encode(route('sc.manut.galpoes.byDeposito'), 15, 512) ?>,
            locaisByGalpao: <?php echo json_encode(route('sc.manut.locais.byGalpao'), 15, 512) ?>,
        });
    </script>
    <script src="<?php echo e(asset('assets/js/manutencao.js')); ?>"></script>

    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.relEstoque = Object.assign({}, window.SC_ROUTES.relEstoque, {
            estoqueProd: <?php echo json_encode(route('sc.rel.estoque_produto'), 15, 512) ?>,
            estoquePos: <?php echo json_encode(route('sc.rel.estoque_posicao'), 15, 512) ?>,
            movProd: <?php echo json_encode(route('sc.rel.mov_produto'), 15, 512) ?>,
            noteiros: <?php echo json_encode(route('sc.rel.noteiros'), 15, 512) ?>,
            buscarProdutos: <?php echo json_encode(route('sc.rel.buscar_produtos_rel'), 15, 512) ?>, // << AQUI
        });
    </script>
    <script src="<?php echo e(asset('assets/js/rel_estoque.js')); ?>"></script>

    <script>
        window.SC_ROUTES = window.SC_ROUTES || {};
        window.SC_ROUTES.estoqueUnique = Object.assign({}, window.SC_ROUTES.estoqueUnique, {
            create: <?php echo json_encode(route('sc.estoque.unique.create'), 15, 512) ?>,
            galpoesPorDepositoTplUniqe: <?php echo json_encode(route('sc.estoque.galpoes_por_depositoteste', ['id' => '__ID__']), 512) ?>,
            locaisPorGalpaoTplUnique: <?php echo json_encode(route('sc.estoque.locais_por_galpaoteste', ['id' => '__ID__']), 512) ?>,
        });
    </script>
    <script src="<?php echo e(asset('assets/js/loader_estoque_unique.js')); ?>"></script>





<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.simple.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/index.blade.php ENDPATH**/ ?>