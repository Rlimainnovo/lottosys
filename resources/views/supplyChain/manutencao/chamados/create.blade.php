<div class="container-fluid tp-page">

    {{-- PAGE HEADER --}}
    <x-sc-page-header title="Novo Chamado de Manutenção" subtitle="Abertura de chamado para suporte ou manutenção."
        icon="fa-screwdriver-wrench" sticky="true" skin="panel" :breadcrumbs="[
            ['label' => 'Início', 'href' => route('supplychain.novo.index')],
            ['label' => 'Supply Chain'],
            ['label' => 'Chamados de Manutenção', 'href' => route('sc.manut.chamados.index')],
            ['label' => 'Novo Chamado', 'active' => true],
        ]" />

    <form class="js-chamado-store" method="POST" action="{{ route('sc.manut.chamados.store') }}">
        @csrf

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">

                    {{-- ===== Linha 1: Nº Chamado / Data criação / Data exec. prevista / Executor ===== --}}
                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Nº Chamado</label>
                        <input type="text" class="form-control js-numero-chamado"
                            value="{{ $numero_preview ?? 'será gerado ao salvar' }}" readonly>
                        <small class="text-muted">Número preliminar — confirmado ao salvar.</small>
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Data de criação</label>
                        <input type="text" class="form-control" value="{{ now()->format('d/m/Y H:i') }}" readonly>
                        <input type="hidden" name="data_criacao" value="{{ now()->toDateTimeString() }}">
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Data exec. prevista</label>
                        <input type="date" class="form-control" name="data_exec_prevista"
                            value="{{ old('data_exec_prevista', now()->toDateString()) }}">
                        @error('data_exec_prevista')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-xl-3 col-md-6">
                        <label class="form-label">Executor (texto livre)</label>
                        <input type="text" class="form-control" name="executor_nome" maxlength="150"
                            placeholder="Nome do executor responsável" value="{{ old('executor_nome') }}">
                        <small class="text-muted">Será copiado para a OS.</small>
                    </div>

                    {{-- ===== Linha 2: Tipo do chamado / Precisa OS ===== --}}
                    <div class="col-xl-6 col-md-7">
                        <label class="form-label">Tipo do chamado</label>
                        <select class="form-select js-s2 js-ch-tipo" name="tipo"
                            data-placeholder="Selecione o tipo..." data-allow-clear="true" required>
                            <option></option>
                            <option value="suporte_remoto" {{ old('tipo') == 'suporte_remoto' ? 'selected' : '' }}>
                                Suporte
                                remoto</option>
                            <option value="manutencao_sem_pecas"
                                {{ old('tipo') == 'manutencao_sem_pecas' ? 'selected' : '' }}>Manutenção sem peças
                            </option>
                            <option value="manutencao_com_pecas"
                                {{ old('tipo', 'manutencao_com_pecas') == 'manutencao_com_pecas' ? 'selected' : '' }}>
                                Manutenção com peças</option>
                        </select>
                        @error('tipo')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Define se usará estoque (endereçamento e materiais).</small>
                    </div>

                    <div class="col-xl-6 col-md-5">
                        <label class="form-label d-block">Geração de OS</label>
                        <div class="form-check form-switch form-switch-lg d-flex align-items-center gap-2">
                            <input class="form-check-input js-ch-precisa-os" type="checkbox" name="precisa_os"
                                value="1" {{ old('precisa_os') ? 'checked' : '' }}>
                            <label class="form-check-label mb-0">Precisa gerar OS?</label>
                        </div>
                    </div>

                    {{-- ===== Linha 3: Operador / Local Operador / Equipamentos (multi) ===== --}}
                    <div class="col-md-4">
                        <label class="form-label">Operador</label>
                        <select class="form-select js-sel2-oper s2-one-line" name="operador_id"
                            data-placeholder="Buscar operador..."></select>
                        @error('operador_id')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Selecione quem solicitou/é responsável no cliente.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Local do Operador</label>
                        <select class="form-select js-sel2-local-oper" name="local_operador_id" disabled>
                            <option value="">Selecione o operador primeiro</option>
                        </select>
                        <small class="text-muted">Filtra os equipamentos disponíveis abaixo.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Equipamentos (multi)</label>
                        <select class="form-select js-sel2-equip" name="equipamentos[]" multiple disabled
                            data-placeholder="Selecione equipamentos..."></select>
                        <small class="text-muted">Selecione 1+ equipamentos deste local.</small>
                    </div>

                    {{-- ===== Linha 4: Endereçamento interno (só quando manutencao_com_pecas) ===== --}}
                    <div class="col-12"></div>
                    <div id="bloco-endereco" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Depósito</label>
                            <select class="form-select" name="deposito_id" id="deposito_id">
                                <option value="">Selecione...</option>
                                @foreach ($depositos ?? [] as $d)
                                    <option value="{{ $d->id }}"
                                        {{ old('deposito_id') == $d->id ? 'selected' : '' }}>{{ $d->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Galpão</label>
                            <select class="form-select" name="galpao_id" id="galpao_id"></select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Local</label>
                            <select class="form-select" name="local_id" id="local_id"></select>
                        </div>
                    </div>

                    {{-- ===== Linha 5: Observações ===== --}}
                    <div class="col-12">
                        <label class="form-label">Observações</label>
                        <textarea class="form-control" name="observacoes" rows="3"
                            placeholder="Descreva brevemente o problema, sintomas e contexto...">{{ old('observacoes') }}</textarea>
                    </div>

                </div>
            </div>
        </div>

        {{-- ===== Materiais Planejados (apenas para manutenção_com_pecas) ===== --}}
        <div id="bloco-materiais" class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Materiais planejados</h6>
                <button class="btn btn-sm btn-outline-primary js-add-material" type="button">
                    <i class="fa fa-plus"></i> Adicionar
                </button>
            </div>
            <div class="card-body table-responsive">
                <table class="table table-sm align-middle table-compact js-grid-materiais mb-0 w-100">
                    <colgroup>
                        <col style="width:50%">
                        <col style="width:20%">
                        <col style="width:20%">
                        <col style="width:10%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Produto</th>
                            <th>Unidade</th>
                            <th>Qtd</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>

        {{-- AÇÕES --}}
        <div class="card-footer text-end">
            <a href="{{ route('sc.manut.chamados.index') }}" class="btn btn-light">
                <i class="fa fa-arrow-left"></i> Cancelar
            </a>
            <button class="btn btn-primary" id="Salvar_Chamado" type="submit">
                <i class="fa fa-save"></i> Salvar Chamado
            </button>
        </div>
    </form>
</div>

{{-- ===== Styles ===== --}}
<style>
    .tp-page .table-compact>:not(caption)>*>* {
        padding-top: .45rem;
        padding-bottom: .45rem
    }

    /* Select2 base */
    .select2-container {
        max-width: 100%
    }

    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--bs-border-color, #dee2e6);
        background-color: var(--bs-body-bg, #fff);
        border-radius: .375rem;
        min-height: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        padding-top: .25rem;
        padding-bottom: .25rem;
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection {
        border-color: var(--bs-primary, #0d6efd);
        box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .25);
    }

    .select2-container--bootstrap-5 .select2-selection.is-invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 .25rem rgba(220, 53, 69, .25);
    }

    .select2-container--bootstrap-5 .select2-selection__rendered {
        line-height: 1.25rem;
        padding-right: 2.25rem
    }

    .select2-container--bootstrap-5 .select2-selection__arrow {
        height: 100%
    }

    .select2-container--bootstrap-5 .select2-selection__clear {
        margin-right: .25rem
    }

    /* Operador: não quebrar linha + reticências */
    .s2-one-line+.select2 .select2-selection__rendered {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    /* Switch “Precisa gerar OS?” maior/alinhado */
    .form-switch.form-switch-lg .form-check-input {
        width: 3.2rem;
        height: 1.8rem;
        background-size: 1.2rem 1.2rem
    }

    .form-switch.form-switch-lg .form-check-input:checked {
        background-position: right center
    }

    .form-switch.form-switch-lg {
        padding-top: .35rem
    }

    .form-switch.form-switch-lg .form-check-label {
        font-weight: 500
    }

    /* Grid Materiais: altura amigável */
    .js-grid-materiais .form-control,
    .js-grid-materiais .select2-container--bootstrap-5 .select2-selection {
        height: calc(2rem + 2px);
        min-height: calc(2rem + 2px);
        display: flex;
        align-items: center;
    }

    /* Select múltiplo (equipamentos) mais confortável */
    .select2-container--bootstrap-5 .select2-selection--multiple {
        min-height: 84px;
        padding-top: .25rem;
        padding-bottom: .25rem
    }


</style>


<script>
    (function() {
        const $ = window.jQuery;

        // refs
        const tipoSel = () => document.querySelector('.js-ch-tipo');
        const blocoEnd = () => document.getElementById('bloco-endereco');
        const blocoMat = () => document.getElementById('bloco-materiais');

        const addBtn = () => blocoMat()?.querySelector('.js-add-material');

        const setEnabled = (wrap, enabled) => {
            if (!wrap) return;
            wrap.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = !enabled;
            });
        };
        const clearMateriais = () => {
            const tb = blocoMat()?.querySelector('tbody');
            if (tb) tb.innerHTML = '';
        };

        const getTipoValue = () => {
            const el = tipoSel();
            if (!el) return '';
            // se tiver jQuery + select2, usa .val() do jQuery
            if ($ && $(el).data('select2')) return String($(el).val() || '').toLowerCase();
            return String(el.value || '').toLowerCase();
        };

        const applyTipoUI = () => {
            const tipo = getTipoValue();
            const usa = (tipo === 'manutencao_com_pecas');

            // Endereçamento (row -> flex)
            toggleDisplay(blocoEnd(), usa, 'flex');
            // Materiais (card -> block)
            toggleDisplay(blocoMat(), usa, 'block');

            setEnabled(blocoEnd(), usa);
            setEnabled(blocoMat(), usa);
            if (addBtn()) addBtn().disabled = !usa;

            if (!usa) clearMateriais();
        };

        // ===== Bind robusto de eventos =====
        document.addEventListener('change', (ev) => {
            if (ev.target && ev.target.classList && ev.target.classList.contains('js-ch-tipo')) {
                applyTipoUI();
            }
        });

        // Se jQuery existir, amarremos também os eventos do Select2 via delegação
        if ($) {
            $(document)
                .off('select2:select.manutTipo select2:clear.manutTipo', '.js-ch-tipo')
                .on('select2:select.manutTipo select2:clear.manutTipo', '.js-ch-tipo', function() {
                    applyTipoUI();
                });

            // Se o Select2 for inicializado depois, garantimos a atualização:
            $(document).on('select2:opening.manutTipo select2:closing.manutTipo', '.js-ch-tipo', function() {
                // um pequeno debounce para casos em que o valor muda no fechamento
                setTimeout(applyTipoUI, 0);
            });
        }

        // ===== Inicialização segura =====
        document.addEventListener('DOMContentLoaded', () => {
            // 1) primeira aplicação
            applyTipoUI();

            // 2) fallback: se o Select2 for aplicado depois, re-aplicamos por alguns ciclos
            let tries = 0;
            const tick = setInterval(() => {
                applyTipoUI();
                if (++tries >= 10) clearInterval(tick); // ~3s (se 300ms no setInterval abaixo)
            }, 300);
        });
    })();
</script>
