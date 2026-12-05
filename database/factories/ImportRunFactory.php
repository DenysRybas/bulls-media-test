<?php

namespace Database\Factories;

use App\Enums\ImportStatusEnum;
use App\Enums\ImportTriggerEnum;
use App\Models\ImportRun;
use App\Models\Spreadsheet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportRun>
 */
class ImportRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = fake()->dateTimeBetween('-1 week');
        $rowsRead = fake()->numberBetween(1, 500);
        $rowsSkipped = fake()->numberBetween(0, 5);

        return [
            'spreadsheet_id' => Spreadsheet::factory(),
            'trigger' => ImportTriggerEnum::Schedule,
            'status' => ImportStatusEnum::Succeeded,
            'started_at' => $startedAt,
            'finished_at' => (clone $startedAt)->modify('+'.fake()->numberBetween(1, 60).' seconds'),
            'rows_read' => $rowsRead,
            'rows_written' => max(0, $rowsRead - $rowsSkipped),
            'rows_skipped' => $rowsSkipped,
            'messages' => [],
        ];
    }

    /**
     * The run has started and not finished.
     */
    public function running(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ImportStatusEnum::Running,
            'started_at' => now(),
            'finished_at' => null,
        ]);
    }

    /**
     * The run stopped with an error.
     */
    public function failed(string $message = 'The spreadsheet could not be read.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ImportStatusEnum::Failed,
            'rows_written' => 0,
            'messages' => [['level' => 'error', 'message' => $message]],
        ]);
    }
}
