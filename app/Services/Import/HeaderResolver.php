<?php

namespace App\Services\Import;

use App\Dto\HeaderResolutionDto;

/**
 * Finds configured source columns in a header row by name, never by position.
 */
class HeaderResolver
{
    /**
     * Normalise a header for matching: trim, lowercase and collapse whitespace (non-breaking spaces included).
     */
    public static function normalize(string $header): string
    {
        $collapsed = preg_replace('/[\s\x{00A0}\x{2007}\x{202F}]+/u', ' ', $header) ?? $header;

        return mb_strtolower(trim($collapsed));
    }

    /**
     * Map each source column to the index of its header. When a header occurs twice, the first one wins.
     *
     * @param  list<mixed>  $headerRow
     * @param  list<string>  $sourceColumns
     */
    public function resolve(array $headerRow, array $sourceColumns): HeaderResolutionDto
    {
        /** @var array<string, list<int>> $positions */
        $positions = [];

        foreach ($headerRow as $index => $cell) {
            $header = self::normalize(is_scalar($cell) ? (string) $cell : '');

            if ($header !== '') {
                $positions[$header][] = $index;
            }
        }

        $indexes = [];
        $missing = [];
        $duplicated = [];

        foreach ($sourceColumns as $sourceColumn) {
            $found = $positions[self::normalize($sourceColumn)] ?? [];

            if ($found === []) {
                $missing[] = $sourceColumn;

                continue;
            }

            $indexes[$sourceColumn] = $found[0];

            if (count($found) > 1) {
                $duplicated[] = $sourceColumn;
            }
        }

        return new HeaderResolutionDto($indexes, $missing, $duplicated);
    }
}
