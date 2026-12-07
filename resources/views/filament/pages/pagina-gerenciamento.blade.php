<div @if ($emPopup) style="padding: 1rem;" @endif>
    <x-filament-panels::page>
        @if ($registroFiltrado !== null)
            <div style="display: flex; flex-wrap: wrap; gap: .75rem; align-items: center;">
                <span>Mostrando só o registro escolhido.</span>
                <x-filament::link tag="button" wire:click="mostrarTodos">Mostrar todos</x-filament::link>
            </div>
        @endif

        {{ $this->table }}
    </x-filament-panels::page>
</div>
