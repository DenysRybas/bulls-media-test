<?php

namespace App\Http\Requests;

use App\Models\SheetTab;
use App\Models\Spreadsheet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adds a tab to a spreadsheet or updates one.
 */
class SheetTabRequest extends FormRequest
{
    /**
     * A checkbox sends nothing when unchecked, so a missing flag means false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Spreadsheet|null $spreadsheet */
        $spreadsheet = $this->route('spreadsheet');
        /** @var SheetTab|null $sheetTab */
        $sheetTab = $this->route('sheet_tab');

        return [
            'tab_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique(SheetTab::class)
                    ->where('spreadsheet_id', $spreadsheet->id ?? $sheetTab?->spreadsheet_id)
                    ->ignore($sheetTab),
            ],
            'header_row' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['boolean'],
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
            'tab_name.unique' => 'This tab has already been added to the spreadsheet.',
        ];
    }
}
