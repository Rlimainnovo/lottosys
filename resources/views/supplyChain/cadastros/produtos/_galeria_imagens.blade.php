{{-- ABA: IMAGENS (OFFCANVAS) --}}
<div id="galeria-imagens-grid" class="row g-2">
  @forelse ($imagens as $img)
    @php
      $imgUrl      = $img->url ?? '';
      $imgId       = $img->id ?? null;
      $isPrincipal = !empty($img->principal);
    @endphp

    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
      <div class="img-card {{ $isPrincipal ? 'img-card--principal' : '' }}">
        <div class="thumb-box">
          <img
            src="{{ $imgUrl }}"
            alt="Imagem do Produto"
            loading="lazy"
            onerror="this.style.display='none'; this.parentElement.classList.add('thumb-box--empty'); this.parentElement.querySelector('.thumb-empty')?.classList.remove('d-none');"
          />
          <div class="thumb-empty d-none">
            <i class="fa-solid fa-image fa-lg text-muted"></i>
          </div>

          @if ($isPrincipal)
            <span class="badge badge-principal">
              <i class="fa-solid fa-star me-1"></i> Principal teste
            </span>
          @endif
        </div>

        <div class="img-actions">
          @if (!$isPrincipal)
            <form class="js-img-principal-form m-0" method="POST"
                  action="{{ route('produtos.imagens.principal', [$produtoId, $imgId]) }}">
              @csrf
              @method('PUT')
              <button class="btn btn-sm btn-outline-primary w-100" type="submit">
                <i class="fa-solid fa-star me-1"></i> Tornar principal
              </button>
            </form>
          @endif

          <form class="js-img-remover-form m-0" method="POST"
                action="{{ route('produtos.imagens.remover', [$produtoId, $imgId]) }}">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger w-100" type="submit">
              <i class="fa-solid fa-trash-can me-1"></i> Excluir
            </button>
          </form>
        </div>
      </div>
    </div>
  @empty
    <div class="col-12">
      <div class="text-muted small">
        <i class="fa-solid fa-image me-1 opacity-50"></i> Sem imagens cadastradas.
      </div>
    </div>
  @endforelse
</div>

{{-- CSS (pode ir no seu style geral) --}}
<style>
  /* grid da aba */
  #galeria-imagens-grid { --thumb: 132px; }

  #galeria-imagens-grid .img-card{
    border: 1px solid #e9ecef;
    border-radius: .85rem;
    padding: .5rem;
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: .5rem;
    background: #fff;
    overflow: hidden; /* impede “explodir” layout */
  }

  #galeria-imagens-grid .img-card--principal{
    border-color: rgba(25,135,84,.35);
    box-shadow: 0 4px 14px rgba(25,135,84,.12);
  }

  /* thumb fixo */
  #galeria-imagens-grid .thumb-box{
    width: 100%;
    height: var(--thumb);
    border-radius: .7rem;
    background: #f8f9fa;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
  }

  #galeria-imagens-grid .thumb-box img{
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
    object-fit: cover !important;
    display: block;
  }

  #galeria-imagens-grid .thumb-empty{
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  /* badge principal (não empurra o layout) */
  #galeria-imagens-grid .badge-principal{
    position: absolute;
    left: .5rem;
    bottom: .5rem;
    background: rgba(25,135,84,.95);
    color: #fff;
    border-radius: .5rem;
    padding: .2rem .45rem;
    font-size: .75rem;
    font-weight: 600;
    max-width: calc(100% - 1rem);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* ações */
  #galeria-imagens-grid .img-actions{
    margin-top: auto;
    display: grid;
    gap: .4rem;
  }
  #galeria-imagens-grid .img-actions form{ margin: 0; }

  /* mobile */
  @media (max-width: 768px){
    #galeria-imagens-grid { --thumb: 110px; }
  }
</style>
