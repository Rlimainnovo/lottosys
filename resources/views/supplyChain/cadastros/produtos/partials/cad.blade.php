{{-- resources/views/supplyChain/cadastros/produtos/partials/cad.blade.php --}}

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Str;

    $isEdit = isset($produto) && !empty($produto->id);

    $action = $isEdit
        ? route('estoque.produtos.update', $produto->id)
        : route('estoque.produtos.create');

    // Defaults seguros (quando controller manda "null/[]" no create)
    $ncmSelecionado    = $ncmSelecionado    ?? null; // ['id'=>..,'text'=>..]
    $fornPreset        = $fornPreset        ?? [];
    $tipoItem          = $tipoItem          ?? collect();
    $tiposMedida       = $tiposMedida       ?? collect();
    $status            = $status            ?? collect();
    $fornecedores_prod = $fornecedores_prod ?? collect();

    // SKU: se vier do controller (create) usa; se edit usa do produto; mantém old
    $sku = old('codigosku_prod', $sku ?? ($produto->sku ?? ''));

    // Preselect NCM: prioridade -> old() > preselect do controller
    $oldNcmId               = old('ncmprod');
    $preNcm                 = is_array($ncmSelecionado) ? $ncmSelecionado : null;
    $hasNcmOld              = !empty($oldNcmId);
    $hasNcmPre              = $preNcm && !empty($preNcm['id']);
    $ncmPlaceholderSelected = !$hasNcmOld && !$hasNcmPre;

    // Preset para JS (quando seu produtos.js usa)
    $__PROD_PRESET__ = $isEdit ? [
        'desc_prod'            => $produto->nome_descricao ?? '',
        'apelido_prod'         => $produto->apelido ?? '',
        'id_tipo_itemprod'     => $produto->id_tipo_item ?? null,
        'id_unidadeprod'       => $produto->id_unidade ?? null,
        'status_prod'          => $produto->id_status ?? null,
        'cestprod'             => $produto->cest ?? null,
        'valor_prod'           => $produto->preco ?? null,
        'icms_prod'            => $produto->icms ?? null,
        'ipi_prod'             => $produto->ipi ?? null,
        'pis_prod'             => $produto->pis ?? null,
        'cofins_prod'          => $produto->cofins ?? null,
        'icmsst_prod'          => $produto->icms_st ?? null,
        'piscoMonofasico_prod' => $produto->pisco_monofasico ?? null,
        'distrito_prod'        => $produto->distrito ?? null,
        'estoque_min'          => $produto->estoque_minimo ?? null,
        'estoque_max'          => $produto->estoque_maximo ?? null,
        'prazo_rep'            => $produto->prazo_reposicao ?? null,
        'obs_prod'             => $produto->obs ?? null,
    ] : null;

    // Imagens (somente edição) — evita quebrar se a tabela não existir
    $imagens = collect();
    if ($isEdit && Schema::hasTable('produto_imagens')) {
        $imagens = DB::table('produto_imagens')
            ->where('produto_id', $produto->id)
            ->orderByDesc('principal')
            ->orderBy('id')
            ->get()
            ->map(function ($img) use ($produto) {
                $raw = $img->caminho ?? ($img->path ?? '');

                if (Str::startsWith($raw, ['http://', 'https://'])) {
                    $img->url = $raw;
                } elseif (Str::startsWith($raw, ['/storage/'])) {
                    $img->url = url($raw);
                } elseif (Str::contains($raw, '/')) {
                    // ex: produtos/ID/arquivo.jpg
                    $img->url = asset('storage/' . ltrim($raw, '/'));
                } else {
                    // ex: apenas arquivo.jpg
                    $img->url = asset('storage/produtos/' . $produto->id . '/' . ltrim($raw, '/'));
                }

                return $img;
            });
    }

    // ✅ FIX: evita ter <style> duplicado quando partial for recarregado
    $__PROD_STYLE_ONCE__ = '__prod_cad_style_once_v3';
@endphp

{{-- ✅ CSS "uma vez" (partial pode recarregar via AJAX) --}}
@if (empty($GLOBALS[$__PROD_STYLE_ONCE__]))
    @php $GLOBALS[$__PROD_STYLE_ONCE__] = true; @endphp
    <style>
        /* =========================================================
           CAD PRODUTO – GALERIA (EDIT / OFFCANVAS)
           Corrige: imagem “estourando”, card expandindo e botões quebrando
        ========================================================== */

        .cm-card.rel-card.cad_prod { --prod-thumb: 132px; }

        .cm-card.rel-card.cad_prod #galeria-imagens{
            --thumb: var(--prod-thumb);
            align-items: flex-start;
        }

        /* cada coluna não deve estourar */
        .cm-card.rel-card.cad_prod #galeria-imagens > [class^="col-"],
        .cm-card.rel-card.cad_prod #galeria-imagens > [class*=" col-"]{
            min-width: 0;
        }

        /* card */
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card{
            width: 100%;
            height: 100%;
            border: 1px solid #e9ecef;
            border-radius: .85rem;
            padding: .5rem;
            background: #fff;
            overflow: hidden; /* ✅ impede “explodir” */
            display: flex;
            flex-direction: column;
            gap: .5rem;
        }

        .cm-card.rel-card.cad_prod #galeria-imagens .img-card--principal{
            border-color: rgba(25,135,84,.35);
            box-shadow: 0 4px 14px rgba(25,135,84,.12);
        }

        /* thumb fixo */
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card__thumb{
            width: 100%;
            height: var(--thumb);
            border-radius: .7rem;
            background: #f8f9fa;
            overflow: hidden;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* força a imagem a respeitar o thumb */
        .cm-card.rel-card.cad_prod #galeria-imagens img.img-thumb{
            width: 100% !important;
            height: 100% !important;
            max-width: 100% !important;
            max-height: 100% !important;
            object-fit: cover !important;
            display: block !important;
        }

        /* placeholder alinhado */
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card__empty{
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* badge “Principal” sem empurrar layout */
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card__badge{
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
            z-index: 2;
            pointer-events: none;
        }

        /* ações (botões sempre dentro e “bonitos”) */
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card__actions{
            margin-top: auto;
            display: grid;
            grid-template-columns: 1fr;
            gap: .4rem;
        }
        .cm-card.rel-card.cad_prod #galeria-imagens .img-card__actions .btn{
            width: 100%;
            white-space: nowrap;
        }

        @media (max-width: 768px){
            .cm-card.rel-card.cad_prod { --prod-thumb: 110px; }
        }
    </style>
@endif

<div class="cm-card rel-card cad_prod">

    {{-- ====================== HEADER ====================== --}}
    <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
        <div>
            <div class="rel-title">{{ $isEdit ? 'Editar Produto' : 'Cadastrar Produto' }}</div>
            <div class="rel-sub">Cadastre, consulte e gerencie seus produtos e fornecedores.</div>
        </div>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                    <a href="{{ url('/') }}" class="text-decoration-none">Supply Chain</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="javascript:void(0)" onclick="VoltarProd()" class="text-decoration-none">
                        Materiais e Produtos
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    {{ $isEdit ? 'Editar' : 'Cadastrar' }}
                </li>
            </ol>
        </nav>
    </div>

    <hr class="my-3">

    {{-- ====================== FORM ====================== --}}
    <form id="formProdutos"
          method="POST"
          enctype="multipart/form-data"
          action="{{ $action }}"
          novalidate>
        @csrf
        @if ($isEdit)
            @method('PUT')
            <input type="hidden" id="produto_id" name="produto_id" value="{{ $produto->id }}">
        @endif

        {{-- Alerta de erros (server-side) --}}
        <div id="form-errors" class="mb-3">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>Corrija os seguintes campos:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- ===================================================
             SEÇÃO: DADOS CADASTRAIS
        ==================================================== --}}
        <div class="section-label mb-3">
            <span class="section-label__text">
                <i class="fa-solid fa-tag me-2 text-primary opacity-75"></i>Dados Cadastrais
            </span>
        </div>

        {{-- Galeria (somente edição) --}}
        @if ($isEdit)
            <div class="row g-3 mb-3">
                <div class="col-12">
                    <label class="form-label fw-semibold">Imagens do Produto</label>

                    <div id="galeriaImagensProd">
                        <div id="galeria-imagens"
                             class="row g-2"
                             data-parcial-url="{{ url('estoque/produtos/imagens') . '?produtoId=' . $produto->id }}">

                            @forelse ($imagens as $img)
                                @php
                                    $imgUrl      = $img->url ?? null;
                                    $imgId       = $img->id ?? ($img->id_imagem ?? null);
                                    $isPrincipal = !empty($img->principal) && (int) $img->principal === 1;
                                @endphp

                                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                                    <div class="img-card {{ $isPrincipal ? 'img-card--principal' : '' }}">

                                        <div class="img-card__thumb">
                                            @if ($imgUrl)
                                                <img src="{{ $imgUrl }}"
                                                     alt="Imagem do produto"
                                                     class="img-thumb"
                                                     loading="lazy"
                                                     onerror="this.style.display='none'; this.parentElement.querySelector('.img-card__empty')?.classList.remove('d-none');">
                                            @endif

                                            <div class="img-card__empty {{ $imgUrl ? 'd-none' : '' }}">
                                                <i class="fa-solid fa-image fa-xl text-muted"></i>
                                            </div>

                                            @if ($isPrincipal)
                                                <span class="img-card__badge">
                                                    <i class="fa-solid fa-star me-1"></i>Principalsdf
                                                </span>
                                            @endif
                                        </div>

                                        <div class="img-card__actions">
                                            @if (!$isPrincipal)
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-primary js-tornar-principal"
                                                        data-url="{{ $imgId ? route('estoque.produtos.imagens.principal', $imgId) : '' }}"
                                                        {{ $imgId ? '' : 'disabled' }}
                                                        title="Tornar principal">
                                                    <i class="fa-solid fa-star me-1"></i> Tornar principal
                                                </button>
                                            @endif

                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger js-excluir-imagem"
                                                    data-url="{{ $imgId ? route('estoque.produtos.imagens.remover', $imgId) : '' }}"
                                                    {{ $imgId ? '' : 'disabled' }}
                                                    title="Excluir imagem">
                                                <i class="fa-solid fa-trash-can me-1"></i> Excluir
                                            </button>
                                        </div>

                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <p class="text-muted small mb-0">
                                        <i class="fa-solid fa-image me-1 opacity-50"></i>Nenhuma imagem cadastrada.
                                    </p>
                                </div>
                            @endforelse

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Upload de imagens --}}
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label" for="imagens">
                    {{ $isEdit ? 'Adicionar imagens' : 'Imagens do Produto' }}
                </label>
                <input class="form-control @error('imagens') is-invalid @enderror @error('imagens.*') is-invalid @enderror"
                       id="imagens" name="imagens[]" type="file"
                       accept=".png,.jpg,.jpeg,.webp,.gif" multiple>
                <div class="form-text">PNG / JPG / WEBP / GIF — até 4 MB cada.</div>
                @error('imagens')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @error('imagens.*')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Campos principais --}}
        <div class="row g-3 mb-1">
            <div class="col-6 col-md-2 col-lg-1">
                <label class="form-label" for="codigosku_prod">
                    SKU <span class="req text-danger">*</span>
                </label>
                <input class="form-control @error('codigosku_prod') is-invalid @enderror"
                       id="codigosku_prod" name="codigosku_prod" type="text"
                       value="{{ $sku }}" readonly required
                       aria-invalid="{{ $errors->has('codigosku_prod') ? 'true' : 'false' }}">
                @error('codigosku_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-5 col-lg-4">
                <label class="form-label" for="desc_prod">
                    Descrição <span class="req text-danger">*</span>
                </label>
                <input class="form-control @error('desc_prod') is-invalid @enderror"
                       id="desc_prod" name="desc_prod" type="text"
                       value="{{ old('desc_prod', $produto->nome_descricao ?? '') }}" required
                       aria-invalid="{{ $errors->has('desc_prod') ? 'true' : 'false' }}">
                @error('desc_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="apelido_prod">
                    Apelido <span class="req text-danger">*</span>
                </label>
                <input class="form-control @error('apelido_prod') is-invalid @enderror"
                       id="apelido_prod" name="apelido_prod" type="text"
                       value="{{ old('apelido_prod', $produto->apelido ?? '') }}" required
                       aria-invalid="{{ $errors->has('apelido_prod') ? 'true' : 'false' }}">
                @error('apelido_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="id_tipo_itemprod">
                    Categoria <span class="req text-danger">*</span>
                </label>
                <select class="form-select @error('id_tipo_itemprod') is-invalid @enderror"
                        id="id_tipo_itemprod" name="id_tipo_itemprod" required
                        aria-invalid="{{ $errors->has('id_tipo_itemprod') ? 'true' : 'false' }}">
                    <option value=""></option>
                    @foreach ($tipoItem as $tipoItens)
                        <option value="{{ $tipoItens->id }}"
                            {{ (string) old('id_tipo_itemprod', $produto->id_tipo_item ?? '') === (string) $tipoItens->id ? 'selected' : '' }}>
                            {{ $tipoItens->descricao }}
                        </option>
                    @endforeach
                </select>
                @error('id_tipo_itemprod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- ===================================================
             SEÇÃO: DADOS FISCAIS
        ==================================================== --}}
        <hr class="section-divider">
        <div class="section-label mb-3">
            <span class="section-label__text">
                <i class="fa-solid fa-file-invoice-dollar me-2 text-primary opacity-75"></i>Dados Fiscais
            </span>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="ncmprod">
                    NCM <span class="req text-danger">*</span>
                </label>
                <select id="ncmprod" name="ncmprod"
                        class="form-control @error('ncmprod') is-invalid @enderror" required
                        aria-invalid="{{ $errors->has('ncmprod') ? 'true' : 'false' }}">
                    <option value="" disabled {{ $ncmPlaceholderSelected ? 'selected' : '' }}>
                        Selecione o NCM…
                    </option>
                    @if ($hasNcmOld)
                        <option value="{{ $oldNcmId }}" selected>Selecionado (carregando…)</option>
                    @endif
                    @if ($hasNcmPre && !$hasNcmOld)
                        <option value="{{ $preNcm['id'] }}" selected>{{ $preNcm['text'] }}</option>
                    @endif
                </select>
                @error('ncmprod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="cestprod">CEST</label>
                <input class="form-control @error('cestprod') is-invalid @enderror"
                       id="cestprod" name="cestprod" type="text"
                       value="{{ old('cestprod', $produto->cest ?? '') }}"
                       aria-invalid="{{ $errors->has('cestprod') ? 'true' : 'false' }}">
                @error('cestprod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="valor_prod">Valor</label>
                <input class="form-control mascaraMoeda @error('valor_prod') is-invalid @enderror"
                       id="valor_prod" name="valor_prod" type="text"
                       value="{{ old('valor_prod', $produto->preco ?? '') }}"
                       aria-invalid="{{ $errors->has('valor_prod') ? 'true' : 'false' }}">
                @error('valor_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2 col-lg-1">
                <label class="form-label" for="icms_prod">%ICMS</label>
                <input class="form-control mascaraNumerica @error('icms_prod') is-invalid @enderror"
                       id="icms_prod" name="icms_prod" type="text"
                       value="{{ old('icms_prod', $produto->icms ?? '') }}"
                       aria-invalid="{{ $errors->has('icms_prod') ? 'true' : 'false' }}">
                @error('icms_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2 col-lg-1">
                <label class="form-label" for="ipi_prod">%IPI</label>
                <input class="form-control mascaraNumerica @error('ipi_prod') is-invalid @enderror"
                       id="ipi_prod" name="ipi_prod" type="text"
                       value="{{ old('ipi_prod', $produto->ipi ?? '') }}"
                       aria-invalid="{{ $errors->has('ipi_prod') ? 'true' : 'false' }}">
                @error('ipi_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row g-3 mb-1">
            <div class="col-6 col-md-2 col-lg-1">
                <label class="form-label" for="pis_prod">%PIS</label>
                <input class="form-control mascaraNumerica @error('pis_prod') is-invalid @enderror"
                       id="pis_prod" name="pis_prod" type="text"
                       value="{{ old('pis_prod', $produto->pis ?? '') }}"
                       aria-invalid="{{ $errors->has('pis_prod') ? 'true' : 'false' }}">
                @error('pis_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2 col-lg-1">
                <label class="form-label" for="cofins_prod">%COFINS</label>
                <input class="form-control mascaraNumerica @error('cofins_prod') is-invalid @enderror"
                       id="cofins_prod" name="cofins_prod" type="text"
                       value="{{ old('cofins_prod', $produto->cofins ?? '') }}"
                       aria-invalid="{{ $errors->has('cofins_prod') ? 'true' : 'false' }}">
                @error('cofins_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="icmsst_prod">%ICMS ST</label>
                <input class="form-control mascaraNumerica @error('icmsst_prod') is-invalid @enderror"
                       id="icmsst_prod" name="icmsst_prod" type="text"
                       value="{{ old('icmsst_prod', $produto->icms_st ?? '') }}"
                       aria-invalid="{{ $errors->has('icmsst_prod') ? 'true' : 'false' }}">
                @error('icmsst_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="piscoMonofasico_prod">PISCO Monofásico</label>
                <input class="form-control mascaraNumerica @error('piscoMonofasico_prod') is-invalid @enderror"
                       id="piscoMonofasico_prod" name="piscoMonofasico_prod" type="text"
                       value="{{ old('piscoMonofasico_prod', $produto->pisco_monofasico ?? '') }}"
                       aria-invalid="{{ $errors->has('piscoMonofasico_prod') ? 'true' : 'false' }}">
                @error('piscoMonofasico_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label" for="distrito_prod">Distrito</label>
                <input class="form-control @error('distrito_prod') is-invalid @enderror"
                       id="distrito_prod" name="distrito_prod" type="text"
                       value="{{ old('distrito_prod', $produto->distrito ?? '') }}"
                       aria-invalid="{{ $errors->has('distrito_prod') ? 'true' : 'false' }}">
                @error('distrito_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- ===================================================
             SEÇÃO: FORNECEDORES
        ==================================================== --}}
        <hr class="section-divider">
        <div class="section-label d-flex align-items-center justify-content-between mb-3">
            <span class="section-label__text">
                <i class="fa-solid fa-truck me-2 text-primary opacity-75"></i>Dados do(s) Fornecedor(es)
            </span>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted small">máx. 3</span>
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddFornecedor">
                    <i class="fa-solid fa-user-plus me-1"></i> Adicionar fornecedor
                </button>
            </div>
        </div>

        <div id="fornecedoresWrapper" class="d-flex flex-column gap-3 mb-1">

            {{-- Fornecedor #1 (obrigatório) --}}
            @php
                $fp0 = $fornPreset[0] ?? [];
                $fp0_fornecedor_id = old('fornecedores.0.fornecedor_id', $fp0['fornecedor_id'] ?? '');
                $fp0_nome     = old('fornecedores.0.nome',     $fp0['nome']     ?? '');
                $fp0_cnpj     = old('fornecedores.0.cnpj',     $fp0['cnpj']     ?? '');
                $fp0_endereco = old('fornecedores.0.endereco', $fp0['endereco'] ?? '');
                $fp0_bairro   = old('fornecedores.0.bairro',   $fp0['bairro']   ?? '');
                $fp0_telefone = old('fornecedores.0.telefone', $fp0['telefone'] ?? '');
                $fp0_vendedor = old('fornecedores.0.vendedor', $fp0['vendedor'] ?? '');
                $fp0_valor    = old('fornecedores.0.valor',    $fp0['valor']    ?? '');
            @endphp

            <div class="fornecedor-item border rounded-3 p-3" data-index="0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 fw-semibold">
                        Fornecedor #1 <span class="text-danger">*</span>
                    </h6>
                    <button type="button" class="btn btn-light btn-sm btnRemoveFornecedor" disabled
                            title="Não é possível remover o 1º fornecedor">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores_0_fornecedor_id">
                            Fornecedor <span class="req text-danger">*</span>
                        </label>
                        <select class="form-select forn-select @error('fornecedores.0.fornecedor_id') is-invalid @enderror"
                                id="fornecedores_0_fornecedor_id"
                                name="fornecedores[0][fornecedor_id]"
                                aria-invalid="{{ $errors->has('fornecedores.0.fornecedor_id') ? 'true' : 'false' }}">
                            <option value=""></option>
                            @foreach ($fornecedores_prod as $f_prod)
                                <option value="{{ $f_prod->id }}"
                                    {{ (string) $fp0_fornecedor_id === (string) $f_prod->id ? 'selected' : '' }}>
                                    {{ $f_prod->id }} - {{ $f_prod->nome }}
                                </option>
                            @endforeach
                        </select>
                        @error('fornecedores.0.fornecedor_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores_0_nome">Nome</label>
                        <input class="form-control" id="fornecedores_0_nome"
                               name="fornecedores[0][nome]" value="{{ $fp0_nome }}" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores_0_cnpj">CNPJ</label>
                        <input class="form-control mascaraNumerica" id="fornecedores_0_cnpj"
                               name="fornecedores[0][cnpj]" value="{{ $fp0_cnpj }}" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores_0_endereco">Endereço</label>
                        <input class="form-control" id="fornecedores_0_endereco"
                               name="fornecedores[0][endereco]" value="{{ $fp0_endereco }}" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores_0_bairro">Bairro</label>
                        <input class="form-control" id="fornecedores_0_bairro"
                               name="fornecedores[0][bairro]" value="{{ $fp0_bairro }}" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores_0_telefone">Telefone</label>
                        <input class="form-control" id="fornecedores_0_telefone"
                               name="fornecedores[0][telefone]" value="{{ $fp0_telefone }}" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores_0_vendedor">Vendedor</label>
                        <input class="form-control" id="fornecedores_0_vendedor"
                               name="fornecedores[0][vendedor]" value="{{ $fp0_vendedor }}" type="text">
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores_0_valor">Valor</label>
                        <input class="form-control mascaraMoeda" id="fornecedores_0_valor"
                               name="fornecedores[0][valor]" type="text" value="{{ $fp0_valor }}">
                    </div>
                </div>
            </div>

            {{-- Fornecedores #2 e #3 vindos do servidor --}}
            @php $extraPreset = collect($fornPreset)->slice(1)->values(); @endphp
            @foreach ($extraPreset as $idx => $fp)
                @php
                    $i      = $idx + 1;
                    $human  = $i + 1;

                    $val_fornecedor_id = old("fornecedores.$i.fornecedor_id", $fp['fornecedor_id'] ?? '');
                    $val_nome     = old("fornecedores.$i.nome",     $fp['nome']     ?? '');
                    $val_cnpj     = old("fornecedores.$i.cnpj",     $fp['cnpj']     ?? '');
                    $val_endereco = old("fornecedores.$i.endereco", $fp['endereco'] ?? '');
                    $val_bairro   = old("fornecedores.$i.bairro",   $fp['bairro']   ?? '');
                    $val_telefone = old("fornecedores.$i.telefone", $fp['telefone'] ?? '');
                    $val_vendedor = old("fornecedores.$i.vendedor", $fp['vendedor'] ?? '');
                    $val_valor    = old("fornecedores.$i.valor",    $fp['valor']    ?? '');
                @endphp

                <div class="fornecedor-item border rounded-3 p-3" data-index="{{ $i }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 fw-semibold">Fornecedor #{{ $human }}</h6>
                        <button type="button" class="btn btn-outline-danger btn-sm btnRemoveFornecedor"
                                title="Remover fornecedor">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>

                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-6 col-xl-2">
                            <label class="form-label" for="fornecedores_{{ $i }}_fornecedor_id">Fornecedor</label>
                            <select class="form-select forn-select"
                                    id="fornecedores_{{ $i }}_fornecedor_id"
                                    name="fornecedores[{{ $i }}][fornecedor_id]">
                                <option value=""></option>
                                @foreach ($fornecedores_prod as $f_prod)
                                    <option value="{{ $f_prod->id }}"
                                        {{ (string) $val_fornecedor_id === (string) $f_prod->id ? 'selected' : '' }}>
                                        {{ $f_prod->id }} - {{ $f_prod->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6 col-xl-2">
                            <label class="form-label" for="fornecedores_{{ $i }}_nome">Nome</label>
                            <input class="form-control" id="fornecedores_{{ $i }}_nome"
                                   name="fornecedores[{{ $i }}][nome]" value="{{ $val_nome }}" type="text" readonly>
                        </div>

                        <div class="col-12 col-md-6 col-xl-2">
                            <label class="form-label" for="fornecedores_{{ $i }}_cnpj">CNPJ</label>
                            <input class="form-control mascaraNumerica" id="fornecedores_{{ $i }}_cnpj"
                                   name="fornecedores[{{ $i }}][cnpj]" value="{{ $val_cnpj }}" type="text" readonly>
                        </div>

                        <div class="col-12 col-md-6 col-xl-2">
                            <label class="form-label" for="fornecedores_{{ $i }}_endereco">Endereço</label>
                            <input class="form-control" id="fornecedores_{{ $i }}_endereco"
                                   name="fornecedores[{{ $i }}][endereco]" value="{{ $val_endereco }}" type="text" readonly>
                        </div>

                        <div class="col-12 col-md-4 col-xl-1">
                            <label class="form-label" for="fornecedores_{{ $i }}_bairro">Bairro</label>
                            <input class="form-control" id="fornecedores_{{ $i }}_bairro"
                                   name="fornecedores[{{ $i }}][bairro]" value="{{ $val_bairro }}" type="text" readonly>
                        </div>

                        <div class="col-12 col-md-4 col-xl-1">
                            <label class="form-label" for="fornecedores_{{ $i }}_telefone">Telefone</label>
                            <input class="form-control" id="fornecedores_{{ $i }}_telefone"
                                   name="fornecedores[{{ $i }}][telefone]" value="{{ $val_telefone }}" type="text" readonly>
                        </div>

                        <div class="col-12 col-md-4 col-xl-1">
                            <label class="form-label" for="fornecedores_{{ $i }}_vendedor">Vendedor</label>
                            <input class="form-control" id="fornecedores_{{ $i }}_vendedor"
                                   name="fornecedores[{{ $i }}][vendedor]" value="{{ $val_vendedor }}" type="text">
                        </div>

                        <div class="col-12 col-md-4 col-xl-1">
                            <label class="form-label" for="fornecedores_{{ $i }}_valor">Valor</label>
                            <input class="form-control mascaraMoeda" id="fornecedores_{{ $i }}_valor"
                                   name="fornecedores[{{ $i }}][valor]" value="{{ $val_valor }}" type="text">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Template JS: fornecedores adicionados dinamicamente --}}
        <template id="tplFornecedor">
            <div class="fornecedor-item border rounded-3 p-3" data-index="__IDX__">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0 fw-semibold">Fornecedor #__HUMAN__</h6>
                    <button type="button" class="btn btn-outline-danger btn-sm btnRemoveFornecedor"
                            title="Remover fornecedor">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>

                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores___IDX___fornecedor_id">Fornecedor</label>
                        <select class="form-select forn-select" id="fornecedores___IDX___fornecedor_id"
                                name="fornecedores[__IDX__][fornecedor_id]">
                            <option value=""></option>
                            @foreach ($fornecedores_prod as $f_prod)
                                <option value="{{ $f_prod->id }}">{{ $f_prod->id }} - {{ $f_prod->nome }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores___IDX___nome">Nome</label>
                        <input class="form-control" id="fornecedores___IDX___nome"
                               name="fornecedores[__IDX__][nome]" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores___IDX___cnpj">CNPJ</label>
                        <input class="form-control mascaraNumerica" id="fornecedores___IDX___cnpj"
                               name="fornecedores[__IDX__][cnpj]" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-6 col-xl-2">
                        <label class="form-label" for="fornecedores___IDX___endereco">Endereço</label>
                        <input class="form-control" id="fornecedores___IDX___endereco"
                               name="fornecedores[__IDX__][endereco]" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores___IDX___bairro">Bairro</label>
                        <input class="form-control" id="fornecedores___IDX___bairro"
                               name="fornecedores[__IDX__][bairro]" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores___IDX___telefone">Telefone</label>
                        <input class="form-control" id="fornecedores___IDX___telefone"
                               name="fornecedores[__IDX__][telefone]" type="text" readonly>
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores___IDX___vendedor">Vendedor</label>
                        <input class="form-control" id="fornecedores___IDX___vendedor"
                               name="fornecedores[__IDX__][vendedor]" type="text">
                    </div>

                    <div class="col-12 col-md-4 col-xl-1">
                        <label class="form-label" for="fornecedores___IDX___valor">Valor</label>
                        <input class="form-control mascaraMoeda" id="fornecedores___IDX___valor"
                               name="fornecedores[__IDX__][valor]" type="text">
                    </div>
                </div>
            </div>
        </template>

        {{-- ===================================================
             SEÇÃO: DADOS OPERACIONAIS
        ==================================================== --}}
        <hr class="section-divider">
        <div class="section-label mb-3">
            <span class="section-label__text">
                <i class="fa-solid fa-gears me-2 text-primary opacity-75"></i>Dados Operacionais
            </span>
        </div>

        <div class="row g-3 mb-1">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label" for="id_unidadeprod">
                    Unidade Medida <span class="req text-danger">*</span>
                </label>
                <select class="form-select @error('id_unidadeprod') is-invalid @enderror"
                        id="id_unidadeprod" name="id_unidadeprod" required
                        aria-invalid="{{ $errors->has('id_unidadeprod') ? 'true' : 'false' }}">
                    <option value=""></option>
                    @foreach ($tiposMedida as $medida)
                        <option value="{{ $medida->id }}"
                            {{ (string) old('id_unidadeprod', $produto->id_unidade ?? '') === (string) $medida->id ? 'selected' : '' }}>
                            {{ $medida->sigla }}
                        </option>
                    @endforeach
                </select>
                @error('id_unidadeprod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="estoque_min">Estoque Mínimo</label>
                <input class="form-control @error('estoque_min') is-invalid @enderror"
                       id="estoque_min" name="estoque_min" type="text"
                       value="{{ old('estoque_min', $produto->estoque_minimo ?? '') }}"
                       aria-invalid="{{ $errors->has('estoque_min') ? 'true' : 'false' }}">
                @error('estoque_min')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="estoque_max">Estoque Máximo</label>
                <input class="form-control @error('estoque_max') is-invalid @enderror"
                       id="estoque_max" name="estoque_max" type="text"
                       value="{{ old('estoque_max', $produto->estoque_maximo ?? '') }}"
                       aria-invalid="{{ $errors->has('estoque_max') ? 'true' : 'false' }}">
                @error('estoque_max')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="prazo_rep">Prazo de Reposição</label>
                <input class="form-control @error('prazo_rep') is-invalid @enderror"
                       id="prazo_rep" name="prazo_rep" type="text"
                       value="{{ old('prazo_rep', $produto->prazo_reposicao ?? '') }}"
                       aria-invalid="{{ $errors->has('prazo_rep') ? 'true' : 'false' }}">
                @error('prazo_rep')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label" for="status_prod">Status</label>
                <select class="form-select @error('status_prod') is-invalid @enderror"
                        id="status_prod" name="status_prod"
                        aria-invalid="{{ $errors->has('status_prod') ? 'true' : 'false' }}">
                    <option value=""></option>
                    @foreach ($status as $st)
                        <option value="{{ $st->id }}"
                            {{ (string) old('status_prod', $produto->id_status ?? '') === (string) $st->id ? 'selected' : '' }}>
                            {{ $st->descricao }}
                        </option>
                    @endforeach
                </select>
                @error('status_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- ===================================================
             SEÇÃO: OBSERVAÇÃO
        ==================================================== --}}
        <hr class="section-divider">
        <div class="section-label mb-3">
            <span class="section-label__text">
                <i class="fa-solid fa-note-sticky me-2 text-primary opacity-75"></i>Observação
            </span>
        </div>

        <div class="row g-3 mb-1">
            <div class="col-12">
                <textarea class="form-control @error('obs_prod') is-invalid @enderror"
                          id="obs_prod" name="obs_prod" rows="3"
                          aria-invalid="{{ $errors->has('obs_prod') ? 'true' : 'false' }}">{{ old('obs_prod', $produto->obs ?? '') }}</textarea>
                @error('obs_prod')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- ====================== FOOTER / AÇÕES ====================== --}}
        <hr class="my-3">
        <div class="d-flex align-items-center justify-content-end gap-2">
            <a href="javascript:void(0)" onclick="VoltarProd();" class="btn btn-light">
                <i class="fa-solid fa-arrow-left me-1"></i> Voltar
            </a>
            <button id="btn_cadastrar_fornecedores"
                    onclick="cad_produtos(this);"
                    class="btn btn-primary"
                    type="button">
                <i class="fa-solid fa-floppy-disk me-1"></i> Salvar
            </button>
        </div>

    </form>

</div>

{{-- ✅ IMPORTANTE:
     - Não coloque handlers aqui; deixe o produtos.js cuidar de .js-tornar-principal e .js-excluir-imagem.
     - Mantém só os presets globais para o JS.
--}}
<script>
  (function () {
    window.__EDIT_MODE__     = @json($isEdit);
    window.__NCM_PRESELECT__ = @json($ncmSelecionado ?? null);
    window.__FORN_PRESET__   = @json($fornPreset ?? []);
    window.__PROD_PRESET__   = @json($__PROD_PRESET__);
  })();
</script>
