<?php
    // Dados da empresa (ajuste para vir do banco/config)
    $empresa = [
        'nome' => 'Onyx Aluguel de Aparelhos E Desenvolvimento de Software Ltda',
        'fone' => '(11) 94119-8746',
        'end1' => 'Rua Jose Ferreira de Lima, 289 - Galpao 108',
        'end2' => 'Jardim Veneza - 58.084-102',
        'end3' => 'JOAO PESSOA - PB',
        'logo' => asset('assets/images/logo-onyx.jpeg'),
    ];

    // Título, número da OS, número do Chamado e data
    $titulo = 'Ordem de Serviço';
    $numeroOS = $os->numero_os ?? 'OS-' . $os->id;
    $numeroChamado = $os->numero_chamado ?? '-';
    $dataExib = \Carbon\Carbon::parse($os->data_execucao ?? now())->format('d/m/Y');
?>

<div class="os-header">
    <div class="os-header__topline">
        <div class="os-header__title">
            <?php echo e($titulo); ?> <span class="os-header__num"><?php echo e($numeroOS); ?></span>
        </div>
        <div class="os-header__date"><?php echo e($dataExib); ?></div>
    </div>

    
    <div class="os-header__subline">
        <small class="text-muted">Chamado: <?php echo e($numeroChamado); ?></small>
    </div>

    <div class="os-header__body">
        <div class="os-header__logo">
            <img src="<?php echo e($empresa['logo']); ?>" alt="Logo" />
        </div>

        <div class="os-header__info">
            <div class="os-header__company"><?php echo e($empresa['nome']); ?></div>
            <div class="os-header__addr">
                <?php echo e($empresa['end1']); ?><br>
                <?php echo e($empresa['end2']); ?><br>
                <?php echo e($empresa['end3']); ?>

            </div>
        </div>

        <div class="os-header__phone">
            <?php echo e($empresa['fone']); ?>

        </div>
    </div>
</div>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/manutencao/os/partials/os_header.blade.php ENDPATH**/ ?>