<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <x-filament::input.wrapper
        :suffix-actions="$getSuffixActions()"
        :valid="! $errors->has($getStatePath())"
        wire:key="{{ $getId() }}-{{ md5((string) $getState()) }}"
    >
        <x-filament::input
            :id="$getId()"
            type="text"
            readonly
            :value="$getTraducao()"
            placeholder="Nenhum registro selecionado"
        />
    </x-filament::input.wrapper>
</x-dynamic-component>
