<?php

namespace Database\Factories;

use App\Enums\WriteModeEnum;
use App\Models\SheetTab;
use App\Models\TableMapping;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableMapping>
 */
class TableMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sheet_tab_id' => SheetTab::factory(),
            'target_table' => 'import_'.fake()->unique()->lexify('??????'),
            'mode' => WriteModeEnum::Append,
            'key_columns' => null,
            'is_active' => true,
        ];
    }

    /**
     * Upsert rows, matched by the given target columns.
     *
     * @param  list<string>  $keyColumns
     */
    public function upsert(array $keyColumns): static
    {
        return $this->state(fn (array $attributes) => [
            'mode' => WriteModeEnum::Upsert,
            'key_columns' => $keyColumns,
        ]);
    }

    /**
     * The mapping is skipped by imports.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
