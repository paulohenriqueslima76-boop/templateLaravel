<style>
    /* Ícone de cada módulo no menu, na cor cadastrada. */
    .modulo-grupo > .fi-sidebar-group-btn > .fi-icon { color: var(--modulo-cor); }

    /* Itens dos módulos sem as bolinhas e a linha. O espaço fica, para os nomes seguirem alinhados. */
    .fi-sidebar-item-grouped-border > * { display: none; }

    /* Tabela dentro de uma aba: sem card dentro de card. */
    .fi-sc-tabs.fi-contained .fi-ta-ctn { box-shadow: none; }

    /* Menu lateral claro sobre um fundo mais escuro, com a divisão visível. */
    @media (min-width: 1024px) {
        body.fi-body { background-color: var(--gray-100); }
        body.fi-body .fi-sidebar { background-color: #fff; border-inline-end: 1px solid var(--gray-200); box-shadow: 1px 0 3px rgb(0 0 0 / .04); }

        .dark body.fi-body { background-color: var(--gray-950); }
        .dark body.fi-body .fi-sidebar { background-color: var(--gray-900); border-color: rgb(255 255 255 / .1); }
    }
</style>
