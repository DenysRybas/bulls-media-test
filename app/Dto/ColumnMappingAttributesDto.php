<?php

namespace App\Dto;

use App\Enums\DataTypeEnum;

/**
 * Attributes of one column mapping: which sheet header goes to which target column, and as what type.
 */
final readonly class ColumnMappingAttributesDto
{
    public function __construct(
        public string $sourceColumn,
        public string $targetColumn,
        public DataTypeEnum $dataType,
    ) {}

    /**
     * @return array{source_column: string, target_column: string, data_type: DataTypeEnum}
     */
    public function toArray(): array
    {
        return [
            'source_column' => $this->sourceColumn,
            'target_column' => $this->targetColumn,
            'data_type' => $this->dataType,
        ];
    }
}
