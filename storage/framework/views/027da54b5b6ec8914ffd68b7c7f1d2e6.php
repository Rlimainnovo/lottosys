

<div class="col-sm-12">
  <div class="container-fluid product-report-wrapper">
    <div class="row">
      <div class="col-12">
        <div class="card p-3">
          <div class="common-space project-tabs d-flex justify-content-between align-items-center">
            <ul class="nav nav-tabs border-tab" id="top-tab" role="tablist">
              <li class="nav-item">
                <a class="nav-link active" id="top-home-tab" data-bs-toggle="tab"
                   href="#top-home" role="tab" aria-controls="top-home" aria-selected="true">
                  <i class="fa-solid fa-bullseye"></i> Todos
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="progress-top-tab" data-bs-toggle="tab"
                   href="#top-progress" role="tab" aria-controls="top-progress" aria-selected="false">
                  <i class="fa-solid fa-bars-progress"></i> Em Aberto
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="pending-top-tab" data-bs-toggle="tab"
                   href="#top-pending" role="tab" aria-controls="top-pending" aria-selected="false">
                  <i class="fa-regular fa-hourglass-half"></i> Pendente
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link" id="completed-top-tab" data-bs-toggle="tab"
                   href="#top-completed" role="tab" aria-controls="top-completed" aria-selected="false">
                  <i class="fa-solid fa-circle-check"></i> Aprovado
                </a>
              </li>
            </ul>

            <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadPedidosCompra();">
              Incluir Pedido Compra
            </a>
          </div>
        </div>
      </div>

      <div class="col-12">
        <div class="card">
          <div class="card-body projects-wrapper">
            <div class="tab-content mt-3" id="top-tabContent">

              
              <div class="tab-pane fade show active" id="top-home" role="tabpanel" aria-labelledby="top-home-tab">
                <?php echo $__env->make('supplyChain.movimentacao.pedido_compra.partials.tabela', ['pedidos' => $pedidos], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
              </div>

              
              <div class="tab-pane fade" id="top-progress" role="tabpanel" aria-labelledby="progress-top-tab">
                <?php echo $__env->make('supplyChain.movimentacao.pedido_compra.partials.tabela', [
                  'pedidos' => $pedidos->where('ped_status', 'Solicitado')
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
              </div>

              
              <div class="tab-pane fade" id="top-pending" role="tabpanel" aria-labelledby="pending-top-tab">
                <?php echo $__env->make('supplyChain.movimentacao.pedido_compra.partials.tabela', [
                  'pedidos' => $pedidos->where('ped_status', 'Recebido Parcial')
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
              </div>

              
              <div class="tab-pane fade" id="top-completed" role="tabpanel" aria-labelledby="completed-top-tab">
                <?php echo $__env->make('supplyChain.movimentacao.pedido_compra.partials.tabela', [
                  'pedidos' => $pedidos->where('ped_status', 'Recebido')
                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
              </div>

            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<style>
    .product-report table th,
    .product-report table td {
        color: #212529 !important;
        /* cinza-escuro padrão Bootstrap */
    }
</style>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplyChain/movimentacao/pedido_compra/index_pedidoCompra.blade.php ENDPATH**/ ?>