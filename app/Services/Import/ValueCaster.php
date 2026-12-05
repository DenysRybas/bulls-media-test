<?php

namespace App\Services\Import;

use App\Enums\DataTypeEnum;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Converts a raw cell value from the Sheets API into the value written to a column of the given data type.
 *
 * Empty cells become null. A value that cannot be read as its type throws a CastException,
 * so the importer can skip that row and keep going.
 */
class ValueCaster
{
    /** Length of a `string` column (VARCHAR(255)), in characters. */
    private const int STRING_MAX_CHARACTERS = 255;

    /** Size of a `text` column (TEXT), in bytes. */
    private const int TEXT_MAX_BYTES = 65535;

    /** A `decimal` column is DECIMAL(15, 4): 11 digits before the point, 4 after. */
    private const int DECIMAL_SCALE = 4;

    private const float DECIMAL_LIMIT = 1e11;

    /** Google serial dates count days from 1899-12-30; this is 9999-12-31. */
    private const int MAX_SERIAL_DATE = 2958465;

    private const array TRUE_WORDS = ['true', 'yes', 'y', '1', 'on'];

    private const array FALSE_WORDS = ['false', 'no', 'n', '0', 'off'];

    private const string TIME_PATTERN = '(?:[T\s]+(?<hour>\d{1,2}):(?<minute>\d{2})(?::(?<second>\d{2})(?:\.\d+)?)?\s*(?<meridiem>[ap]m)?)?';

    /**
     * @return string|int|bool|null Dates as `Y-m-d`, datetimes as `Y-m-d H:i:s`, decimals as a string with 4 decimals.
     *
     * @throws CastException
     */
    public function cast(mixed $value, DataTypeEnum $type): string|int|bool|null
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '') {
            return null;
        }

        return match ($type) {
            DataTypeEnum::String => $this->toString($value),
            DataTypeEnum::Text => $this->toText($value),
            DataTypeEnum::Integer => $this->toInteger($value),
            DataTypeEnum::Decimal => $this->toDecimal($value),
            DataTypeEnum::Date => $this->toDateTime($value, 'a date')->format('Y-m-d'),
            DataTypeEnum::DateTime => $this->toDateTime($value, 'a date and time')->format('Y-m-d H:i:s'),
            DataTypeEnum::Boolean => $this->toBoolean($value),
        };
    }

    private function toString(mixed $value): string
    {
        $string = $this->stringify($value);

        if (mb_strlen($string) > self::STRING_MAX_CHARACTERS) {
            throw new CastException('The text is longer than '.self::STRING_MAX_CHARACTERS.' characters; map this column as text instead.');
        }

        return $string;
    }

    private function toText(mixed $value): string
    {
        $string = $this->stringify($value);

        if (strlen($string) > self::TEXT_MAX_BYTES) {
            throw new CastException('The text is longer than '.self::TEXT_MAX_BYTES.' bytes.');
        }

        return $string;
    }

    private function stringify(mixed $value): string
    {
        return match (true) {
            is_string($value) => $value,
            is_bool($value) => $value ? 'TRUE' : 'FALSE',
            is_int($value), is_float($value) => (string) $value,
            default => throw new CastException('Unsupported cell value of type '.get_debug_type($value).'.'),
        };
    }

    private function toInteger(mixed $value): int
    {
        $number = $this->toNumber($value, 'a whole number');

        if (is_int($number)) {
            return $number;
        }

        if (floor($number) !== $number) {
            throw new CastException("Cannot read {$this->describe($value)} as a whole number.");
        }

        if ($number < PHP_INT_MIN || $number >= PHP_INT_MAX) {
            throw new CastException("The number {$this->describe($value)} is too large.");
        }

        return (int) $number;
    }

    private function toDecimal(mixed $value): string
    {
        $number = round((float) $this->toNumber($value, 'a number'), self::DECIMAL_SCALE);

        if (abs($number) >= self::DECIMAL_LIMIT) {
            throw new CastException("The number {$this->describe($value)} is too large.");
        }

        return number_format($number, self::DECIMAL_SCALE, '.', '');
    }

    /**
     * Read a number from a numeric cell or from text such as "1 234,50", "$1,249.00", "(12.00)" or "12%".
     *
     * A lone comma followed by exactly three digits ("1,234") is a thousands separator; otherwise it is
     * the decimal separator ("59,90"). A lone dot is always the decimal separator. When both appear,
     * the last one is the decimal separator.
     */
    private function toNumber(mixed $value, string $expected): int|float
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) && is_finite($value)) {
            return $value;
        }

        if (! is_string($value)) {
            throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
        }

        $compact = preg_replace('/[\s\x{00A0}\x{2009}\x{202F}\']+/u', '', $value) ?? '';
        $isParenthesised = preg_match('/^\((.+)\)$/', $compact, $parenthesised) === 1;

        if ($isParenthesised) {
            $compact = $parenthesised[1];
        }

        $pattern = '/^(?<sign>[-+\x{2212}]?)\p{Sc}?(?<signAfterCurrency>[-+\x{2212}]?)(?<digits>[\d.,]*\d[\d.,]*)(?<percent>%?)\p{Sc}?$/u';
        $isMatched = preg_match($pattern, $compact, $parts) === 1;
        $sign = $isMatched ? $parts['sign'].$parts['signAfterCurrency'] : '';
        $plain = $isMatched ? $this->removeSeparators($parts['digits']) : null;

        if ($plain === null || mb_strlen($sign) > 1 || ($isParenthesised && $sign !== '')) {
            throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
        }

        $isNegative = $isParenthesised || $sign === '-' || $sign === "\u{2212}";
        $plain = ($isNegative ? '-' : '').$plain;

        if ($parts['percent'] === '%') {
            return (float) $plain / 100;
        }

        return filter_var($plain, FILTER_VALIDATE_INT) !== false ? (int) $plain : (float) $plain;
    }

    /**
     * Turn "1,234.50", "1.234,50" or "59,90" into "1234.50", "1234.50" or "59.90"; null when the grouping is malformed.
     */
    private function removeSeparators(string $digits): ?string
    {
        $hasDot = str_contains($digits, '.');
        $hasComma = str_contains($digits, ',');

        $decimalSeparator = match (true) {
            $hasDot && $hasComma => strrpos($digits, '.') > strrpos($digits, ',') ? '.' : ',',
            $hasComma => substr_count($digits, ',') > 1 || preg_match('/^[1-9]\d{0,2},\d{3}$/', $digits) === 1 ? null : ',',
            $hasDot => substr_count($digits, '.') > 1 ? null : '.',
            default => null,
        };

        $thousandsSeparator = match (true) {
            $decimalSeparator === '.' => ',',
            $decimalSeparator === ',' => '.',
            $hasComma => ',',
            default => '.',
        };

        $thousands = preg_quote($thousandsSeparator, '/');
        $fraction = $decimalSeparator === null ? '' : '(?:'.preg_quote($decimalSeparator, '/').'\d+)?';

        if (preg_match("/^(?:\d*|\d{1,3}(?:{$thousands}\d{3})+){$fraction}$/", $digits) !== 1) {
            return null;
        }

        $plain = str_replace($thousandsSeparator, '', $digits);
        $plain = $decimalSeparator === null ? $plain : str_replace($decimalSeparator, '.', $plain);

        return str_starts_with($plain, '.') ? '0'.$plain : $plain;
    }

    /**
     * Read a date (and optional time) from a Google serial number or from text such as "2026-11-30",
     * "30.11.2026", "11/30/2026", "30 Nov 2026" or "2026-11-30 14:05:00".
     *
     * Slash and dash dates are read month first, like Google's default US locale, unless the first part
     * is greater than 12 ("30/11/2026"). Dotted dates are always day first.
     */
    private function toDateTime(mixed $value, string $expected): DateTimeImmutable
    {
        if (is_int($value) || is_float($value)) {
            return $this->fromSerial((float) $value, $value, $expected);
        }

        if (! is_string($value)) {
            throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
        }

        $time = self::TIME_PATTERN;
        $patterns = [
            "/^(?<year>\d{4})([-\/.])(?<month>\d{1,2})\\2(?<day>\d{1,2}){$time}$/i",
            "/^(?<day>\d{1,2})\.(?<month>\d{1,2})\.(?<year>\d{4}){$time}$/i",
            "/^(?<first>\d{1,2})([\/-])(?<other>\d{1,2})\\2(?<year>\d{4}){$time}$/i",
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $parts) !== 1) {
                continue;
            }

            if (isset($parts['first'])) {
                $isDayFirst = (int) $parts['first'] > 12;
                $parts['day'] = $isDayFirst ? $parts['first'] : $parts['other'];
                $parts['month'] = $isDayFirst ? $parts['other'] : $parts['first'];
            }

            return $this->build($parts, $value, $expected);
        }

        foreach (['j M Y', 'j F Y', 'M j, Y', 'F j, Y', 'M j Y', 'F j Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value, new DateTimeZone('UTC'));

            if ($date !== false && DateTimeImmutable::getLastErrors() === false) {
                return $date;
            }
        }

        throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
    }

    /**
     * @param  array<int|string, string>  $parts  A date pattern match, with named year, month, day and optional time groups.
     */
    private function build(array $parts, string $value, string $expected): DateTimeImmutable
    {
        $year = (int) $parts['year'];
        $month = (int) $parts['month'];
        $day = (int) $parts['day'];
        $hour = (int) ($parts['hour'] ?? 0);
        $minute = (int) ($parts['minute'] ?? 0);
        $second = (int) ($parts['second'] ?? 0);
        $meridiem = strtolower($parts['meridiem'] ?? '');

        if ($meridiem !== '') {
            if ($hour < 1 || $hour > 12) {
                throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
            }

            $hour = ($hour % 12) + ($meridiem === 'pm' ? 12 : 0);
        }

        if (! checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
        }

        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->setDate($year, $month, $day)
            ->setTime($hour, $minute, $second);
    }

    private function fromSerial(float $serial, mixed $value, string $expected): DateTimeImmutable
    {
        if ($serial < 1 || $serial >= self::MAX_SERIAL_DATE + 1) {
            throw new CastException("Cannot read {$this->describe($value)} as {$expected}.");
        }

        $days = (int) floor($serial);
        $seconds = (int) round(($serial - $days) * 86400);

        return (new DateTimeImmutable('1899-12-30 00:00:00', new DateTimeZone('UTC')))
            ->modify("+{$days} days +{$seconds} seconds");
    }

    private function toBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        $word = is_string($value) ? mb_strtolower($value) : (is_int($value) || is_float($value) ? (string) $value : null);

        return match (true) {
            in_array($word, self::TRUE_WORDS, true) => true,
            in_array($word, self::FALSE_WORDS, true) => false,
            default => throw new CastException("Cannot read {$this->describe($value)} as yes or no."),
        };
    }

    /**
     * Quote a value for an error message, shortened so a huge cell does not flood the run log.
     */
    private function describe(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : get_debug_type($value);

        return '"'.mb_strimwidth($text, 0, 50, '…').'"';
    }
}
