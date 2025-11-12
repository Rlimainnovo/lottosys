
<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header text-end">
                        <div class="row g-3">
                            <div class="col-md-6 mb-3">
                                <div class="common-flex mix-hover-btn">
                                    <h5 class="mb-3">Ponto de Vendas</h5>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div>
                                    <a class="btn btn-primary" id="btn_ponto" onclick="CadPonto();"><?php echo e(__('Incluir Ponto de Venda')); ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">                        
                        <div class="product-report">
                            <div class="recent-table table-responsive custom-scrollbar">
                                <table class="table" id="ponto_venda">
                                    <thead>
                                        <tr>
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important; text-align: left;">Id</th>
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important; text-align: left;">Ponto Venda</th>
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important; text-align: left;" >Nome</th>   
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important;">Business</th> 
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important;">Estabelecimento</th>
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important;">Cnpj</th>                                        
                                            <th style="color: #52526c !important;  opacity: 0.8 !important; font-weight: 600 !important;">Ações</th>                                                                               
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain/cadastros/ponto_vendas/index_ponto_venda.blade.php ENDPATH**/ ?>