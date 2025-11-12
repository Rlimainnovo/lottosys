{{-- resources/views/supplychain/manutencao/chamados/index.blade.php --}}
<div class="sc-page sc-page--forn">
    <div class="col-sm-12">
        <div class="container-fluid product-report-wrapper">

            {{-- PAGE HEADER --}}
            <x-sc-page-header title="Chamados de Manutenção" subtitle="Abertura e acompanhamento de chamados."
                icon="fa-solid fa-screwdriver-wrench" sticky="true" skin="panel" :breadcrumbs="[
                    ['label' => 'Início', 'href' => route('supplychain.novo.index')],
                    ['label' => 'Supply Chain'],
                    ['label' => 'Manutenção — Chamados', 'active' => true],
                ]" />

            {{-- FILTRO (sem buscar equipamento) --}}
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row g-2 align-items-end filter-row">
                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="form-label">Data Prevista (início)</label>
                            <div class="input-group">
                                <input type="date" class="form-control form-control-sm" id="f_dt_ini">
                                <span class="input-group-text"><i class="fa-regular fa-calendar"></i></span>
                            </div>
                        </div>

                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="form-label">Data Prevista (fim)</label>
                            <div class="input-group">
                                <input type="date" class="form-control form-control-sm" id="f_dt_fim">
                                <span class="input-group-text"><i class="fa-regular fa-calendar"></i></span>
                            </div>
                        </div>

                        <div class="col-12 col-md-4 col-lg-3">
                            <label class="form-label">Status</label>
                            <select id="f_status" class="form-select form-select-sm">
                                <option value="">Todos</option>
                                <option value="aberto">Aberto</option>
                                <option value="em_execucao">Em execução</option>
                                <option value="qa">QA</option>
                                <option value="finalizado">Finalizado</option>
                                <option value="convertido">Convertido</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>

                        {{-- AÇÕES (à direita) --}}
                        <div class="col-12 col-lg-3 ms-lg-auto text-lg-end">
                            <div class="d-flex gap-2 justify-content-start justify-content-lg-end">
                                <button id="btn_filtrar_chamados" class="btn btn-primary">
                                    <i class="fa-solid fa-filter me-1"></i> Filtrar
                                </button>
                                <a href="#" class="btn btn-success btn-ml px-3 js-chamado-novo">
                                    <i class="fa fa-plus me-1"></i>Novo Chamado
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- LISTA --}}
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body">
                            <div class="product-report">
                                <div class="recent-table table-responsive custom-scrollbar">
                                    <table class="table js-dt align-middle" id="tbl_chamados"
                                        data-title="Relatório de Chamados">
                                        <thead>
                                            <tr>
                                                <th class="text-start" style="width:80px">#</th>
                                                <th class="text-start" style="min-width:150px">Nº Chamado</th>
                                                <th class="text-start">Operador</th>
                                                <th class="text-start" style="min-width:260px">Equipamento / Local</th>
                                                <th class="text-start" style="width:130px">Prevista</th>
                                                <th class="text-start" style="width:110px">Tipo</th>
                                                <th class="text-start" style="width:120px">Status</th>
                                                <th class="text-start no-export" style="width:260px">Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse(($rows ?? $chamados) ?? [] as $c)
                                                @php
                                                    $st = $c->status ?? 'aberto';
                                                    $tipo = $c->tipo ?? 'remoto';
                                                    $dtPrev = $c->data_exec_prevista
                                                        ? \Carbon\Carbon::parse($c->data_exec_prevista)->format('Y-m-d')
                                                        : '';
                                                    $equipTxt = trim((string) ($c->equipamentos_txt ?? ''));
                                                @endphp
                                                <tr data-status="{{ $st }}" data-tipo="{{ $tipo }}"
                                                    data-prevista="{{ $dtPrev }}"
                                                    data-equip="{{ Str::lower($equipTxt) }}">
                                                    <td>{{ $c->id }}</td>
                                                    <td class="fw-semibold">{{ $c->numero_chamado ?? 'CH-' . $c->id }}
                                                    </td>
                                                    <td>
                                                        {{ $c->operador_api_nome ?? '#' . ($c->operador_id ?? '-') }}
                                                        @if (!empty($c->operador_api_email))
                                                            <small
                                                                class="text-muted d-block">{{ $c->operador_api_email }}</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        {{ $equipTxt !== '' ? $equipTxt : '—' }}<br>
                                                        <small
                                                            class="text-muted">{{ $c->operador_local_api_nome ?? ($c->operador_local_nome ?? '—') }}</small>
                                                    </td>
                                                    <td>
                                                        @if (!empty($c->data_exec_prevista))
                                                            {{ \Carbon\Carbon::parse($c->data_exec_prevista)->format('d/m/Y') }}
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @php $tipoMap = ['remoto'=>'Suporte remoto','sem_peca'=>'Sem peças','com_peca'=>'Com peças']; @endphp
                                                        <span
                                                            class="badge bg-light text-dark border">{{ $tipoMap[$tipo] ?? '—' }}</span>
                                                    </td>
                                                    <td>
                                                        @php
                                                            $map = [
                                                                'aberto' => 'warning',
                                                                'em_execucao' => 'primary',
                                                                'qa' => 'info',
                                                                'finalizado' => 'success',
                                                                'convertido' => 'secondary',
                                                                'cancelado' => 'secondary',
                                                            ];
                                                        @endphp
                                                        <span
                                                            class="badge bg-{{ $map[$st] ?? 'light' }}">{{ strtoupper($st) }}</span>
                                                    </td>
                                                    <td class="text-end">
                                                        <div class="btn-group btn-group-sm flex-wrap gap-1">
                                                            <a href="{{ route('sc.manut.chamados.show', $c->id) }}"
                                                                class="btn btn-outline-secondary js-load">
                                                                <i class="fa-regular fa-eye"></i> Ver
                                                            </a>

                                                            @php
                                                                $st = $c->status ?? 'aberto';
                                                                $precisa = (int) ($c->precisa_os ?? 0) === 1; // vem do banco
                                                                $temOS = (int) ($c->os_count ?? 0) > 0; // vem da subconsulta
                                                                $podeGerarOS = $precisa && !$temOS && $st === 'aberto';
                                                            @endphp

                                                            @if ($st === 'aberto')
                                                                @if ($podeGerarOS)
                                                                    <button class="btn btn-outline-success js-gerar-os"
                                                                        data-id="{{ $c->id }}">
                                                                        <i class="fa-solid fa-gears"></i> Gerar OS
                                                                    </button>
                                                                @else
                                                                    <button
                                                                        class="btn btn-outline-primary js-chamado-iniciar"
                                                                        data-id="{{ $c->id }}">
                                                                        <i class="fa-solid fa-play"></i> Iniciar
                                                                    </button>
                                                                @endif
                                                            @elseif ($st === 'em_execucao')
                                                                <button class="btn btn-outline-info js-chamado-qa"
                                                                    data-id="{{ $c->id }}">
                                                                    <i class="fa-solid fa-clipboard-check"></i> QA
                                                                </button>
                                                            @elseif ($st === 'qa')
                                                                <button
                                                                    class="btn btn-outline-success js-chamado-finalizar"
                                                                    data-id="{{ $c->id }}">
                                                                    <i class="fa-solid fa-check"></i> Finalizar
                                                                </button>
                                                            @endif

                                                            @if (in_array($st, ['aberto', 'em_execucao']))
                                                                <button
                                                                    class="btn btn-outline-danger js-cancelar-chamado"
                                                                    data-id="{{ $c->id }}">
                                                                    <i class="fa-solid fa-ban"></i> Cancelar
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                {{-- vazio --}}
                                            @endforelse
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

<style>
    .sc-page {
        --sc-accent: #0094B5;
        --sc-accent-12: rgba(0, 148, 181, .12);
        --sc-accent-30: rgba(0, 148, 181, .30);
        --sc-text: #212529;
    }

    /* Cabeçalho da tabela */
    #tbl_chamados thead th {
        background-color: var(--sc-accent-12) !important;
        border-color: var(--sc-accent-30) !important;
        color: var(--sc-text) !important;
        font-weight: 700;
    }

    /* Cartão dos filtros mais compacto */
    .page-body .card.mb-3 .card-body {
        padding: .9rem 1rem !important;
    }

    .filter-row .form-label {
        margin-bottom: .25rem !important;
        color: #334155;
    }

    .filter-row .input-group-text {
        background: #fff;
    }

    .filter-row .btn {
        border-radius: .6rem;
    }

    /* Melhora distribuição em telas menores */
    @media (max-width: 991.98px) {
        .filter-row>[class*="col-"] {
            margin-bottom: .25rem;
        }
    }
</style>

<script>
    (function() {
        const $ = window.jQuery;
        const tblId = '#tbl_chamados';

        async function loadIntoContent(url, push = true) {
            const cont = document.querySelector('#sc-content');
            if (!cont) {
                window.location.href = url;
                return;
            }
            cont.innerHTML =
                '<div class="text-center p-5"><div class="spinner-border"></div><p class="mt-2">Carregando…</p></div>';
            try {
                const r = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const html = await r.text();
                cont.innerHTML = html;
                if (push) history.pushState({
                    ajax: true
                }, '', url);
            } catch (e) {
                cont.innerHTML = '<div class="alert alert-danger">Falha ao carregar o conteúdo.</div>';
            }
        }

        document.addEventListener('click', function(ev) {
            const a = ev.target.closest('a.js-load');
            if (!a) return;
            ev.preventDefault();
            const href = a.getAttribute('href') || '#';
            if (href && href !== '#') loadIntoContent(href, true);
        });

        function initDT() {
            if (!window.jQuery || !$.fn.DataTable) return;
            const $t = $(tblId);
            if ($.fn.dataTable.isDataTable($t)) return;

            const domNoTop = "t<'row mt-2'<'col-md-5'i><'col-md-7'p>>";
            const dtOpts = {
                pageLength: 25,
                order: [
                    [0, 'desc']
                ],
                responsive: true,
                autoWidth: false,
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json'
                },
                dom: domNoTop,
                columnDefs: [{
                    targets: 'no-export',
                    orderable: false,
                    searchable: false
                }]
            };
            $t.DataTable(dtOpts);
        }

        function applyFilters() {
            const table = $.fn.DataTable.isDataTable(tblId) ? $(tblId).DataTable() : null;
            const status = ($('#f_status').val() || '').toLowerCase();
            const ini = $('#f_dt_ini').val() || '';
            const fim = $('#f_dt_fim').val() || '';

            document.querySelectorAll(`${tblId} tbody tr`).forEach(tr => {
                const trStatus = (tr.getAttribute('data-status') || '').toLowerCase();
                const trPrev = (tr.getAttribute('data-prevista') || '');

                let show = true;
                if (status && trStatus !== status) show = false;
                if (ini && trPrev && trPrev < ini) show = false;
                if (fim && trPrev && trPrev > fim) show = false;

                tr.style.display = show ? '' : 'none';
            });

            if (table) table.draw(false);
        }

        async function postJson(url, body = {}) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const r = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token || ''
                },
                body: JSON.stringify(body || {})
            });
            const ct = r.headers.get('content-type') || '';
            return ct.includes('application/json') ? r.json() : {
                ok: r.ok
            };
        }

        function bindActions() {
            const $root = $(document);

            // Iniciar
            $root.on('click', '.js-chamado-iniciar', async function() {
                const id = this.dataset.id;
                const url = "{{ route('sc.manut.chamados.iniciar', ':id') }}".replace(':id', id);
                const res = await postJson(url);
                if (res?.ok) refreshRow(id, 'em_execucao');
                else alert(res?.message || 'Falha ao iniciar.');
            });

            // QA
            $root.on('click', '.js-chamado-qa', async function() {
                const id = this.dataset.id;
                const url = "{{ route('sc.manut.chamados.qa', ':id') }}".replace(':id', id);
                const res = await postJson(url);
                if (res?.ok) refreshRow(id, 'qa');
                else alert(res?.message || 'Falha ao enviar para QA.');
            });

            // Finalizar
            $root.on('click', '.js-chamado-finalizar', async function() {
                const id = this.dataset.id;
                const url = "{{ route('sc.manut.chamados.finalizar', ':id') }}".replace(':id', id);
                const res = await postJson(url);
                if (res?.ok) refreshRow(id, 'finalizado');
                else alert(res?.message || 'Falha ao finalizar.');
            });

            // Cancelar
            $root.on('click', '.js-cancelar-chamado', async function() {
                const id = this.dataset.id;
                if (!confirm('Confirma cancelar este chamado?')) return;
                const url = "{{ route('sc.manut.chamados.cancelar', ':id') }}".replace(':id', id);
                const res = await postJson(url);
                if (res) refreshRow(id, 'cancelado');
                else alert('Falha ao cancelar.');
            });

            // Gerar OS
            $root.on('click', '.js-gerar-os', async function() {
                const id = this.dataset.id;
                const url = "{{ route('sc.manut.chamados.gerarOS', ':id') }}".replace(':id', id);
                const res = await postJson(url);
                if (res?.ok) {
                    if (res.os_id) {
                        const osUrl = "{{ route('sc.manut.os.show', ':id') }}".replace(':id', res
                            .os_id);
                        loadIntoContent(osUrl, true);
                    } else {
                        alert(res.message || 'OS gerada.');
                    }
                } else {
                    alert(res?.message || 'Falha ao gerar OS.');
                }
            });
        }

        function refreshRow(id, novoStatus) {
            document.querySelectorAll(`${tblId} tbody tr`).forEach(row => {
                const first = row.querySelector('td');
                if (first && first.textContent.trim() === String(id)) {
                    row.setAttribute('data-status', novoStatus);
                    const badge = row.querySelector('td:nth-child(7) .badge');
                    if (badge) {
                        badge.textContent = novoStatus.toUpperCase();
                        const map = {
                            aberto: 'warning',
                            em_execucao: 'primary',
                            qa: 'info',
                            finalizado: 'success',
                            convertido: 'secondary',
                            cancelado: 'secondary'
                        };
                        badge.className = 'badge bg-' + (map[novoStatus] || 'light');
                    }
                }
            });
            applyFilters();
        }

        // Init
        document.addEventListener('DOMContentLoaded', function() {
            initDT();
            bindActions();
            applyFilters();

            // eventos
            $('#btn_filtrar_chamados').on('click', applyFilters);
            $('#f_status, #f_dt_ini, #f_dt_fim').on('change', applyFilters);
        });
    })();
</script>
