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
            @foreach ($galpoes as $g)
                <tr>
                    <td>{{ $g->id }}</td>
                    <td>{{ $g->nome }}</td>
                    <td>{{ $g->obs }}</td>
                    <td>
                        {{-- apenas o número ou um badge/link para abrir locais --}}
                        {{ $g->locais_total }}
                    </td>
                    <td>{{ $g->created_at ? \Illuminate\Support\Carbon::parse($g->created_at)->format('d/m/Y H:i') : '-' }}
                    </td>
                    <td class="text-start">
                        <a href="javascript:void(0)" class="link-editar-galpao" data-galpao="{{ $g->id }}"
                            data-deposito="{{ $deposito->id }}" title="Editar galpão" data-bs-toggle="tooltip">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <a href="javascript:void(0)" class="link-locais-galpao" data-galpao="{{ $g->id }}"
                            title="Ver Locais">
                            <i class="fa-solid fa-sitemap" data-bs-toggle="tooltip"></i>
                        </a>
                        <a href="javascript:void(0)" class="link-criar-local" data-galpao="{{ $g->id }}"
                            title="Criar Local">
                            <i class="fa-solid fa-circle-plus text-success" data-bs-toggle="tooltip"></i>
                        </a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

{{-- ESTE é o alvo onde a lista de locais será injetada --}}
<div class="placeholder-locais"></div>
