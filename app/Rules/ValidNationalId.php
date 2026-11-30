<?php

namespace App\Rules;

use App\Services\NationalIdService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidNationalId implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        $res = NationalIdService::validate((string) $value);
        if (! $res['is_valid']) {
            $fail($res['error']);
        }
    }
}
