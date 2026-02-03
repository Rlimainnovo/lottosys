{{-- resources/views/supplychain/movimentacao/entrada_mercadoria/unique_entry.blade.php --}}

<div class="col-sm-12">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">

        {{-- PAGE HEADER --}}
        <div class="page-header mb-3 em-header">
          <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
              <div class="ph-icon d-none d-sm-inline-flex me-2" aria-hidden="true">
                <i class="bi bi-box-seam"></i>
              </div>
              <div>
                <h1 class="page-title mb-0">Lançamento de Produtos com ID Único</h1>
                <div class="page-subtitle text-muted small">
                  Informe o produto, endereço (depósito/galpão/local), quantidade e os IDs únicos para entrada em estoque.
                  <br>
                  <span class="text-muted">
                    Agora também suporta <strong>RETORNO</strong> de IDs únicos que já saíram e voltaram ao estoque.
                  </span>
                </div>
              </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
              <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item">
                  <a href="{{ url('/') }}" class="text-decoration-none">Início</a>
                </li>
                <li class="breadcrumb-item">Supply Chain</li>
                <li class="breadcrumb-item active" aria-current="page">Lançamento ID Único</li>
              </ol>
            </nav>
          </div>
        </div>

        <div class="card">
          <div class="card-header card-no-border d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h5 class="mb-0">Incluir Lançamento com Identificação Única</h5>

            {{-- badges informativos --}}
            <div class="d-flex flex-wrap gap-2">
              <span class="badge text-bg-primary">Entrada nova</span>
              <span class="badge text-bg-secondary">Retorno (baixado/devolvido)</span>
              <span class="badge text-bg-light text-dark border">Validação automática ao salvar</span>
            </div>
          </div>

          <div class="card-body">

            {{-- Mensagens de sucesso --}}
            @if (session('success'))
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            @endif

            {{-- Mensagens de erro --}}
            @if ($errors->any())
              <div class="alert alert-danger">
                <div class="fw-bold mb-1">Atenção:</div>
                <ul class="mb-0">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            {{-- INFO: regras --}}
            <div class="alert alert-info d-flex gap-2 align-items-start" role="note">
              <i class="bi bi-info-circle mt-1" aria-hidden="true"></i>
              <div class="w-100">
                <div class="fw-semibold">Regras de Retorno de ID Único</div>
                <div class="small">
                  <div class="d-flex flex-wrap gap-2 mt-2">
                    <span class="badge text-bg-success">Permitido: <code class="text-white">baixado</code> / <code class="text-white">devolvido</code></span>
                    <span class="badge text-bg-warning text-dark">Bloqueado: <code class="text-dark">em_estoque</code> / <code class="text-dark">reservado</code> / <code class="text-dark">alocado</code></span>
                    <span class="badge text-bg-danger">Bloqueado: <code class="text-white">sucateado</code></span>
                  </div>

                  <div class="mt-2">
                    Ao salvar, o sistema identifica automaticamente se cada ID é <strong>novo</strong> ou <strong>retorno</strong>.
                  </div>
                </div>
              </div>
            </div>

            <form id="frm-unique" method="POST" action="{{ route('sc.estoque.unique.store') }}" autocomplete="off">
              @csrf

              {{-- LINHA 1 --}}
              <div class="row g-3 mb-3 align-items-start unique-row-1">

                {{-- PRODUTO --}}
                <div class="col-12 col-lg-4">
                  <label class="form-label" for="produto_id">Produto (controle ID Único)</label>
                  <select name="produto_id" id="produto_id" class="form-select select2" required>
                    <option value="">Selecione...</option>
                    @foreach ($produtos as $p)
                      <option value="{{ $p->id }}" @selected(old('produto_id') == $p->id)>
                        {{ $p->sku }} - {{ $p->nome_descricao }}
                      </option>
                    @endforeach
                  </select>
                  <small class="text-muted d-block mt-1">
                    Se o produto não aparecer, verifique se está com <code>controle_noteiro = 1</code>.
                  </small>
                </div>

                {{-- QUANTIDADE --}}
                <div class="col-12 col-md-4 col-lg-2">
                  <label class="form-label" for="qtd">Quantidade</label>
                  <input type="number"
                         name="qtd"
                         id="qtd"
                         class="form-control"
                         min="1"
                         value="{{ old('qtd', 1) }}"
                         required>
                  <small class="text-muted d-block mt-1">
                    Deve bater com o número de IDs inseridos.
                  </small>
                </div>

                {{-- DEPÓSITO --}}
                <div class="col-12 col-md-4 col-lg-2">
                  <label class="form-label" for="unique_deposito_id">Depósito</label>
                  <select name="deposito_id" id="unique_deposito_id" class="form-select" required>
                    <option value="">Selecione...</option>
                    @foreach ($depositos as $d)
                      <option value="{{ $d->id }}" @selected(old('deposito_id') == $d->id)>
                        {{ $d->nome }}
                      </option>
                    @endforeach
                  </select>
                  <small class="text-muted d-block mt-1">
                    <strong>Obs:</strong> Depósito 7 (Montagem) não aceita entradas.
                  </small>
                </div>

                {{-- GALPÃO --}}
                <div class="col-12 col-md-6 col-lg-2">
                  <label class="form-label" for="unique_galpao_id">Galpão</label>
                  <select name="galpao_id" id="unique_galpao_id" class="form-select">
                    <option value="">Selecione o depósito primeiro...</option>
                    {{-- opções via JS --}}
                  </select>
                  <small class="text-muted d-block mt-1">
                    Regra: Depósito 4 aceita entradas apenas no Galpão 9.
                  </small>
                </div>

                {{-- LOCAL --}}
                <div class="col-12 col-md-6 col-lg-2">
                  <label class="form-label" for="unique_local_id">Local</label>
                  <select name="local_id" id="unique_local_id" class="form-select">
                    <option value="">Selecione o galpão primeiro...</option>
                    {{-- opções via JS --}}
                  </select>
                  <small class="text-muted d-block mt-1">
                    Recomendado para rastreabilidade.
                  </small>
                </div>
              </div>

              {{-- LINHA 2 --}}
              <div class="row g-3 mb-3 align-items-start">
                <div class="col-12 col-lg-6">
                  <label class="form-label" for="obs">
                    Observação / Motivo <span class="text-muted">(recomendado)</span>
                  </label>

                  <textarea name="obs"
                            id="obs"
                            class="form-control"
                            rows="2"
                            placeholder="Ex.: Retorno de assistência técnica / Retorno pós teste / Ajuste de estoque...">{{ old('obs') }}</textarea>

                  <small class="text-muted d-block mt-1">
                    Em caso de retorno, descreva o motivo para auditoria.
                  </small>
                </div>

                <div class="col-12 col-lg-6">
                  <div class="alert alert-secondary small mb-0">
                    <div class="fw-semibold mb-1">Boas práticas</div>
                    <ul class="mb-0 ps-3">
                      <li>Selecione Depósito + Galpão + Local sempre que possível.</li>
                      <li>Se Local ficar vazio, o lançamento fica menos rastreável.</li>
                      <li>Ao salvar, o sistema valida duplicidade e status automaticamente.</li>
                    </ul>
                  </div>
                </div>
              </div>

              {{-- IDS ÚNICOS --}}
              <div class="card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                  <h6 class="mb-0">IDs únicos (noteiros/seriais)</h6>
                  <span class="small text-muted">
                    Cole IDs rapidamente (um por campo).
                  </span>
                </div>

                <div class="card-body p-2">
                  <small class="text-muted d-block mb-2">
                    O sistema cria a entrada (tipo <code>E</code>) e registra o histórico em <code>movimentacao_noteiros</code>.
                    <br>
                    Para <strong>retorno</strong>, IDs em <code>baixado</code>/<code>devolvido</code> voltam para <code>em_estoque</code>.
                  </small>

                  <div id="noteiros-container" class="mt-2">
                    {{-- gerado via JS pelo loader_estoque_unique.js conforme #qtd --}}
                  </div>

                  <div class="mt-2 small text-muted">
                    <i class="bi bi-lightning-charge" aria-hidden="true"></i>
                    Dica: aumente a quantidade e vá colando os IDs sequencialmente.
                  </div>
                </div>
              </div>

              {{-- BOTÕES --}}
              <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="btn-unique">
                  Salvar lançamento
                </button>

                <a href="{{ url()->previous() }}" class="btn btn-light">
                  Voltar
                </a>
              </div>

            </form>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<style>
  /* ===== Header padrão (Entrada) ===== */
  .em-header{
    --ph-accent:#0094b5;
    background:linear-gradient(180deg, rgba(0,148,181,.09) 0%, rgba(0,148,181,.03) 100%);
    border:1px solid #ecf3fa;
    border-radius:12px;
    padding:16px 20px 14px;
    box-shadow:0 2px 6px rgba(0,0,0,.03);
    overflow:hidden;
    position:relative;
  }

  .em-header .page-header__inner{
    width:100%;
    max-width:100%;
    padding:0;
    box-sizing:border-box;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
  }

  .em-header .page-header__inner>*{ min-width:0; }

  /* se quiser mostrar o ícone, remova este bloco */
  .em-header .ph-icon{ display:none !hint important; } /* fallback abaixo */
  .em-header .ph-icon{ display:none !important; }

  .em-header .page-title{
    font-size:clamp(1.25rem, 1rem + 1vw, 1.65rem);
    font-weight:800;
    letter-spacing:.2px;
    margin:0 !important;
    padding:0 !important;
    line-height:1.15;
    background:transparent !important;
  }
  .em-header .page-title::before,
  .em-header .page-title::after{ content:none !important; display:none !important; }

  .em-header .page-subtitle{
    margin-top:.25rem;
    color:#6c757d;
    background:transparent;
    font-size:.875rem;
  }

  .em-header .breadcrumb{
    --bs-breadcrumb-divider:"/";
    --bs-breadcrumb-divider-color:#adb5bd;
    margin:.25rem 0 0 0;
    background:transparent;
  }
  .em-header .breadcrumb .breadcrumb-item a{
    color:var(--ph-accent);
    text-decoration:none;
  }
  .em-header .breadcrumb .breadcrumb-item.active{ color:#6c757d; }
  .em-header .breadcrumb .breadcrumb-item+.breadcrumb-item::before{
    color:rgba(0,0,0,.35);
  }

  @media (min-width: 992px){
    .em-header{
      position:sticky;
      top:12px;
      z-index:2;
    }
  }

  /* ===== Controles padrão ===== */
  :root{ --ctrl-h: 44px; }

  .form-control,
  .form-select{
    height:var(--ctrl-h) !important;
    padding:.375rem .75rem !important;
    line-height:1.5 !important;
    font-size:.95rem !important;
    box-sizing:border-box !important;
  }

  textarea.form-control{
    height:auto !important;
    min-height:calc(var(--ctrl-h) + 12px) !important;
    resize:vertical;
  }

  /* Select2 base (somente produto) */
  .select2-container{ width:100% !important; }

  .select2-container--bootstrap-5 .select2-selection{
    min-height:var(--ctrl-h) !important;
    height:var(--ctrl-h) !important;
    display:flex !important;
    align-items:center !important;
    padding:0 .75rem !important;
    border:1px solid var(--bs-border-color, #ced4da) !important;
    border-radius:.375rem !important;
    background:#fff !important;
    box-sizing:border-box !important;
  }

  .select2-container--bootstrap-5 .select2-selection__rendered{
    line-height:normal !important;
    padding-left:0 !important;
    font-size:.95rem !important;
  }

  .select2-container--bootstrap-5 .select2-selection__arrow{
    height:100% !important;
    right:.5rem !important;
  }

  /* Linhas de IDs */
  #noteiros-container .row{ margin-bottom:.25rem; }
  #noteiros-container .noteiro-index{
    width:36px;
    text-align:right;
    color:#6c757d;
    font-size:.85rem;
  }
</style>
