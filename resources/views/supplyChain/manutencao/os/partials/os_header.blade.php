@php
    // Dados da empresa (ajuste para vir do banco/config)
    $empresa = [
        'nome' => 'Onyx Aluguel de Aparelhos E Desenvolvimento de Software Ltda',
        'fone' => '(11) 94119-8746',
        'end1' => 'Rua Jose Ferreira de Lima, 289 - Galpao 108',
        'end2' => 'Jardim Veneza - 58.084-102',
        'end3' => 'JOAO PESSOA - PB',
        'logo' => asset('assets/images/logo-onyx.jpeg'),
    ];

    // Título, número da OS, número do Chamado e data
    $titulo = 'Ordem de Serviço';
    $numeroOS = $os->numero_os ?? 'OS-' . $os->id;
    $numeroChamado = $os->numero_chamado ?? '-';
    $dataExib = \Carbon\Carbon::parse($os->data_execucao ?? now())->format('d/m/Y');
@endphp

<div class="os-header">
    <div class="os-header__topline">
        <div class="os-header__title">
            {{ $titulo }} <span class="os-header__num">{{ $numeroOS }}</span>
        </div>
        <div class="os-header__date">{{ $dataExib }}</div>
    </div>

    {{-- Chamado aparece logo abaixo do título, antes da linha --}}
    <div class="os-header__subline">
        <small class="text-muted">Chamado: {{ $numeroChamado }}</small>
    </div>

    <div class="os-header__body">
        <div class="os-header__logo">
            <img src="{{ $empresa['logo'] }}" alt="Logo" />
        </div>

        <div class="os-header__info">
            <div class="os-header__company">{{ $empresa['nome'] }}</div>
            <div class="os-header__addr">
                {{ $empresa['end1'] }}<br>
                {{ $empresa['end2'] }}<br>
                {{ $empresa['end3'] }}
            </div>
        </div>

        <div class="os-header__phone">
            {{ $empresa['fone'] }}
        </div>
    </div>
</div>
