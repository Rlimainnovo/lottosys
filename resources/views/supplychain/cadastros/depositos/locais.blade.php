<div class="table-responsive">
    <table class="table table-bordered align-middle" id="locais-table-{{ $galpao->id ?? $galpaoId }}">
        <thead class="table-light">
            <tr>
                <th class="text-dark fw-bold">ID</th>
                <th class="text-dark fw-bold">Locais</th>
                <th class="text-dark fw-bold">Rua</th>
                <th class="text-dark fw-bold">Observação</th>
                <th class="text-dark fw-bold">Criado em</th>
                <th class="text-dark fw-bold">Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($locais as $local)
                <tr>
                    <td>{{ $local->id }}</td>
                    <td>{{ $local->local }}</td>
                    <td>{{ $local->rua }}</td>
                    <td>{{ $local->obs }}</td>
                    <td>{{ $local->created_at ? \Illuminate\Support\Carbon::parse($local->created_at)->format('d/m/Y H:i') : '-' }}
                    </td>
                    <td><a href="javascript:void(0)" class="link-editar-local" data-local="{{ $local->id }}"
                            data-galpao="{{ $galpao->id }}" title="Editar local" data-bs-toggle="tooltip">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted">Nenhum local cadastrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
