<x-filament-panels::page>
    <form wire:submit="salvar">
        {{ $this->form }}

        <div style="display: flex; gap: .75rem; margin-top: 1.5rem;">
            @unless ($this->somenteLeitura())
                <x-filament::button type="submit">Salvar</x-filament::button>
            @endunless

            <x-filament::button tag="a" color="gray" :href="$this->urlDoGerenciamento()">Voltar</x-filament::button>
        </div>
    </form>

    @if ($this->somenteLeitura())
        <p>Este formulário está disponível apenas para consulta.</p>
    @endif
</x-filament-panels::page>
