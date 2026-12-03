<?php

namespace Tests\Unit\Services\Import;

use App\Enums\DataType;
use App\Services\Import\CastException;
use App\Services\Import\ValueCaster;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValueCasterTest extends TestCase
{
    /**
     * @return array<string, array{mixed, DataType}>
     */
    public static function emptyCells(): array
    {
        $cases = [];

        foreach (DataType::cases() as $type) {
            $cases["null as {$type->value}"] = [null, $type];
            $cases["empty string as {$type->value}"] = ['', $type];
            $cases["whitespace as {$type->value}"] = ['   ', $type];
        }

        return $cases;
    }

    #[DataProvider('emptyCells')]
    public function test_casts_empty_cells_to_null(mixed $value, DataType $type): void
    {
        $this->assertNull((new ValueCaster)->cast($value, $type));
    }

    /**
     * @return array<string, array{mixed, DataType, string|int|bool}>
     */
    public static function readableValues(): array
    {
        return [
            'string is trimmed' => ['  K-1001 ', DataType::String, 'K-1001'],
            'integer as string' => [3, DataType::String, '3'],
            'decimal as string' => [24.99, DataType::String, '24.99'],
            'checkbox as string' => [true, DataType::String, 'TRUE'],
            'string of 255 characters' => [str_repeat('ж', 255), DataType::String, str_repeat('ж', 255)],
            'long text' => [str_repeat('a', 1000), DataType::Text, str_repeat('a', 1000)],

            'integer cell' => [3, DataType::Integer, 3],
            'whole float cell' => [3.0, DataType::Integer, 3],
            'integer text' => ['42', DataType::Integer, 42],
            'negative integer text' => ['-7', DataType::Integer, -7],
            'integer with comma thousands' => ['1,234', DataType::Integer, 1234],
            'integer with space thousands' => ['1 234 567', DataType::Integer, 1234567],
            'integer with dot thousands' => ['1.234.567', DataType::Integer, 1234567],
            'whole number with zero fraction' => ['12.00', DataType::Integer, 12],

            'decimal cell' => [24.99, DataType::Decimal, '24.9900'],
            'integer cell as decimal' => [119, DataType::Decimal, '119.0000'],
            'dollar amount' => ['$24.99', DataType::Decimal, '24.9900'],
            'dollar amount with thousands' => ['$1,249.00', DataType::Decimal, '1249.0000'],
            'decimal comma' => ['59,90', DataType::Decimal, '59.9000'],
            'space thousands and decimal comma' => ['1 234,50', DataType::Decimal, '1234.5000'],
            'non-breaking space thousands' => ["1\u{00A0}234,50", DataType::Decimal, '1234.5000'],
            'dot thousands and decimal comma' => ['1.234,50', DataType::Decimal, '1234.5000'],
            'trailing currency symbol' => ['12,50 €', DataType::Decimal, '12.5000'],
            'negative dollar amount' => ['-$12.00', DataType::Decimal, '-12.0000'],
            'accounting negative' => ['(12.00)', DataType::Decimal, '-12.0000'],
            'percent text' => ['10%', DataType::Decimal, '0.1000'],
            'zero percent' => ['0%', DataType::Decimal, '0.0000'],
            'leading decimal point' => ['.5', DataType::Decimal, '0.5000'],
            'rounded to four decimals' => [1.23456, DataType::Decimal, '1.2346'],

            'iso date' => ['2026-11-28', DataType::Date, '2026-11-28'],
            'dotted day-first date' => ['28.11.2026', DataType::Date, '2026-11-28'],
            'us slash date' => ['11/28/2026', DataType::Date, '2026-11-28'],
            'slash date with day above 12' => ['28/11/2026', DataType::Date, '2026-11-28'],
            'ambiguous slash date read month first' => ['03/04/2026', DataType::Date, '2026-03-04'],
            'short month name' => ['28 Nov 2026', DataType::Date, '2026-11-28'],
            'long month name first' => ['November 28, 2026', DataType::Date, '2026-11-28'],
            'serial date' => [46354, DataType::Date, '2026-11-28'],
            'date ignores time part' => ['2026-11-28 14:05', DataType::Date, '2026-11-28'],

            'iso datetime' => ['2026-11-28 14:05:09', DataType::DateTime, '2026-11-28 14:05:09'],
            'iso datetime with T' => ['2026-11-28T14:05', DataType::DateTime, '2026-11-28 14:05:00'],
            'us datetime with pm' => ['11/28/2026 2:05:09 PM', DataType::DateTime, '2026-11-28 14:05:09'],
            'twelve am is midnight' => ['11/28/2026 12:30 am', DataType::DateTime, '2026-11-28 00:30:00'],
            'dotted datetime' => ['28.11.2026 09:15', DataType::DateTime, '2026-11-28 09:15:00'],
            'date only as datetime' => ['2026-11-28', DataType::DateTime, '2026-11-28 00:00:00'],
            'serial datetime' => [46354.75, DataType::DateTime, '2026-11-28 18:00:00'],

            'checkbox true' => [true, DataType::Boolean, true],
            'checkbox false' => [false, DataType::Boolean, false],
            'yes' => ['yes', DataType::Boolean, true],
            'No in title case' => ['No', DataType::Boolean, false],
            'TRUE text' => ['TRUE', DataType::Boolean, true],
            'y' => ['y', DataType::Boolean, true],
            'off' => ['off', DataType::Boolean, false],
            'one' => [1, DataType::Boolean, true],
            'zero text' => ['0', DataType::Boolean, false],
        ];
    }

    #[DataProvider('readableValues')]
    public function test_casts_readable_values(mixed $value, DataType $type, string|int|bool $expected): void
    {
        $this->assertSame($expected, (new ValueCaster)->cast($value, $type));
    }

    /**
     * @return array<string, array{mixed, DataType, string}>
     */
    public static function unreadableValues(): array
    {
        return [
            'string over 255 characters' => [str_repeat('a', 256), DataType::String, 'longer than 255 characters'],
            'text over 64 KB' => [str_repeat('a', 65536), DataType::Text, 'longer than 65535 bytes'],

            'word as integer' => ['oops', DataType::Integer, 'Cannot read "oops" as a whole number.'],
            'fraction as integer' => [2.5, DataType::Integer, 'Cannot read "2.5" as a whole number.'],
            'fraction text as integer' => ['2,5', DataType::Integer, 'Cannot read "2,5" as a whole number.'],
            'percent as integer' => ['10%', DataType::Integer, 'Cannot read "10%" as a whole number.'],
            'integer beyond 64 bits' => ['99999999999999999999', DataType::Integer, 'is too large'],
            'checkbox as integer' => [true, DataType::Integer, 'Cannot read "1" as a whole number.'],

            'word as decimal' => ['oops', DataType::Decimal, 'Cannot read "oops" as a number.'],
            'number with unit' => ['12 kg', DataType::Decimal, 'Cannot read "12 kg" as a number.'],
            'misplaced thousands separators' => ['1,2,3', DataType::Decimal, 'Cannot read "1,2,3" as a number.'],
            'two decimal points' => ['1.2.3,4', DataType::Decimal, 'Cannot read "1.2.3,4" as a number.'],
            'two signs' => ['--5', DataType::Decimal, 'Cannot read "--5" as a number.'],
            'decimal beyond 11 integer digits' => [123456789012.5, DataType::Decimal, 'is too large'],

            'word as date' => ['oops', DataType::Date, 'Cannot read "oops" as a date.'],
            'impossible day' => ['31.02.2026', DataType::Date, 'Cannot read "31.02.2026" as a date.'],
            'impossible month' => ['2026-13-01', DataType::Date, 'Cannot read "2026-13-01" as a date.'],
            'relative date words' => ['tomorrow', DataType::Date, 'Cannot read "tomorrow" as a date.'],
            'serial before 1900' => [0, DataType::Date, 'Cannot read "0" as a date.'],
            'number text as date' => ['46354', DataType::Date, 'Cannot read "46354" as a date.'],
            'impossible hour' => ['2026-11-28 25:00', DataType::DateTime, 'Cannot read "2026-11-28 25:00" as a date and time.'],
            'thirteen pm' => ['11/28/2026 13:00 PM', DataType::DateTime, 'Cannot read "11/28/2026 13:00 PM" as a date and time.'],

            'word as boolean' => ['maybe', DataType::Boolean, 'Cannot read "maybe" as yes or no.'],
            'number other than one or zero' => [2, DataType::Boolean, 'Cannot read "2" as yes or no.'],
        ];
    }

    #[DataProvider('unreadableValues')]
    public function test_rejects_unreadable_values_with_a_reason(mixed $value, DataType $type, string $reason): void
    {
        $this->expectException(CastException::class);
        $this->expectExceptionMessage($reason);

        (new ValueCaster)->cast($value, $type);
    }

    public function test_shortens_long_values_in_the_rejection_reason(): void
    {
        $this->expectException(CastException::class);
        $this->expectExceptionMessage('Cannot read "'.str_repeat('x', 49).'…" as a number.');

        (new ValueCaster)->cast(str_repeat('x', 200), DataType::Decimal);
    }
}
