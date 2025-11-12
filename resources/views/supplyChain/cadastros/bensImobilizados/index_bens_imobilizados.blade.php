{{-- resources/views/supplyChain/cadastros/bensImobilizados/index_bens_imobilizados.blade.php --}}
<div class="col-sm-12">
  <div class="container-fluid product-report-wrapper">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header text-end">
            <div class="row g-3 align-items-center">
              <div class="col-md-6 mb-3">
                <div class="common-flex mix-hover-btn">
                  <h5 class="mb-0">Bens - Ativo Imobilizado</h5>
                </div>
              </div>
              <div class="col-md-6 mb-3 text-md-end">
                <a class="btn btn-primary" id="btn_bens" onclick="CadBens();">
                  {{ __('Incluir Bens') }}
                </a>
              </div>
            </div>
          </div>

          <div class="card-body">
            <div class="product-report">
              <div class="recent-table table-responsive custom-scrollbar">
                <table class="table table-striped table-hover align-middle" id="bens_imobilizados"  class="js-dt-manual" data-no-autodt="1" style="width:100%">
                  <thead>
                    <tr>
                      <th style="width:36px;"></th>
                      <th class="text-start"><span class="c-o-light f-w-600">ID</span></th>
                      <th class="text-start"><span class="c-o-light f-w-600">Imagem do Produto</span></th>
                      <th><span class="c-o-light f-w-600">N° Patrimônio</span></th>
                      <th><span class="c-o-light f-w-600">Desc Produto</span></th>
                      <th><span class="c-o-light f-w-600">Tipo Produto</span></th>
                      <th><span class="c-o-light f-w-600">Data Inclusão</span></th>
                      <th><span class="c-o-light f-w-600">Status</span></th>
                      <th><span class="c-o-light f-w-600">Ações</span></th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>
          </div>

        </div> <!-- card -->
      </div>
    </div>
  </div>
</div>

{{-- Garante init quando a parcial é injetada sem o fetch que já dispara o evento --}}
<script>
  window.requestAnimationFrame(() => {
    document.dispatchEvent(new CustomEvent('sc:screen:ready'));
  });
</script>
