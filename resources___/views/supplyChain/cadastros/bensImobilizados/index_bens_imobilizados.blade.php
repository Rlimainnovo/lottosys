    <div class="col-sm-12">
        <div class="card">
            <div class="card-header text-end">
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <div class="common-flex mix-hover-btn">
                            <h5 class="mb-3">Bens - Ativo Imobilizado</h5>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div>
                            <a class="btn btn-primary" id="btn_bens" onclick="CadBens();">{{ __('Incluir Bens') }}</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive custom-scrollbar child-row-table">
                    <table class="display table-striped" id="API-child-row">
                        <thead>
                            <tr>
                                <th></th>
                                <th>ID</th>
                                <th>Imagem do Produto</th>
                                <th>N° Patrimônio</th>
                                <th>Desc Produto</th>
                                <th>Tipo Produto</th>
                                <th>Data Inclusão</th>
                                <th>Status</th>
                                <th>Ações</th>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>