<!DOCTYPE html>
<html lang="pt-BR" @if (Route::currentRouteName() == 'admin.rtl_layout') dir="rtl" @endif>

<head>
    {{-- Cabeçalho base (metas, título dinâmico, etc.) --}}
    @include('layouts.simple.head')

    {{-- CSS base do tema --}}
    @include('layouts.simple.css')

    {{-- CSS: vendors primeiro, depois estilos adicionais e por fim CSS da página --}}
    @stack('vendor_css')
    @stack('styles') {{-- ex: select2, temas extras, overrides globais --}}
    @stack('page_css') {{-- CSS específico de cada página/view --}}
</head>

@php
    $route = Route::currentRouteName();
    $bodyClass = match ($route) {
        'admin.box_layout' => 'box-layout',
        'admin.rtl_layout' => 'rtl',
        'admin.dark_layout' => 'dark-only',
        default => '',
    };
    $onload = $route === 'admin.default_dashboard' ? 'startTime()' : null;
@endphp

<body class="{{ $bodyClass }}" @if ($onload) onload="{{ $onload }}" @endif>
    <!-- loader starts-->
    <div class="loader-wrapper">
        <div class="loader-index"><span></span></div>
        <svg>
            <defs></defs>
            <filter id="goo">
                <feGaussianBlur in="SourceGraphic" stdDeviation="11" result="blur"></feGaussianBlur>
                <feColorMatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo">
                </feColorMatrix>
            </filter>
        </svg>
    </div>
    <!-- loader ends-->

    <!-- tap on top starts-->
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>
    <!-- tap on top ends-->

    <!-- page-wrapper Start-->
    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        @include('layouts.simple.header')

        <!-- Page Body Start-->
        <div class="page-body-wrapper">
            @include('layouts.simple.sidebar')

            <div class="page-body">
                @yield('main_content')
            </div>

            @include('layouts.simple.footer')
        </div>
    </div>

    {{-- Scripts base do tema (jQuery, bootstrap, etc. que já vêm no template) --}}
    @include('layouts.simple.scripts')

    {{-- JS: vendors primeiro, depois JS da página --}}
    @stack('vendor_js')
    @stack('page_js')

    {{-- Compatibilidade: se alguma view ainda usar @push('scripts'), renderiza aqui também --}}
    @stack('scripts')

    @include('admin.inc.alerts')
</body>

</html>
