<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidPhoneNumber implements DataAwareRule, ValidationRule
{
    private array $data = [];

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Ethiopia: Ethio telecom mobiles start with 9, Safaricom Ethiopia with 7.
        if (($this->data['phone_country_code'] ?? null) === '+251') {
            $number = is_string($value) ? preg_replace('/[\s().-]/', '', $value) : '';

            if (preg_match('/^0?[79]\d{8}$/', $number) !== 1) {
                $fail('Enter a valid Ethiopian mobile number: 09XXXXXXXX (Ethio telecom) or 07XXXXXXXX (Safaricom).');
            }

            return;
        }

        if (
            ! is_string($value)
            || preg_match('/^(?=(?:\D*\d){6,15}\D*$)[0-9\s().-]+$/', $value) !== 1
        ) {
            $fail('The phone number must contain 6 to 15 digits and may use spaces, parentheses, hyphens, or periods.');
        }
    }
}
