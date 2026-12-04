<?php

namespace App\Rules;

use App\Services\Import\IdentifierValidator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A target column name that is safe to use in DDL and is not managed by the importer.
 */
class ColumnName implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $error = app(IdentifierValidator::class)->columnNameError((string) $value);

        if ($error !== null) {
            $fail($error);
        }
    }
}
