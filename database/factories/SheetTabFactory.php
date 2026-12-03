<?php

namespace Database\Factories;

use App\Models\SheetTab;
use App\Models\Spreadsheet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SheetTab>
 */
class SheetTabFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'spreadsheet_id' => Spreadsheet::factory(),
            'tab_name' => Str::title(fake()->unique()->word()),
            'header_row' => 1,
            'is_active' => true,
        ];
    }

    /**
     * The tab is skipped by imports.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
