<?php

namespace App\Support;

class PhoneNumber
{
    public static function normalize($phone, $countryCode = null): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return $phone;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($phone, '+') === 0) {
            return '+' . $digits;
        }

        if (strpos($digits, '00') === 0) {
            return '+' . substr($digits, 2);
        }

        $dialingDigits = preg_replace('/\D+/', '', (string) $countryCode);
        if ($dialingDigits === '') {
            return preg_replace('/\s+/', '', $phone);
        }

        // Local numbers are entered without the national trunk prefix (for example, 0 in India).
        $digits = ltrim($digits, '0');

        // Avoid duplicating the code if someone types it without a leading plus sign.
        if (strpos($digits, $dialingDigits) === 0 && strlen($digits) > strlen($dialingDigits) + 7) {
            return '+' . $digits;
        }

        return '+' . $dialingDigits . $digits;
    }
}
