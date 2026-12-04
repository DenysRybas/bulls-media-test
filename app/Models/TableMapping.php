<?php

namespace App\Models;

use App\Enums\WriteMode;
use Database\Factories\TableMappingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Where the rows of a tab go: one target table, how they are written, and which columns.
 *
 * @property int $id
 * @property int $sheet_tab_id
 * @property string $target_table
 * @property WriteMode $mode
 * @property list<non-empty-string>|null $key_columns Target column names that identify a row; only for upsert.
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read SheetTab $sheetTab
 * @property-read Collection<int, ColumnMapping> $columnMappings
 */
#[Fillable(['target_table', 'mode', 'key_columns', 'is_active'])]
class TableMapping extends Model
{
    /** @use HasFactory<TableMappingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => WriteMode::class,
            'key_columns' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SheetTab, $this>
     */
    public function sheetTab(): BelongsTo
    {
        return $this->belongsTo(SheetTab::class);
    }

    /**
     * @return HasMany<ColumnMapping, $this>
     */
    public function columnMappings(): HasMany
    {
        return $this->hasMany(ColumnMapping::class);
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
