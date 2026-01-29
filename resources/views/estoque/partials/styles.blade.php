<style>
    .rel-card {
        background: #fff;
        border-radius: 14px;
        padding: 1.5rem;
        box-shadow: 0 .25rem .8rem rgba(0, 0, 0, .06);
    }

    .rel-title {
        font-size: 1.3rem;
        font-weight: 700;
    }

    .rel-sub {
        color: #6b7280;
        margin-bottom: 1.2rem;
    }

    .table thead th {
        background: #f3f4f6;
        font-size: .85rem;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    /* =========================
   SIDEBAR ESTOQUE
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

    /* Sub-itens de relatórios */
    .cm-side-nav__item--sub .cm-side-nav__link {
        padding-left: 2.4rem;
        font-size: .84rem;
    }

    .cm-side-nav__item--sub .cm-side-nav__icon {
        width: 24px;
        height: 24px;
        font-size: .8rem;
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

    /* =========================
   TABELA RELATÓRIOS
   ========================= */

    .tbl-rel-estoque {
        width: 100%;
    }

    .tbl-rel-estoque thead th {
        font-size: .78rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #6b7280;
        border-bottom: 1px solid #e5e7eb;
    }

    .tbl-rel-estoque tbody td {
        font-size: .85rem;
        vertical-align: middle;
    }

    .tbl-rel-estoque tbody tr:nth-child(even) {
        background-color: #f9fafb;
    }
</style>
