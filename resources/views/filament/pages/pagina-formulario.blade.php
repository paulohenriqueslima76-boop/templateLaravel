<div @if ($emPopup) style="padding: 1rem;" @endif>
    <x-filament-panels::page>
        <form wire:submit="salvar">
            {{ $this->form }}

            <div style="display: flex; gap: .75rem; margin-top: 1.5rem;">
                @unless ($this->somenteLeitura())
                    <x-filament::button type="submit">Salvar</x-filament::button>
                @endunless

                {{-- No pop-up quem fecha é o próprio pop-up. --}}
                @unless ($emPopup)
                    <x-filament::button tag="a" color="gray" :href="$this->urlDoGerenciamento()">Voltar</x-filament::button>
                @endunless
            </div>
        </form>

        @if ($this->somenteLeitura())
            <p>Tabela do sistema: este formulário é apenas para consulta.</p>
        @endif
    </x-filament-panels::page>
</div>
