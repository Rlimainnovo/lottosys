<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>Impressão OS #<?php echo e($os->numero_os ?? $os->id); ?></title>
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <style>
        :root {
            --pad: 16px;
            --sep-color: #000;
            --sep-thick: 2px;
            --muted: #555;
            --muted-2: #666;
            --line: #e9ecef
        }

        * {
            font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, "Helvetica Neue", Arial
        }

        html,
        body {
            height: 100%
        }

        body {
            padding: 18px
        }

        .small {
            font-size: 12px;
            color: var(--muted)
        }

        .muted {
            color: var(--muted-2)
        }

        .nowrap {
            white-space: nowrap
        }

        .text-right {
            text-align: right
        }

        .box {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px;
            margin-top: 12px;
            page-break-inside: avoid;
            break-inside: avoid
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            table-layout: fixed
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 6px;
            font-size: 13px;
            vertical-align: top
        }

        th {
            background: #f6f8fa;
            text-align: left
        }

        tr {
            page-break-inside: avoid
        }

        .os-header {
            padding: 18px 0 14px;
            margin-bottom: 22px;
            border-bottom: var(--sep-thick) solid var(--sep-color);
            page-break-inside: avoid;
            break-inside: avoid;
            page-break-after: avoid
        }

        .os-header__topline {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 4px;
            padding-left: var(--pad);
            padding-right: var(--pad)
        }

        .os-header__title {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.15
        }

        .os-header__num {
            font-weight: 800;
            margin-left: .35rem
        }

        .os-header__date {
            font-size: .95rem;
            white-space: nowrap
        }

        .os-header__subline {
            font-size: .9rem;
            color: #555;
            margin: 2px 0 10px;
            padding-left: var(--pad);
            padding-right: var(--pad);
            position: relative
        }

        .os-header__subline::after {
            content: "";
            display: block;
            border-bottom: var(--sep-thick) solid var(--sep-color);
            margin: 6px calc(var(--pad) * -1) 0
        }

        .os-header__body {
            display: grid;
            grid-template-columns: 160px minmax(0, 1fr) auto;
            gap: 32px;
            align-items: center;
            padding-left: var(--pad);
            padding-right: var(--pad);
            page-break-inside: avoid;
            break-inside: avoid
        }

        .os-header__logo img {
            display: block;
            max-height: 68px;
            max-width: 160px;
            object-fit: contain;
            border: 1px solid #eee;
            padding: 10px
        }

        .os-header__company {
            font-weight: 700
        }

        .os-header__addr {
            margin-top: 6px;
            line-height: 1.25
        }

        .os-header__phone {
            font-weight: 700;
            white-space: nowrap
        }

        .kvrow {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-top: 10px;
            page-break-inside: avoid;
            break-inside: avoid
        }

        .kvrow-2 {
            grid-template-columns: repeat(2, 1fr)
        }

        .kv h6 {
            margin: 0 0 4px;
            font-size: 12px
        }

        .kv .val {
            font-size: 13px
        }

        .badge {
            display: inline-block;
            border: 1px solid #333;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            letter-spacing: .3px
        }

        .sep {
            border: 0;
            border-top: 1px solid var(--line);
            margin: 10px 0
        }

        .w120 {
            width: 120px
        }

        .w280 {
            width: 280px
        }

        @page {
            size: A4;
            margin: 12mm
        }

        @media print {
            .no-print {
                display: none
            }

            body {
                padding: 0
            }

            .os-header {
                padding-top: 0;
                margin-top: 0
            }

            .os-header__logo img {
                max-height: 60px
            }

            .os-header__subline::after {
                margin-left: 0;
                margin-right: 0
            }

            .os-header__body {
                grid-template-columns: 150px minmax(0, 1fr) !important;
                gap: 16px !important
            }

            .os-header__phone {
                grid-column: 2;
                justify-self: end;
                align-self: start
            }

            table,
            .box,
            .kvrow {
                page-break-inside: avoid;
                break-inside: avoid
            }
        }

        @media(max-width:768px) {
            .os-header__body {
                grid-template-columns: 120px 1fr
            }

            .os-header__phone {
                grid-column: 1 / -1;
                justify-self: end
            }

            .kvrow {
                grid-template-columns: 1fr 1fr
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="text-align:right;margin-bottom:10px">
        <button onclick="window.print()">Imprimir</button>
    </div>

    
    <?php if ($__env->exists('supplychain.manutencao.os.partials.os_header', ['os' => $os])) echo $__env->make('supplychain.manutencao.os.partials.os_header', ['os' => $os], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php if (! (View::exists('supplychain.manutencao.os.partials.os_header'))): ?>
        <div class="os-header">
            <div class="os-header__topline">
                <div class="os-header__title">
                    Ordem de Serviço <span class="os-header__num">#<?php echo e($os->numero_os ?? $os->id); ?></span>
                </div>
                <div class="os-header__date"><?php echo e(\Carbon\Carbon::parse($os->created_at ?? now())->format('d/m/Y H:i')); ?>

                </div>
            </div>
            <div class="os-header__subline">Documento gerado automaticamente</div>
        </div>
    <?php endif; ?>



    <?php
        $fmt = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';
        $status = $os->status ?? 'pendente';
        $abertura = $os->created_at ?? null;
        $dataExec = $os->data_execucao ?? null;

        // Operador
        $opNome = $os->operador_api_nome ?? null;
        $opEmail = $os->operador_api_email ?? null;
        if (!$opNome && !empty($os->operador_id)) {
            $opNome = '#' . $os->operador_id;
        }

        // PDV
        $pdvNome = data_get($pdv ?? null, 'nome');
        $pdvEstab = data_get($pdv ?? null, 'estabelecimento');
        $pdvResp = data_get($pdv ?? null, 'responsavel');
        $pdvContato = data_get($pdv ?? null, 'contato');
        $pdvEnd = data_get($pdv ?? null, 'endereco');
        $pdvId = data_get($pdv ?? null, 'id_local') ?? data_get($pdv ?? null, 'id');

        // Local do operador (objeto retornado via API)
        $opLocalNome = data_get($localOperador ?? null, 'nome') ?? ($os->operador_local_nome ?? null);
        $opLocalEnd = data_get($localOperador ?? null, 'endereco');
    ?>

    
    <div class="box" style="margin-top:0">
        <div class="kvrow">
            <div class="kv">
                <h6>Status:</h6>
                <div class="val"><span class="badge"><?php echo e(strtoupper($status)); ?></span></div>
            </div>
            <div class="kv">
                <h6>Data Abertura:</h6>
                <div class="val"><?php echo e($fmt($abertura)); ?></div>
            </div>
            <div class="kv">
                <h6>Data Execução:</h6>
                <div class="val"><?php echo e($fmt($dataExec)); ?></div>
            </div>
            <div class="kv">
                <h6>Executor:</h6>
                <div class="val"><?php echo e($os->executor_nome ?? '—'); ?></div>
            </div>
        </div>
    </div>

    
    <div class="box">
        <strong>Ponto de venda</strong>

        <div class="kvrow kvrow-2" style="margin-top:8px">
            <div class="kv">
                <h6>Operador:</h6>
                <div class="val">
                    <?php echo e($opNome ?: '—'); ?>

                    <?php if($opEmail): ?>
                        <div class="small muted"><?php echo e($opEmail); ?></div>
                    <?php endif; ?>
                    <?php if($opLocalNome): ?>
                        <div class="small">
                            <strong>Local do operador:</strong> <span class="muted"><?php echo e($opLocalNome); ?></span>
                            <?php if($opLocalEnd): ?>
                                <div class="muted small"><?php echo e($opLocalEnd); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="kv">
                <h6>Equipamento(s):</h6>
                <div class="val">
                    <?php if(!empty($equip_list)): ?>
                        <ul class="small" style="margin:4px 0 0 16px">
                            <?php $__currentLoopData = $equip_list; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $eq): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo e($eq); ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php else: ?>
                        <span class="muted small">Nenhum equipamento vinculado ao chamado.</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <hr class="sep">

        <?php if($pdvNome || $pdvEnd || $pdvResp || $pdvContato): ?>
            <div class="small">
                <strong><?php echo e($pdvNome ?? '-'); ?></strong>
                <?php if($pdvId): ?>
                    (ID <?php echo e($pdvId); ?>)
                <?php endif; ?>
            </div>
            <?php if($pdvEstab): ?>
                <div class="small">Estabelecimento: <?php echo e($pdvEstab); ?></div>
            <?php endif; ?>
            <?php if($pdvEnd): ?>
                <div class="small">Endereço: <?php echo e($pdvEnd); ?></div>
            <?php endif; ?>
            <div class="small">Responsável: <?php echo e($pdvResp ?: '—'); ?> — Contato: <?php echo e($pdvContato ?: '—'); ?></div>
        <?php else: ?>
            <div class="muted small">Sem dados do PDV (não informado ou indisponível).</div>
        <?php endif; ?>
    </div>

    
    <div class="box">
        <strong>Materiais planejados</strong>
        <table>
            <thead>
                <tr>
                    <th class="nowrap w120">SKU</th>
                    <th>Produto</th>
                    <th class="w280">Endereçamento (Dep › Galpão › Local)</th>
                    <th class="text-right nowrap w120">Qtd Prev.</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $itens; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $parts = array_filter([
                            trim($i->origem_deposito_nome ?? ''),
                            trim($i->origem_galpao_nome ?? ''),
                            trim($i->origem_local_nome ?? ''),
                        ]);
                        $qtd = (float) ($i->qtd_prevista ?? 0);
                    ?>
                    <tr>
                        <td class="nowrap"><?php echo e($i->sku ?? '—'); ?></td>
                        <td><?php echo e($i->produto ?? '—'); ?></td>
                        <td><?php echo e($parts ? implode(' › ', $parts) : '—'); ?></td>
                        <td class="text-right nowrap"><?php echo e(number_format($qtd, 3, ',', '.')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="4" class="muted small">Sem itens planejados.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    
    <div class="box">
        <strong>Observações do chamado</strong>
        <div class="small"><?php echo nl2br(e($os->observacoes ?? '—')); ?></div>
    </div>

    
    <div class="box" style="margin-top:16px">
        <strong>Assinaturas</strong>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:28px">
            <div class="small">_______________________________<br>Executor</div>
            <div class="small">_______________________________<br>Responsável PDV</div>
        </div>
    </div>
</body>

</html>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/ordens/print.blade.php ENDPATH**/ ?>