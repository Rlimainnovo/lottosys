<div class="table-responsive">
  <table class="table table-sm mb-3" id="galpoes-dep-table-{{ $deposito->id }}">
    <thead class="table-light">
      <tr>
        <th class="text-dark fw-bold">ID</th>
        <th class="text-dark fw-bold">Galpões</th>
        <th class="text-dark fw-bold">Obs</th>
        <th class="text-start">N° Locais</th>
        <th class="text-dark fw-bold">Criado</th>
        <th class="text-dark fw-bold">Ações</th>
      </tr>
    </thead>

    <tbody>
      @forelse ($galpoes as $g)
        <tr>
          <td>{{ $g->id }}</td>
          <td>{{ $g->nome }}</td>
          <td>{{ $g->obs }}</td>
          <td>{{ $g->locais_total }}</td>
          <td>{{ $g->created_at ? \Illuminate\Support\Carbon::parse($g->created_at)->format('d/m/Y H:i') : '-' }}</td>

          <td class="text-start">
            <div class="d-flex align-items-center gap-3">
              <a href="javascript:void(0)"
                 class="link-editar-galpao"
                 data-galpao="{{ $g->id }}"
                 data-deposito="{{ $deposito->id }}"
                 title="Editar galpão"
                 data-bs-toggle="tooltip">
                <i class="fa-solid fa-pen-to-square"></i>
              </a>

              <a href="javascript:void(0)"
                 class="link-locais-galpao"
                 data-galpao="{{ $g->id }}"
                 title="Ver Locais"
                 data-bs-toggle="tooltip">
                <i class="fa-solid fa-sitemap"></i>
              </a>

              <a href="javascript:void(0)"
                 class="link-criar-local"
                 data-galpao="{{ $g->id }}"
                 title="Criar Local"
                 data-bs-toggle="tooltip">
                <i class="fa-solid fa-circle-plus text-success"></i>
              </a>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="6" class="text-center text-muted">Nenhum galpão cadastrado.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="placeholder-locais"></div>
