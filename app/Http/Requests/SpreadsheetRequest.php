<?php

namespace App\Http\Requests;

use App\Models\Spreadsheet;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creates or updates a spreadsheet.
 */
class SpreadsheetRequest extends FormRequest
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

        return [
            'name' => ['required', 'string', 'max:255'],
            'google_spreadsheet_id' => [
                'required',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique(Spreadsheet::class)->ignore($spreadsheet),
            ],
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
            'google_spreadsheet_id.regex' => 'Use the ID from the sheet URL (the part between /d/ and /edit), not the whole URL.',
            'google_spreadsheet_id.unique' => 'This spreadsheet has already been added.',
        ];
    }
}
