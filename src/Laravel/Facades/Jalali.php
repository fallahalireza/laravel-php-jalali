<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Laravel\Facades;

use Alirezafallah\Jalali\Digits;
use Alirezafallah\Jalali\Laravel\JalaliManager;
use Alirezafallah\Jalali\Locale;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \DateTimeZone timezone()
 * @method static \Alirezafallah\Jalali\Locale locale()
 * @method static \Alirezafallah\Jalali\Digits digits()
 * @method static \Alirezafallah\Jalali\Weekday weekStart()
 * @method static string databaseFormat()
 * @method static \Alirezafallah\Jalali\JalaliDate today()
 * @method static \Alirezafallah\Jalali\JalaliDateTime now()
 * @method static \Alirezafallah\Jalali\JalaliDate parseDate(string $value)
 * @method static \Alirezafallah\Jalali\JalaliDateTime parseDateTime(string $value)
 * @method static bool isLeapYear(int $year)
 * @method static int daysInMonth(int $year, int $month)
 * @method static \Alirezafallah\Jalali\JalaliDate|\Alirezafallah\Jalali\JalaliDateTime toJalali(mixed $value)
 * @method static string format(mixed $value, ?string $pattern = null, \Alirezafallah\Jalali\Locale|string|null $locale = null, \Alirezafallah\Jalali\Digits|string|null $digits = null)
 * @method static string formatDate(\Alirezafallah\Jalali\JalaliDate $date, ?string $pattern = null)
 * @method static string formatDateTime(\Alirezafallah\Jalali\JalaliDateTime $dateTime, ?string $pattern = null)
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
