<?php

namespace App\Support;

class Phone
{
    /** Returns E.164 (+2207012345) or null when the input cannot be a valid number for the store's country. */
    public static function normalize(string $raw, string $countryCode): ?string
    {
        $raw = trim($raw);
        $digits = preg_replace('/\D/', '', $raw);
        if (str_starts_with($raw, '+')) {
            $national = str_starts_with($digits, $countryCode) ? substr($digits, strlen($countryCode)) : null;
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $national = str_starts_with($digits, $countryCode) ? substr($digits, strlen($countryCode)) : null;
        } else {
            $national = preg_replace("/^0/", "", $digits); // local trunk prefix, e.g. 012 in Malaysia
        }

        return $national !== null && preg_match('/^\d{7,10}$/', $national) ? '+'.$countryCode.$national : null;
    }
}
