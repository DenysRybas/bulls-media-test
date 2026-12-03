<?php

namespace App\Services\Sheets;

final readonly class SpreadsheetInfo
{
    /**
     * @param  list<string>  $tabNames
     */
    public function __construct(
        public string $title,
        public array $tabNames,
    ) {}
}
