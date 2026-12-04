<?php

namespace App\Models;

use Database\Factories\SpreadsheetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A Google spreadsheet to import from.
 *
 * @property int $id
 * @property string $name
 * @property string $google_spreadsheet_id
 * @property bool $is_active
 * @property Carbon|null $last_imported_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, SheetTab> $sheetTabs
 * @property-read Collection<int, ImportRun> $importRuns
 * @property-read ImportRun|null $latestImportRun
 */
#[Fillable(['name', 'google_spreadsheet_id', 'is_active', 'last_imported_at'])]
class Spreadsheet extends Model
{
    /** @use HasFactory<SpreadsheetFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_imported_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SheetTab, $this>
     */
    public function sheetTabs(): HasMany
    {
        return $this->hasMany(SheetTab::class);
    }

    /**
     * @return HasMany<ImportRun, $this>
     */
    public function importRuns(): HasMany
    {
        return $this->hasMany(ImportRun::class);
    }

    /**
     * @return HasOne<ImportRun, $this>
     */
    public function latestImportRun(): HasOne
    {
        return $this->hasOne(ImportRun::class)->latestOfMany();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
