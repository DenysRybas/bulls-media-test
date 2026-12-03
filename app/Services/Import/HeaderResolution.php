<?php

namespace App\Services\Import;

/**
 * Where each configured source column was found in a tab's header row.
 */
final readonly class HeaderResolution
{
    /**
     * @param  array<string, int>  $indexes  Zero-based column index, keyed by the source column as configured.
     * @param  list<string>  $missing  Source columns with no matching header; their column mappings are skipped.
     * @param  list<string>  $duplicated  Source columns whose header occurs more than once; the first occurrence is used.
     */
    public function __construct(
        public array $indexes,
        public array $missing,
        public array $duplicated,
    ) {}
}
