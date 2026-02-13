{{-- resources/views/comercial/partials/sidebar.blade.php --}}

<nav class="cm-side-nav" aria-label="Menu Comercial">

    <div class="cm-side-nav__title">
        Comercial Módulo
    </div>

    <ul class="cm-side-nav__list">

        {{-- Dashboards / Visão geral --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.dashboards.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.dashboards.show', 'vendas-geral') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-gauge-high"></i>
                </span>
                <span>
                    Dashboards<br>
                    <small>Indicadores comerciais (Power BI)</small>
                </span>
            </a>
        </li>

        {{-- Pedidos --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.pedidos.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.pedidos.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-file-invoice"></i>
                </span>
                <span>
                    Pedidos<br>
                    <small>Vendas faturadas</small>
                </span>
            </a>
        </li>

        {{-- Orçamentos --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.orcamentos.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.orcamentos.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-calculator"></i>
                </span>
                <span>
                    Orçamentos<br>
                    <small>Cotações em aberto</small>
                </span>
            </a>
        </li>

        {{-- Clientes --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.clientes.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.clientes.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-users"></i>
                </span>
                <span>
                    Clientes<br>
                    <small>Cadastro e CRM</small>
                </span>
            </a>
        </li>

        {{-- Tabelas de Preço --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.tabelas.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.tabelas.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-tags"></i>
                </span>
                <span>
                    Tabelas de Preço<br>
                    <small>Regras e listas de preço</small>
                </span>
            </a>
        </li>

        {{-- Relatórios --}}
        <li class="cm-side-nav__item {{ request()->routeIs('comercial.relatorios.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.relatorios.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-chart-pie"></i>
                </span>
                <span>
                    Relatórios<br>
                    <small>Desempenho e métricas</small>
                </span>
            </a>
        </li>

    </ul>
</nav>
