<?php

namespace App\Dto;

use App\Enums\DataTypeEnum;

/**
 * A table mapping together with its column mappings, saved as one unit.
 */
final readonly class TableMappingDto
{
    /**
     * @param  list<ColumnMappingAttributesDto>  $columnMappings  In form order.
     */
    public function __construct(
        public TableMappingAttributesDto $attributes,
        public array $columnMappings,
    ) {}

    /**
     * @return list<array{source_column: string, target_column: string, data_type: DataTypeEnum}>
     */
    public function columnMappingsToArray(): array
    {
        return array_map(
            static fn (ColumnMappingAttributesDto $columnMapping): array => $columnMapping->toArray(),
            $this->columnMappings,
        );
    }
}
