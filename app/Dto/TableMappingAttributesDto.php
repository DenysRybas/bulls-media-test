<?php

namespace App\Dto;

use App\Enums\WriteModeEnum;

/**
 * Attributes of a table mapping itself, without its column mappings.
 */
final readonly class TableMappingAttributesDto
{
    /**
     * @param  list<string>|null  $keyColumns  Target columns of the unique key; null unless the mode needs them.
     */
    public function __construct(
        public string $targetTable,
        public WriteModeEnum $mode,
        public ?array $keyColumns,
        public bool $isActive,
    ) {}

    /**
     * @return array{target_table: string, mode: WriteModeEnum, key_columns: list<string>|null, is_active: bool}
     */
    public function toArray(): array
    {
        return [
            'target_table' => $this->targetTable,
            'mode' => $this->mode,
            'key_columns' => $this->keyColumns,
            'is_active' => $this->isActive,
        ];
    }
}
