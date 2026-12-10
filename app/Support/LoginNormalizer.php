<?php

namespace App\Support;

class LoginNormalizer
{
    public static function phone(string $value): ?string
    {
        if (! preg_match('/^[\d\s()+-]+$/u', trim($value))) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $value);
        if (strlen($digits) === 10) {
            $digits = '7'.$digits;
        }
        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        return preg_match('/^7\d{10}$/', $digits) ? $digits : null;
    }

    public static function login(string $value): string
    {
        return self::phone($value) ?? mb_strtolower(trim($value));
    }

    public static function formatPhone(?string $phone): string
    {
        if (! $phone) {
            return '—';
        }

        return '+7 ('.substr($phone, 1, 3).') '.substr($phone, 4, 3).'-'.substr($phone, 7, 2).'-'.substr($phone, 9, 2);
    }
}
