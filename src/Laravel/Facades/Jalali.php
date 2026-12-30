<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Facades;

use Fallahalireza\Jalali\Digits;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Fallahalireza\Jalali\Locale;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \DateTimeZone timezone()
 * @method static \Fallahalireza\Jalali\Locale locale()
 * @method static \Fallahalireza\Jalali\Digits digits()
 * @method static \Fallahalireza\Jalali\Weekday weekStart()
 * @method static string databaseFormat()
 * @method static \Fallahalireza\Jalali\JalaliDate today()
 * @method static \Fallahalireza\Jalali\JalaliDateTime now()
 * @method static \Fallahalireza\Jalali\JalaliDate parseDate(string $value)
 * @method static \Fallahalireza\Jalali\JalaliDateTime parseDateTime(string $value)
 * @method static bool isLeapYear(int $year)
 * @method static int daysInMonth(int $year, int $month)
 * @method static \Fallahalireza\Jalali\JalaliDate|\Fallahalireza\Jalali\JalaliDateTime toJalali(mixed $value)
 * @method static string format(mixed $value, ?string $pattern = null, \Fallahalireza\Jalali\Locale|string|null $locale = null, \Fallahalireza\Jalali\Digits|string|null $digits = null)
 * @method static string formatDate(\Fallahalireza\Jalali\JalaliDate $date, ?string $pattern = null)
 * @method static string formatDateTime(\Fallahalireza\Jalali\JalaliDateTime $dateTime, ?string $pattern = null)
 *
 * @see JalaliManager
 */
final class Jalali extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return JalaliManager::class;
    }
}
