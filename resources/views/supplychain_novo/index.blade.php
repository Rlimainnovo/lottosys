@extends('layouts.simple.master')
@section('title','Chamados')

{{-- ================= CSS ================= --}}
@section('css')
  <link rel="stylesheet" href="{{ asset('assets/css/vendors/jquery.dataTables.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/vendors/buttons.bootstrap5.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/vendors/select.bootstrap5.css') }}">
  {{-- Select2 (tema bootstrap-5) --}}
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">

  <style>
    .sc-page { --sc-accent:#0094B5; }
    .badge-status { font-size:.75rem; }
    /* Select2 dentro de modal */
    .select2-container.select2-container--open { z-index:2055 !important; }
  </style>
@endsection

{{-- =============== CONTEÚDO =============== --}}
@section('main_content')
<div class="sc-page">
  <div class="container-fluid product-report-wrapper">

    @if (View::exists('components.sc-page-header'))
      <x-sc-page-header
        title="Chamados"
        subtitle="Registro e acompanhamento de chamados."
        icon="fa-screwdriver-wrench"
        sticky="true"
        skin="panel"
        :breadcrumbs="[
          ['label'=>'Início','href'=>route('supplychain.novo.index') ?? '#'],
          ['label'=>'Supply Chain'],
          ['label'=>'Chamados', 'active'=>true]
        ]"
      />
    @endif

    {{-- Filtros --}}
    <div class="card mb-3">
      <div class="card-body">
        <div class="row g-2 align-items-end">
          <div class="col-md-2">
            <label class="form-label">Status</label>
            <select id="f-status" class="form-select">
              <option value="">Todos</option>
              <option>aberto</option>
              <option>em_andamento</option>
              <option>aguardando_peca</option>
              <option>aguardando_aprovacao</option>
              <option>finalizado</option>
              <option>cancelado</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Prioridade</label>
            <select id="f-prioridade" class="form-select">
              <option value="">Todas</option>
              <option>baixa</option>
              <option>media</option>
              <option>alta</option>
              <option>critica</option>
            </select>
          </div>

          <div class="col-md-2">
            <label class="form-label">Tipo</label>
            <select id="f-tipo" class="form-select">
              <option value="">Todos</option>
              <option>manutencao_interna</option>
              <option>manutencao_externa</option>
              <option>suporte</option>
              <option>solicitacao</option>
              <option>instalacao</option>
              <option>calibracao</option>
              <option>preventiva</option>
              <option>corretiva</option>
              <option>outros</option>
            </select>
          </div>

          <div class="col-md-4">
            <label class="form-label">Busca</label>
            <input id="f-q" class="form-control" placeholder="Nº chamado / cliente">
          </div>

          <div class="col-md-2 text-end">
            <button type="button" class="btn btn-primary w-100" id="btn_open_mdl_chamado"
                    data-bs-toggle="modal" data-bs-target="#mdlChamado">
              <i class="fa fa-plus"></i> Novo Chamado
            </button>
          </div>
        </div>
      </div>
    </div>

    {{-- Tabela --}}
    <div class="card">
      <div class="card-body">
        <table id="tb-chamados" class="display table table-striped w-100">
          <thead>
            <tr>
              <th>Nº</th>
              <th>Status</th>
              <th>Prior.</th>
              <th>Tipo</th>
              <th>Cliente</th>
              <th>Técnico</th>
              <th>Abertura</th>
              <th>Horas</th>
              <th>Ações</th>
            </tr>
          </thead>
        </table>
      </div>
    </div>

  </div>
</div>

{{-- MODAL: Abrir Chamado --}}
<div class="modal fade" id="mdlChamado" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fa fa-circle-plus me-2"></i> Abrir Chamado</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="modal-body">
        <form id="frm-chamado">@csrf
          {{-- Linha 1 --}}
          <div class="row g-3">
            <div class="col-md-2">
              <label class="form-label">Nº chamado</label>
              <input class="form-control" value="(automático)" disabled>
            </div>
            <div class="col-md-3">
              <label class="form-label">Data de abertura</label>
              <input class="form-control" value="(automático)" disabled>
            </div>
            <div class="col-md-4">
              <label class="form-label">Solicitante (login)</label>
              <input class="form-control" value="{{ auth()->user()->first_name ?? 'Usuário' }}" disabled>
              <input type="hidden" name="solicitante_id" value="{{ auth()->id() }}">
            </div>
            <div class="col-md-3">
              <label class="form-label">Prioridade</label>
              <select name="prioridade" class="form-select">
                <option value="baixa">Baixa</option>
                <option value="media" selected>Média</option>
                <option value="alta">Alta</option>
                <option value="critica">Crítica</option>
              </select>
            </div>
          </div>

          {{-- Linha 2 --}}
          <div class="row g-3 mt-1">
            <div class="col-md-5">
              <label class="form-label">Categoria</label>
              <select name="categoria" id="f_categoria" class="form-select" required>
                <option value="">— selecione —</option>
              </select>
              <div class="form-text">Vem da tabela <code>tipo_chamado</code>.</div>
            </div>
            <div class="col-md-5">
              <label class="form-label">Tipo</label>
              <select name="tipo" id="f_tipo" class="form-select" required>
                <option value="">Selecione a categoria…</option>
              </select>
              <div class="form-text">O tipo controla os campos abaixo.</div>
            </div>
            <div class="col-md-2">
              <label class="form-label">Gerar OS?</label>
              <select name="precisa_os" id="f_precisa_os" class="form-select">
                <option value="0">Não</option>
                <option value="1">Sim</option>
              </select>
            </div>
          </div>

          {{-- Descrição --}}
          <div class="mt-3">
            <label class="form-label">Descrição</label>
            <textarea name="descricao" class="form-control" rows="3" maxlength="2000" required></textarea>
          </div>

          {{-- Externa (Operador/Local/Equipamentos) --}}
          <div id="box-ext" class="row g-3 mt-3" style="display:none">
            <div class="col-md-4">
              <label class="form-label">Operador</label>
              <select id="f_operador_id" name="operador_id" class="form-select"
                      data-url="{{ route('supplychain.chamados.s2.operadores') }}"></select>
            </div>
            <div class="col-md-4">
              <label class="form-label">Local do operador</label>
              <select id="f_operador_local_id" name="local_operador_id" class="form-select"
                      data-url="{{ route('supplychain.chamados.s2.locais') }}"></select>
              <input type="hidden" name="local_operador_nome" id="f_operador_local_nome">
            </div>
            <div class="col-md-4">
              <label class="form-label">Equipamentos</label>
              <select id="f_equipamentos" name="equipamentos[]" multiple class="form-select"
                      data-url="{{ route('supplychain.chamados.s2.maquinas') }}"></select>
            </div>
          </div>

          {{-- Mais informações --}}
          <div class="accordion mt-3" id="accMaisInfo">
            <div class="accordion-item">
              <h2 class="accordion-header" id="accHead1">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#accPane1">
                  Mais informações
                </button>
              </h2>
              <div id="accPane1" class="accordion-collapse collapse" data-bs-parent="#accMaisInfo">
                <div class="accordion-body">
                  {{-- Endereçamento (quando exige peças) --}}
                  <div id="box-endereco" class="row g-3" style="display:none">
                    <div class="col-md-4">
                      <label class="form-label">Depósito</label>
                      <select name="deposito_id" id="f_dep" class="form-select">
                        <option value="">— selecione —</option>
                        @foreach ($depositos ?? [] as $d)
                          <option value="{{ $d->id }}">{{ $d->nome }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Galpão</label>
                      <select name="galpao_id" id="f_galp" class="form-select" disabled>
                        <option value="">— selecione —</option>
                      </select>
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">Local</label>
                      <select name="local_id" id="f_local" class="form-select" disabled>
                        <option value="">— selecione —</option>
                      </select>
                    </div>
                  </div>

                  {{-- Materiais planejados --}}
                  <div id="box-materiais" style="display:none">
                    <hr class="my-3">
                    <div class="d-flex align-items-center justify-content-between">
                      <h6 class="mb-0">Materiais planejados</h6>
                      <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddItem">
                        <i class="fa fa-plus"></i> Adicionar
                      </button>
                    </div>

                    <div class="table-responsive mt-2">
                      <table class="table table-sm align-middle mb-0" id="tblItens">
                        <thead>
                          <tr>
                            <th style="width:110px">Produto ID</th>
                            <th>Unid.</th>
                            <th style="width:120px">Qtd</th>
                            <th style="width:180px">Depósito</th>
                            <th style="width:180px">Galpão</th>
                            <th style="width:220px">Local</th>
                            <th class="text-end" style="width:70px">Ação</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr id="rowEmpty">
                            <td colspan="7" class="text-center text-muted py-3">Nenhum material adicionado.</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>

                  <hr class="my-3">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label">Data prevista</label>
                      <input type="date" class="form-control" name="data_exec_prevista">
                    </div>
                    <div class="col-md-8">
                      <label class="form-label">Executor (nome opcional)</label>
                      <input type="text" name="executor_nome" class="form-control" maxlength="150">
                    </div>
                    <div class="col-12">
                      <label class="form-label">Observações</label>
                      <textarea name="observacoes" class="form-control" rows="2" maxlength="2000"></textarea>
                    </div>
                  </div>

                </div>
              </div>
            </div>
          </div>
          {{-- /Mais informações --}}
        </form>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" form="frm-chamado" class="btn btn-primary">Salvar</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('scripts')

    <script src="{{ asset('assets/js/prism/prism.min.js') }}"></script>
    <script src="{{ asset('assets/js/clipboard/clipboard.min.js') }}"></script>
    <script src="{{ asset('assets/js/custom-card/custom-card.js') }}"></script>
    <script src="{{ asset('assets/js/sweet-alert/app.js') }}"></script>
    <script src="{{ asset('assets/js/tooltip-init.js') }}"></script>

    <script src="{{ asset('assets/js/select2/tagify.js') }}"></script>
    <script src="{{ asset('assets/js/select2/tagify.polyfills.min.js') }}"></script>
    <script src="{{ asset('assets/js/select2/intltelinput.min.js') }}"></script>
    <script src="{{ asset('assets/js/select2/telephone-input.js') }}"></script>
    <script src="{{ asset('assets/js/select2/custom-inputsearch.js') }}"></script>
    <script src="{{ asset('assets/js/select2/select3-custom.js') }}"></script>

    <script src="{{ asset('assets/js/form-validation-custom.js') }}"></script>
    <script src="{{ asset('assets/js/height-equal.js') }}"></script>
    <script src="{{ asset('assets/js/custom-animated-form.js') }}"></script>
    <script src="{{ asset('assets/js/custom-pwd-validation.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap-maxlength.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap-multiselectsplitter.min.js') }}"></script>
    <script src="{{ asset('assets/js/base-input/custom-inputs.js') }}"></script>
    <script src="{{ asset('assets/js/base-input/maxlength-input.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="{{ asset('assets/js/flat-pickr/flatpickr.js') }}"></script>
    <script src="{{ asset('assets/js/flat-pickr/custom-flatpickr.js') }}"></script>
   

    <script src="{{ asset('assets/js/datatable/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/dataTables1.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/dataTables.bootstrap5.js') }}"></script>


    <script src="{{ asset('assets/js/datatable/datatables/dataTables.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/dataTables.select.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/select.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatables/datatable.custom.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.autoFill.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/autoFill.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.keyTable.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/keyTable.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.buttons.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.colVis.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.fixedHeader.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/fixedHeader.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/jszip.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/pdfmake.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/vfs_fonts.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/buttons.print.min.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.responsive.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/responsive.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/dataTables.rowReorder.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/rowReorder.bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/js/datatable/datatable-extension/custom.js') }}"></script>
    <script src="{{ asset('assets/js/flat-pickr/moment.js') }}"></script>
    <script src="{{ asset('assets/js/flat-pickr/custom-range-btn.js') }}"></script>
    <script src="{{ asset('assets/js/modalpage/validation-modal.js') }}"></script>
    <script src="{{ asset('assets/js/select/bootstrap-select.min.js') }}"></script>

    <script src="{{ asset('assets/js/form-validation-custom.js') }}"></script>
    <script src="{{ asset('assets/js/height-equal.js') }}"></script>
    <script src="{{ asset('assets/js/custom-animated-form.js') }}"></script>
    <script src="{{ asset('assets/js/custom-pwd-validation.js') }}"></script>

    <script src="{{ asset('assets/js/touchspin_2/custom_touchspin.js') }}"></script>
    <script src="{{ asset('assets/js/owlcarousel/owl.carousel.js') }}"></script>
    <script src="{{ asset('assets/js/ecommerce.js') }}"></script>
    <script src="{{ asset('assets/js/form-validation-custom.js') }}"></script>
    <script src="{{ asset('assets/js/custom_zoom_magnifier.js') }}"></script>

    <script src="{{ asset('assets/js/isotope.pkgd.min.js') }}"></script>
    <script src="{{ asset('assets/js/photoswipe/photoswipe.min.js') }}"></script>
    <script src="{{ asset('assets/js/photoswipe/photoswipe-ui-default.min.js') }}"></script>
    <script src="{{ asset('assets/js/photoswipe/photoswipe.js') }}"></script>
    <script src="{{ asset('assets/js/masonry-gallery.js') }}"></script>
    <script src="{{ asset('assets/js/custom-skeleton.js') }}"></script>   

    <script src="{{ asset('assets/js/datatable/datatable_advance.js') }}"></script>
    <script src="{{ asset('assets/js/tooltip-init.js') }}"></script>
   
  
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endsection

