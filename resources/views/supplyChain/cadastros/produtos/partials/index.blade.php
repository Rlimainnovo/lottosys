{{-- resources/views/supplyChain/cadastros/produtos/partials/index.blade.php --}}

<div class="cm-card rel-card">

  <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
    <div>
      <div class="rel-title">Materiais e Produtos</div>
      <div class="rel-sub">
        Cadastre, consulte e gerencie seus produtos e fornecedores.
      </div>
    </div>

    <div class="d-flex align-items-center gap-2">
      <button type="button" class="btn btn-primary" id="btn_produto_novo" onclick="CadProdutos();">
        Incluir Produto
      </button>
    </div>
  </div>

  <hr class="my-3">

  <div id="produtos-dt-toolbar" class="d-flex align-items-center gap-2 flex-wrap mb-2"></div>

    <table class="table table-sm table-hover align-middle w-100" id="produtos">
      <thead>
        <tr>
          <th>ID</th>
          <th>Código(SKU)</th>
          <th class="no-export col-img">Foto</th>
          <th>Apelido</th>
          <th>Nome</th>
          <th>Unidade</th>
          <th>Fornecedor</th>
          <th>Status</th>
          <th class="no-export">Ações</th>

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
        @forelse($produtos as $prod)
          <tr id="produto-row-{{ $prod->id }}">
            <td>{{ $prod->id }}</td>
            <td>{{ $prod->sku }}</td>

            {{-- FOTO com fallback ícone --}}
            <td class="text-center">
              @if (!empty($prod->foto_url))
                <div class="photo-box">
                  <img loading="lazy"
                       src="{{ $prod->foto_url }}"
                       class="photo-img"
                       alt="Foto do produto"
                       onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
                  <div class="photo-empty d-none" title="Sem imagem">
                    <i class="fa-solid fa-image"></i>
                  </div>
                </div>
              @else
                <div class="photo-box">
                  <div class="photo-empty" title="Sem imagem">
                    <i class="fa-solid fa-image"></i>
                  </div>
                </div>
              @endif
            </td>

            <td>{{ $prod->apelido }}</td>
            <td>{{ $prod->nome_descricao }}</td>
            <td>{{ $prod->unidade_descricao }}</td>

            <td>
              @if (!empty($prod->fornecedor_id))
                {{ $prod->nome_fantasia ?? $prod->nome }}
                <span class="badge bg-info ms-1" title="Preferencial">P1</span>
              @else
                —
              @endif
            </td>

            <td>
              @php 
                $statusVal = (int)($prod->id_status ?? 1);
                $statusText = $prod->status_descricao ?? ($statusVal === 1 ? 'Ativo' : 'Inativo');
              @endphp
              @if ($statusVal === 1)
                <span class="badge bg-success">{{ $statusText }}</span>
              @else
                <span class="badge bg-secondary">{{ $statusText }}</span>
              @endif
            </td>

            {{-- Ações --}}
            <td>
              <div class="d-flex align-items-center gap-2">
                {{-- Visualizar --}}
                <a href="javascript:void(0)"
                   class="link-visualizar-prod"
                   data-id="{{ $prod->id }}"
                   title="Visualizar">
                  <i class="fa-regular fa-eye" style="font-size:18px;"></i>
                </a>

                {{-- Editar --}}
                <a href="javascript:void(0)"
                   class="link-editar-prod"
                   data-id="{{ $prod->id }}"
                   title="Editar">
                  <i class="fa-solid fa-pen-to-square" style="font-size:18px;"></i>
                </a>

                {{-- Remover (Desativar) --}}
                <a href="javascript:void(0)"
                   class="link-desativar-prod"
                   data-id="{{ $prod->id }}"
                   title="Desativar">
                  <i class="fa-solid fa-trash-can" style="font-size:18px;"></i>
                </a>
              </div>
            </td>

            {{-- Colunas ocultas --}}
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
            <td style="display:none;">{{ $prod->inscricao_estadual ?? '' }}</td>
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
        @empty
          <tr>
            <td colspan="9" class="text-center text-muted py-4">Sem registros.</td>
          </tr>
        @endforelse
      </tbody>
    </table>

</div>