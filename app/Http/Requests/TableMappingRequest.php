<?php

namespace App\Http\Requests;

use App\Enums\DataType;
use App\Enums\WriteMode;
use App\Rules\ColumnName;
use App\Rules\TableName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Creates or updates a table mapping together with its column mappings.
 *
 * Key columns are chosen per column row (`is_key`) and stored on the table mapping as `key_columns`.
 */
class TableMappingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'target_table' => ['required', 'string', new TableName],
            'mode' => ['required', Rule::enum(WriteMode::class)],
            'is_active' => ['boolean'],
            'columns' => ['required', 'array', 'min:1', 'max:200'],
            'columns.*.source_column' => ['required', 'string', 'max:255'],
            'columns.*.target_column' => ['required', 'string', 'distinct', new ColumnName],
            'columns.*.data_type' => ['required', Rule::enum(DataType::class)],
            'columns.*.is_key' => ['boolean'],
        ];
    }

    /**
     * Key column checks that depend on the mode and the data types.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->enum('mode', WriteMode::class) !== WriteMode::Upsert) {
                    return;
                }

                if ($this->keyColumns() === []) {
                    $validator->errors()->add('columns', 'Upsert needs at least one key column.');
                }

                foreach ($this->columns() as $index => $column) {
                    if ($column['is_key'] && ! DataType::from($column['data_type'])->canBeKey()) {
                        $validator->errors()->add("columns.{$index}.is_key", 'A text column cannot be a key. Use the string type instead.');
                    }
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'columns.required' => 'Add at least one column.',
            'columns.*.source_column.required' => 'Enter the column header.',
            'columns.*.target_column.required' => 'Enter the target column.',
            'columns.*.target_column.distinct' => 'This target column is used more than once.',
        ];
    }

    /**
     * Attributes of the table mapping itself.
     *
     * @return array{target_table: string, mode: WriteMode, key_columns: list<string>|null, is_active: bool}
     */
    public function tableMappingAttributes(): array
    {
        $mode = $this->enum('mode', WriteMode::class);

        return [
            'target_table' => $this->validated('target_table'),
            'mode' => $mode,
            'key_columns' => $mode->requiresKeyColumns() ? $this->keyColumns() : null,
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * Attributes of the column mappings, in form order.
     *
     * @return list<array{source_column: string, target_column: string, data_type: string}>
     */
    public function columnMappingAttributes(): array
    {
        return array_map(
            fn (array $column): array => [
                'source_column' => $column['source_column'],
                'target_column' => $column['target_column'],
                'data_type' => $column['data_type'],
            ],
            $this->columns(),
        );
    }

    /**
     * @return list<string>
     */
    private function keyColumns(): array
    {
        return array_values(array_map(
            fn (array $column): string => $column['target_column'],
            array_filter($this->columns(), fn (array $column): bool => $column['is_key']),
        ));
    }

    /**
     * The column rows; read from the input because this also runs inside the after() hook, once the rules have passed.
     *
     * @return list<array{source_column: string, target_column: string, data_type: string, is_key: bool}>
     */
    private function columns(): array
    {
        return array_values(array_map(
            fn (array $column): array => [
                'source_column' => (string) $column['source_column'],
                'target_column' => (string) $column['target_column'],
                'data_type' => (string) $column['data_type'],
                'is_key' => filter_var($column['is_key'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ],
            $this->input('columns', []),
        ));
    }
}
