<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default timezone
    |--------------------------------------------------------------------------
    |
    | Used by JalaliManager (today/now/parsing/formatting of instants) and by
    | JalaliDateTimeCast when reading or writing database values.
    |
    */
    'timezone' => env('JALALI_TIMEZONE', 'Asia/Tehran'),

    /*
    |--------------------------------------------------------------------------
    | Default locale
    |--------------------------------------------------------------------------
    |
    | Supported: "fa-IR" (Iran), "fa-AF" (Afghanistan), "en".
    |
    */
    'locale' => env('JALALI_LOCALE', 'fa-IR'),

    /*
    |--------------------------------------------------------------------------
    | Default digit style
    |--------------------------------------------------------------------------
    |
    | Supported: "latin", "persian", "arabic".
    |
    */
    'digits' => env('JALALI_DIGITS', 'latin'),

    /*
    |--------------------------------------------------------------------------
    | First day of the week
    |--------------------------------------------------------------------------
    |
    | Used by week helpers and defaults to Saturday (the Iranian week start).
    |
    */
    'week_start' => env('JALALI_WEEK_START', 'saturday'),

    /*
    |--------------------------------------------------------------------------
    | Database storage format
    |--------------------------------------------------------------------------
    |
    | "gregorian": store JalaliDate/JalaliDateTime as Gregorian DATE/DATETIME
    |              (recommended: index-friendly and compatible with SQL functions).
    | "jalali":    store as Jalali "YYYY-MM-DD" / "YYYY-MM-DD HH:MM:SS" strings.
    |
    */
    'database_format' => env('JALALI_DATABASE_FORMAT', 'gregorian'),
];
