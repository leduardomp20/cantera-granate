<?php

declare(strict_types=1);

use App\Core\Helpers;

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return Helpers::e($value);
    }
}

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return Helpers::baseUrl($path);
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $path): string
    {
        return Helpers::assetUrl($path);
    }
}

if (!function_exists('logo_url')) {
    function logo_url(): string
    {
        return Helpers::logoUrl();
    }
}

if (!function_exists('format_usd')) {
    function format_usd(float|string|int $amount): string
    {
        return Helpers::formatUsd($amount);
    }
}

if (!function_exists('format_bs')) {
    function format_bs(float|string|int $amount): string
    {
        return Helpers::formatBs($amount);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'd/m/Y'): string
    {
        return Helpers::formatDate($date, $format);
    }
}

if (!function_exists('tenure_es')) {
    function tenure_es(?string $date): string
    {
        return Helpers::tenureEs($date);
    }
}

if (!function_exists('month_name_es')) {
    function month_name_es(int $month): string
    {
        return Helpers::monthNameEs($month);
    }
}

if (!function_exists('payment_method_label')) {
    function payment_method_label(string $method): string
    {
        return Helpers::paymentMethodLabel($method);
    }
}

if (!function_exists('role_label')) {
    function role_label(string $rol): string
    {
        return Helpers::roleLabel($rol);
    }
}
