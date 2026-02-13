<div class="container-fluid tp-page">

    {{-- PAGE HEADER --}}
    <div class="page-header mb-3">
        <div class="page-header__inner d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div class="d-flex align-items-center gap-3">
                <div class="ph-icon d-none d-sm-inline-flex me-2">
                    <i class="bi bi-wrench-adjustable"></i>
                </div>
                <div>
                    <h1 class="page-title mb-0">Chamados de Manutenção</h1>
                    <div class="page-subtitle text-muted small">Abertura e acompanhamento de chamados.</div>
                </div>
            </div>

            <nav aria-label="breadcrumb" class="ms-auto">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none">Início</a></li>
                    <li class="breadcrumb-item">Supply Chain</li>
                    <li class="breadcrumb-item active" aria-current="page">Manutenção — Chamados</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- FILTRO --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2 filter-row">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label">Buscar Equipamento</label>
                    <select class="form-select js-sel2-equip" id="f_equipamento"
                        data-placeholder="Tag / descrição"></select>
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label">Data Prevista (início)</label>
                    <input type="date" class="form-control form-control-sm" id="f_dt_ini">
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label">Data Prevista (fim)</label>
                    <input type="date" class="form-control form-control-sm" id="f_dt_fim">
                </div>

                <div class="col-lg-2 col-md-3">
                    <label class="form-label">Status</label>
                    <select id="f_status" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="aberto">Aberto</option>
                        <option value="convertido">Convertido</option>
                        <option value="cancelado">Cancelado</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 d-flex align-items-end justify-content-end gap-2">
                    <button id="btn_filtrar_chamados" class="btn btn-primary btn-ml px-3">Filtrar</button>
                    <a href="#" class="btn btn-success btn-ml px-3 js-chamado-novo">
                        <i class="fa fa-plus me-1"></i>Novo Chamado
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- LISTA --}}
    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-sm table-striped align-middle table-compact js-dt w-100" id="tbl_chamados">
                <thead class="table-light">
                    <tr>
                        <th style="width:80px">#</th>
                        <th style="min-width:150px">Nº Chamado</th>
                        <th>Operador</th>
                        <th style="min-width:260px">Equipamento / Local</th>
                        <th style="width:130px">Prevista</th>
                        <th style="width:120px">Status</th>
                        <th class="text-end" style="width:200px">Ações</th>
                    </tr>
                </thead>

                {{-- Importante: NÃO renderizar linha com colspan quando estiver vazio (Opção A) --}}
                <tbody>
                    @forelse(($rows ?? $chamados) ?? [] as $c)
                        <tr>
                            <td>{{ $c->id }}</td>

                            <td class="fw-semibold">
                                {{ $c->numero_chamado ?? 'CH-' . $c->id }}
                            </td>

                            {{-- Operador (API) --}}
                            <td>
                                {{ $c->operador_api_nome ?? '#' . ($c->operador_id ?? '-') }}
                                @if (!empty($c->operador_api_email))
                                    <small class="text-muted d-block">{{ $c->operador_api_email }}</small>
                                @endif
                            </td>

                            {{-- Equipamentos + Local do operador --}}
                            <td>
                                {{ $c->equipamentos_txt ?? '—' }}<br>
                                <small class="text-muted">
                                    {{ $c->operador_local_api_nome ?? ($c->operador_local_nome ?? '—') }}
                                </small>
                            </td>

                            {{-- Data prevista --}}
                            <td>
                                @if (!empty($c->data_exec_prevista))
                                    {{ \Carbon\Carbon::parse($c->data_exec_prevista)->format('d/m/Y') }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td>
                                @php $map = ['aberto'=>'warning','convertido'=>'info','cancelado'=>'secondary']; @endphp
                                <span class="badge bg-{{ $map[$c->status] ?? 'light' }}">
                                    {{ strtoupper($c->status ?? '-') }}
                                </span>
                            </td>

                            <td class="text-end" style="width:200px">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('sc.manut.chamados.show', $c->id) }}"
                                       class="btn btn-outline-secondary">
                                        <i class="fa fa-eye"></i> Ver
                                    </a>

                                    @if (($c->status ?? 'aberto') === 'aberto')
                                        @if (Route::has('sc.manut.chamados.edit'))
                                            <a href="{{ route('sc.manut.chamados.edit', $c->id) }}"
                                               class="btn btn-outline-primary">
                                                <i class="fa fa-pen"></i> Editar
                                            </a>
                                        @endif

                                        <button class="btn btn-outline-success js-gerar-os"
                                                data-id="{{ $c->id }}">
                                            <i class="fa fa-gears"></i> Gerar OS
                                        </button>

                                        <button class="btn btn-outline-danger js-cancelar-chamado"
                                                data-id="{{ $c->id }}">
                                            <i class="fa fa-ban"></i> Cancelar
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        {{-- vazio de propósito: DataTables mostrará a mensagem via language.emptyTable --}}
                    @endforelse
                </tbody>

            </table>
        </div>
    </div>

</div>

<style>
    /* reaproveita visual do header da página de transferências */
    .tp-page .page-header {
        --ph-accent: #0094b5;
        background: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
        border: 1px solid #ecf3fa;
        border-radius: 12px;
        padding: 16px 20px 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, .03)
    }

    .tp-page .page-title {
        font-size: clamp(1.25rem, 1rem + 1vw, 1.65rem);
        font-weight: 800
    }

    .tp-page .table-compact>:not(caption)>*>* {
        padding-top: .45rem;
        padding-bottom: .45rem
    }

    .tp-page #tbl_chamados thead th {
        background-color: rgba(0, 148, 181, .12);
        border-color: rgba(0, 148, 181, .3)
    }
</style>
