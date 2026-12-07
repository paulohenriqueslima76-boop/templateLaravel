<style>
    /* Dentro de uma janela só interessa o conteúdo da tela. */
    html.na-janela .fi-sidebar,
    html.na-janela .fi-sidebar-close-overlay,
    html.na-janela .fi-topbar-ctn { display: none !important; }

    .janelas-area, .janelas-barra, .janelas-pergunta { position: fixed; right: 0; z-index: 20; }
    .janelas-area { bottom: 3.5rem; background: var(--gray-100); }
    .janelas-quadro { width: 100%; height: 100%; border: 0; }

    .janelas-barra { bottom: 0; height: 3.5rem; display: flex; align-items: center; gap: 1rem; padding: 0 1rem; background: #fff; border-top: 1px solid var(--gray-200); box-shadow: 0 -1px 3px rgb(0 0 0 / .04); }
    .janelas-lista { display: flex; flex: 1; min-width: 0; gap: .375rem; }
    .janelas-item { display: flex; flex: 0 1 14rem; align-items: center; min-width: 0; padding-inline-end: .5rem; border-radius: .5rem; transition: background-color 75ms; }
    .janelas-item:hover { background: var(--gray-50); }
    .janelas-item.ativa { background: var(--primary-50); box-shadow: inset 0 0 0 1px var(--primary-200); }
    .janelas-item .janelas-titulo { flex: 1; min-width: 0; justify-content: flex-start; background: transparent; }
    .janelas-titulo .fi-tabs-item-label { overflow: hidden; text-overflow: ellipsis; }
    .janelas-contador { flex-shrink: 0; padding-inline-start: 1rem; border-inline-start: 1px solid var(--gray-200); }

    /* A pergunta flutua sobre a janela, como um aviso, sem bloquear o resto. */
    .janelas-pergunta { bottom: 4.5rem; z-index: 21; display: flex; justify-content: center; padding: 0 1rem; pointer-events: none; }
    .janelas-cartao { display: flex; flex-wrap: wrap; align-items: center; gap: 1rem; padding: 1rem 1.25rem; background: #fff; border-radius: .75rem; box-shadow: 0 10px 25px rgb(0 0 0 / .15), 0 0 0 1px rgb(0 0 0 / .05); font-size: .875rem; font-weight: 500; pointer-events: auto; }
    .janelas-acoes { display: flex; gap: .5rem; }

    .dark .janelas-area { background: var(--gray-950); }
    .dark .janelas-barra, .dark .janelas-cartao { background: var(--gray-900); border-color: rgb(255 255 255 / .1); }
    .dark .janelas-item:hover { background: rgb(255 255 255 / .05); }
    .dark .janelas-item.ativa { background: rgb(255 255 255 / .08); box-shadow: inset 0 0 0 1px rgb(255 255 255 / .12); }
    .dark .janelas-contador { border-color: rgb(255 255 255 / .1); }

    .janelas-area[hidden], .janelas-barra[hidden], .janelas-pergunta[hidden], .janelas-quadro[hidden] { display: none; }

    html.com-janelas .fi-main-ctn { padding-bottom: 3.5rem; }
    html.com-janelas .fi-sidebar-nav { padding-bottom: 2rem; }

    @media (max-width: 1023px) {
        .janelas-area, .janelas-barra, .janelas-pergunta { display: none; }
        html.com-janelas .fi-main-ctn { padding-bottom: 0; }
    }
</style>

<script>
    window.janelasConfig = {{ \Illuminate\Support\Js::from($config) }};
</script>

<script>
{!! file_get_contents(resource_path('js/janelas.js')) !!}
</script>
