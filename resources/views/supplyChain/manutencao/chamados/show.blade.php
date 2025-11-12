{{-- HEADER --}}
<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="d-flex align-items-center gap-2 flex-wrap">
    <h5 class="mb-0">Chamado #{{ $chamado->numero_chamado }}</h5>

    @php
      $tipoMap = [
        'suporte_remoto'       => 'Suporte Remoto',
        'manutencao_sem_pecas' => 'Manutenção sem Peças',
        'manutencao_com_pecas' => 'Manutenção com Peças',
      ];
      $statusColor = [
        'aberto'      => 'warning',
        'em_execucao' => 'primary',
        'qa'          => 'info',
        'finalizado'  => 'success',
        'convertido'  => 'secondary',
        'cancelado'   => 'secondary',
      ];
      $st = $chamado->status ?? 'aberto';
      $tp = $chamado->tipo   ?? 'suporte_remoto';
    @endphp

    <span class="badge bg-light text-dark border">{{ $tipoMap[$tp] ?? '—' }}</span>
    <span class="badge bg-{{ $statusColor[$st] ?? 'secondary' }}">{{ strtoupper($st) }}</span>
  </div>

  <a href="#" class="btn btn-outline-secondary" onclick="MANUT?.loadChamadosIndex(); return false;">
    <i class="fa fa-arrow-left" aria-hidden="true"></i> Voltar
  </a>
</div>

{{-- DETALHES --}}
<div class="card mb-3">
  <div class="card-body row g-3">
    <div class="col-md-3">
      <strong>Operador:</strong><br>
      {{ $chamado->operador?->name ?? ('#' . $chamado->operador_id) }}
      @if (!empty($chamado->operador_api_email))
        <small class="text-muted d-block">{{ $chamado->operador_api_email }}</small>
      @endif
    </div>

    <div class="col-md-3">
      <strong>Local do Operador:</strong><br>
      {{ $chamado->operador_local_api_nome ?? ($chamado->operador_local_nome ?? '-') }}
    </div>

    <div class="col-md-3">
      <strong>Prevista:</strong><br>
      @if (!empty($chamado->data_exec_prevista))
        {{ \Carbon\Carbon::parse($chamado->data_exec_prevista)->format('d/m/Y') }}
      @else
        <span class="text-muted">—</span>
      @endif
    </div>

    <div class="col-md-3">
      <strong>Equipamentos:</strong><br>
      {{ $chamado->equipamentos_txt
          ?? ($chamado->equipamento_nome
              ?? ($chamado->equipamento_id ? 'Máquina #' . $chamado->equipamento_id : '-')) }}
    </div>

    <div class="col-12">
      <strong>Observações:</strong><br>
      {{ $chamado->observacoes ?? '-' }}
    </div>
  </div>
</div>

{{-- OS VINCULADAS (se houver) --}}
@if (!empty($ordens) && $ordens->count())
  <div class="card mb-3">
    <div class="card-body table-responsive">
      <h6 class="mb-3">OS vinculadas</h6>
      <table class="table table-striped table-sm" id="tbl_os_vinc">
        <thead>
          <tr>
            <th>#</th>
            <th>Nº OS</th>
            <th>Status</th>
            <th class="text-nowrap">Ações</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($ordens as $o)
            @php
              $ost = $o->status ?? 'pendente';
              $osColor = [
                'pendente'    => 'warning',
                'em_execucao' => 'primary',
                'qa'          => 'info',
                'finalizado'  => 'success',
                'cancelado'   => 'secondary',
              ][$ost] ?? 'secondary';
            @endphp
            <tr>
              <td>{{ $o->id }}</td>
              <td class="fw-semibold">{{ $o->numero_os ?? ('OS-' . $o->id) }}</td>
              <td><span class="badge bg-{{ $osColor }}">{{ strtoupper($ost) }}</span></td>
              <td class="text-nowrap">
                @if (Route::has('sc.manut.os.show'))
                  <a href="{{ route('sc.manut.os.show', $o->id) }}"
                     class="btn btn-sm btn-outline-secondary js-os-open"
                     data-id="{{ $o->id }}">
                     <i class="fa fa-eye" aria-hidden="true"></i> Abrir
                  </a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- MATERIAIS PLANEJADOS (apenas para manutencao_com_pecas) --}}
@if ($tp === 'manutencao_com_pecas' && !empty($itens) && count($itens))
  <div class="card">
    <div class="card-body table-responsive">
      <h6 class="mb-3">Materiais planejados</h6>
      <table class="table table-striped table-sm">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Produto</th>
            <th>Un.</th>
            <th>Qtd</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($itens as $i)
            <tr>
              <td>{{ $i->sku_cache }}</td>
              <td>{{ $i->desc_cache }}</td>
              <td>{{ $i->unidade }}</td>
              <td>{{ number_format((float)$i->qtd_prevista, 3, ',', '.') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- AÇÕES --}}
@php
  // Regra: mostrar "Gerar OS" apenas se precisa_os = 1 e ainda não há OS e não está convertido
  $precisaGerarOS = (int)($chamado->precisa_os ?? 0) === 1;
  $temOS          = !empty($ordens) && $ordens->count() > 0;
  $jaConvertido   = ($chamado->status ?? '') === 'convertido';
  $podeGerarOS    = $precisaGerarOS && !$temOS && !$jaConvertido;
@endphp

<div class="d-flex justify-content-end gap-2 mt-3">
  @if ($st === 'aberto')
    @if ($podeGerarOS)
      {{-- fallback sem JS + mantém .js-gerar-os para ajax --}}
      <form method="POST"
            action="{{ route('sc.manut.chamados.gerarOS', $chamado->id) }}"
            class="d-inline"
            onsubmit="return true;">
        @csrf
        <button type="submit"
                class="btn btn-outline-success js-gerar-os"
                data-id="{{ $chamado->id }}"
                title="Gerar OS a partir deste chamado">
          <i class="fa fa-gears" aria-hidden="true"></i> Gerar OS
        </button>
      </form>
    @else
      <button class="btn btn-outline-primary js-chamado-iniciar"
              data-id="{{ $chamado->id }}"
              title="Iniciar execução do chamado">
        <i class="fa fa-play" aria-hidden="true"></i> Iniciar
      </button>
    @endif

    <button class="btn btn-outline-danger js-cancelar-chamado"
            data-id="{{ $chamado->id }}"
            title="Cancelar chamado">
      <i class="fa fa-ban" aria-hidden="true"></i> Cancelar
    </button>

  @elseif ($st === 'em_execucao')
    <button class="btn btn-outline-info js-chamado-qa" data-id="{{ $chamado->id }}">
      <i class="fa fa-clipboard-check" aria-hidden="true"></i> QA
    </button>
    <button class="btn btn-outline-danger js-cancelar-chamado" data-id="{{ $chamado->id }}">
      <i class="fa fa-ban" aria-hidden="true"></i> Cancelar
    </button>

  @elseif ($st === 'qa')
    <button class="btn btn-outline-success js-chamado-finalizar" data-id="{{ $chamado->id }}">
      <i class="fa fa-check" aria-hidden="true"></i> Finalizar
    </button>

  @elseif ($st === 'convertido' && !empty($ordens) && $ordens->count())
    @php $first = $ordens->first(); @endphp
    @if ($first && Route::has('sc.manut.os.show'))
      <a href="{{ route('sc.manut.os.show', $first->id) }}"
         class="btn btn-success js-os-open"
         data-id="{{ $first->id }}">
        <i class="fa fa-share" aria-hidden="true"></i> Abrir OS
      </a>
    @endif
  @endif
</div>
