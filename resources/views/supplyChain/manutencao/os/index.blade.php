<div class="container-fluid tp-page">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-wrench-adjustable"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Ordens de Serviço</h1>
                    <div class="page-subtitle text-muted small">Acompanhamento de OS gerados através de uma solicitação
                        de Chamados.</div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none">Início</a></li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Manutenção — OS</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table id="tblOS" class="table table-striped align-middle w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nº OS</th>
                        <th>Chamado</th>
                        <th>Executor</th>
                        <th>Prevista</th>
                        <th>Execução</th>
                        <th>Operador</th>
                        <th>Itens</th>
                        <th>Status</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($ordens ?? []) as $o)
                        @php
                            $status = $o->status ?? '';
                            $statusCls = match ($status) {
                                'pendente' => 'bs-pendente',
                                'em_execucao' => 'bs-execucao',
                                'qa' => 'bs-qa',
                                'concluida' => 'bs-concluida',
                                'cancelada' => 'bs-cancelada',
                                default => 'bs-cancelada',
                            };
                            $osNo = $o->numero_os ?? 'OS-' . $o->id;

                            // Data prevista com semáforo
                            $prevTxt = '—';
                            $prevCls = 'bd-indef';
                            $isAndamento = in_array($o->status ?? '', ['pendente', 'em_execucao', 'qa']);
                            if (!empty($o->data_prevista)) {
                                $dPrev = \Carbon\Carbon::parse($o->data_prevista)->startOfDay();
                                $hoje = now()->startOfDay();
                                $prevTxt = $dPrev->format('d/m/Y');

                                if ($isAndamento) {
                                    if ($dPrev->lt($hoje)) {
                                        $prevCls = 'bd-atrasada';
                                    } elseif ($dPrev->equalTo($hoje)) {
                                        $prevCls = 'bd-hoje';
                                    } else {
                                        $prevCls = 'bd-futura';
                                    }
                                }
                            }
                        @endphp
                        <tr>
                            <td>{{ $o->id }}</td>
                            <td>
                                <a href="#" class="link-primary js-os-open" data-id="{{ $o->id }}"
                                    data-os="{{ $osNo }}">
                                    {{ $osNo }}
                                </a>
                            </td>
                            <td>{{ $o->numero_chamado ?? '-' }}</td>
                            <td>{{ $o->executor_nome ?? '-' }}</td>
                            <td><span
                                    class="badge rounded-pill badge-date {{ $prevCls }}">{{ $prevTxt }}</span>
                            </td>
                            <td>{{ $o->data_execucao ? \Carbon\Carbon::parse($o->data_execucao)->format('d/m/Y') : '—' }}
                            </td>
                            <td>
                                {{ $o->operador_nome_api ?: ($o->operador_id ? '#' . $o->operador_id : '—') }}
                            </td>
                            <td>{{ $o->itens ?? ($o->itens_count ?? 0) }}</td>
                            <td><span
                                    class="badge rounded-pill badge-status {{ $statusCls }}">{{ strtoupper($status) }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm flex-nowrap">
                                    <a href="#" class="btn btn-outline-secondary js-os-open"
                                        data-id="{{ $o->id }}" data-os="{{ $osNo }}"
                                        title="Visualizar">
                                        <i class="fa fa-eye" aria-hidden="true"></i>
                                    </a>

                                    @if ($status === 'pendente')
                                        <button class="btn btn-outline-primary js-os-iniciar"
                                            data-id="{{ $o->id }}"
                                            data-os="{{ $osNo }}">Iniciar</button>
                                    @endif

                                    @if ($status === 'em_execucao')
                                        <button class="btn btn-outline-info js-os-qa" data-id="{{ $o->id }}"
                                            data-os="{{ $osNo }}">QA</button>
                                    @endif

                                    @if (in_array($status, ['em_execucao', 'qa']))
                                        <button class="btn btn-outline-success js-os-finalizar"
                                            data-id="{{ $o->id }}"
                                            data-os="{{ $osNo }}">Finalizar</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted">Nenhuma OS encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Onde o SHOW é renderizado pelo JS --}}
<div id="retorno_os" class="mt-3"></div>

<style>
    /* evita quebra dos botões de ação */
    #tblOS .btn-group .btn {
        white-space: nowrap;
    }

    /* badges */
    .badge-status,
    .badge-date {
        font-weight: 600;
        letter-spacing: .02em;
        padding: .35rem .55rem;
    }

    .bs-pendente {
        background: #ffc107;
        color: #1f1f1f;
    }

    .bs-execucao {
        background: #0d6efd;
        color: #fff;
    }

    .bs-qa {
        background: #0dcaf0;
        color: #0b2a2e;
    }

    .bs-concluida {
        background: #198754;
        color: #fff;
    }

    .bs-cancelada {
        background: #6c757d;
        color: #fff;
    }

    .bd-atrasada {
        background: #dc3545;
        color: #fff;
    }

    .bd-hoje {
        background: #ffc107;
        color: #1f1f1f;
    }

    .bd-futura {
        background: #198754;
        color: #fff;
    }

    .bd-indef {
        background: #adb5bd;
        color: #212529;
    }
</style>
