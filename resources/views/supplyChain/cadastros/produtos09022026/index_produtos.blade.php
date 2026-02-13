<div class="sc-page sc-page--prod">
    <div class="col-sm-12">
        <div class="container-fluid product-report-wrapper">

            {{-- PAGE HEADER --}}
            <div class="page-header mb-3">
                <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="ph-icon d-none d-sm-inline-flex me-2">
                            <i class="bi bi-box-seam"></i>
                        </div>
                        <div>
                            <h1 class="page-title mb-0">Materiais e Produtos</h1>
                            <div class="page-subtitle text-muted small">
                                Cadastre, consulte e gerencie seus produtos e fornecedores.
                            </div>
                        </div>
                    </div>

                    <nav aria-label="breadcrumb" class="ms-auto">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item">
                                <a href="{{ url('/') }}" class="text-decoration-none">Início</a>
                            </li>
                            <li class="breadcrumb-item">Supply Chain</li>
                            <li class="breadcrumb-item active" aria-current="page">Materiais e Produtos</li>
                        </ol>
                    </nav>
                </div>
            </div>
            {{-- /PAGE HEADER --}}

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header card-no-border">
                            <div class="card-header-right-icon">
                                <a class="btn btn-primary f-w-500" id="btn_grupo_bens" onclick="CadProdutos();">
                                    Incluir Produtos
                                </a>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="product-report">
                                <div class="recent-table table-responsive custom-scrollbar">

                                    {{-- helper para resolver foto (image_url > anexo > null) --}}
                                    @php
                                        $fotoProduto = function ($prod) {
                                            if (!empty($prod->image_url)) {
                                                return $prod->image_url;
                                            }
                                            if (!empty($prod->anexo)) {
                                                return asset('storage/produtos/' . ltrim($prod->anexo, '/'));
                                            }
                                            return null; // sem imagem => usa ícone
                                        };
                                    @endphp

                                    <table class="table" id="produtos">
                                        <thead>
                                            <tr>
                                                <th class="text-start">ID</th>
                                                <th class="text-start">Código(SKU)</th>
                                                {{-- FOTO após o SKU --}}
                                                <th class="text-start no-export col-img">Foto</th>
                                                <th class="text-start">Apelido</th>
                                                <th class="text-start">Nome</th>
                                                <th class="text-start">Unidade</th>
                                                <th class="text-start">Fornecedor</th>
                                                <th class="text-start">Status</th>
                                                <th class="text-start no-export">Ações</th>
                                                {{-- Colunas ocultas (usadas em export/detalhes) --}}

                                                <th style="display:none;">CÓDIGO FORNECEDOR NOTA</th>
                                                <th style="display:none;">CATEGORIA</th>
                                                <th style="display:none;">NCM</th>
                                                <th style="display:none;">CEST</th>
                                                <th style="display:none;">VALOR</th>
                                                <th style="display:none;">%ICMS</th>
                                                <th style="display:none;">%IPI</th>
                                                <th style="display:none;">%PIS</th>
                                                <th style="display:none;">%COFINS</th>
                                                <th style="display:none;">%ICMS ST</th>
                                                <th style="display:none;">PISCO MONOFÁSICO</th>
                                                <th style="display:none;">DISTRITO</th>
                                                <th style="display:none;">CNPJ</th>
                                                <th style="display:none;">INSCRIÇÃO ESTADUAL</th>
                                                <th style="display:none;">CEP</th>
                                                <th style="display:none;">ENDEREÇO</th>
                                                <th style="display:none;">NÚMERO</th>
                                                <th style="display:none;">BAIRRO</th>
                                                <th style="display:none;">TELEFONE</th>
                                                <th style="display:none;">VENDEDOR</th>
                                                <th style="display:none;">ESTOQUE MÍNIMO</th>
                                                <th style="display:none;">ESTOQUE MÁXIMO</th>
                                                <th style="display:none;">PRAZO REPOSIÇÃO</th>
                                                <th style="display:none;">OBSERVAÇÃO</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @foreach ($produtos as $prod)
                                                @php $foto = $fotoProduto($prod); @endphp
                                                <tr>
                                                    <td>{{ $prod->id }}</td>
                                                    <td>{{ $prod->sku }}</td>

                                                    {{-- FOTO (maior) com fallback ícone --}}
                                                    <td class="td-foto text-center">
                                                        <div class="photo-box">
                                                            @if ($prod->foto_url)
                                                                <img loading="lazy" src="{{ $prod->foto_url }}"
                                                                    class="photo-img" alt="Foto do produto"
                                                                    onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                                                                <div class="photo-empty d-none" title="Sem imagem">
                                                                    <i class="fa-solid fa-image"></i>
                                                                </div>
                                                            @else
                                                                <div class="photo-empty" title="Sem imagem">
                                                                    <i class="fa-solid fa-image"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="text-start">{{ $prod->apelido }}</td>
                                                    {{-- Nome / Unidade / Fornecedor (mantidos na mesma ordem do THEAD) --}}
                                                    <td>{{ $prod->nome_descricao }}</td>
                                                    <td class="text-start">{{ $prod->unidade_descricao }}</td>
                                                    <td class="text-start">
                                                        @if ($prod->fornecedor_id)
                                                            {{ $prod->nome_fantasia ?? $prod->nome }}
                                                            <span class="badge bg-info ms-1"
                                                                title="Preferencial">P1</span>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>

                                                    {{-- Status --}}
                                                    <td class="text-start">
                                                        {{ $prod->status_descricao ?? ($prod->id_status == 1 ? 'Ativo' : 'Inativo') }}
                                                    </td>

                                                    {{-- Ações --}}
                                                    <td class="no-export">
                                                        <div class="common-align gap-2 justify-content-start">
                                                            {{-- Visualizar --}}
                                                            <a href="javascript:void(0)" class="link-visualizar-prod"
                                                                data-id="{{ $prod->id }}" title="Visualizar">
                                                                <i class="fa-regular fa-eye"
                                                                    style="font-size:18px;"></i>
                                                            </a>

                                                            {{-- Editar --}}
                                                            <a href="javascript:void(0)" class="link-editar-prod"
                                                                data-id="{{ $prod->id }}" title="Editar">
                                                                <i class="fa-solid fa-pen-to-square"
                                                                    style="font-size:18px;"></i>
                                                            </a>

                                                            {{-- Remover (Desativar) --}}
                                                            <a href="javascript:void(0)" class="link-desativar-prod"
                                                                data-id="{{ $prod->id }}" title="Desativar">
                                                                <i class="fa-solid fa-trash-can"
                                                                    style="font-size:18px;"></i>
                                                            </a>

                                                            {{-- Ativar/Desativar --}}
                                                            <!-- <div class="d-inline-flex align-items-center ms-2"
                                                                title="Ativar/Inativar">
                                                                <label class="switch mb-0">
                                                                    <input type="checkbox" class="toggle-status-prod"
                                                                        data-id="{{ $prod->id }}"
                                                                        onclick="getValueProd(this)"
                                                                        {{ $prod->id_status == 1 ? 'checked' : '' }}>
                                                                    <span class="switch-state bg-primary"></span>
                                                                </label>
                                                            </div>-->
                                                        </div>
                                                    </td>

                                                    {{-- Ocultas --}}
                                                    <td style="display:none;">{{ $prod->cod_forn_nota }}</td>
                                                    <td style="display:none;">{{ $prod->tipo_item_descricao }}</td>
                                                    <td style="display:none;">{{ $prod->ncm_id }}</td>
                                                    <td style="display:none;">{{ $prod->cest }}</td>
                                                    <td style="display:none;">{{ $prod->preco }}</td>
                                                    <td style="display:none;">{{ $prod->icms }}</td>
                                                    <td style="display:none;">{{ $prod->ipi }}</td>
                                                    <td style="display:none;">{{ $prod->pis }}</td>
                                                    <td style="display:none;">{{ $prod->cofins }}</td>
                                                    <td style="display:none;">{{ $prod->icms_st }}</td>
                                                    <td style="display:none;">{{ $prod->pisco_monofasico }}</td>
                                                    <td style="display:none;">{{ $prod->distrito }}</td>
                                                    <td style="display:none;">{{ $prod->cnpj }}</td>
                                                    <td style="display:none;">{{ $prod->inscricao_estadual ?? '' }}
                                                    </td>
                                                    <td style="display:none;">{{ $prod->cep }}</td>
                                                    <td style="display:none;">{{ $prod->endereco }}</td>
                                                    <td style="display:none;">{{ $prod->numero }}</td>
                                                    <td style="display:none;">{{ $prod->bairro }}</td>
                                                    <td style="display:none;">{{ $prod->telefone }}</td>
                                                    <td style="display:none;">{{ $prod->vendedor }}</td>
                                                    <td style="display:none;">{{ $prod->estoque_minimo }}</td>
                                                    <td style="display:none;">{{ $prod->estoque_maximo }}</td>
                                                    <td style="display:none;">{{ $prod->prazo_reposicao }}</td>
                                                    <td style="display:none;">{{ $prod->obs }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>

                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
