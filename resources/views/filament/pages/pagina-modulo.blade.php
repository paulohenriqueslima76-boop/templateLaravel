<x-filament-panels::page>
    <x-filament::section>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <span style="color: {{ $this->modulo->cor }};">
                {{ svg($this->modulo->icone, '', ['style' => 'width: 3rem; height: 3rem;']) }}
            </span>

            <div>
                <p style="font-weight: 600;">{{ $this->modulo->sigla }}</p>
                <p>{{ $this->modulo->descricao ?: 'Sem descrição.' }}</p>
            </div>
        </div>
    </x-filament::section>

    @if ($this->icones->isEmpty())
        <p>Este módulo ainda não tem ícones.</p>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(9rem, 1fr)); gap: 1rem;">
            @foreach ($this->icones as $icone)
                <a
                    wire:key="icone-{{ $icone->id }}"
                    href="{{ \App\Filament\Pages\PaginaGerenciamento::getUrl(['gerenciamento' => $icone->gerenciamento_id]) }}"
                >
                    <x-filament::section style="height: 100%;">
                        <div style="display: flex; flex-direction: column; align-items: center; gap: .5rem; text-align: center;">
                            <span style="color: {{ $icone->cor }};">
                                {{ svg($icone->icone, '', ['style' => 'width: 3rem; height: 3rem;']) }}
                            </span>

                            <span style="font-weight: 500;">{{ $icone->nome }}</span>
                        </div>
                    </x-filament::section>
                </a>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
