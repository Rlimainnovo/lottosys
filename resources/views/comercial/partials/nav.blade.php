{{-- resources/views/comercial/partials/nav.blade.php --}}

<div class="cm-top-nav">
    <ul class="cm-top-nav__list">

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.dashboard') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.dashboard') }}">Dashboard</a>
        </li>

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.pedidos.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.pedidos.index') }}">Pedidos</a>
        </li>

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.orcamentos.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.orcamentos.index') }}">Orçamentos</a>
        </li>

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.clientes.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.clientes.index') }}">Clientes</a>
        </li>

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.tabelas.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.tabelas.index') }}">Tabelas</a>
        </li>

        <li class="cm-top-nav__item {{ request()->routeIs('comercial.relatorios.*') ? 'is-active' : '' }}">
            <a href="{{ route('comercial.relatorios.index') }}">Relatórios</a>
        </li>

    </ul>
</div>
