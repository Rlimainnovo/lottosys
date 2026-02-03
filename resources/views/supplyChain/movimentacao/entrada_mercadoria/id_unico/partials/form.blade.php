{{-- resources/views/estoque/id_unico/partials/form.blade.php --}}

<div class="container-fluid unique-page">

    {{-- CSRF (se algum JS precisar) --}}
    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    {{-- ===== MASTER CONTAINER (igual Entrada) ===== --}}
    <div class="card tp-master">
        <div class="card-body tp-master__body">

            {{-- ===== HEADER clean (igual Entrada) ===== --}}
            <div class="tp-header mb-3">
                <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                    <div>
                        <div class="rel-title">Lançamento de Produtos com ID Único</div>
                        <div class="rel-sub">
                            Informe o produto, endereço (depósito/galpão/local), quantidade e os IDs únicos para entrada em estoque.
                            <br>
                            <span class="text-muted">
                                Agora também suporta <strong>RETORNO</strong> de IDs únicos que já saíram e voltaram ao estoque.
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="my-3">

            {{-- ✅ Erros Laravel (fallback) --}}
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
            <div class="alert alert-info d-flex gap-2 align-items-start" role="alert">
                <i class="bi bi-info-circle mt-1" aria-hidden="true"></i>
                <div class="w-100">
                    <div class="fw-semibold">Regras de Retorno de ID Único</div>

                    <div class="small">
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <span class="badge text-bg-success">
                                Permitido:
                                <code class="text-white">baixado</code> /
                                <code class="text-white">devolvido</code>
                            </span>

                            <span class="badge text-bg-warning text-dark">
                                Bloqueado:
                                <code class="text-dark">em_estoque</code> /
                                <code class="text-dark">reservado</code> /
                                <code class="text-dark">alocado</code>
                            </span>

                            <span class="badge text-bg-danger">
                                Bloqueado:
                                <code class="text-white">sucateado</code>
                            </span>
                        </div>

                        <div class="mt-2">
                            Ao salvar, o sistema identifica automaticamente se cada ID é <strong>novo</strong> ou <strong>retorno</strong>.
                        </div>
                    </div>
                </div>
            </div>

            <form id="frm-unique"
                  method="POST"
                  action="{{ route('estoque.id_unico.store') }}"
                  autocomplete="off">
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
                <div class="card mb-3 unique-subcard">
                    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h6 class="mb-0">IDs únicos (noteiros/seriais)</h6>
                        <span class="small text-muted">Cole IDs rapidamente (um por campo).</span>
                    </div>

                    <div class="card-body p-2">
                        <small class="text-muted d-block mb-2">
                            O sistema cria a entrada (tipo <code>E</code>) e registra o histórico em <code>movimentacao_noteiros</code>.
                            <br>
                            Para <strong>retorno</strong>, IDs em <code>baixado</code>/<code>devolvido</code> voltam para <code>em_estoque</code>.
                        </small>

                        <div id="noteiros-container" class="mt-2">
                            {{-- gerado via JS --}}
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

<style>
  :root{
    --tp-master-radius: 18px;
    --tp-master-border: #e9ecef;

    --tp-title: #1f2937;
    --tp-sub: #6c757d;
    --tp-accent: #0094b5;

    /* altura padrão mais próxima da Entrada */
    --ctrl-h: 40px;
  }

  /* =========================
     BASE / ESCALA (igual Entrada/Transferências)
  ========================= */
  .unique-page{
    font-size: .95rem;
  }

  .unique-page .form-label{
    font-size: .85rem !important;
    font-weight: 600;
    margin-bottom: .35rem;
  }

  .unique-page small,
  .unique-page .text-muted,
  .unique-page .form-text{
    font-size: .80rem !important;
    line-height: 1.25;
  }

  /* Badges menores e mais “discretas” */
  .unique-page .badge{
    font-size: .72rem !important;
    padding: .30rem .55rem !important;
    border-radius: 999px;
  }

  /* =========================
     CONTAINER MASTER (igual Entrada)
  ========================= */
  .unique-page .tp-master{
    border: 1px solid var(--tp-master-border) !important;
    border-radius: var(--tp-master-radius) !important;
    overflow: hidden; /* recorte perfeito */
    background: #fff;
    box-shadow: none;
  }

  .unique-page .tp-master__body{
    padding: 18px 22px !important;
  }

  .unique-page .tp-master hr{
    margin: 1.25rem 0 !important;
    opacity: .65;
  }

  /* =========================
     HEADER clean (igual Entrada)
  ========================= */
  .unique-page .tp-header .rel-title{
    font-size: 1.35rem !important; /* tamanho fixo p/ não “explodir” */
    font-weight: 800;
    letter-spacing: .2px;
    line-height: 1.15;
    color: var(--tp-title);
    margin: 0;
  }

  .unique-page .tp-header .rel-sub{
    margin-top: .35rem;
    color: var(--tp-sub) !important;
    font-size: .875rem !important;
    line-height: 1.35;
  }

  /* =========================
     ALERTS (reduz altura e “peso” visual)
  ========================= */
  .unique-page .alert{
    font-size: .90rem;
  }

  .unique-page .alert.alert-info{
    padding: .75rem .9rem !important;
  }

  .unique-page .alert.alert-info .fw-semibold{
    font-size: .95rem !important;
  }

  .unique-page .alert.alert-secondary{
    padding: .75rem .9rem !important;
  }

  /* =========================
     SUBCARD IDs (coerente com master)
  ========================= */
  .unique-page .unique-subcard{
    border-radius: 14px;
  }

  .unique-page .unique-subcard .card-header h6{
    font-size: .95rem !important;
    font-weight: 700;
  }

  .unique-page .unique-subcard .card-header .small{
    font-size: .80rem !important;
  }

  /* =========================
     CONTROLES (altura consistente)
  ========================= */
  .unique-page .form-control,
  .unique-page .form-select{
    height: var(--ctrl-h) !important;
    padding: .375rem .75rem !important;
    line-height: 1.5 !important;
    font-size: .95rem !important;
    box-sizing: border-box !important;
  }

  .unique-page textarea.form-control{
    height: auto !important;
    min-height: 84px !important; /* mais parecido com Entrada */
    resize: vertical;
  }

  /* =========================
     Select2 (produto) alinhado ao ctrl-h
  ========================= */
  .unique-page .select2-container{ width: 100% !important; }

  .unique-page .select2-container--bootstrap-5 .select2-selection{
    min-height: var(--ctrl-h) !important;
    height: var(--ctrl-h) !important;
    display: flex !important;
    align-items: center !important;
    padding: 0 .75rem !important;
    border: 1px solid var(--bs-border-color, #ced4da) !important;
    border-radius: .375rem !important;
    background: #fff !important;
    box-sizing: border-box !important;
  }

  .unique-page .select2-container--bootstrap-5 .select2-selection__rendered{
    line-height: normal !important;
    padding-left: 0 !important;
    font-size: .95rem !important;
  }

  .unique-page .select2-container--bootstrap-5 .select2-selection__arrow{
    height: 100% !important;
    right: .5rem !important;
  }

  /* =========================
     Linhas de IDs
  ========================= */
  .unique-page #noteiros-container .row{ margin-bottom: .25rem; }

  .unique-page #noteiros-container .noteiro-index{
    width: 36px;
    text-align: right;
    color: #6c757d;
    font-size: .85rem;
  }
</style>

