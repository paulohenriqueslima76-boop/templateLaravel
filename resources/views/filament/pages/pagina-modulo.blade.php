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

    <p>Este módulo ainda não tem telas.</p>
</x-filament-panels::page>
