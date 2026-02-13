<div class="mail-body-wrapper cad_prod">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="fa-solid fa-box"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">
                        {{ isset($produto) ? 'Editar Produto' : 'Cadastrar Produto' }}
                    </h1>
                    <div class="page-subtitle text-muted small">
                        Cadastre, consulte e gerencie seus produtos e fornecedores.
                    </div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ url('/') }}" class="text-decoration-none">Supply Chain</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="javascript:void(0)" onclick="VoltarProd()">Materiais e Produtos</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        {{ isset($produto) ? 'Editar' : 'Cadastrar' }}
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    @php
        use Illuminate\Support\Facades\DB;

        $isEdit = isset($produto);
        $action = $isEdit ? route('supplychain.update_produtos', $produto->id) : route('supplychain.create_produtos');

        $__PROD_PRESET__ = isset($produto)
            ? [
                'desc_prod' => $produto->nome_descricao,
                'apelido_prod' => $produto->apelido,
                'id_tipo_itemprod' => $produto->id_tipo_item,
                'id_unidadeprod' => $produto->id_unidade,
                'status_prod' => $produto->id_status,
                'cestprod' => $produto->cest,
                'valor_prod' => $produto->preco,
                'icms_prod' => $produto->icms,
                'ipi_prod' => $produto->ipi,
                'pis_prod' => $produto->pis,
                'cofins_prod' => $produto->cofins,
                'icmsst_prod' => $produto->icms_st,
                'piscoMonofasico_prod' => $produto->pisco_monofasico,
                'distrito_prod' => $produto->distrito,
                'estoque_min' => $produto->estoque_minimo,
                'estoque_max' => $produto->estoque_maximo,
                'prazo_rep' => $produto->prazo_reposicao,
                'obs_prod' => $produto->obs,
            ]
            : null;

        $ncmSelecionado = $ncmSelecionado ?? null;
        $fornPreset = $fornPreset ?? [];
        $tipoItem = $tipoItem ?? collect();
        $tiposMedida = $tiposMedida ?? collect();
        $status = $status ?? collect();
        $fornecedores_prod = $fornecedores_prod ?? collect();
        $sku = old('codigosku_prod', $sku ?? ($produto->sku ?? ''));

        $oldNcmId = old('ncmprod');
        $preNcm = is_array($ncmSelecionado ?? null) ? $ncmSelecionado : null;
        $hasNcmOld = !empty($oldNcmId);
        $hasNcmPre = $preNcm && !empty($preNcm['id']);
        $ncmPlaceholderSelected = !$hasNcmOld && !$hasNcmPre;

        // Carrega imagens somente no modo edição + monta URL a partir do nome salvo
        $imagens = collect();
        if ($isEdit) {
            $imagens = DB::table('produto_imagens')
                ->where('produto_id', $produto->id)
                ->orderByDesc('principal')
                ->orderBy('id')
                ->get()
                ->map(function ($img) use ($produto) {
                    $img->url = asset('storage/produtos/' . $produto->id . '/' . ltrim($img->caminho, '/'));
                    return $img;
                });
        }
    @endphp

    <div class="card-body">
        <div class="card-wrapper border rounded-3">

            {{-- ====================== FORM ====================== --}}
            <form id="formProdutos" method="POST" enctype="multipart/form-data" action="{{ $action }}"
                novalidate>
                @csrf
                @if ($isEdit)
                    @method('PUT')
                    <input type="hidden" id="produto_id" name="produto_id" value="{{ $produto->id }}">
                @endif

                {{-- ====================== ALERTA RESUMO DE ERROS ====================== --}}
                <div id="form-errors" class="m-2">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>Corrija os seguintes campos:</strong>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- ====================== DADOS CADASTRAIS ====================== --}}
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Cadastrais</h5>
                    </div>
                </div>

                {{-- ======= IMAGENS (galeria + upload múltiplo) ======= --}}
                @if ($isEdit)
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="col-form-label pt-0">Imagens do Produto</label>

                            {{-- container que o JS atualiza via AJAX --}}
                            <div id="galeriaImagensProd">
                                <div class="row g-2">
                                    <div id="galeria-imagens" class="row g-2"
                                        data-parcial-url="{{ route('supplychain.produtos.imagens.parcial', $produto->id) }}">

                                        @forelse ($imagens as $img)
                                            @php
                                                // URL segura
                                                $rawPath = $img->url ?? ($img->path ?? ($img->caminho ?? null));
                                                $url = $rawPath
                                                    ? (Str::startsWith($rawPath, ['http://', 'https://', '/storage/'])
                                                        ? (Str::startsWith($rawPath, ['/storage/'])
                                                            ? url($rawPath)
                                                            : $rawPath)
                                                        : asset('storage/' . ltrim($rawPath, '/')))
                                                    : null;

                                                // PK segura
                                                $imgId = $img->id ?? ($img->id_imagem ?? null);

                                                // é principal?
                                                $isPrincipal = !empty($img->principal) && (int) $img->principal === 1;
                                            @endphp

                                            <div class="col-6 col-md-3">
                                                <div
                                                    class="border rounded p-2 h-100 d-flex flex-column align-items-center">
                                                    <div class="img-thumb-box mb-2">
                                                        @if ($url)
                                                            <img src="{{ $url }}" alt="Imagem do Produto"
                                                                class="img-thumb" loading="lazy"
                                                                onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none');">
                                                        @endif
                                                        <div class="d-none text-muted">
                                                            <i class="fa-solid fa-image fa-2xl"></i>
                                                        </div>
                                                    </div>

                                                    <div class="d-flex gap-2 mt-auto flex-wrap">
                                                        @if ($isPrincipal)
                                                            <span
                                                                class="badge bg-success align-self-center">Principal</span>
                                                        @else
                                                            <button type="button"
                                                                class="btn btn-sm btn-outline-secondary js-tornar-principal"
                                                                data-url="{{ $imgId ? route('supplychain.produtos.imagens.principal', $imgId) : '' }}"
                                                                {{ $imgId ? '' : 'disabled' }}>
                                                                Tornar principal
                                                            </button>
                                                        @endif

                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-danger js-excluir-imagem"
                                                            data-url="{{ $imgId ? route('supplychain.produtos.imagens.remover', $imgId) : '' }}"
                                                            {{ $imgId ? '' : 'disabled' }}>
                                                            Excluir
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12">
                                                <div class="text-muted">Sem imagens.</div>
                                            </div>
                                        @endforelse

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <label class="col-form-label pt-0" for="imagens">Adicionar imagens</label>
                        <input
                            class="form-control @error('imagens') is-invalid @enderror @error('imagens.*') is-invalid @enderror"
                            id="imagens" name="imagens[]" type="file" accept=".png,.jpg,.jpeg,.webp,.gif" multiple>
                        <small class="form-text text-muted">Formatos: PNG/JPG/WEBP/GIF — até 4MB cada.</small>
                        @error('imagens')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('imagens.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                {{-- ======= /IMAGENS ======= --}}

                <div class="row g-3">
                    <div class="col-md-1 mb-3">
                        <label class="col-form-label pt-0" for="codigosku_prod">SKU <span
                                class="req">*</span></label>
                        <input class="form-control @error('codigosku_prod') is-invalid @enderror" id="codigosku_prod"
                            name="codigosku_prod" type="text" value="{{ $sku }}" readonly required
                            aria-invalid="{{ $errors->has('codigosku_prod') ? 'true' : 'false' }}">
                        @error('codigosku_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="col-form-label pt-0" for="desc_prod">Descrição <span
                                class="req">*</span></label>
                        <input class="form-control @error('desc_prod') is-invalid @enderror" id="desc_prod"
                            name="desc_prod" type="text"
                            value="{{ old('desc_prod', $produto->nome_descricao ?? '') }}" required
                            aria-invalid="{{ $errors->has('desc_prod') ? 'true' : 'false' }}">
                        @error('desc_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="col-form-label pt-0" for="apelido_prod">Apelido <span
                                class="req">*</span></label>
                        <input class="form-control @error('apelido_prod') is-invalid @enderror" id="apelido_prod"
                            name="apelido_prod" type="text"
                            value="{{ old('apelido_prod', $produto->apelido ?? '') }}" required
                            aria-invalid="{{ $errors->has('apelido_prod') ? 'true' : 'false' }}">
                        @error('apelido_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="col-form-label pt-0" for="id_tipo_itemprod">Categoria <span
                                class="req">*</span></label>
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

                {{-- ====================== DADOS FISCAIS ====================== --}}
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Fiscais</h5>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label" for="ncmprod">NCM <span class="req">*</span></label>
                        <select id="ncmprod" name="ncmprod"
                            class="form-control @error('ncmprod') is-invalid @enderror" required
                            aria-invalid="{{ $errors->has('ncmprod') ? 'true' : 'false' }}">
                            <option value="" disabled {{ $ncmPlaceholderSelected ? 'selected' : '' }}>Selecione
                                o NCM…</option>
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

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="cestprod">CEST</label>
                        <input class="form-control @error('cestprod') is-invalid @enderror" id="cestprod"
                            name="cestprod" type="text" value="{{ old('cestprod', $produto->cest ?? '') }}"
                            aria-invalid="{{ $errors->has('cestprod') ? 'true' : 'false' }}">
                        @error('cestprod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="valor_prod">Valor</label>
                        <input class="form-control mascaraMoeda @error('valor_prod') is-invalid @enderror"
                            id="valor_prod" name="valor_prod" type="text"
                            value="{{ old('valor_prod', $produto->preco ?? '') }}"
                            aria-invalid="{{ $errors->has('valor_prod') ? 'true' : 'false' }}">
                        @error('valor_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="icms_prod">%ICMS</label>
                        <input class="form-control mascaraNumerica @error('icms_prod') is-invalid @enderror"
                            id="icms_prod" name="icms_prod" type="text"
                            value="{{ old('icms_prod', $produto->icms ?? '') }}"
                            aria-invalid="{{ $errors->has('icms_prod') ? 'true' : 'false' }}">
                        @error('icms_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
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

                <div class="row g-3">
                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="pis_prod">%PIS</label>
                        <input class="form-control mascaraNumerica @error('pis_prod') is-invalid @enderror"
                            id="pis_prod" name="pis_prod" type="text"
                            value="{{ old('pis_prod', $produto->pis ?? '') }}"
                            aria-invalid="{{ $errors->has('pis_prod') ? 'true' : 'false' }}">
                        @error('pis_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-1 mb-3">
                        <label class="form-label" for="cofins_prod">%COFINS</label>
                        <input class="form-control mascaraNumerica @error('cofins_prod') is-invalid @enderror"
                            id="cofins_prod" name="cofins_prod" type="text"
                            value="{{ old('cofins_prod', $produto->cofins ?? '') }}"
                            aria-invalid="{{ $errors->has('cofins_prod') ? 'true' : 'false' }}">
                        @error('cofins_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="icmsst_prod">%ICMS ST</label>
                        <input class="form-control mascaraNumerica @error('icmsst_prod') is-invalid @enderror"
                            id="icmsst_prod" name="icmsst_prod" type="text"
                            value="{{ old('icmsst_prod', $produto->icms_st ?? '') }}"
                            aria-invalid="{{ $errors->has('icmsst_prod') ? 'true' : 'false' }}">
                        @error('icmsst_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="piscoMonofasico_prod">PISCO MONOFÁSICO</label>
                        <input
                            class="form-control mascaraNumerica @error('piscoMonofasico_prod') is-invalid @enderror"
                            id="piscoMonofasico_prod" name="piscoMonofasico_prod" type="text"
                            value="{{ old('piscoMonofasico_prod', $produto->pisco_monofasico ?? '') }}"
                            aria-invalid="{{ $errors->has('piscoMonofasico_prod') ? 'true' : 'false' }}">
                        @error('piscoMonofasico_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="distrito_prod">Distrito</label>
                        <input class="form-control @error('distrito_prod') is-invalid @enderror" id="distrito_prod"
                            name="distrito_prod" type="text"
                            value="{{ old('distrito_prod', $produto->distrito ?? '') }}"
                            aria-invalid="{{ $errors->has('distrito_prod') ? 'true' : 'false' }}">
                        @error('distrito_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- ====================== DADOS DO(S) FORNECEDOR(ES) ====================== --}}
                <div class="row g-3 mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">Dados do(s) Fornecedor(es)</h5>
                        <div class="d-flex gap-2">
                            <small class="text-muted me-2">máx. 3</small>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddFornecedor">
                                <i class="fa-solid fa-user-plus"></i> Adicionar fornecedor
                            </button>
                        </div>
                    </div>
                </div>

                <div id="fornecedoresWrapper" class="d-flex flex-column gap-3">
                    {{-- Fornecedor #1 (obrigatório) --}}
                    @php
                        $fp0 = $fornPreset[0] ?? [];
                        $fp0_fornecedor_id = old('fornecedores.0.fornecedor_id', $fp0['fornecedor_id'] ?? '');
                        $fp0_nome = old('fornecedores.0.nome', $fp0['nome'] ?? '');
                        $fp0_cnpj = old('fornecedores.0.cnpj', $fp0['cnpj'] ?? '');
                        $fp0_endereco = old('fornecedores.0.endereco', $fp0['endereco'] ?? '');
                        $fp0_bairro = old('fornecedores.0.bairro', $fp0['bairro'] ?? '');
                        $fp0_telefone = old('fornecedores.0.telefone', $fp0['telefone'] ?? '');
                        $fp0_vendedor = old('fornecedores.0.vendedor', $fp0['vendedor'] ?? '');
                        $fp0_valor = old('fornecedores.0.valor', $fp0['valor'] ?? '');
                    @endphp

                    <div class="fornecedor-item border rounded-3 p-3" data-index="0">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Fornecedor #1 <span class="text-danger">*</span></h6>
                            <button type="button" class="btn btn-light btn-sm btnRemoveFornecedor" disabled
                                title="Não é possível remover o 1º fornecedor">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-6 col-xl-2">
                                <label class="form-label" for="fornecedores_0_fornecedor_id">Fornecedor <span
                                        class="req">*</span></label>
                                <select
                                    class="form-select forn-select @error('fornecedores.0.fornecedor_id') is-invalid @enderror"
                                    id="fornecedores_0_fornecedor_id" name="fornecedores[0][fornecedor_id]" required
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
                                <input class="form-control" id="fornecedores_0_nome" name="fornecedores[0][nome]"
                                    value="{{ $fp0_nome }}" type="text" readonly>
                            </div>

                            <div class="col-12 col-md-6 col-xl-2">
                                <label class="form-label" for="fornecedores_0_cnpj">CNPJ</label>
                                <input class="form-control mascaraNumerica" id="fornecedores_0_cnpj"
                                    name="fornecedores[0][cnpj]" value="{{ $fp0_cnpj }}" type="text"
                                    readonly>
                            </div>

                            <div class="col-12 col-md-6 col-xl-2">
                                <label class="form-label" for="fornecedores_0_endereco">Endereço</label>
                                <input class="form-control" id="fornecedores_0_endereco"
                                    name="fornecedores[0][endereco]" value="{{ $fp0_endereco }}" type="text"
                                    readonly>
                            </div>

                            <div class="col-12 col-md-4 col-xl-1">
                                <label class="form-label" for="fornecedores_0_bairro">Bairro</label>
                                <input class="form-control" id="fornecedores_0_bairro" name="fornecedores[0][bairro]"
                                    value="{{ $fp0_bairro }}" type="text" readonly>
                            </div>

                            <div class="col-12 col-md-4 col-xl-1">
                                <label class="form-label" for="fornecedores_0_telefone">Telefone</label>
                                <input class="form-control" id="fornecedores_0_telefone"
                                    name="fornecedores[0][telefone]" value="{{ $fp0_telefone }}" type="text"
                                    readonly>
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

                    {{-- Renderiza #2 e #3 do servidor se vierem no preset --}}
                    @php $extraPreset = collect($fornPreset)->slice(1)->values(); @endphp
                    @foreach ($extraPreset as $idx => $fp)
                        @php
                            $i = $idx + 1;
                            $human = $i + 1;
                            $prefix = "fornecedores.$i.";
                            $val_fornecedor_id = old($prefix . 'fornecedor_id', $fp['fornecedor_id'] ?? '');
                            $val_nome = old($prefix . 'nome', $fp['nome'] ?? '');
                            $val_cnpj = old($prefix . 'cnpj', $fp['cnpj'] ?? '');
                            $val_endereco = old($prefix . 'endereco', $fp['endereco'] ?? '');
                            $val_bairro = old($prefix . 'bairro', $fp['bairro'] ?? '');
                            $val_telefone = old($prefix . 'telefone', $fp['telefone'] ?? '');
                            $val_vendedor = old($prefix . 'vendedor', $fp['vendedor'] ?? '');
                            $val_valor = old($prefix . 'valor', $fp['valor'] ?? '');
                        @endphp

                        <div class="fornecedor-item border rounded-3 p-3" data-index="{{ $i }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">Fornecedor #{{ $human }}</h6>
                                <button type="button" class="btn btn-outline-danger btn-sm btnRemoveFornecedor"
                                    title="Remover fornecedor">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>

                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-6 col-xl-2">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_fornecedor_id">Fornecedor</label>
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
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_nome">Nome</label>
                                    <input class="form-control" id="fornecedores_{{ $i }}_nome"
                                        name="fornecedores[{{ $i }}][nome]" value="{{ $val_nome }}"
                                        type="text" readonly>
                                </div>

                                <div class="col-12 col-md-6 col-xl-2">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_cnpj">CNPJ</label>
                                    <input class="form-control mascaraNumerica"
                                        id="fornecedores_{{ $i }}_cnpj"
                                        name="fornecedores[{{ $i }}][cnpj]" value="{{ $val_cnpj }}"
                                        type="text" readonly>
                                </div>

                                <div class="col-12 col-md-6 col-xl-2">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_endereco">Endereço</label>
                                    <input class="form-control" id="fornecedores_{{ $i }}_endereco"
                                        name="fornecedores[{{ $i }}][endereco]"
                                        value="{{ $val_endereco }}" type="text" readonly>
                                </div>

                                <div class="col-12 col-md-4 col-xl-1">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_bairro">Bairro</label>
                                    <input class="form-control" id="fornecedores_{{ $i }}_bairro"
                                        name="fornecedores[{{ $i }}][bairro]" value="{{ $val_bairro }}"
                                        type="text" readonly>
                                </div>

                                <div class="col-12 col-md-4 col-xl-1">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_telefone">Telefone</label>
                                    <input class="form-control" id="fornecedores_{{ $i }}_telefone"
                                        name="fornecedores[{{ $i }}][telefone]"
                                        value="{{ $val_telefone }}" type="text" readonly>
                                </div>

                                <div class="col-12 col-md-4 col-xl-1">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_vendedor">Vendedor</label>
                                    <input class="form-control" id="fornecedores_{{ $i }}_vendedor"
                                        name="fornecedores[{{ $i }}][vendedor]"
                                        value="{{ $val_vendedor }}" type="text">
                                </div>

                                <div class="col-12 col-md-4 col-xl-1">
                                    <label class="form-label"
                                        for="fornecedores_{{ $i }}_valor">Valor</label>
                                    <input class="form-control mascaraMoeda"
                                        id="fornecedores_{{ $i }}_valor"
                                        name="fornecedores[{{ $i }}][valor]" type="text"
                                        value="{{ $val_valor }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Template para Fornecedor #2 e #3 (JS) --}}
                <template id="tplFornecedor">
                    <div class="fornecedor-item border rounded-3 p-3" data-index="__IDX__">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Fornecedor #__HUMAN__</h6>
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
                                        <option value="{{ $f_prod->id }}">{{ $f_prod->id }} -
                                            {{ $f_prod->nome }}</option>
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

                {{-- ====================== DADOS OPERACIONAIS ====================== --}}
                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Dados Operacionais</h5>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-3 mb-3">
                        <label class="col-form-label pt-0" for="id_unidadeprod">Unidade Med <span
                                class="req">*</span></label>
                        <select class="form-select @error('id_unidadeprod') is-invalid @enderror" id="id_unidadeprod"
                            name="id_unidadeprod" required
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

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="estoque_min">Estoque Minimo</label>
                        <input class="form-control @error('estoque_min') is-invalid @enderror" id="estoque_min"
                            name="estoque_min" type="text"
                            value="{{ old('estoque_min', $produto->estoque_minimo ?? '') }}"
                            aria-invalid="{{ $errors->has('estoque_min') ? 'true' : 'false' }}">
                        @error('estoque_min')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="estoque_max">Estoque Máximo</label>
                        <input class="form-control @error('estoque_max') is-invalid @enderror" id="estoque_max"
                            name="estoque_max" type="text"
                            value="{{ old('estoque_max', $produto->estoque_maximo ?? '') }}"
                            aria-invalid="{{ $errors->has('estoque_max') ? 'true' : 'false' }}">
                        @error('estoque_max')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-3 mb-3">
                        <label class="form-label" for="prazo_rep">Prazo de Reposição</label>
                        <input class="form-control @error('prazo_rep') is-invalid @enderror" id="prazo_rep"
                            name="prazo_rep" type="text"
                            value="{{ old('prazo_rep', $produto->prazo_reposicao ?? '') }}"
                            aria-invalid="{{ $errors->has('prazo_rep') ? 'true' : 'false' }}">
                        @error('prazo_rep')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="form-label" for="status_prod">Status do Produto</label>
                        <select class="form-select @error('status_prod') is-invalid @enderror" id="status_prod"
                            name="status_prod" aria-invalid="{{ $errors->has('status_prod') ? 'true' : 'false' }}">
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

                <div class="row g-3 mb-3">
                    <div class="card-header">
                        <h5>Observação</h5>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-12 mb-3">
                        <textarea class="form-control @error('obs_prod') is-invalid @enderror" id="obs_prod" name="obs_prod"
                            aria-invalid="{{ $errors->has('obs_prod') ? 'true' : 'false' }}">{{ old('obs_prod', $produto->obs ?? '') }}</textarea>
                        @error('obs_prod')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="card-footer text-end">
                    <button id="btn_cadastrar_fornecedores" onclick="cad_produtos(this);" class="btn btn-primary"
                        type="button">
                        Salvar
                    </button>
                    <a onclick="VoltarProd();" class="btn button-light-primary">Voltar</a>
                </div>
            </form>

        </div>
    </div>
</div>

<script>
  window.__EDIT_MODE__     = @json($isEdit);
  window.__NCM_PRESELECT__ = @json($ncmSelecionado ?? null);
  window.__FORN_PRESET__   = @json($fornPreset ?? []);
  window.__PROD_PRESET__   = @json($__PROD_PRESET__);

  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  // --- util: mostra erro amigável vindo do backend
  function extractErr(xhr, fallback) {
    try {
      const j = xhr.responseJSON || JSON.parse(xhr.responseText);
      return j?.message || fallback;
    } catch (_) {
      return fallback;
    }
  }

  // ===== Tornar principal
  $(document).on('click', '.js-tornar-principal', function (e) {
    e.preventDefault();
    const $btn = $(this);
    const url  = $btn.data('url');
    if (!url) return;

    if ($btn.prop('disabled')) return;
    const original = $btn.html();
    $btn.prop('disabled', true).html('Salvando…');

    $.ajax({
      url: url,
      method: 'PUT',
      headers: { 'X-CSRF-TOKEN': CSRF }
    })
    .done(res => {
      if (res && res.ok) {
        Swal.fire({ icon: 'success', title: 'Imagem definida como principal!', timer: 900, showConfirmButton: false });
        setTimeout(() => { if (typeof VoltarProd === 'function') VoltarProd(); }, 950);
      } else {
        Swal.fire({ icon: 'error', title: 'Erro', text: (res && res.message) || 'Falha ao definir principal.' });
      }
    })
    .fail(xhr => {
      Swal.fire({ icon: 'error', title: 'Erro', text: extractErr(xhr, 'Não foi possível atualizar a imagem.') });
    })
    .always(() => {
      $btn.prop('disabled', false).html(original);
    });
  });

  // ===== Excluir imagem
  $(document).on('click', '.js-excluir-imagem', function (e) {
    e.preventDefault();
    const $btn = $(this);
    const url  = $btn.data('url');
    if (!url) return;

    Swal.fire({
      title: 'Excluir imagem?',
      text: 'Esta ação não poderá ser desfeita!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Sim, excluir',
      cancelButtonText: 'Cancelar'
    }).then(result => {
      if (!result.isConfirmed) return;

      if ($btn.prop('disabled')) return;
      const original = $btn.html();
      $btn.prop('disabled', true).html('Excluindo…');

      $.ajax({
        url: url,
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF }
      })
      .done(res => {
        if (res && res.ok) {
          Swal.fire({ icon: 'success', title: 'Excluída!', timer: 900, showConfirmButton: false });
          setTimeout(() => { if (typeof VoltarProd === 'function') VoltarProd(); }, 950);
        } else {
          Swal.fire({ icon: 'error', title: 'Erro', text: (res && res.message) || 'Falha ao excluir imagem.' });
        }
      })
      .fail(xhr => {
        Swal.fire({ icon: 'error', title: 'Erro', text: extractErr(xhr, 'Não foi possível excluir a imagem.') });
      })
      .always(() => {
        $btn.prop('disabled', false).html(original);
      });
    });
  });
</script>



<style>
    .img-thumb-box {
        max-height: 140px;
        width: 100%;
        background: #f8f9fa;
        border-radius: .5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .img-thumb {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
    }
</style>
