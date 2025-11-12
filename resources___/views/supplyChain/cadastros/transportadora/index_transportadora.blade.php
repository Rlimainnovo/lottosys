    <div class="col-sm-12">
        <div class="card">
            <div class="card-header text-end">
                <div class="row g-3">
                    <div class="col-md-6 mb-3">
                        <div class="common-flex mix-hover-btn">
                            <h5 class="mb-3">Transportadoras</h5>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div>
                            <a class="btn btn-primary" id="btn_ponto" onclick="Cadtransportadora();">{{ __('Incluir Transportadora') }}</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive custom-scrollbar child-row-table">
                    <table class="display table-striped" id="transportadora">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Código</th>
                                <th>Nome</th>
                                <th>Status</th>
                                <th>Ações</th>
                            
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>