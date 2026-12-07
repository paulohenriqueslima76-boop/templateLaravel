<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Combo pesquisável com os ícones de contorno do Heroicons, que já vêm com o Filament.
 */
trait TemSeletorDeIcone
{
    protected static function seletorDeIcone(string $nome = 'icone'): Select
    {
        return Select::make($nome)
            ->label('Ícone')
            ->required()
            ->default('heroicon-o-cube')
            ->searchable()
            ->allowHtml()
            ->options(fn (): array => self::opcoesDeIcone())
            ->getSearchResultsUsing(fn (string $search): array => self::opcoesDeIcone($search))
            ->getOptionLabelUsing(fn (string $value): ?string => in_array($value, self::icones(), true) ? self::rotuloDoIcone($value) : null)
            ->helperText('Pesquise pelo nome em inglês, por exemplo: user, chart, cog.');
    }

    /**
     * @return array<string, string>
     */
    private static function opcoesDeIcone(string $busca = ''): array
    {
        return collect(self::icones())
            ->filter(fn (string $icone): bool => $busca === '' || Str::contains($icone, Str::slug($busca)))
            ->take(50)
            ->mapWithKeys(fn (string $icone): array => [$icone => self::rotuloDoIcone($icone)])
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function icones(): array
    {
        return collect(Heroicon::cases())
            ->filter(fn (Heroicon $icone): bool => str_starts_with($icone->value, 'o-'))
            ->map(fn (Heroicon $icone): string => "heroicon-{$icone->value}")
            ->values()
            ->all();
    }

    private static function rotuloDoIcone(string $icone): string
    {
        $desenho = svg($icone, '', ['style' => 'width: 1.25rem; height: 1.25rem; flex-shrink: 0;'])->toHtml();

        return '<span style="display: flex; align-items: center; gap: .5rem;">'.$desenho.e(Str::after($icone, 'heroicon-o-')).'</span>';
    }
}
