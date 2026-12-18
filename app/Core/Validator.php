<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    public static function requiredString(mixed $value, int $min = 1, int $max = 255): ?string
    {
        $str = trim((string) $value);
        $len = mb_strlen($str, 'UTF-8');
        if ($len < $min || $len > $max) {
            return null;
        }
        return $str;
    }

    public static function cedula(mixed $value): ?string
    {
        $normalized = Helpers::normalizeCedula((string) $value);
        if (!preg_match('/^[VEJPG]-\d{5,12}$/', $normalized)) {
            return null;
        }
        return $normalized;
    }

    public static function email(mixed $value): ?string
    {
        $email = strtolower(trim((string) $value));
        if ($email === '' || strlen($email) > 160) {
            return null;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    public static function referenceSixDigits(mixed $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value) ?? '';
        if (strlen($digits) !== 6) {
            return null;
        }
        return $digits;
    }

    public static function positiveDecimal(mixed $value, float $min = 0.01, float $max = 999999999.99): ?float
    {
        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }
        if (!is_numeric($value)) {
            return null;
        }
        $num = round((float) $value, 4);
        if ($num < $min || $num > $max) {
            return null;
        }
        return $num;
    }

    public static function nonNegativeDecimal(mixed $value, float $max = 999999999.99): ?float
    {
        if (is_string($value)) {
            $value = str_replace([' ', ','], ['', '.'], trim($value));
        }
        if (!is_numeric($value)) {
            return null;
        }
        $num = round((float) $value, 2);
        if ($num < 0 || $num > $max) {
            return null;
        }
        return $num;
    }

    public static function dateYmd(mixed $value): ?string
    {
        $str = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $str));
        return checkdate($m, $d, $y) ? $str : null;
    }
}
