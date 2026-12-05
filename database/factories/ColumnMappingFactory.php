<?php

namespace Database\Factories;

use App\Enums\DataTypeEnum;
use App\Models\ColumnMapping;
use App\Models\TableMapping;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ColumnMapping>
 */
class ColumnMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $header = 'Column '.fake()->unique()->lexify('????');

        return [
            'table_mapping_id' => TableMapping::factory(),
            'source_column' => $header,
            'target_column' => Str::snake($header),
            'data_type' => DataTypeEnum::String,
        ];
    }
}
