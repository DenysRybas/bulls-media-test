<?php

namespace Tests\Unit\Services\Import;

use App\Enums\DataTypeEnum;
use App\Services\Import\CastException;
use App\Services\Import\ValueCaster;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValueCasterTest extends TestCase
{
    /**
     * @return array<string, array{mixed, DataTypeEnum}>
     */
    public static function emptyCells(): array
    {
        $cases = [];

        foreach (DataTypeEnum::cases() as $type) {
            $cases["null as {$type->value}"] = [null, $type];
            $cases["empty string as {$type->value}"] = ['', $type];
            $cases["whitespace as {$type->value}"] = ['   ', $type];
        }

        return $cases;
    }

    #[DataProvider('emptyCells')]
    public function test_casts_empty_cells_to_null(mixed $value, DataTypeEnum $type): void
    {
        $this->assertNull((new ValueCaster)->cast($value, $type));
    }

    /**
     * @return array<string, array{mixed, DataTypeEnum, string|int|bool}>
     */
    public static function readableValues(): array
    {
        return [
            'string is trimmed' => ['  K-1001 ', DataTypeEnum::String, 'K-1001'],
            'integer as string' => [3, DataTypeEnum::String, '3'],
            'decimal as string' => [24.99, DataTypeEnum::String, '24.99'],
            'checkbox as string' => [true, DataTypeEnum::String, 'TRUE'],
            'string of 255 characters' => [str_repeat('ж', 255), DataTypeEnum::String, str_repeat('ж', 255)],
            'long text' => [str_repeat('a', 1000), DataTypeEnum::Text, str_repeat('a', 1000)],

            'integer cell' => [3, DataTypeEnum::Integer, 3],
            'whole float cell' => [3.0, DataTypeEnum::Integer, 3],
            'integer text' => ['42', DataTypeEnum::Integer, 42],
            'negative integer text' => ['-7', DataTypeEnum::Integer, -7],
            'integer with comma thousands' => ['1,234', DataTypeEnum::Integer, 1234],
            'integer with space thousands' => ['1 234 567', DataTypeEnum::Integer, 1234567],
            'integer with dot thousands' => ['1.234.567', DataTypeEnum::Integer, 1234567],
            'whole number with zero fraction' => ['12.00', DataTypeEnum::Integer, 12],

            'decimal cell' => [24.99, DataTypeEnum::Decimal, '24.9900'],
            'integer cell as decimal' => [119, DataTypeEnum::Decimal, '119.0000'],
            'dollar amount' => ['$24.99', DataTypeEnum::Decimal, '24.9900'],
            'dollar amount with thousands' => ['$1,249.00', DataTypeEnum::Decimal, '1249.0000'],
            'decimal comma' => ['59,90', DataTypeEnum::Decimal, '59.9000'],
            'space thousands and decimal comma' => ['1 234,50', DataTypeEnum::Decimal, '1234.5000'],
            'non-breaking space thousands' => ["1\u{00A0}234,50", DataTypeEnum::Decimal, '1234.5000'],
            'dot thousands and decimal comma' => ['1.234,50', DataTypeEnum::Decimal, '1234.5000'],
            'trailing currency symbol' => ['12,50 €', DataTypeEnum::Decimal, '12.5000'],
            'negative dollar amount' => ['-$12.00', DataTypeEnum::Decimal, '-12.0000'],
            'accounting negative' => ['(12.00)', DataTypeEnum::Decimal, '-12.0000'],
            'percent text' => ['10%', DataTypeEnum::Decimal, '0.1000'],
            'zero percent' => ['0%', DataTypeEnum::Decimal, '0.0000'],
            'leading decimal point' => ['.5', DataTypeEnum::Decimal, '0.5000'],
            'rounded to four decimals' => [1.23456, DataTypeEnum::Decimal, '1.2346'],

            'iso date' => ['2026-11-28', DataTypeEnum::Date, '2026-11-28'],
            'dotted day-first date' => ['28.11.2026', DataTypeEnum::Date, '2026-11-28'],
            'us slash date' => ['11/28/2026', DataTypeEnum::Date, '2026-11-28'],
            'slash date with day above 12' => ['28/11/2026', DataTypeEnum::Date, '2026-11-28'],
            'ambiguous slash date read month first' => ['03/04/2026', DataTypeEnum::Date, '2026-03-04'],
            'short month name' => ['28 Nov 2026', DataTypeEnum::Date, '2026-11-28'],
            'long month name first' => ['November 28, 2026', DataTypeEnum::Date, '2026-11-28'],
            'serial date' => [46354, DataTypeEnum::Date, '2026-11-28'],
            'date ignores time part' => ['2026-11-28 14:05', DataTypeEnum::Date, '2026-11-28'],

            'iso datetime' => ['2026-11-28 14:05:09', DataTypeEnum::DateTime, '2026-11-28 14:05:09'],
            'iso datetime with T' => ['2026-11-28T14:05', DataTypeEnum::DateTime, '2026-11-28 14:05:00'],
            'us datetime with pm' => ['11/28/2026 2:05:09 PM', DataTypeEnum::DateTime, '2026-11-28 14:05:09'],
            'twelve am is midnight' => ['11/28/2026 12:30 am', DataTypeEnum::DateTime, '2026-11-28 00:30:00'],
            'dotted datetime' => ['28.11.2026 09:15', DataTypeEnum::DateTime, '2026-11-28 09:15:00'],
            'date only as datetime' => ['2026-11-28', DataTypeEnum::DateTime, '2026-11-28 00:00:00'],
            'serial datetime' => [46354.75, DataTypeEnum::DateTime, '2026-11-28 18:00:00'],

            'checkbox true' => [true, DataTypeEnum::Boolean, true],
            'checkbox false' => [false, DataTypeEnum::Boolean, false],
            'yes' => ['yes', DataTypeEnum::Boolean, true],
            'No in title case' => ['No', DataTypeEnum::Boolean, false],
            'TRUE text' => ['TRUE', DataTypeEnum::Boolean, true],
            'y' => ['y', DataTypeEnum::Boolean, true],
            'off' => ['off', DataTypeEnum::Boolean, false],
            'one' => [1, DataTypeEnum::Boolean, true],
            'zero text' => ['0', DataTypeEnum::Boolean, false],
        ];
    }

    #[DataProvider('readableValues')]
    public function test_casts_readable_values(mixed $value, DataTypeEnum $type, string|int|bool $expected): void
    {
        $this->assertSame($expected, (new ValueCaster)->cast($value, $type));
    }

    /**
     * @return array<string, array{mixed, DataTypeEnum, string}>
     */
    public static function unreadableValues(): array
    {
        return [
            'string over 255 characters' => [str_repeat('a', 256), DataTypeEnum::String, 'longer than 255 characters'],
            'text over 64 KB' => [str_repeat('a', 65536), DataTypeEnum::Text, 'longer than 65535 bytes'],

            'word as integer' => ['oops', DataTypeEnum::Integer, 'Cannot read "oops" as a whole number.'],
            'fraction as integer' => [2.5, DataTypeEnum::Integer, 'Cannot read "2.5" as a whole number.'],
            'fraction text as integer' => ['2,5', DataTypeEnum::Integer, 'Cannot read "2,5" as a whole number.'],
            'percent as integer' => ['10%', DataTypeEnum::Integer, 'Cannot read "10%" as a whole number.'],
            'integer beyond 64 bits' => ['99999999999999999999', DataTypeEnum::Integer, 'is too large'],
            'checkbox as integer' => [true, DataTypeEnum::Integer, 'Cannot read "1" as a whole number.'],

            'word as decimal' => ['oops', DataTypeEnum::Decimal, 'Cannot read "oops" as a number.'],
            'number with unit' => ['12 kg', DataTypeEnum::Decimal, 'Cannot read "12 kg" as a number.'],
            'misplaced thousands separators' => ['1,2,3', DataTypeEnum::Decimal, 'Cannot read "1,2,3" as a number.'],
            'two decimal points' => ['1.2.3,4', DataTypeEnum::Decimal, 'Cannot read "1.2.3,4" as a number.'],
            'two signs' => ['--5', DataTypeEnum::Decimal, 'Cannot read "--5" as a number.'],
            'decimal beyond 11 integer digits' => [123456789012.5, DataTypeEnum::Decimal, 'is too large'],

            'word as date' => ['oops', DataTypeEnum::Date, 'Cannot read "oops" as a date.'],
            'impossible day' => ['31.02.2026', DataTypeEnum::Date, 'Cannot read "31.02.2026" as a date.'],
            'impossible month' => ['2026-13-01', DataTypeEnum::Date, 'Cannot read "2026-13-01" as a date.'],
            'relative date words' => ['tomorrow', DataTypeEnum::Date, 'Cannot read "tomorrow" as a date.'],
            'serial before 1900' => [0, DataTypeEnum::Date, 'Cannot read "0" as a date.'],
            'number text as date' => ['46354', DataTypeEnum::Date, 'Cannot read "46354" as a date.'],
            'impossible hour' => ['2026-11-28 25:00', DataTypeEnum::DateTime, 'Cannot read "2026-11-28 25:00" as a date and time.'],
            'thirteen pm' => ['11/28/2026 13:00 PM', DataTypeEnum::DateTime, 'Cannot read "11/28/2026 13:00 PM" as a date and time.'],

            'word as boolean' => ['maybe', DataTypeEnum::Boolean, 'Cannot read "maybe" as yes or no.'],
            'number other than one or zero' => [2, DataTypeEnum::Boolean, 'Cannot read "2" as yes or no.'],
        ];
    }

    #[DataProvider('unreadableValues')]
    public function test_rejects_unreadable_values_with_a_reason(mixed $value, DataTypeEnum $type, string $reason): void
    {
        $this->expectException(CastException::class);
        $this->expectExceptionMessage($reason);

        (new ValueCaster)->cast($value, $type);
    }

    public function test_shortens_long_values_in_the_rejection_reason(): void
    {
        $this->expectException(CastException::class);
        $this->expectExceptionMessage('Cannot read "'.str_repeat('x', 49).'…" as a number.');

        (new ValueCaster)->cast(str_repeat('x', 200), DataTypeEnum::Decimal);
    }
}
