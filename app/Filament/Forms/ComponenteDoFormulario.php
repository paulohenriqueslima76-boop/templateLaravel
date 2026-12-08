<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use App\Enums\TipoCampo;
use App\Enums\TipoComponente;
use App\Filament\Forms\Components\CampoFk;
use App\Modulos\est\Models\est_model_formulario_campo;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Support\RawJs;
use Illuminate\Support\Facades\Hash;

/**
 * Transforma um registro de est_formulario_campo no componente da tela.
 */
class ComponenteDoFormulario
{
    public static function make(est_model_formulario_campo $item, bool $registroNovo): Field
    {
        $campo = $item->campo;
        $nome = $campo->coluna();
        // Um campo de senha continua protegido mesmo que outro formulário peça texto.
        $tipo = $campo->ehSenha() ? TipoComponente::Senha : $item->tipo;
        $mascara = $tipo->mascaras($campo) === null ? null : $item->mascara;

        $componente = match ($tipo) {
            TipoComponente::Texto => TextInput::make($nome),
            TipoComponente::AreaDeTexto => Textarea::make($nome)->rows(3),
            TipoComponente::Numero => TextInput::make($nome),
            TipoComponente::Email => TextInput::make($nome)->email(),
            TipoComponente::Telefone => TextInput::make($nome)->tel(),
            TipoComponente::Senha => self::senha($nome, $registroNovo),
            TipoComponente::Fk => CampoFk::make($nome)->ligacao($campo),
            TipoComponente::SimNao => Toggle::make($nome),
            TipoComponente::CaixaDeSelecao => Checkbox::make($nome),
            TipoComponente::Data => DatePicker::make($nome),
            TipoComponente::DataHora => DateTimePicker::make($nome)->seconds(str_ends_with((string) $mascara, ':ss')),
            TipoComponente::Hora => TimePicker::make($nome)->seconds($mascara === 'hh:mm:ss'),
            TipoComponente::Cor => ColorPicker::make($nome),
        };

        match (true) {
            $tipo === TipoComponente::Numero => self::numero($componente, $campo->tipo, $mascara),
            default => self::validarPeloTipo($componente, $campo->tipo),
        };

        if (filled($mascara)) {
            self::aplicarMascara($componente, $tipo, $mascara);
        }

        $componente
            ->label($item->nome)
            ->helperText($tipo === TipoComponente::Senha && ! $registroNovo ? 'Deixe em branco para manter a senha atual.' : $campo->texto_ajuda)
            // Uma senha já gravada não precisa ser digitada de novo.
            ->required($item->obrigatorio && ($tipo !== TipoComponente::Senha || $registroNovo));

        if ($item->somente_leitura) {
            $componente instanceof CampoFk ? $componente->apenasConsulta() : $componente->disabled();
        }

        return $componente;
    }

    /**
     * Guardada cifrada: o valor gravado nunca volta para a tela, e em branco
     * mantém o que já existe.
     */
    private static function senha(string $nome, bool $registroNovo): TextInput
    {
        return TextInput::make($nome)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->dehydrated(fn (?string $state): bool => filled($state))
            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state));
    }

    private static function numero(TextInput $componente, TipoCampo $tipo, ?string $mascara): void
    {
        if (blank($mascara)) {
            $componente->numeric();
            self::validarPeloTipo($componente, $tipo);

            return;
        }

        $casas = $mascara === '1.234,56' ? 2 : 0;
        $semSinal = str_starts_with($tipo->value, 'unsigned');

        $componente
            ->inputMode('decimal')
            ->mask(RawJs::make("\$money(\$input, ',', '.', {$casas})"))
            ->formatStateUsing(fn (mixed $state): ?string => blank($state) ? null : number_format((float) $state, $casas, ',', '.'))
            ->dehydrateStateUsing(fn (mixed $state): ?string => blank($state) ? null : str_replace(['.', ','], ['', '.'], (string) $state))
            ->rule('regex:/^'.($semSinal ? '' : '-?').'(\d{1,3}(\.\d{3})*|\d+)'.($casas > 0 ? '(,\d{1,2})?' : '').'$/');
    }

    private static function aplicarMascara(Field $componente, TipoComponente $tipo, string $mascara): void
    {
        if ($componente instanceof TextInput && $tipo !== TipoComponente::Numero) {
            // No navegador, 9 é número, a é letra e * é qualquer um dos dois.
            $componente
                ->mask(strtr($mascara, ['#' => '9', 'A' => 'a']))
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($mascara): void {
                    if (preg_match(self::expressaoDaMascara($mascara), (string) $value) !== 1) {
                        $fail("Use o formato {$mascara}.");
                    }
                });

            return;
        }

        if ($componente instanceof DatePicker || $componente instanceof DateTimePicker) {
            $formato = strtr($mascara, ['dd' => 'd', 'mm/' => 'm/', 'aaaa' => 'Y', 'aa' => 'y', 'hh' => 'H', ':mm' => ':i', ':ss' => ':s']);

            if (! $componente instanceof TimePicker) {
                $componente->native(false)->displayFormat($formato);
            }
        }
    }

    /**
     * # (ou 9) é um número, A (ou a) uma letra, * qualquer um dos dois; o resto
     * é literal.
     */
    private static function expressaoDaMascara(string $mascara): string
    {
        $partes = array_map(fn (string $caractere): string => match ($caractere) {
            '#', '9' => '\d',
            'A', 'a' => '\p{L}',
            '*' => '[\p{L}\d]',
            default => preg_quote($caractere, '/'),
        }, mb_str_split($mascara));

        return '/^'.implode('', $partes).'$/u';
    }

    /**
     * Impede valores que a coluna não aceita.
     */
    private static function validarPeloTipo(Field $componente, TipoCampo $tipo): void
    {
        match ($tipo) {
            TipoCampo::String, TipoCampo::Char, TipoCampo::TinyText => $componente instanceof CampoFk ? null : $componente->rule('max:255'),
            TipoCampo::Integer, TipoCampo::TinyInteger, TipoCampo::SmallInteger, TipoCampo::MediumInteger, TipoCampo::BigInteger, TipoCampo::Year => $componente->rule('integer'),
            TipoCampo::UnsignedInteger, TipoCampo::UnsignedTinyInteger, TipoCampo::UnsignedSmallInteger, TipoCampo::UnsignedMediumInteger => $componente->rules(['integer', 'min:0']),
            TipoCampo::Uuid => $componente->rule('uuid'),
            TipoCampo::Ulid => $componente->rule('ulid'),
            TipoCampo::IpAddress => $componente->rule('ip'),
            TipoCampo::MacAddress => $componente->rule('mac_address'),
            default => null,
        };
    }
}
