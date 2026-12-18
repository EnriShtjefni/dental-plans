<?php

namespace App\Support;

/**
 * Turns phone numbers as staff type them into international format (E.164),
 * which SMS and WhatsApp providers need.
 *
 *   "069 123 4567" with prefix +355  → +355691234567
 *   "0039 333 1234567"               → +393331234567
 *   "+44 7700 900123"                → +447700900123
 */
final class PhoneNumber
{
    public static function e164(?string $raw, string $defaultPrefix = '+355'): ?string
    {
        $raw = trim((string) $raw);

        if ($raw === '') {
            return null;
        }

        $international = str_starts_with($raw, '+') || str_starts_with(preg_replace('/\s+/', '', $raw) ?? '', '00');
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if ($international) {
            $digits = str_starts_with($digits, '00') ? substr($digits, 2) : $digits;
        } else {
            // A local number: drop the trunk "0" and add the clinic's country code.
            $national = ltrim($digits, '0');

            if (strlen($national) < 7) {
                return null;
            }

            $digits = preg_replace('/\D/', '', $defaultPrefix).$national;
        }

        // E.164: at most 15 digits, and a country code never starts with 0.
        if (strlen($digits) < 8 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
            return null;
        }

        return '+'.$digits;
    }
}
