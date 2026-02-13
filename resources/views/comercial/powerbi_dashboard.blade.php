@extends('layouts.simple.master')

@section('title', 'Dashboards Comercial')

@section('css')
<style>
    

/* =========================
   SIDEBAR COMERCIAL
   ========================= */

.cm-side-nav {
    background: #ffffff;
    border-radius: 18px;
    padding: 1.2rem 1rem 1rem;
    box-shadow: 0 .25rem .8rem rgba(15, 23, 42, .06);
    display: flex;
    flex-direction: column;
}

.cm-side-nav__title {
    font-size: .8rem;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #9ca3af;
    margin-bottom: .7rem;
    padding: 0 .2rem;
}

.cm-side-nav__list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: .25rem;
}

.cm-side-nav__item {
    position: relative;
    border-radius: 10px;
}

/* Barrinha do lado esquerdo (só aparece quando ativo) */
.cm-side-nav__item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 6px;
    bottom: 6px;
    width: 3px;
    border-radius: 999px;
    background: transparent;
    transition: background-color .15s ease-out;
}

.cm-side-nav__link {
    display: flex;
    align-items: center;
    gap: .7rem;
    padding: .55rem .8rem .55rem 1rem;
    border-radius: 10px;
    text-decoration: none;
    color: #111827;
    font-size: .9rem;
    transition:
        background-color .15s ease-out,
        color .15s ease-out,
        box-shadow .15s ease-out;
}

.cm-side-nav__icon {
    background: #eff6ff;
    width: 30px;
    height: 30px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #004a97;
    font-size: .95rem;
    flex-shrink: 0;
}

/* Hover estado normal */
.cm-side-nav__item:not(.is-active) .cm-side-nav__link:hover {
    background: #f3f4f6;
}

/* Estado ativo */
.cm-side-nav__item.is-active::before {
    background: #2563eb;
}

.cm-side-nav__item.is-active .cm-side-nav__link {
    background: #eff6ff;
    color: #1d4ed8;
    box-shadow: 0 .15rem .5rem rgba(37, 99, 235, .25);
}

.cm-side-nav__item.is-active .cm-side-nav__icon {
    background: #1d4ed8;
    color: #ffffff;
}

/* =========================
   CARD PRINCIPAL
   ========================= */

.cm-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 2rem;
    box-shadow: 0 .25rem .8rem rgba(15, 23, 42, .05);
}

.cm-header-title {
    font-size: 1.4rem;
    font-weight: 700;
}

.cm-header-sub {
    color: #555;
    margin-bottom: 1.2rem;
}

/* =========================
   QUICK CARDS (atalhos)
   ========================= */

.cm-quick-card {
    border-radius: 12px;
    padding: 1rem;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    transition:
        background-color .15s ease-out,
        transform .15s ease-out,
        box-shadow .15s ease-out;
}

.cm-quick-card:hover {
    background: #f8fafc;
    transform: translateY(-2px);
    box-shadow: 0 .25rem .75rem rgba(15, 23, 42, .12);
}

.cm-quick-icon {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #e0f2fe;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #0284c7;
    font-size: 1.1rem;
}


    .cm-page {
        padding-top: 0.75rem;
        padding-bottom: 0.75rem;
    }

    .cm-card {
        background: #ffffff;
        border-radius: 18px;
        padding: 1rem 1rem 0.75rem;
        box-shadow: 0 .35rem 1.2rem rgba(15, 23, 42, .08);
    }

    .cm-header-title {
        font-size: 1.2rem;
        font-weight: 700;
        margin-bottom: .1rem;
    }

    .cm-header-sub {
        font-size: .9rem;
        color: #6b7280;
        margin-bottom: .75rem;
    }

    /* chips de dashboards */
    .cm-dashboard-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: .75rem;
    }

    .cm-dashboard-tab {
        display: inline-flex;
        align-items: center;
        padding: .3rem .75rem;
        border-radius: 999px;
        font-size: .8rem;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #4b5563;
        text-decoration: none;
        transition: all .15s ease-in-out;
        white-space: nowrap;
    }

    .cm-dashboard-tab:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
        color: #1d4ed8;
    }

    .cm-dashboard-tab.is-active {
        background: #1d4ed8;
        border-color: #1d4ed8;
        color: #ffffff;
        box-shadow: 0 0.15rem 0.6rem rgba(37, 99, 235, .4);
    }

    /* área do Power BI ocupando quase a tela toda */
    .powerbi-wrapper {
        position: relative;
        width: 100%;
        height: calc(100vh - 150px); /* ajusta conforme a altura do topo do Cuba */
        min-height: 600px;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
        background: #f3f4f6;
    }

    .powerbi-iframe {
        border: 0;
        width: 100%;
        height: 100%;
    }
</style>
@endsection

@section('main_content')
<div class="container-fluid cm-page">
    <div class="row g-3">

        {{-- SIDEBAR COMERCIAL --}}
        <div class="col-lg-3 col-xl-2 d-none d-lg-block">
            @include('comercial.partials.sidebar')
        </div>

        {{-- CONTEÚDO PRINCIPAL --}}
        <div class="col-lg-9 col-xl-10">
            <div class="cm-card">

                <div class="cm-header-title">
                    {{ $dashboard['label'] ?? 'Dashboard Comercial' }}
                </div>
                <div class="cm-header-sub">
                    {{ $dashboard['subtitle'] ?? 'Visão integrada dos indicadores comerciais.' }}
                </div>

                {{-- Tabs de dashboards --}}
                @if (!empty($dashboards))
                    <div class="cm-dashboard-tabs">
                        @foreach ($dashboards as $slug => $item)
                            <a href="{{ route('comercial.dashboards.show', $slug) }}"
                               class="cm-dashboard-tab {{ $slug === $currentSlug ? 'is-active' : '' }}">
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif

                {{-- IFRAME POWER BI --}}
                @if (!empty($powerBiUrl))
                    <div class="powerbi-wrapper">
                        <iframe
                            class="powerbi-iframe"
                            src="{{ $powerBiUrl }}"
                            allowfullscreen="true">
                        </iframe>
                    </div>
                @else
                    <div class="alert alert-warning mb-0">
                        Nenhuma URL configurada para este dashboard.
                        Defina a variável
                        <code>{{ $dashboard['env'] ?? 'ENV_DASHBOARD' }}</code>
                        no arquivo <code>.env</code>.
                    </div>
                @endif

                {{-- DEBUG PROVISÓRIO (se precisar de novo, é só descomentar) --}}
                {{--
                @php dd($powerBiUrl); @endphp
                --}}

            </div>
        </div>

    </div>
</div>
@endsection
