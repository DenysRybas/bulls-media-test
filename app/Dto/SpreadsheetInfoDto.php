<?php

namespace App\Dto;

final readonly class SpreadsheetInfoDto
{
    /**
     * @param  list<string>  $tabNames
     */
    public function __construct(
        public string $title,
        public array $tabNames,
    ) {}
}
