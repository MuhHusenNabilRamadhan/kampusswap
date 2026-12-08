<?php

namespace App\Support;

class Phone
{
    /** Ubah 0812..., +62812..., 812... menjadi 62812... */
    public static function normalize(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function isValid(string $raw): bool
    {
        return (bool) preg_match('/^628\d{7,12}$/', self::normalize($raw));
    }
}
