<?php

declare(strict_types=1);

namespace App\Enums;

use App\Modulos\est\Models\est_model_campo;
use Filament\Support\Contracts\HasLabel;

/**
 * Tipos de componente de um formulário.
 */
enum TipoComponente: string implements HasLabel
{
    case Texto = 'texto';
    case AreaDeTexto = 'area_de_texto';
    case Numero = 'numero';
    case Email = 'email';
    case Telefone = 'telefone';
    case Senha = 'senha';
    case Fk = 'fk';
    case SimNao = 'sim_nao';
    case CaixaDeSelecao = 'caixa_de_selecao';
    case Data = 'data';
    case DataHora = 'data_hora';
    case Hora = 'hora';
    case Cor = 'cor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Texto => 'Texto',
            self::AreaDeTexto => 'Área de texto',
            self::Numero => 'Número',
            self::Email => 'E-mail',
            self::Telefone => 'Telefone',
            self::Senha => 'Senha',
            self::Fk => 'FK (chave estrangeira)',
            self::SimNao => 'Sim / Não',
            self::CaixaDeSelecao => 'Caixa de seleção',
            self::Data => 'Data',
            self::DataHora => 'Data e hora',
            self::Hora => 'Hora',
            self::Cor => 'Cor',
        };
    }

    /**
     * Componentes que servem para o campo; o primeiro é o sugerido. Vazio quando
     * o tipo do campo não pode ser preenchido em um formulário.
     *
     * @return list<self>
     */
    public static function compativeis(est_model_campo $campo): array
    {
        if ($campo->tabela_ligacao_id !== null) {
            return [self::Fk];
        }

        return match ($campo->tipo) {
            TipoCampo::String, TipoCampo::Char => [self::Texto, self::AreaDeTexto, self::Email, self::Telefone, self::Senha, self::Cor],
            TipoCampo::TinyText, TipoCampo::Text, TipoCampo::MediumText, TipoCampo::LongText => [self::AreaDeTexto, self::Texto],
            TipoCampo::Uuid, TipoCampo::Ulid, TipoCampo::IpAddress, TipoCampo::MacAddress => [self::Texto],
            TipoCampo::Boolean => [self::SimNao, self::CaixaDeSelecao],
            TipoCampo::Date => [self::Data],
            TipoCampo::DateTime, TipoCampo::DateTimeTz, TipoCampo::Timestamp, TipoCampo::TimestampTz => [self::DataHora],
            TipoCampo::Time, TipoCampo::TimeTz => [self::Hora],
            TipoCampo::Json, TipoCampo::Jsonb, TipoCampo::Binary, TipoCampo::Geometry, TipoCampo::Geography => [],
            default => [self::Numero],
        };
    }

    /**
     * Máscaras que o componente aceita para o campo: nulo quando não tem máscara,
     * lista vazia quando o formato é livre, ou as opções prontas.
     *
     * @return list<string>|null
     */
    public function mascaras(est_model_campo $campo): ?array
    {
        return match ($this) {
            self::Texto, self::Telefone => in_array($campo->tipo, [TipoCampo::String, TipoCampo::Char], true) ? [] : null,
            self::Numero => match (true) {
                in_array($campo->tipo, [TipoCampo::Decimal, TipoCampo::Float, TipoCampo::Double], true) => ['1.234,56'],
                $campo->tipo === TipoCampo::Year => null,
                default => ['1.234'],
            },
            self::Data => ['dd/mm/aaaa', 'mm/aaaa', 'dd/mm/aa'],
            self::DataHora => ['dd/mm/aaaa hh:mm', 'dd/mm/aaaa hh:mm:ss'],
            self::Hora => ['hh:mm', 'hh:mm:ss'],
            default => null,
        };
    }
}
