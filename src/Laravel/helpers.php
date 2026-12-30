<?php

declare(strict_types=1);

use Fallahalireza\Jalali\Digits;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Fallahalireza\Jalali\Locale;

if (! function_exists('jalali_format')) {
    /**
     * Format a date-like value as a Jalali string using the configured locale and digits.
     */
    function jalali_format(
        mixed $value,
        ?string $format = null,
        Locale|string|null $locale = null,
        Digits|string|null $digits = null,
    ): string {
        $manager = app(JalaliManager::class);

        if (! $manager instanceof JalaliManager) {
            $manager = new JalaliManager;
        }

        return $manager->format($value, $format, $locale, $digits);
    }
}

if (! function_exists('jalali_today')) {
    function jalali_today(): JalaliDate
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager->today() : JalaliDate::today();
    }
}

if (! function_exists('jalali_now')) {
    function jalali_now(): JalaliDateTime
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager->now() : JalaliDateTime::now();
    }
}
