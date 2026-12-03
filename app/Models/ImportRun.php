<?php

namespace App\Models;

use App\Enums\ImportStatus;
use App\Enums\ImportTrigger;
use Database\Factories\ImportRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One import of a spreadsheet, with its counters and the warnings and errors it logged.
 *
 * @property int $id
 * @property int|null $spreadsheet_id Null when the run covered all spreadsheets.
 * @property ImportTrigger $trigger
 * @property ImportStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property int $rows_read
 * @property int $rows_written
 * @property int $rows_skipped
 * @property list<array{level: string, message: string, tab?: string, table?: string, row?: int}>|null $messages
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Spreadsheet|null $spreadsheet
 */
#[Fillable([
    'trigger',
    'status',
    'started_at',
    'finished_at',
    'rows_read',
    'rows_written',
    'rows_skipped',
    'messages',
])]
class ImportRun extends Model
{
    /** @use HasFactory<ImportRunFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger' => ImportTrigger::class,
            'status' => ImportStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'rows_read' => 'integer',
            'rows_written' => 'integer',
            'rows_skipped' => 'integer',
            'messages' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Spreadsheet, $this>
     */
    public function spreadsheet(): BelongsTo
    {
        return $this->belongsTo(Spreadsheet::class);
    }
}
