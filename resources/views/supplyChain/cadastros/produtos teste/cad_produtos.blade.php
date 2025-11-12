{{-- resources/views/supplyChain/cadastros/produtos/cad_produtos.blade.php --}}
<form action="{{ route('produtos.create') }}" method="POST" enctype="multipart/form-data" id="formProdutos">
    @csrf

    {{-- ===================== Dados Cadastrais ===================== --}}
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Dados Cadastrais</h6>
        </div>
        <div class="card-body">

            <div class="row g-3 align-items-end">
                {{-- Imagem --}}
                <div class="col-12">
                    <label class="form-label">Imagem do Produto</label>
                    <input type="file" class="form-control" name="imagem" id="imagem"
                        accept=".jpg,.jpeg,.png,.webp">
                    @error('imagem')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="sku" class="form-label">SKU*</label>
                    <input type="text" name="sku" id="sku" class="form-control"
                        value="{{ $nextSku ?? old('sku') }}" required>
                    @error('sku')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label for="nome_descricao" class="form-label">Descrição*</label>
                    <input type="text" class="form-control" id="nome_descricao" name="nome_descricao"
                        value="{{ old('nome_descricao') }}" required>
                    @error('nome_descricao')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="apelido" class="form-label">Apelido*</label>
                    <input type="text" class="form-control" id="apelido" name="apelido"
                        value="{{ old('apelido') }}" required>
                    @error('apelido')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="cod_forn_nota" class="form-label">Código Fornecedor*</label>
                    <input type="text" class="form-control" id="cod_forn_nota" name="cod_forn_nota"
                        value="{{ old('cod_forn_nota') }}">
                    @error('cod_forn_nota')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="tipo_item_id" class="form-label">Categoria*</label>
                    {{-- Preencha as opções conforme sua tabela de categorias --}}
                    <select name="tipo_item" id="tipo_item_id" class="form-select" required>
                        <option value="">Selecione...</option>
                        @foreach ($categorias as $c)
                            <option value="{{ $c->id }}"
                                {{ old('tipo_item_id', $produto->categoria_id ?? null) == $c->id ? 'selected' : '' }}>
                                {{ $c->nome }}
                            </option>
                        @endforeach
                    </select>
                    @error('tipo_item_id')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </div>

        </div>
    </div>

    {{-- ===================== Dados Fiscais ===================== --}}
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Dados Fiscais</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <label for="ncm" class="form-label">NCM</label>
                    <select id="ncm" name="ncm" class="form-control select2" required>
                        <option value="">Selecione o NCM...</option>
                        @foreach ($ncms as $n)
                            <option value="{{ $n->id }}">
                                {{ $n->codigo }} - {{ $n->descricao }}
                            </option>
                        @endforeach
                    </select>
                    @error('ncm')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="cest" class="form-label">CEST</label>
                    <input type="text" class="form-control" id="cest" name="cest"
                        value="{{ old('cest') }}">
                    @error('cest')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="preco" class="form-label">Valor</label>
                    <input type="text" class="form-control mascaraMoeda" id="preco" name="preco"
                        value="{{ old('preco') }}">
                    @error('preco')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="icms" class="form-label">%ICMS</label>
                    <input type="text" class="form-control mascaraNumerica" id="icms" name="icms"
                        value="{{ old('icms') }}">
                    @error('icms')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="ipi" class="form-label">%IPI</label>
                    <input type="text" class="form-control mascaraNumerica" id="ipi" name="ipi"
                        value="{{ old('ipi') }}">
                    @error('ipi')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="pis" class="form-label">%PIS</label>
                    <input type="text" class="form-control mascaraNumerica" id="pis" name="pis"
                        value="{{ old('pis') }}">
                    @error('pis')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="cofins" class="form-label">%COFINS</label>
                    <input type="text" class="form-control mascaraNumerica" id="cofins" name="cofins"
                        value="{{ old('cofins') }}">
                    @error('cofins')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="icms_st" class="form-label">%ICMS ST</label>
                    <input type="text" class="form-control mascaraNumerica" id="icms_st" name="icms_st"
                        value="{{ old('icms_st') }}">
                    @error('icms_st')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="pisco_monofasico" class="form-label">PISCO MONOFÁSICO</label>
                    <input type="text" class="form-control" id="pisco_monofasico" name="pisco_monofasico"
                        value="{{ old('pisco_monofasico') }}">
                    @error('pisco_monofasico')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="distrito" class="form-label">Distrito</label>
                    <input type="text" class="form-control" id="distrito" name="distrito"
                        value="{{ old('distrito') }}">
                    @error('distrito')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </div>
    </div>

    {{-- ===================== Dados Fornecedor ===================== --}}
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Dados Fornecedor</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-3">
                    <label for="fornecedor_id" class="form-label">Id Fornecedor</label>
                    <select id="fornecedor_id" name="fornecedor_id" class="form-select">
                        <option value="">Selecione...</option>
                        @foreach ($fornecedores as $f)
                            <option value="{{ $f->id }}">{{ $f->nome }}</option>
                        @endforeach
                    </select>
                    @error('fornecedor_id')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-5">
                    <label for="nome_fantasia" class="form-label">Fornecedor</label>
                    <input type="text" class="form-control" id="nome_fantasia" name="nome_fantasia"
                        value="{{ old('nome_fantasia') }}">
                    @error('nome_fantasia')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="cnpj" class="form-label">CNPJ</label>
                    <input type="text" class="form-control" id="cnpj" name="cnpj"
                        value="{{ old('cnpj') }}">
                    @error('cnpj')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label for="inscricao_estadual" class="form-label">Inscrição Estadual</label>
                    <input type="text" class="form-control" id="inscricao_estadual" name="inscricao_estadual"
                        value="{{ old('inscricao_estadual') }}">
                    @error('inscricao_estadual')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-8">
                    <label for="endereco" class="form-label">Endereço</label>
                    <input type="text" class="form-control" id="endereco" name="endereco"
                        value="{{ old('endereco') }}">
                    @error('endereco')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="cep" class="form-label">CEP</label>
                    <input type="text" class="form-control" id="cep" name="cep"
                        value="{{ old('cep') }}">
                    @error('cep')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="bairro" class="form-label">Bairro</label>
                    <input type="text" class="form-control" id="bairro" name="bairro"
                        value="{{ old('bairro') }}">
                    @error('bairro')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="telefone" class="form-label">Telefone</label>
                    <input type="text" class="form-control" id="telefone" name="telefone"
                        value="{{ old('telefone') }}">
                    @error('telefone')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="vendedor" class="form-label">Vendedor</label>
                    <input type="text" class="form-control" id="vendedor" name="vendedor"
                        value="{{ old('vendedor') }}">
                    @error('vendedor')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </div>
    </div>

    {{-- ===================== Dados Operacionais ===================== --}}
    <div class="card mb-4">
        <div class="card-header">
            <h6 class="mb-0">Dados Operacionais</h6>
        </div>
        <div class="card-body">
            <div class="row g-3">

                {{-- Unidades (a listagem usa COALESCE(u_com, u_trib, "UN") ) --}}
                <div class="col-md-3">
                    <label for="u_com" class="form-label">Unidade Med* (Comercial)</label>
                    <input type="text" class="form-control" id="u_com" name="u_com"
                        value="{{ old('u_com', 'UN') }}" required>
                    @error('u_com')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="u_trib" class="form-label">Unidade Tributada</label>
                    <input type="text" class="form-control" id="u_trib" name="u_trib"
                        value="{{ old('u_trib') }}">
                    @error('u_trib')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="estoque_minimo" class="form-label">Estoque Mínimo</label>
                    <input type="text" class="form-control mascaraNumerica" id="estoque_minimo"
                        name="estoque_minimo" value="{{ old('estoque_minimo') }}">
                    @error('estoque_minimo')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="estoque_maximo" class="form-label">Estoque Máximo</label>
                    <input type="text" class="form-control mascaraNumerica" id="estoque_maximo"
                        name="estoque_maximo" value="{{ old('estoque_maximo') }}">
                    @error('estoque_maximo')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="prazo_reposicao" class="form-label">Prazo de Reposição</label>
                    <input type="text" class="form-control" id="prazo_reposicao" name="prazo_reposicao"
                        value="{{ old('prazo_reposicao') }}">
                    @error('prazo_reposicao')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label for="ativo" class="form-label">Status do Produto</label>
                    <select id="ativo" name="ativo" class="form-select">
                        <option value="1" @selected(old('ativo', '1') == '1')>Ativo</option>
                        <option value="0" @selected(old('ativo') === '0')>Inativo</option>
                    </select>
                    @error('ativo')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="obs" class="form-label">Observação</label>
                    <textarea class="form-control" id="obs" name="obs" rows="3">{{ old('obs') }}</textarea>
                    @error('obs')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

            </div>
        </div>
    </div>

    {{-- Ações --}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Salvar</button>
        <button type="button" class="btn btn-outline-secondary"
            onclick="VoltarProdutos && VoltarProdutos();">Cancelar</button>
    </div>

</form>
