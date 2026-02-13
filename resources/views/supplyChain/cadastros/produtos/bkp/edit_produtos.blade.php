<div class="mail-body-wrapper" id="cad_prod">
<style>
  /* =========================================================
     EDIT PRODUTO — FIX IMAGENS (galeria + thumb)
     (baseado no seu DOM: #galeria-imagens .img-card__thumb img.img-thumb)
     ========================================================= */

  /* Thumb “Imagem Atual” (seu bloco acima) */
  .prod-img-preview {
    width: 96px;
    height: 96px;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    overflow: hidden;
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .prod-img-preview img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
  }

  /* =========================================================
     FIX REAL: GALERIA "Imagens do Produto"
     ========================================================= */

  /* 1) TRAVA O TAMANHO DO BLOCO DA FOTO (o que está ficando enorme) */
  #cad_prod #galeria-imagens .img-card__thumb {
    width: 180px !important;     /* ajuste aqui: 140/160/180 */
    height: 180px !important;    /* ajuste aqui: 140/160/180 */
    max-width: 180px !important;
    max-height: 180px !important;
    overflow: hidden !important;
    border-radius: 12px;
    background: #f8f9fa;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
  }

  /* 2) FORÇA A IMG A CABER DENTRO DO BLOCO */
  #cad_prod #galeria-imagens img.img-thumb {
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
    object-fit: cover !important;     /* fica “thumb” bonita */
    display: block !important;
  }

  /* 3) Se existir “img-card” segurando altura/largura grande, limita também */
  #cad_prod #galeria-imagens .img-card {
    max-width: 200px !important;
  }

  /* 4) Opcional: limita a própria área da galeria e evita “banner” */
  #cad_prod #galeria-imagens {
    max-width: 700px !important;
  }

  /* =========================================================
     Tipografia de seções
     ========================================================= */
  .section-title {
    font-weight: 600;
    color: #495057;
    letter-spacing: .3px;
  }

  .section-divider {
    border-top: 1px solid #e9ecef;
    margin-top: .5rem;
    margin-bottom: 1rem;
  }
</style>




  <div class="card">
    {{-- HEADER --}}
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <h5 class="mb-1">Editar Produto</h5>
        <small class="text-muted">{{ $produto->nome_descricao }}</small>
      </div>

      <div class="d-flex gap-2">
        <a onclick="VoltarProd();" class="btn btn-light">
          <i class="fa fa-arrow-left me-1"></i> Voltar
        </a>
        <button onclick="EditProd(this);" class="btn btn-primary" type="button">
          <i class="fa fa-save me-1"></i> Salvar
        </button>
      </div>
    </div>

    <div class="card-body">
      <div class="card-wrapper border rounded-3 p-4">

        <form
          class="theme-form needs-validation"
          novalidate
          id="formEditProdutos"
          name="formEditProdutos"
          method="POST"
          enctype="multipart/form-data"
        >
          @csrf
          <input type="hidden" name="idprodutos" id="idprodutos" value="{{ $produto->id }}">

          {{-- ================= DADOS CADASTRAIS ================= --}}
          <div class="section-title">Dados Cadastrais teste</div>
          <hr class="section-divider">

          <div class="row g-4 align-items-center mb-3">
            {{-- IMAGEM ATUAL (AJUSTADA) --}}
            <div class="col-md-6">
              <label class="form-label fw-semibold">Imagem Atual</label>

              @if($produto->anexo)
                <div class="d-flex gap-3 align-items-center border rounded-3 p-3 bg-light">
                  <div class="prod-img-preview">
                    <img
                      src="{{ asset('storage/produtos/' . $produto->anexo) }}"
                      alt="Imagem do Produto"
                      loading="lazy"
                    >
                  </div>

                  <div class="d-flex flex-column gap-2">
                    <small class="text-muted">
                      Arquivo atual do produto
                    </small>

                    <a
                      class="btn btn-sm btn-outline-primary"
                      href="{{ asset('storage/produtos/' . $produto->anexo) }}"
                      target="_blank"
                      rel="noopener"
                    >
                      <i class="fa fa-eye me-1"></i> Ver imagem completa
                    </a>
                  </div>
                </div>
              @else
                <div class="text-muted small border rounded p-3 bg-light">
                  Nenhuma imagem cadastrada para este produto.
                </div>
              @endif
            </div>

            {{-- NOVA IMAGEM --}}
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="imagemprod">
                Nova Imagem do Produto
              </label>
              <input
                class="form-control"
                id="imagemprod"
                name="imagemprod"
                type="file"
                accept=".png, .jpg, .jpeg"
              >
              <small class="text-muted">
                Formatos permitidos: PNG, JPG ou JPEG
              </small>
            </div>
          </div>

          {{-- CAMPOS PRINCIPAIS --}}
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Descrição <span class="text-danger">*</span></label>
              <input class="form-control"
                     id="desc_prod"
                     name="desc_prod"
                     value="{{ $produto->nome_descricao }}"
                     type="text"
                     required>
            </div>

            <div class="col-md-2">
              <label class="form-label">SKU</label>
              <input class="form-control"
                     id="codigosku_prod"
                     name="codigosku_prod"
                     value="{{ $produto->sku }}"
                     type="text"
                     readonly>
            </div>

            <div class="col-md-2">
              <label class="form-label">Apelido</label>
              <input class="form-control"
                     id="apelido_prod"
                     name="apelido_prod"
                     type="text"
                     value="{{ $produto->apelido }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">Código Fornecedor</label>
              <input class="form-control"
                     id="cod_forn_prod"
                     name="cod_forn_prod"
                     type="text"
                     value="{{ $produto->cod_forn_nota }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">Categoria</label>
              <select class="form-select" id="id_tipo_itemprod" name="id_tipo_itemprod">
                <option value=""></option>
                @foreach($tipoItem as $tipoItens)
                  <option value="{{ $tipoItens->id }}"
                    {{ old('id_tipo_item', $produto->id_tipo_item ?? '') == $tipoItens->id ? 'selected' : '' }}>
                    {{ $tipoItens->descricao }}
                  </option>
                @endforeach
              </select>
            </div>
          </div>

          {{-- ================= DADOS FISCAIS ================= --}}
          <div class="mt-4 section-title">Dados Fiscais</div>
          <hr class="section-divider">

          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">NCM</label>
              <input class="form-control"
                     id="ncmprod"
                     name="ncmprod"
                     type="text"
                     value="{{ $produto->ncm }}"
                     placeholder="Digite o código NCM">
            </div>

            <div class="col-md-2">
              <label class="form-label">CEST</label>
              <input class="form-control"
                     id="cestprod"
                     name="cestprod"
                     type="text"
                     value="{{ $produto->cest }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">Valor</label>
              <input class="form-control mascaraMoeda"
                     id="valor_prod"
                     name="valor_prod"
                     type="text"
                     value="{{ $valor_ad }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">%ICMS</label>
              <input class="form-control mascaraNumerica"
                     id="icms_prod"
                     name="icms_prod"
                     type="text"
                     value="{{ $produto->icms }}">
            </div>

            <div class="col-md-2">
              <label class="form-label">%IPI</label>
              <input class="form-control mascaraNumerica"
                     id="ipi_prod"
                     name="ipi_prod"
                     type="text"
                     value="{{ $produto->ipi }}">
            </div>
          </div>

          {{-- OBSERVAÇÃO --}}
          <div class="mt-4 section-title">Observação</div>
          <hr class="section-divider">

          <div class="row g-3">
            <div class="col-md-12">
              <textarea class="form-control"
                        id="obs_prod"
                        name="obs_prod"
                        rows="4">{{ $produto->obs }}</textarea>
            </div>
          </div>

        </form>
      </div>
    </div>

    {{-- FOOTER PADRÃO --}}
    <div class="card-footer d-flex justify-content-end gap-2">
      <a onclick="VoltarProd();" class="btn btn-light">
        Voltar
      </a>
      <button onclick="EditProd(this);" class="btn btn-primary" type="button">
        Salvar Alterações
      </button>
    </div>
  </div>
</div>

<script>
  setTimeout(() => {
    initAutocompleteNCM();
    initMascaraMoeda();
    initMascaraNumerica();
    initMascaraKg();
    initCampoEspecificoTributo();
    initCampoFator();
  }, 300);
</script>
