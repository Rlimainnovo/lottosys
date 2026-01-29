<div class="row g-2">
  @forelse ($imagens as $img)
    <div class="col-6 col-md-3">
      <div class="border rounded p-2 h-100 d-flex flex-column">
        <img src="{{ $img->url }}" class="img-fluid rounded mb-2" alt="Imagem do Produto">

        <div class="d-flex gap-2 mt-auto">
          @if ($img->principal)
            <span class="badge bg-success">Principal</span>
          @else
            <form class="js-img-principal-form" method="POST"
                  action="{{ route('produtos.imagens.principal', [$produtoId, $img->id]) }}">
              @csrf @method('PUT')
              <button class="btn btn-sm btn-outline-secondary" type="submit">Tornar principal</button>
            </form>
          @endif

          <form class="js-img-remover-form" method="POST"
                action="{{ route('produtos.imagens.remover', [$produtoId, $img->id]) }}">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" type="submit">Excluir</button>
          </form>
        </div>
      </div>
    </div>
  @empty
    <div class="col-12 text-muted">Sem imagens cadastradas.</div>
  @endforelse
</div>
