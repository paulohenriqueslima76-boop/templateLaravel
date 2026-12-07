{{-- Peças da barra de janelas, com os componentes do Filament. O resources/js/janelas.js copia e preenche. --}}
<template id="janelas-modelo-item">
    <div class="janelas-item">
        <button type="button" class="fi-tabs-item janelas-titulo">
            <x-filament::icon icon="heroicon-m-window" />
            <span class="fi-tabs-item-label"></span>
        </button>

        <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" size="sm" label="Fechar" class="janelas-fechar" />
    </div>
</template>

<template id="janelas-modelo-contador">
    <x-filament::badge color="primary" size="lg" icon="heroicon-m-square-2-stack">…</x-filament::badge>
</template>

<template id="janelas-modelo-contador-cheio">
    <x-filament::badge color="warning" size="lg" icon="heroicon-m-square-2-stack">…</x-filament::badge>
</template>

<template id="janelas-modelo-pergunta">
    <div class="janelas-cartao">
        <p></p>

        <div class="janelas-acoes">
            <x-filament::button size="sm" data-resposta="sim">Sim</x-filament::button>
            <x-filament::button size="sm" color="gray" data-resposta="nao">Não</x-filament::button>
            <x-filament::button size="sm" color="gray" data-resposta="cancelar">Cancelar</x-filament::button>
        </div>
    </div>
</template>
