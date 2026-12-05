<?php

namespace App\Enums;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;

/**
 * The type a source value is cast to, and the column type created for it in a target table.
 */
enum DataTypeEnum: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Date = 'date';
    case DateTime = 'datetime';
    case Boolean = 'boolean';

    /**
     * Add a column of this type to a table definition.
     */
    public function addColumn(Blueprint $table, string $column): ColumnDefinition
    {
        return match ($this) {
            self::String => $table->string($column),
            self::Text => $table->text($column),
            self::Integer => $table->bigInteger($column),
            self::Decimal => $table->decimal($column, 15, 4),
            self::Date => $table->date($column),
            self::DateTime => $table->dateTime($column),
            self::Boolean => $table->boolean($column),
        };
    }

    /**
     * Whether a column of this type can be part of a unique key (MySQL cannot index TEXT without a prefix length).
     */
    public function canBeKey(): bool
    {
        return $this !== self::Text;
    }
}
