<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Styles extras por página -->
    @stack('styles')

    <!-- Vite -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>

<body class="light">
    <div id="app">
        <nav class="navbar navbar-expand-md navbar-light bg-white shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ url('/') }}">
                    {{ config('app.name', 'Laravel') }}
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                    aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">
                        {{-- Links do lado esquerdo, se precisar --}}
                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register') }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('admin.logout') }}"
                                        onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('admin.logout') }}" method="POST"
                                        class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="py-4">
            @yield('content')
        </main>
    </div>

    {{-- ===== SCRIPT GLOBAL: Intercepta sessão expirada (401) / CSRF (419) / login injetado ===== --}}
    <script>
        (function() {
            // URL da tela de login (rotas nomeadas são mais seguras)
            var LOGIN_URL = @json(route('login'));

            // --- Helper para detectar HTML de login (caso backend injete o form numa requisição parcial)
            function isLoginHtml(html) {
                if (!html || typeof html !== 'string') return false;
                var h = html.toLowerCase();
                // Heurística simples: formulário + campos email/senha
                return h.includes('<form') && h.includes('name="email"') && h.includes('name="password"');
            }

            // ===== jQuery AJAX interceptor (se jQuery estiver disponível) =====
            if (window.jQuery) {
                // Inclui CSRF por padrão
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute(
                            'content') || ''
                    }
                });

                // Intercepta qualquer resposta AJAX concluída
                $(document).ajaxComplete(function(event, xhr) {
                    if (!xhr) return;

                    // 401 = não autenticado / sessão expirada
                    if (xhr.status === 401) {
                        window.location.href = LOGIN_URL;
                        return;
                    }

                    // 419 = CSRF token expirado → força refresh (renova token / sessão)
                    if (xhr.status === 419) {
                        window.location.reload();
                        return;
                    }

                    // Alguns fluxos retornam 200/302 com HTML do login dentro
                    try {
                        var ct = xhr.getResponseHeader('Content-Type') || '';
                        var txt = xhr.responseText || '';

                        if (ct.includes('text/html') && isLoginHtml(txt)) {
                            window.location.href = LOGIN_URL;
                            return;
                        }
                    } catch (e) {
                        /* silencioso */ }
                });
            }

            // ===== fetch() interceptor (para chamadas sem jQuery) =====
            if (window.fetch) {
                const _fetch = window.fetch;
                window.fetch = function() {
                    return _fetch.apply(this, arguments).then(function(res) {
                        if (res.status === 401) {
                            window.location.href = LOGIN_URL;
                            return res;
                        }
                        if (res.status === 419) {
                            window.location.reload();
                            return res;
                        }

                        // Detecta resposta HTML do login "vazada" em requisição parcial
                        var ct = res.headers.get('Content-Type') || '';
                        if (ct.includes('text/html')) {
                            return res.clone().text().then(function(html) {
                                if (isLoginHtml(html)) {
                                    window.location.href = LOGIN_URL;
                                }
                                return res;
                            });
                        }
                        return res;
                    });
                };
            }

            // ===== PJAX (se você usar) =====
            if (window.$ && $.pjax) {
                $(document).on('pjax:error', function(event, xhr) {
                    if (!xhr) return;
                    if (xhr.status === 401 || (xhr.responseText && isLoginHtml(xhr.responseText))) {
                        window.location.href = LOGIN_URL;
                    }
                });
            }
        })();
    </script>

    {{-- ===== SCRIPT GLOBAL: Limpa overlays/backdrops presos (Cuba + Bootstrap) ===== --}}
    <script>
        (function() {
            function limparOverlays() {
                // overlays conhecidos
                var selectors = [
                    '.loader-wrapper',
                    '.app-backdrop',
                    '.sidebar-overlay',
                    '.bg-overlay',
                    '.tap-top-backdrop',
                    '.modal-backdrop',
                    '.offcanvas-backdrop'
                ].join(',');

                document.querySelectorAll(selectors).forEach(function(el) {
                    try {
                        el.remove();
                    } catch (e) {}
                });

                // remove classes que travam o body
                document.body.classList.remove(
                    'modal-open',
                    'offcanvas',
                    'offcanvas-bookmark',
                    'overflow-hidden'
                );
                document.body.style.overflow = 'auto';

                // fallback: remove qualquer overlay full-screen com z-index alto
                var candidatos = document.querySelectorAll('div,section');
                var w = window.innerWidth;
                var h = window.innerHeight;

                candidatos.forEach(function(el) {
                    var cs = window.getComputedStyle(el);
                    if (!cs) return;

                    var pos = cs.position;
                    var zi = parseInt(cs.zIndex || '0', 10);
                    var bg = cs.backgroundColor || '';

                    if (pos === 'fixed' || pos === 'absolute') {
                        var rect = el.getBoundingClientRect();
                        var cobreTela =
                            rect.left <= 0 &&
                            rect.top <= 0 &&
                            rect.right >= w - 1 &&
                            rect.bottom >= h - 1;

                        var temFundo =
                            bg !== 'transparent' &&
                            !bg.includes('rgba(0, 0, 0, 0)');

                        if (cobreTela && zi >= 1000 && temFundo) {
                            try {
                                el.remove();
                            } catch (e) {}
                        }
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function() {
                setTimeout(limparOverlays, 100);
            });

            window.addEventListener('load', function() {
                setTimeout(limparOverlays, 300);
            });

            // quando volta do histórico (bfcache)
            window.addEventListener('pageshow', function(e) {
                if (e.persisted) {
                    setTimeout(limparOverlays, 100);
                }
            });
        })();
    </script>

    {{-- Scripts adicionais por página --}}
    @stack('scripts')
</body>

</html>
