<div class="container-fluid tp-page">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div>
                    <h1 class="page-title mb-0">Novo Chamado</h1>
                    <div class="page-subtitle text-muted small">
                        Registre um chamado de manutenção e, se necessário, planeje materiais.
                    </div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="#" class="text-decoration-none"
                            onclick="MANUT?.loadChamadosIndex();return false;">Início</a>
                    </li>
                    <li class="breadcrumb-item">Manutenção</li>
                    <li class="breadcrumb-item active" aria-current="page">Novo Chamado</li>
                </ol>
            </nav>
        </div>
    </div>

    <form class="js-chamado-store">
        @csrf

        {{-- ===== CARD PRINCIPAL ===== --}}
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">

                    {{-- Linha 1: Nº / Data criação / Data prevista / Executor --}}
                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Nº Chamado</label>
                        <input type="text" class="form-control js-numero-chamado"
                            value="{{ $numero_preview ?? 'será gerado ao salvar' }}" readonly>
                        {{-- REMOVIDO: <input type="hidden" name="chamado_id" class="js-chamado-id"> --}}
                        <small class="text-muted">Número preliminar — o definitivo é confirmado ao salvar.</small>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Data de criação</label>
                        <input type="text" class="form-control" value="{{ now()->format('d/m/Y H:i') }}" readonly>
                        <input type="hidden" name="data_criacao" value="{{ now()->toDateTimeString() }}">
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Data exec. prevista</label>
                        <input type="date" class="form-control" name="data_exec_prevista"
                            value="{{ now()->toDateString() }}">
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Executor (texto livre)</label>
                        <input type="text" class="form-control" name="executor_nome" maxlength="150"
                            placeholder="Nome do executor responsável">
                        <small class="text-muted">Será copiado para a OS.</small>
                    </div>

                    {{-- ===== Linha 2: Operador / Local Operador / Equipamento ===== --}}
                    <div class="col-md-4">
                        <label class="form-label">Operador</label>
                        <select class="form-select js-sel2-oper" name="operador_id"
                            data-placeholder="Buscar operador..."></select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Local do Operador</label>
                        <select class="form-select js-sel2-local-oper" name="local_operador_id" disabled>
                            <option value="">Selecione o operador primeiro</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Equipamentos (multi)</label>
                        <select class="form-select js-sel2-equip" name="equipamentos[]" multiple disabled
                            data-placeholder="Selecione equipamentos...">
                        </select>
                        <small class="text-muted">Selecione 1+ equipamentos deste local.</small>
                    </div>

                    {{-- ===== Linha 3: Depósito / Galpão / Local (endereçamento interno) ===== --}}
                    <div class="col-md-4">
                        <label class="form-label">Depósito</label>
                        <select class="form-select" name="deposito_id" id="deposito_id">
                            <option value="">Selecione...</option>
                            @foreach ($depositos ?? [] as $d)
                                <option value="{{ $d->id }}">{{ $d->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Galpão</label>
                        <select class="form-select" name="galpao_id" id="galpao_id">
                            <option value="">Selecione o depósito...</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Local</label>
                        <select class="form-select" name="local_id" id="local_id">
                            <option value="">Selecione o galpão...</option>
                        </select>
                    </div>

                    {{-- ===== Linha 4: Observações ===== --}}
                    <div class="col-12">
                        <label class="form-label">Observações</label>
                        <textarea class="form-control" name="observacoes" rows="3"
                            placeholder="Descreva brevemente o problema, sintomas, contexto..."></textarea>
                    </div>

                </div>
            </div>
        </div>

        {{-- ===== MATERIAIS PLANEJADOS ===== --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Materiais planejados</h6>
                <button class="btn btn-sm btn-outline-primary js-add-material" type="button">
                    <i class="fa fa-plus"></i> Adicionar
                </button>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm align-middle table-compact js-grid-materiais mb-0 w-100">
                    <colgroup>
                        <col class="col-prod">
                        <col class="col-un">
                        <col class="col-qtd">
                        <col class="col-acoes">
                    </colgroup>
                    <thead>
                        <tr>
                            <th class="col-prod">Produto</th>
                            <th class="col-un">Unidade</th>
                            <th class="col-qtd">Qtd</th>
                            <th class="col-acoes">Ações</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- AÇÕES --}}
        <div class="card-footer text-end">
            <a href="#" class="btn btn-light" onclick="MANUT?.loadChamadosIndex();return false;">
                <i class="fa fa-arrow-left"></i> Cancelar
            </a>
            <button class="btn btn-primary" id="Salvar_Chamado" type="submit">
                <i class="fa fa-save"></i> Salvar Chamado
            </button>
        </div>
    </form>
</div>

{{-- ===== Estilos (mesmo visual do módulo Transferências) ===== --}}
<style>
    /* ====== Grid de Materiais ====== */
    .js-grid-materiais {
        table-layout: fixed;
        width: 100%;
    }

    /* Colgroup (se existir) — 50 / 20 / 20 / 10 */
    .js-grid-materiais col.col-prod {
        width: 50%;
    }

    .js-grid-materiais col.col-un {
        width: 20%;
    }

    .js-grid-materiais col.col-qtd {
        width: 20%;
    }

    .js-grid-materiais col.col-acoes {
        width: 10%;
    }

    /* Fallback de largura caso não use <colgroup> */
    .js-grid-materiais thead th:nth-child(1),
    .js-grid-materiais tbody td:nth-child(1) {
        width: 50%;
    }

    .js-grid-materiais thead th:nth-child(2),
    .js-grid-materiais tbody td:nth-child(2) {
        width: 20%;
    }

    .js-grid-materiais thead th:nth-child(3),
    .js-grid-materiais tbody td:nth-child(3) {
        width: 20%;
    }

    .js-grid-materiais thead th:nth-child(4),
    .js-grid-materiais tbody td:nth-child(4) {
        width: 10%;
    }

    /* Alinha topo para o badge não “puxar” o select */
    .js-grid-materiais th,
    .js-grid-materiais td {
        vertical-align: top;
    }

    /* Altura única (compacta) para inputs e Select2 da grade */
    .js-grid-materiais .form-control,
    .js-grid-materiais .select2-container--bootstrap-5 .select2-selection {
        height: calc(2rem + 2px);
        min-height: calc(2rem + 2px);
        display: flex;
        align-items: center;
    }

    /* Select2 ocupa 100% da célula */
    .js-grid-materiais .select2-container {
        width: 100% !important;
    }

    /* Render interno do Select2 e seta */
    .js-grid-materiais .select2-container--bootstrap-5 .select2-selection .select2-selection__rendered {
        padding-left: .5rem;
    }

    .js-grid-materiais .select2-container--bootstrap-5 .select2-selection .select2-selection__arrow {
        height: 100%;
        right: .5rem;
    }

    /* Botão remover à direita */
    .js-grid-materiais td:last-child {
        text-align: right;
    }

    /* Badge abaixo do produto sem empurrar o select visualmente */
    .badge-ctx {
        display: inline-block;
        margin-top: .35rem;
    }

    /* ====== Aparência da tabela (compacta) ====== */
    .table-mat .col-prod {
        min-width: 320px;
    }

    .table-mat .col-un {
        width: 140px;
    }

    .table-mat .col-qtd {
        width: 140px;
    }

    .table-mat .col-acoes {
        width: 72px;
    }

    .table-mat .form-control {
        height: calc(2rem + 2px);
        /* igual à altura da regra da grade */
        padding: .25rem .5rem;
    }

    .table-mat .input-un {
        text-align: center;
    }

    .table-mat .input-qtd {
        text-align: right;
    }

    .table-mat .btn-del {
        width: 36px;
        height: 32px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    /* ====== Estilos gerais já existentes ====== */
    .js-empty-row td {
        font-size: .95rem;
    }

    .tp-page .page-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03)
    }

    .tp-page .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800
    }

    .tp-page .table-compact>:not(caption)>*>* {
        padding-top: .45rem;
        padding-bottom: .45rem
    }

    .tp-page .card-header h6 {
        font-weight: 700
    }

    /* Tema Select2 (Bootstrap 5) — borda/estado */
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--bs-border-color, #dee2e6);
        background-color: var(--bs-body-bg, #fff);
        border-radius: .375rem;
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: var(--bs-primary, #0d6efd);
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .25);
    }

    .select2-container--bootstrap-5 .select2-selection.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 .25rem rgba(220, 53, 69, .25);
    }

    .select2-container--bootstrap-5 .select2-selection--multiple {
        min-height: calc(2.5rem + 2px);
        padding: .25rem .5rem;
    }

    .select2-container--bootstrap-5.select2-container--disabled .select2-selection {
        background-color: var(--bs-tertiary-bg, #e9ecef);
        opacity: 1;
    }
</style>
