@php use Illuminate\Support\Carbon; @endphp

<style>
  /* ====== Ajustes gerais / alinhamento igual Entrada ====== */
  #deposito-report-table thead th { text-align: left !important; }
  table.dataTable thead th { text-align: left !important; }

  /* Remove dependência do header antigo (.page-header / breadcrumb) e mantém só o "wrapper" */
  .prod-dep { --sc-accent: #0094B5; }

  /* Opcional: deixa a tabela com cara de "Entrada" */
  .prod-dep .table > :not(caption) > * > * { vertical-align: middle; }
</style>

<div class="prod-dep">

  {{-- ====== TOPO NO PADRÃO ENTRADA DE MERCADORIAS ====== --}}
  <div class="cm-card rel-card">

    <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
      <div>
        <div class="rel-title">Locais de Armazenamento</div>
        <div class="rel-sub">
          Cadastre, consulte e gerencie seus Depósitos, Galpões e Locais.
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-primary" id="btnNovoDeposito">
          <i class="fa-solid fa-plus me-1"></i> Novo Armazenamento
        </button>
      </div>
    </div>

    <hr class="my-3">

    {{-- Toolbar (se seu JS/DataTable usar, já fica no mesmo padrão da Entrada) --}}
    <div id="deposito-dt-toolbar" class="d-flex align-items-center gap-2 flex-wrap mb-2"></div>

    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle w-100" id="deposito-report-table">
        <thead>
          <tr>
            <th>Id</th>
            <th>Depósito</th>
            <th>N° Galpões</th>
            <th>Observação</th>
            <th>Criado em</th>
            <th>Ações</th>
          </tr>
        </thead>

        <tbody>
          @forelse ($depositos as $dp)

            {{-- LINHA PRINCIPAL --}}
            <tr>
              <td>{{ $dp->id }}</td>
              <td>{{ $dp->nome }}</td>
              <td>{{ $dp->galpoes_total ?? 0 }}</td>
              <td>{{ $dp->obs }}</td>
              <td>{{ $dp->created_at ? Carbon::parse($dp->created_at)->format('d/m/Y H:i') : '-' }}</td>

              <td class="text-start">
                <div class="d-flex align-items-center gap-3">
                  <a href="javascript:void(0)"
                     class="link-editar-deposito"
                     data-id="{{ $dp->id }}"
                     title="Editar depósito"
                     data-bs-toggle="tooltip">
                    <i class="fa-solid fa-pen-to-square" style="font-size:20px;"></i>
                  </a>

                  <a href="javascript:void(0)"
                     class="link-galpoes-dep"
                     data-id="{{ $dp->id }}"
                     aria-label="Ver galpões do depósito #{{ $dp->id }}"
                     data-bs-toggle="tooltip"
                     title="Ver Galpões">
                    <i class="fa-solid fa-folder-tree" style="font-size:20px;"></i>
                  </a>

                  <a href="javascript:void(0)"
                     class="link-criar-galpao"
                     data-id="{{ $dp->id }}"
                     aria-label="Criar galpão no depósito #{{ $dp->id }}"
                     data-bs-toggle="tooltip"
                     title="Criar Galpão">
                    <i class="fa-solid fa-circle-plus text-success" style="font-size:20px;"></i>
                  </a>
                </div>
              </td>
            </tr>

            {{-- LINHA DE EXPANSÃO (OBRIGATÓRIA pro seu JS novo) --}}
            <tr class="d-none" id="dep_expand_row_{{ $dp->id }}">
              <td colspan="6">
                <div class="p-3 border rounded bg-light" id="dep_expand_box_{{ $dp->id }}">
                  {{-- galpões entram aqui via AJAX --}}
                </div>
              </td>
            </tr>

          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">Nenhum depósito cadastrado.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

  </div>
</div>

{{-- ===========================
   MODAIS
   =========================== --}}

{{-- EDITAR DEPÓSITO --}}
<div class="modal fade" id="modalEditarDeposito" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formEditarDeposito" method="POST" data-ajax="1">
      @csrf
      @method('PUT')
      <input type="hidden" id="edit_dep_id" name="id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Editar Depósito</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" class="form-control" id="edit_dep_nome" name="nome" required maxlength="100">
          </div>
          <div class="mb-3">
            <label class="form-label">Observação</label>
            <textarea class="form-control" id="edit_dep_obs" name="obs" maxlength="200"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-success" type="submit">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- EDITAR GALPÃO --}}
<div class="modal fade" id="modalEditarGalpao" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formEditarGalpao" method="POST" data-ajax="1">
      @csrf
      @method('PUT')
      <input type="hidden" id="edit_galpao_id" name="id">
      <input type="hidden" id="edit_galpao_dep" name="deposito_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Editar Galpão</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" class="form-control" id="edit_galpao_nome" name="nome" required maxlength="100">
          </div>
          <div class="mb-3">
            <label class="form-label">Observação</label>
            <textarea class="form-control" id="edit_galpao_obs" name="obs" maxlength="200"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-success" type="submit">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- EDITAR LOCAL --}}
<div class="modal fade" id="modalEditarLocal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formEditarLocal" method="POST" data-ajax="1">
      @csrf
      @method('PUT')
      <input type="hidden" id="edit_local_id" name="id">
      <input type="hidden" id="edit_local_galpao" name="galpao_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Editar Local</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input type="text" class="form-control" id="edit_local_nome" name="nome" required maxlength="100">
          </div>
          <div class="mb-3">
            <label class="form-label">Rua/Setor</label>
            <input type="text" class="form-control" id="edit_local_rua" name="rua" maxlength="100">
          </div>
          <div class="mb-3">
            <label class="form-label">Observação</label>
            <textarea class="form-control" id="edit_local_obs" name="obs" maxlength="200"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button>
          <button class="btn btn-success" type="submit">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- CRIAR GALPÃO --}}
<div class="modal fade" id="modalCriarGalpao" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formCriarGalpao" method="POST" autocomplete="off" data-ajax="1">
      @csrf
      <input type="hidden" name="deposito_id" id="deposito_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Novo Galpão</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label" for="nome_galpao">Nome do Galpão</label>
            <input id="nome_galpao" type="text" class="form-control" name="nome" required maxlength="80">
          </div>

          <div class="mb-3">
            <label class="form-label" for="obs_galpao">Observação</label>
            <textarea id="obs_galpao" class="form-control" name="obs" maxlength="200"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- CRIAR LOCAL --}}
<div class="modal fade" id="modalCriarLocal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formCriarLocal" method="POST" data-ajax="1">
      @csrf
      <input type="hidden" id="create_local_galpao_id" name="galpao_id">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Novo Local</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nome do Local</label>
            <input type="text" class="form-control" name="local" required maxlength="100">
          </div>

          <div class="mb-3">
            <label class="form-label">Rua/Setor</label>
            <input type="text" class="form-control" name="rua" maxlength="100">
          </div>

          <div class="mb-3">
            <label class="form-label">Observação</label>
            <textarea class="form-control" name="obs" maxlength="200"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- CRIAR DEPÓSITO --}}
<div class="modal fade" id="modalCriarDeposito" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="formCriarDeposito" method="POST" data-ajax="1" autocomplete="off"
          action="{{ route('estoque.armazenamento.depositos.store') }}">
      @csrf
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Novo Depósito</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label" for="dep_nome">Nome do Depósito</label>
            <input id="dep_nome" type="text" class="form-control" name="nome" required maxlength="50">
          </div>
          <div class="mb-3">
            <label class="form-label" for="dep_obs">Observação</label>
            <textarea id="dep_obs" class="form-control" name="obs" maxlength="200"></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Salvar</button>
        </div>
      </div>
    </form>
  </div>
</div>

{{-- MINI SCRIPT (o completo fica no locais_armazenamento.js) --}}
<script>
(function () {
  // abre modal "Novo Depósito"
  document.getElementById('btnNovoDeposito')?.addEventListener('click', function () {
    const form = document.getElementById('formCriarDeposito');
    form?.reset();
    if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCriarDeposito')).show();
  });

  // abre modal "Novo Galpão" e seta action conforme SC_ROUTES.galpaoStore
  document.addEventListener('click', function (ev) {
    const a = ev.target.closest('.link-criar-galpao');
    if (!a) return;

    const depositoId = a.getAttribute('data-id');
    document.getElementById('deposito_id').value = depositoId;

    const form = document.getElementById('formCriarGalpao');
    const tpl  = (window.SC_ROUTES?.galpaoStore || '').toString();
    if (tpl) form.setAttribute('action', tpl.replace('__ID__', depositoId));

    form?.reset();
    if (window.bootstrap) bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCriarGalpao')).show();
  });

  // fix backdrop preso (quando fechar qualquer modal)
  document.addEventListener('hidden.bs.modal', function () {
    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
  });
})();
</script>
