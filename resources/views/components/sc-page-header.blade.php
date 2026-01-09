{{-- resources/views/components/sc-page-header.blade.php --}}
@props([
    'title' => 'Título',
    'subtitle' => null,
    'icon' => '', // vazio = não exibe ícone
    'breadcrumbs' => [], // [['label'=>'Início','href'=>...], ...]
    'sticky' => false, // cola no topo do conteúdo
    'skin' => 'panel', // panel | plain  (default = panel, igual ao print enviado)
    'dense' => false, // versão mais compacta
    'showDivider' => false, // linha separadora abaixo do header
    'stickyOffset' => 64, // px do topo quando sticky
])

@php
    $isSticky = filter_var($sticky, FILTER_VALIDATE_BOOLEAN);
    $isDense = filter_var($dense, FILTER_VALIDATE_BOOLEAN);
    $divider = filter_var($showDivider, FILTER_VALIDATE_BOOLEAN);
@endphp

{{-- === CSS inline: sem @push/@once === --}}
<style>
    /* SC PAGE HEADER – escopo isolado p/ não conflitar com Cuba */
    .sc-ph {
        --ph-text: var(--sc-text, #1f2937);
        --ph-sub: #6b7280;
        --ph-sep: #e9edf3;
        --ph-accent: #0094B5;
        --ph-grad: linear-gradient(180deg, rgba(0, 148, 181, .09) 0%, rgba(0, 148, 181, .03) 100%);
    }

    .sc-ph.sc-ph--sticky {
        position: sticky;
        top: var(--sc-ph-sticky-top, 64px);
        z-index: 9;
    }

    /* ===== SKIN: panel (igual ao header do print) ===== */
    .sc-ph.sc-ph--panel {
        background: var(--ph-grad);
        border: 1px solid var(--ph-sep);
        border-radius: 14px;
        padding: .9rem 1rem;
        margin-bottom: .75rem;
    }

    /* ===== SKIN: plain (sem cartão) ===== */
    .sc-ph.sc-ph--plain {
        background: transparent;
        border: 0;
        border-radius: 0;
        padding: .75rem 0 0;
        margin: 0 0 .25rem;
    }

    .sc-ph.sc-ph--dense {
        padding-top: .55rem;
        padding-bottom: .55rem;
    }

    .sc-ph.sc-ph--div {
        border-bottom: 1px solid var(--ph-sep);
        padding-bottom: .5rem;
        margin-bottom: .5rem;
    }

    /* ===== Layout da faixa ===== */
    .sc-ph .sc-ph__row {
        display: flex;
        align-items: flex-start;
        /* alinha topo de título e crumbs */
        gap: .75rem;
    }

    /* Ícone (suporta Font Awesome: <i class="fa-solid fa-wrench">) */
    .sc-ph .sc-ph__icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: color-mix(in srgb, var(--ph-accent) 12%, transparent);
        color: var(--ph-accent);
        flex-shrink: 0;
    }

    .sc-ph .sc-ph__icon i {
        font-size: 1.1rem;
        line-height: 1;
    }

    /* Títulos ocupam o meio; crumbs vão para a direita */
    .sc-ph .sc-ph__titles {
        min-width: 0;
        flex: 1 1 auto;
        /* EMPURRA os breadcrumbs para a direita */
    }

    .sc-ph .sc-ph__title {
        font-size: clamp(1.25rem, 2vw, 1.6rem);
        font-weight: 800;
        color: var(--ph-text);
        margin: 0 0 .15rem 0;
        letter-spacing: .1px;
        line-height: 1.25;
    }

    .sc-ph .sc-ph__subtitle {
        color: var(--ph-sub);
        font-size: .92rem;
        margin: 0 0 .35rem 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* ===== Breadcrumbs à direita ===== */
    .sc-ph .sc-ph__bc {
        margin-top: .15rem;
        margin-left: auto;
        /* direita */
        padding-left: 1rem;
        /* respiro do título */
        white-space: nowrap;
        /* evita quebrar feio */
        max-width: 40vw;
        /* evita estourar header em telas médias */
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sc-ph .breadcrumb {
        --bs-breadcrumb-divider-color: #9aa6b2;
        --bs-breadcrumb-item-color: #0ea5e9;
        /* links */
        --bs-breadcrumb-item-active-color: #0f172a;
        /* ativo */
        font-size: .88rem;
        margin: 0;
    }

    .sc-ph .breadcrumb .breadcrumb-item+.breadcrumb-item::before {
        color: #9aa6b2;
    }

    /* ===== Responsivo ===== */
    @media (max-width: 991.98px) {
        .sc-ph.sc-ph--panel {
            border-radius: 12px;
            padding: .8rem .85rem;
        }

        .sc-ph .sc-ph__title {
            font-size: 1.25rem;
        }

        .sc-ph .sc-ph__bc {
            max-width: 55vw;
            /* dá mais espaço aos crumbs no tablet */
        }
    }

    @media (max-width: 575.98px) {
        .sc-ph .sc-ph__row {
            flex-wrap: wrap;
            gap: .5rem .75rem;
        }

        .sc-ph .sc-ph__bc {
            order: 3;
            /* joga crumbs para a linha de baixo no mobile */
            width: 100%;
            max-width: 100%;
            padding-left: 0;
            margin-top: .25rem;
            white-space: normal;
            /* permite quebrar no mobile */
        }
    }
</style>


<div class="sc-ph sc-ph--{{ $skin }} {{ $isSticky ? 'sc-ph--sticky' : '' }} {{ $isDense ? 'sc-ph--dense' : '' }} {{ $divider ? 'sc-ph--div' : '' }}"
    style="{{ $isSticky ? '--sc-ph-sticky-top:' . (int) $stickyOffset . 'px' : '' }}">
    <div class="sc-ph__row">
        @if ($icon)
            <span class="sc-ph__icon" aria-hidden="true">
                <i class="fa-solid {{ $icon }}"></i> {{-- Font Awesome --}}
            </span>
        @endif

        <div class="sc-ph__titles flex-grow-1">
            <h1 class="sc-ph__title">{{ $title }}</h1>
            @if ($subtitle)
                <div class="sc-ph__subtitle">{{ $subtitle }}</div>
            @endif
        </div>

        {{-- Breadcrumbs alinhados à direita --}}
        @if (!empty($breadcrumbs))
            <nav aria-label="breadcrumb" class="sc-ph__bc ms-auto">
                <ol class="breadcrumb mb-0">
                    @foreach ($breadcrumbs as $bc)
                        @php
                            $label = $bc['label'] ?? '';
                            $href = $bc['href'] ?? null;
                            $active = $bc['active'] ?? false;
                        @endphp
                        @if ($active || !$href)
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @else
                            <li class="breadcrumb-item">
                                <a href="{{ $href }}"
                                    class="text-decoration-none js-load">{{ $label }}</a>
                            </li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
    </div>
</div>
