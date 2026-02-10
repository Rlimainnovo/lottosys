<nav class="cm-side-nav" aria-label="Menu Estoque">
    <div class="cm-side-nav__title">
        Estoque
    </div>

    <ul class="cm-side-nav__list">

        {{-- Visão Geral --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.menu') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.menu') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
                <span>
                    Visão geral<br>
                    <small>Painel de estoque</small>
                </span>
            </a>
        </li>

        {{-- Estoque Atual --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.saldos.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.menu') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
                <span>
                    Estoque atual<br>
                    <small>Saldos por produto</small>
                </span>
            </a>
        </li>

        {{-- Pedidos de Compra --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.pedidos_compra.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.menu') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-file-signature"></i>
                </span>
                <span>
                    Pedidos de compra<br>
                    <small>Reposição de estoque</small>
                </span>
            </a>
        </li>

        {{-- ===================== --}}
        {{-- CADASTRO              --}}
        {{-- ===================== --}}

        <li class="cm-side-nav__title mt-2">Cadastro</li>

        {{-- Materiais e Produtos --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.cadastro.produtos.*') ? 'is-active' : '' }}">
            <a href="" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-cubes"></i>
                </span>
                <span>
                    Materiais e Produtos<br>
                    <small>Cadastro de itens</small>
                </span>
            </a>
        </li>

        {{-- Locais de Armazenamento --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.armazenamento.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.armazenamento.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-warehouse"></i>
                </span>
                <span>
                    Locais de Armazenamento<br>
                    <small>Depósitos / Galpões / Endereços</small>
                </span>
            </a>
        </li>
        {{-- ===================== --}}
        {{-- MOVIMENTAÇÃO          --}}
        {{-- ===================== --}}

        <li class="cm-side-nav__title mt-2">Movimentação</li>

        {{-- Entrada de Mercadorias --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.movimentacao.entrada.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.entrada.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-arrow-trend-up"></i>
                </span>
                <span>
                    Entrada de Mercadorias<br>
                    <small>Notas e recebimentos</small>
                </span>
            </a>
        </li>

        {{-- Lançamento c/ ID Único --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.id_unico.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.id_unico.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-barcode"></i>
                </span>
                <span>
                    Lançamento c/ ID Único<br>
                    <small>Entrada / saída com serial</small>
                </span>
            </a>
        </li>

        {{-- Saída --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.saida.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.saida.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-arrow-trend-down"></i>
                </span>
                <span>
                    Saída<br>
                    <small>Pedido / expedição</small>
                </span>
            </a>
        </li>

        {{-- Transferência de Produtos --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.transferencias.*') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.transferencias.index') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-right-left"></i>
                </span>
                <span>
                    Transferência de Produtos<br>
                    <small>Movimentação interna</small>
                </span>
            </a>
        </li>

        {{-- ===================== --}}
        {{-- RELATÓRIOS            --}}
        {{-- ===================== --}}

        <li class="cm-side-nav__title mt-2">Relatórios</li>

        {{-- Estoque por Produto --}}
        <li
            class="cm-side-nav__item {{ request()->routeIs('estoque.relatorios.estoque_produto') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.relatorios.estoque_produto') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-layer-group"></i>
                </span>
                <span>
                    Estoque por Produto<br>
                    <small>Entradas / Saídas / Disponível</small>
                </span>
            </a>
        </li>

        {{-- Estoque por Posição --}}
        <li
            class="cm-side-nav__item {{ request()->routeIs('estoque.relatorios.estoque_posicao') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.relatorios.estoque_posicao') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-map-location-dot"></i>
                </span>
                <span>
                    Estoque por Posição<br>
                    <small>Depósito / Galpão / Local</small>
                </span>
            </a>
        </li>

        {{-- Movimentos por Produto --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.relatorios.mov_produto') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.relatorios.mov_produto') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-right-left"></i>
                </span>
                <span>
                    Movimentos por Produto<br>
                    <small>Entradas e Saídas detalhadas</small>
                </span>
            </a>
        </li>

        {{-- Noteiros --}}
        <li class="cm-side-nav__item {{ request()->routeIs('estoque.relatorios.noteiros') ? 'is-active' : '' }}">
            <a href="{{ route('estoque.relatorios.noteiros') }}" class="cm-side-nav__link">
                <span class="cm-side-nav__icon">
                    <i class="fa-solid fa-barcode"></i>
                </span>
                <span>
                    Noteiros<br>
                    <small>IDs únicos e status</small>
                </span>
            </a>
        </li>

    </ul>
</nav>
