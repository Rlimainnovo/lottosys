{{-- Header da OS --}}
@include('supplychain.manutencao.os.partials.os_header', ['os' => $os])

{{-- Toolbar --}}
<div class="d-flex justify-content-end align-items-center mb-3 mt-3 os-toolbar">
    @php
        $status = $os->status ?? 'pendente';
        $podeIniciar = $status === 'pendente';
    @endphp

    <div class="d-flex gap-2">
        @if ($podeIniciar)
            <button class="btn btn-outline-primary js-os-iniciar" data-id="{{ $os->id }}">Iniciar</button>
        @endif

        <a class="btn btn-outline-secondary" href="{{ route('sc.manut.os.imprimir', $os->id) }}" target="_blank"
            rel="noopener">Imprimir</a>

        @if ($status === 'em_execucao')
            <button class="btn btn-outline-info js-os-qa" data-id="{{ $os->id }}">QA</button>
        @endif

        @if (in_array($status, ['em_execucao', 'qa']))
            <button class="btn btn-success js-os-finalizar" data-id="{{ $os->id }}">Finalizar</button>
        @endif

        <a href="#" class="btn btn-outline-secondary" onclick="MANUT?.loadOSIndex(); return false;">Voltar</a>
    </div>
</div>

<div class="row g-3">
    {{-- Painel esquerdo --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                @php
                    $map = [
                        'pendente' => 'warning',
                        'em_execucao' => 'primary',
                        'qa' => 'info',
                        'concluida' => 'success',
                        'cancelada' => 'secondary',
                    ];
                    $dataPrev = $os->data_prevista_execucao ?? ($os->data_prevista ?? ($os->previsao_execucao ?? null));
                    $fmt = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';
                @endphp

                <div class="row g-3 align-items-start">
                    <div class="col-12 col-lg-3">
                        <strong>Status:</strong><br>
                        <span
                            class="badge bg-{{ $map[$os->status] ?? 'light' }}">{{ strtoupper($os->status ?? 'pendente') }}</span>
                    </div>
                    <div class="col-12 col-lg-3"><strong>Data prevista:</strong><br>{{ $fmt($dataPrev) }}</div>
                    <div class="col-12 col-lg-3"><strong>Data de
                            execução:</strong><br>{{ $fmt($os->data_execucao ?? null) }}</div>
                    <div class="col-12 col-lg-3"><strong>Executor:</strong><br>{{ $os->executor_nome ?: '—' }}</div>

                    <div class="col-12">
                        <hr class="my-2">
                    </div>

                    {{-- Operador (API) --}}
                    <div class="col-md-6">
                        <strong>Operador:</strong><br>
                        @if (!empty($os->operador_api_nome))
                            {{ $os->operador_api_nome }}
                            @if (!empty($os->operador_api_email))
                                <small class="text-muted d-block">{{ $os->operador_api_email }}</small>
                            @endif
                        @elseif(!empty($os->operador_id))
                            #{{ $os->operador_id }}
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </div>

                    <div class="col-md-6"></div>

                    <div class="col-12">
                        <hr class="my-2">
                    </div>

                    {{-- PDV --}}
                    <div class="col-12">
                        <strong>Ponto de venda:</strong><br>
                        @if (!empty($os->pdv))
                            <div>{{ $os->pdv->nome ?? '-' }}</div>
                            <small class="text-muted d-block">
                                @if (!empty($os->pdv->estabelecimento))
                                    Estabelecimento: {{ ucfirst($os->pdv->estabelecimento) }}<br>
                                @endif
                                @if (!empty($os->pdv->responsavel))
                                    Responsável: {{ $os->pdv->responsavel }}<br>
                                @endif
                                @if (!empty($os->pdv->contato))
                                    Contato: {{ $os->pdv->contato }}<br>
                                @endif
                                @php
                                    $end = trim(
                                        collect([
                                            $os->pdv->tipo_end ?? null,
                                            $os->pdv->endereco ?? null,
                                            $os->pdv->numero ?? null,
                                            $os->pdv->complemento ?? null,
                                            $os->pdv->bairro ?? null,
                                            $os->pdv->cep ?? null,
                                        ])
                                            ->filter()
                                            ->implode(', '),
                                    );
                                @endphp
                                @if ($end !== '')
                                    Endereço: {{ $end }}
                                @endif
                            </small>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </div>

                    <div class="col-12">
                        <hr class="my-2">
                    </div>

                    {{-- Equipamentos --}}
                    <div class="col-12">
                        <strong>Equipamento(s):</strong><br>
                        @if (!empty($equip_list) && count($equip_list))
                            <ul class="mb-0 ps-3">
                                @foreach ($equip_list as $eq)
                                    <li>{{ $eq }}</li>
                                @endforeach
                            </ul>
                        @elseif(!empty($os->equipamento_nome))
                            {{ $os->equipamento_nome }}
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </div>

                    {{-- Observação --}}
                    <div class="col-12">
                        <strong>Observação:</strong><br>
                        <div class="text-muted">{!! nl2br(e($os->observacoes ?? '—')) !!}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Painel direito: Materiais --}}
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Materiais</strong>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>SKU</th>
                            <th>Produto</th>
                            <th>Endereçamento</th>
                            <th class="text-end">Prev.</th>
                            <th class="text-end">Devolv.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($itens ?? [] as $i)
                            @php
                                $dep = trim($i->origem_deposito_nome ?? '');
                                $gal = trim($i->origem_galpao_nome ?? '');
                                $loc = trim($i->origem_local_nome ?? '');
                                $parts = array_values(
                                    array_filter([$dep, $gal, $loc], fn($v) => $v !== '' && $v !== '-'),
                                );
                                $enderec = count($parts) ? implode(' › ', $parts) : '—';
                            @endphp
                            <tr>
                                <td>{{ $i->sku }}</td>
                                <td>{{ $i->produto }}</td>
                                <td>{{ $enderec }}</td>
                                <td class="text-end">{{ number_format((float) ($i->qtd_prevista ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="text-end">{{ number_format((float) ($i->qtd_devolvida ?? 0), 0, ',', '.') }}
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Sem itens.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Retornos --}}
@if (!empty($retornos) && count($retornos))
    <div class="card mt-3">
        <div class="card-body table-responsive">
            <h6 class="mb-3">Retorno / Assistência</h6>
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th style="width:14%">Classificação</th>
                        <th>Descrição</th>
                        <th style="width:18%">Devolução (informativo)</th>
                        <th style="width:14%">Criado em</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retornos as $r)
                        <tr>
                            <td>{{ ucfirst(str_replace('_', ' ', $r->classificacao)) }}</td>
                            <td>{!! nl2br(e($r->descricao ?? '—')) !!}</td>
                            <td class="text-muted">
                                {!! $r->devolucao_texto ? nl2br(e($r->devolucao_texto)) : '<span class="text-muted">—</span>' !!}
                            </td>
                            <td>{{ \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if (!empty($anexos) && count($anexos))
                <hr class="my-3">
                <h6 class="mb-2">Anexos</h6>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($anexos as $ax)
                        <a class="btn btn-sm btn-outline-secondary"
                            href="{{ Storage::disk('public')->url($ax->arquivo_path) }}" target="_blank"
                            rel="noopener">
                            {{ $ax->observacoes ?: basename($ax->arquivo_path) }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif

{{-- ===== Modal: Checklist de Retorno (só salva) ===== --}}
<div class="modal fade" id="modalRetorno" tabindex="-1" aria-labelledby="modalRetornoLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form id="formRetorno" data-os-id="{{ $os->id }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalRetornoLabel">
                        Checklist de Retorno — OS #{{ $os->numero_os }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 mb-3">
                        Preencha o retorno. O botão <strong>Salvar</strong> não finaliza a OS.
                    </div>

                    {{-- Tabela de devolução por item --}}
                    <div class="mb-3">
                        <label class="form-label">Itens da OS (informe a <u>Qtd. devolvida</u> se houver
                            retorno)</label>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th style="width:12%">SKU</th>
                                        <th>Produto</th>
                                        <th class="text-end" style="width:12%">Prev.</th>
                                        <th class="text-end" style="width:16%">Qtd. devolvida</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($itens ?? [] as $i)
                                        <tr>
                                            <td>{{ $i->sku }}</td>
                                            <td>{{ $i->produto }}</td>
                                            <td class="text-end">
                                                {{ number_format((float) ($i->qtd_prevista ?? 0), 0, ',', '.') }}
                                            </td>
                                            <td class="text-end">
                                                <input type="text" +
                                                    class="form-control form-control-sm text-end js-qtd-dev js-qtd-int"
                                                    + inputmode="numeric" pattern="\d*" +
                                                    data-item-id="{{ $i->id }}" placeholder="0" +
                                                    value="{{ number_format((float) ($i->qtd_devolvida ?? 0), 0, ',', '.') }}">
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Sem itens vinculados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <input type="hidden" name="retorno_itens_json" value="">
                    </div>

                    {{-- ===== Outros produtos utilizados (inline) ===== --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label m-0">Outros produtos utilizados</label>
                            <button type="button" class="btn btn-outline-primary btn-sm js-ret-add-prod">+
                                Adicionar</button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle" id="tblOutrosProdutos">
                                <thead>
                                    <tr>
                                        <th style="width:48%">Produto</th>
                                        <th style="width:14%">Unid.</th>
                                        <th style="width:18%" class="text-end">Qtd</th>
                                        <th style="width:12%" class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>

                        {{-- preenchido no submit via JS --}}
                        <input type="hidden" name="outros_itens_json" value="">
                        <div class="form-text">
                            Produtos buscados no Depósito do Lucian (Dep. 4 • Galpão 14 • Local 46).
                        </div>
                    </div>

                    {{-- Classificação --}}
                    <div class="mb-3">
                        <label class="form-label">Classificação</label>
                        <select name="classificacao" class="form-select" required>
                            <option value="">Selecione...</option>
                            <option value="ajuste">Ajuste</option>
                            <option value="substituicao">Substituição</option>
                            <option value="limpeza">Limpeza</option>
                            <option value="calibracao">Calibração</option>
                            <option value="visita">Visita</option>
                            <option value="diagnostico">Diagnóstico</option>
                            <option value="outros">Outros</option>
                        </select>
                    </div>

                    {{-- Descrição --}}
                    <div class="mb-3">
                        <label class="form-label">Descrição do retorno</label>
                        <textarea name="descricao" class="form-control" rows="3"
                            placeholder="Descreva o que foi feito, problemas encontrados, materiais retirados/devolvidos..." required></textarea>
                    </div>

                    <hr>

                    {{-- Texto livre de devolução (informativo) --}}
                    <div class="mb-3">
                        <label class="form-label">Devolução de itens não utilizados (informativo)</label>
                        <textarea name="devolucao_texto" class="form-control" rows="2"
                            placeholder="Liste aqui os itens não utilizados devolvidos ao estoque. (Opcional)"></textarea>
                    </div>

                    {{-- Anexos (imagens) --}}
                    <div class="mb-3">
                        <label class="form-label">Anexos (imagens)</label>
                        <input type="file" name="anexos[]" class="form-control" accept="image/*" multiple>
                        <div class="form-text">Opcional. Você pode anexar fotos (JPG/PNG) para evidência.</div>
                    </div>

                    {{-- Cobrança: apenas motivo --}}
                    <div class="mb-2 form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="ckCobranca"
                            name="gerar_cobranca">
                        <label class="form-check-label" for="ckCobranca">Gerar cobrança</label>
                    </div>

                    <div class="row g-3 align-items-end mb-3 d-none" id="blocoCobranca">
                        <div class="col-12 col-lg-6">
                            <label class="form-label">Motivo da cobrança</label>
                            <select class="form-select js-motivo-cobranca">
                                <option value="">Selecione...</option>
                                <option value="proposital">Item danificado propositalmente</option>
                                <option value="roubo">Item roubado</option>
                                <option value="trocado">Item trocado</option>
                                <option value="outros">Outros</option>
                            </select>
                            <div class="form-text">O motivo será concatenado na descrição.</div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <small class="me-auto text-muted">Para concluir a OS use o botão <strong>Finalizar</strong> na
                        tela.</small>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fechar</button>
                    <button type="submit" id="retorno_salvar" class="btn btn-primary"><span
                            class="me-1">💾</span> Salvar retorno</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ===== Modal: Revisão para Finalizar ===== --}}
<div class="modal fade" id="modalFinalizar" tabindex="-1" aria-labelledby="modalFinalizarLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <form id="formFinalizar" data-os-id="{{ $os->id }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalFinalizarLabel">
                        Revisar devoluções — OS #{{ $os->numero_os }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 mb-3">
                        Revise os itens devolvidos. Autorize ou negue cada entrada. Negativa exige observação.
                    </div>

                    <div id="rev_table_wrap">
                        <div class="text-center text-muted py-5" id="rev_loading">Carregando...</div>
                        <div class="table-responsive d-none" id="rev_table_box">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>SKU</th>
                                        <th>Produto</th>
                                        <th>Endereçamento</th>
                                        <th class="text-end">Qtd</th>
                                        <th style="width:180px">Decisão</th>
                                        <th style="width:28%">Observação (obrigatória se "Não")</th>
                                    </tr>
                                </thead>
                                <tbody id="rev_tbody"></tbody>
                            </table>
                        </div>
                        <div class="alert alert-secondary d-none" id="rev_empty">Não há devoluções pendentes para esta
                            OS.</div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="btnFinalizarConfirm" class="btn btn-success">
                        Concluir OS
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
    (function() {
        const $ = (sel, root = document) => root.querySelector(sel);
        const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

        const modal = $('#modalRetorno');
        if (!modal) return;

        // --- helpers ---
        const syncCobranca = () => {
            const ck = $('#ckCobranca', modal);
            const bloco = $('#blocoCobranca', modal);
            if (ck && bloco) bloco.classList.toggle('d-none', !ck.checked);
        };

        const parseBr3 = (s) => {
            const v = String(s || '').replace(/\./g, '').replace(',', '.');
            const n = parseFloat(v);
            return isFinite(n) ? n : 0;
        };
        const fmt3 = n => (isFinite(n) ? n : 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 3,
            maximumFractionDigits: 3
        });

        // ids fixos do “Lucian”
        const LUC_DEP = 4,
            LUC_GAL = 14,
            LUC_LOC = 46;

        // cria linha “outros produtos”
        const addLinhaOutroProduto = () => {
            const tb = $('#tblOutrosProdutos tbody', modal);
            if (!tb) return;
            const tr = document.createElement('tr');
            tr.innerHTML = `
      <td>
        <select class="form-select form-select-sm js-outro-prod"
                data-deposito-id="${LUC_DEP}"
                data-galpao-id="${LUC_GAL}"
                data-local-id="${LUC_LOC}"></select>
      </td>
      <td><input type="text" class="form-control form-control-sm js-outro-un" placeholder="UN"></td>
      <td class="text-end">
        <input type="text" class="form-control form-control-sm text-end js-outro-qtd" placeholder="0,000" value="1,000">
      </td>
      <td class="text-end">
        <button type="button" class="btn btn-outline-danger btn-sm js-outro-rem" aria-label="Remover">&times;</button>
      </td>
    `;
            tb.appendChild(tr);

            // tenta inicializar select2 se existir; se não, ignora
            try {
                if (window.jQuery && jQuery.fn && jQuery.fn.select2) {
                    jQuery(tr).find('.js-outro-prod').select2({
                        ajax: {
                            url: (window.SC_ROUTES?.manut?.sel2Prod) || '',
                            dataType: 'json',
                            delay: 250,
                            data: params => ({
                                q: params.term || '',
                                deposito_id: LUC_DEP,
                                galpao_id: LUC_GAL,
                                local_id: LUC_LOC
                            }),
                            processResults: d => ({
                                results: d?.results || d?.items || []
                            })
                        },
                        placeholder: 'Buscar produto...',
                        width: '100%',
                        allowClear: true,
                        theme: 'bootstrap-5'
                    }).on('select2:select', function(e) {
                        const un = e.params?.data?.unidade || 'UN';
                        this.closest('tr').querySelector('.js-outro-un').value = un;
                    });
                } else {
                    // fallback: ao mudar o select, setar UN
                    tr.querySelector('.js-outro-prod')?.addEventListener('change', function() {
                        const un = 'UN';
                        tr.querySelector('.js-outro-un').value = un;
                    });
                }
            } catch (_) {}
        };

        // --- eventos (delegação dentro do modal) ---
        // 1) checkbox cobrar
        modal.addEventListener('change', (ev) => {
            if (ev.target && ev.target.id === 'ckCobranca') syncCobranca();
        });

        // 2) mostrar estado correto ao abrir modal
        modal.addEventListener('shown.bs.modal', syncCobranca);
        // se o modal já estiver na tela (ex.: render direto), sincroniza já
        syncCobranca();

        // 3) botão + Adicionar
        modal.addEventListener('click', (ev) => {
            const addBtn = ev.target.closest('.js-ret-add-prod');
            if (addBtn) {
                ev.preventDefault();
                addLinhaOutroProduto();
                return;
            }

            const remBtn = ev.target.closest('.js-outro-rem');
            if (remBtn) {
                ev.preventDefault();
                const tr = remBtn.closest('tr');
                if (tr) tr.remove();
                return;
            }
        });

        // 4) formatação de qtd 3 casas
        modal.addEventListener('blur', (ev) => {
            const inp = ev.target.closest('.js-outro-qtd');
            if (!inp) return;
            const v = parseBr3(inp.value);
            inp.value = v ? fmt3(v) : '';
        }, true);

        // 5) form submit – garante salvar retorno_itens_json e concatenar motivo
        const form = $('#formRetorno', modal);
        if (form) {
            form.addEventListener('submit', (ev) => {
                // (não cancelo o submit: seu script atual cuida do fetch/AJAX)
                // só garanto que campos ocultos estejam prontos
                // a) concatena motivo
                const ck = $('#ckCobranca', modal);
                const sel = $('.js-motivo-cobranca', modal);
                if (ck?.checked && sel?.value) {
                    const desc = form.querySelector('textarea[name="descricao"]');
                    const txt = sel.options[sel.selectedIndex].text;
                    if (desc) {
                        desc.value = (desc.value?.trim() ? desc.value.trim() + ' | ' : '') +
                            'Motivo da cobrança: ' + txt;
                    }
                }

                // b) monta retorno_itens_json
                const map = {};
                $$('.js-qtd-dev', modal).forEach(inp => {
                    const id = inp.getAttribute('data-item-id');
                    const num = parseFloat(String(inp.value || '').replace(/\./g, '').replace(',',
                        '.'));
                    if (id && isFinite(num) && num > 0) map[id] = num;
                });
                const h1 = form.querySelector('input[name="retorno_itens_json"]');
                if (h1) h1.value = JSON.stringify(map);

                // c) monta outros_itens_json (seu AJAX usa isso)
                const extras = [];
                $$('#tblOutrosProdutos tbody tr', modal).forEach(tr => {
                    const prod = tr.querySelector('.js-outro-prod')?.value;
                    const un = (tr.querySelector('.js-outro-un')?.value || 'UN').trim();
                    const qtd = parseBr3(tr.querySelector('.js-outro-qtd')?.value);
                    if (prod && qtd > 0) {
                        extras.push({
                            produto_id: parseInt(prod, 10),
                            unidade: un || 'UN',
                            qtd: qtd,
                            origem_deposito_id: LUC_DEP,
                            origem_galpao_id: LUC_GAL,
                            origem_local_id: LUC_LOC
                        });
                    }
                });
                let h2 = form.querySelector('input[name="outros_itens_json"]');
                if (!h2) {
                    h2 = document.createElement('input');
                    h2.type = 'hidden';
                    h2.name = 'outros_itens_json';
                    form.appendChild(h2);
                }
                h2.value = extras.length ? JSON.stringify(extras) : '';
            });
        }
    })();
</script>


{{-- ===== CSS ===== --}}
<style>
    /* ===== Scroll interno nas modais de Retorno e Finalizar ===== */

    /* margem externa do “caixote” da modal */
    #modalRetorno,
    #modalFinalizar {
        --bs-modal-margin: 1.25rem;
    }

    /* a .modal-dialog ocupa a altura útil do viewport (considerando margens) */
    #modalRetorno .modal-dialog,
    #modalFinalizar .modal-dialog {
        display: flex;
        flex-direction: column;
        height: calc(100dvh - (var(--bs-modal-margin) * 2));
        max-height: calc(100dvh - (var(--bs-modal-margin) * 2));
        margin: var(--bs-modal-margin) auto;
        min-height: 0;
    }

    /* o conteúdo vira flex column; NÃO é ele que rola */
    #modalRetorno .modal-content,
    #modalFinalizar .modal-content {
        display: flex;
        flex-direction: column;
        max-height: 100%;
        min-height: 0;
        overflow: hidden;
        /* rolagem ficará no body */
    }

    /* Se por acaso a classe do BS ficar: neutraliza limitações */
    #modalRetorno .modal-dialog.modal-dialog-scrollable .modal-content,
    #modalFinalizar .modal-dialog.modal-dialog-scrollable .modal-content {
        max-height: 100% !important;
    }

    #modalRetorno .modal-dialog.modal-dialog-scrollable .modal-body,
    #modalFinalizar .modal-dialog.modal-dialog-scrollable .modal-body {
        max-height: none !important;
    }

    /* AQUI ocorre a rolagem interna */
    #modalRetorno .modal-body,
    #modalFinalizar .modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: scroll;
        /* chave da barra */
        -webkit-overflow-scrolling: touch;
    }

    /* Se quiser a barra sempre visível (mesmo sem overflow), troque por: overflow-y: scroll; */

    /* header/footer com fundo para não “vazar” conteúdo ao rolar */
    #modalRetorno .modal-header,
    #modalFinalizar .modal-header,
    #modalRetorno .modal-footer,
    #modalFinalizar .modal-footer {
        position: sticky;
        z-index: 2;
        background: var(--bs-body-bg, #fff);
    }

    #modalRetorno .modal-header,
    #modalFinalizar .modal-header {
        top: 0;
    }

    #modalRetorno .modal-footer,
    #modalFinalizar .modal-footer {
        bottom: 0;
    }

    /* margem menor em telas pequenas */
    @media (max-width:576px) {

        #modalRetorno,
        #modalFinalizar {
            --bs-modal-margin: .5rem;
        }
    }

    #modalRetorno .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: var(--bs-border-radius, .375rem);
        min-height: calc(1.8125rem + 2px);
        /* altura aprox. do .form-control-sm */
        display: flex;
        align-items: center;
    }

    #modalRetorno .select2-container--bootstrap-5 .select2-selection__rendered {
        padding-left: .5rem;
        /* aproxima do .form-select-sm */
    }

    #modalRetorno .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: var(--bs-primary, #0d6efd);
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .25);
    }

    /* estado inválido (se você aplicar .is-invalid no select original) */
    #modalRetorno .select2-container--bootstrap-5 .select2-selection.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 .25rem rgba(220, 53, 69, .25);
    }

    /* ===== (restante do seu CSS da OS abaixo, inalterado) ===== */
    .os-header {
        --os-sep-color: #000;
        --os-sep-thickness: 2px;
        padding: 18px 0 14px;
        margin-bottom: 22px;
        border-bottom: var(--os-sep-thickness) solid var(--bs-border-color, var(--os-sep-color));
    }

    .os-toolbar {
        padding-left: var(--bs-card-spacer-x, 1rem);
        padding-right: var(--bs-card-spacer-x, 1rem);
    }

    .os-header__topline {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 12px;
        margin-bottom: 4px;
        padding-left: var(--bs-card-spacer-x, 1rem);
        padding-right: var(--bs-card-spacer-x, 1rem);
    }

    .os-header__title {
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.15;
    }

    .os-header__num {
        font-weight: 800;
        margin-left: .35rem;
    }

    .os-header__date {
        font-size: 1rem;
        white-space: nowrap;
    }

    .os-header__subline {
        font-size: .9rem;
        color: #555;
        margin: 2px 0 10px;
        padding-left: var(--bs-card-spacer-x, 1rem);
        padding-right: var(--bs-card-spacer-x, 1rem);
        position: relative;
    }

    .os-header__subline::after {
        content: "";
        display: block;
        border-bottom: var(--os-sep-thickness) solid var(--bs-border-color, var(--os-sep-color));
        margin: 6px calc(var(--bs-card-spacer-x, 1rem) * -1) 0;
    }

    .os-header__body {
        display: grid;
        grid-template-columns: 150px 1fr auto;
        gap: 22px;
        align-items: center;
        padding-left: var(--bs-card-spacer-x, 1rem);
        padding-right: var(--bs-card-spacer-x, 1rem);
    }

    .os-header__logo img {
        max-height: 70px;
        max-width: 150px;
        object-fit: contain;
        border: 1px solid #eee;
        padding: 8px;
    }

    .os-header__company {
        font-weight: 700;
    }

    .os-header__addr {
        margin-top: 6px;
        line-height: 1.35;
    }

    .os-header__phone {
        font-weight: 700;
        white-space: nowrap;
    }

    @media (max-width:992px) {
        .os-header__body {
            grid-template-columns: 120px 1fr;
        }

        .os-header__phone {
            grid-column: 1 / -1;
            justify-self: end;
        }
    }

    @media print {
        .os-header {
            padding-top: 0;
            margin-top: 0;
        }

        .os-header__logo img {
            max-height: 60px;
        }

        .os-toolbar {
            padding-left: 0;
            padding-right: 0;
        }

        .os-header__subline {
            padding-left: 0;
            padding-right: 0;
        }

        .os-header__subline::after {
            margin-left: 0;
            margin-right: 0;
        }
    }
</style>
