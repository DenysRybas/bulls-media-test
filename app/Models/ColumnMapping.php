<?php

namespace App\Models;

use App\Enums\DataTypeEnum;
use Database\Factories\ColumnMappingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One source column (matched by header name) copied into one target column.
 *
 * @property int $id
 * @property int $table_mapping_id
 * @property string $source_column Header name as written in the sheet; matched after normalisation.
 * @property string $target_column
 * @property DataTypeEnum $data_type
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TableMapping $tableMapping
 */
#[Fillable(['source_column', 'target_column', 'data_type'])]
class ColumnMapping extends Model
{
    /** @use HasFactory<ColumnMappingFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'data_type' => 'string',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_type' => DataTypeEnum::class,
        ];
    }

    /**
     * @return BelongsTo<TableMapping, $this>
     */
    public function tableMapping(): BelongsTo
    {
        return $this->belongsTo(TableMapping::class);
    }
}
