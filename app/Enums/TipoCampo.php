<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Tipos de coluna das migrations que o Laravel suporta em todos os bancos
 * (MySQL, MariaDB, PostgreSQL, SQLite e SQL Server). O valor é o nome do método
 * do Blueprint.
 *
 * Ficam de fora: os específicos de um banco (set, vector, tsvector), os que
 * exigem uma lista de valores (enum) e os de autoincremento (a chave `id` já é
 * criada automaticamente).
 */
enum TipoCampo: string implements HasLabel
{
    case String = 'string';
    case Char = 'char';
    case TinyText = 'tinyText';
    case Text = 'text';
    case MediumText = 'mediumText';
    case LongText = 'longText';
    case Integer = 'integer';
    case TinyInteger = 'tinyInteger';
    case SmallInteger = 'smallInteger';
    case MediumInteger = 'mediumInteger';
    case BigInteger = 'bigInteger';
    case UnsignedInteger = 'unsignedInteger';
    case UnsignedTinyInteger = 'unsignedTinyInteger';
    case UnsignedSmallInteger = 'unsignedSmallInteger';
    case UnsignedMediumInteger = 'unsignedMediumInteger';
    case UnsignedBigInteger = 'unsignedBigInteger';
    case Decimal = 'decimal';
    case Float = 'float';
    case Double = 'double';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'dateTime';
    case DateTimeTz = 'dateTimeTz';
    case Time = 'time';
    case TimeTz = 'timeTz';
    case Timestamp = 'timestamp';
    case TimestampTz = 'timestampTz';
    case Year = 'year';
    case Json = 'json';
    case Jsonb = 'jsonb';
    case Binary = 'binary';
    case Uuid = 'uuid';
    case Ulid = 'ulid';
    case IpAddress = 'ipAddress';
    case MacAddress = 'macAddress';
    case Geometry = 'geometry';
    case Geography = 'geography';

    public function getLabel(): string
    {
        return $this->value;
    }

    /**
     * Se uma coluna deste tipo pode ser única e referenciada por chave estrangeira.
     */
    public function podeSerLigacao(): bool
    {
        return ! in_array($this, [
            self::TinyText, self::Text, self::MediumText, self::LongText, self::Json, self::Jsonb,
            self::Binary, self::Geometry, self::Geography, self::Boolean, self::Float, self::Double,
        ], true);
    }

    /**
     * Cast do Eloquent usado no model gerado, quando o tipo pede um.
     */
    public function cast(): ?string
    {
        return match ($this) {
            self::Integer, self::TinyInteger, self::SmallInteger, self::MediumInteger, self::BigInteger,
            self::UnsignedInteger, self::UnsignedTinyInteger, self::UnsignedSmallInteger,
            self::UnsignedMediumInteger, self::UnsignedBigInteger, self::Year => 'integer',
            self::Decimal => 'decimal:2',
            self::Float, self::Double => 'float',
            self::Boolean => 'boolean',
            self::Date => 'date',
            self::DateTime, self::DateTimeTz, self::Timestamp, self::TimestampTz => 'datetime',
            self::Json, self::Jsonb => 'array',
            default => null,
        };
    }
}
