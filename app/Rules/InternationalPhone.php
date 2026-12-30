<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Full international number (+ and digits). For the countries most students come from the
 * length must be exact too, so a mistyped number does not get a (paid) WhatsApp code.
 */
class InternationalPhone implements ValidationRule
{
    /** Dial code => digits after it in a mobile number */
    private const MOBILE_LENGTHS = [
        '20' => 10,  // Egypt
        '966' => 9,  // Saudi Arabia
        '971' => 9,  // UAE
        '965' => 8,  // Kuwait
        '974' => 8,  // Qatar
        '973' => 8,  // Bahrain
        '968' => 8,  // Oman
        '962' => 9,  // Jordan
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !self::isValid($value)) {
            $fail(custom_trans('Please enter a valid phone number for the selected country.', 'front'));
        }
    }

    public static function isValid(string $phone): bool
    {
        if (!preg_match('/^\+[1-9][0-9]{7,14}$/', $phone)) {
            return false;
        }

        foreach (self::MOBILE_LENGTHS as $code => $length) {
            if (str_starts_with($phone, '+' . $code)) {
                return strlen($phone) === 1 + strlen((string) $code) + $length;
            }
        }

        return true;
    }
}
