<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Formatting;

use Alirezafallah\Jalali\Digits;
use Alirezafallah\Jalali\Exceptions\InvalidPatternException;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Locale;

/**
 * Formats Jalali dates and datetimes using locale-aware ICU-style patterns.
 *
 * Supported tokens:
 *   y, yy, yyyy            year
 *   M, MM, MMM, MMMM       month number / short name / full name
 *   d, dd                  day of month
 *   E, EEE, EEEE           weekday narrow / short / full
 *   H, HH, h, hh           hour (24h / 12h)
 *   m, mm                  minute
 *   s, ss                  second
 *   S .. SSSSSS            fractional second
 *   a                      AM/PM
 *   z                      timezone abbreviation
 *   Z                      offset with colon (+03:30)
 *   X                      offset without colon (+0330), or Z for UTC
 *   'literal' or ''        quoted literal / literal quote
 */
final class Formatter
{
    public static function format(
        JalaliDate $date,
        ?JalaliDateTime $dateTime,
        string $pattern,
        Locale $locale,
        Digits $digits = Digits::Latin,
    ): string {
        $result = '';

        foreach (PatternTokenizer::tokenize($pattern) as $token) {
            if ($token['type'] === 'literal') {
                $result .= $token['value'];

                continue;
            }

            $result .= self::formatToken($token['value'], $date, $dateTime, $pattern, $locale, $digits);
        }

        return $result;
    }

    private static function formatToken(
        string $token,
        JalaliDate $date,
        ?JalaliDateTime $dateTime,
        string $pattern,
        Locale $locale,
        Digits $digits,
    ): string {
        $number = static fn (string $value): string => $digits->convert($value);

        return match ($token) {
            'y' => $number(self::year($date->year, 'y')),
            'yy' => $number(self::year($date->year, 'yy')),
            'yyyy' => $number(self::year($date->year, 'yyyy')),
            'M' => $number((string) $date->month),
            'MM' => $number(sprintf('%02d', $date->month)),
            'MMM' => $locale->monthShortName($date->month),
            'MMMM' => $locale->monthName($date->month),
            'd' => $number((string) $date->day),
            'dd' => $number(sprintf('%02d', $date->day)),
            'E' => $locale->weekdayNarrowName($date->weekday()),
            'EEE' => $locale->weekdayShortName($date->weekday()),
            'EEEE' => $locale->weekdayName($date->weekday()),
            'H', 'HH', 'h', 'hh', 'm', 'mm', 's', 'ss', 'S', 'SS', 'SSS', 'SSSS', 'SSSSS', 'SSSSSS', 'a', 'z', 'Z', 'X' => self::formatTimeToken(
                $token,
                $dateTime,
                $pattern,
                $locale,
                $number,
            ),
            default => throw InvalidPatternException::forPattern($pattern, sprintf('unsupported token "%s"', $token)),
        };
    }

    private static function year(int $year, string $token): string
    {
        if ($token === 'y') {
            return (string) $year;
        }

        $sign = $year < 0 ? '-' : '';
        $absolute = (string) abs($year);

        if ($token === 'yy') {
            return $sign.str_pad(substr(str_pad($absolute, 2, '0', STR_PAD_LEFT), -2), 2, '0', STR_PAD_LEFT);
        }

        return $sign.str_pad($absolute, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  callable(string): string  $number
     */
    private static function formatTimeToken(
        string $token,
        ?JalaliDateTime $dateTime,
        string $pattern,
        Locale $locale,
        callable $number,
    ): string {
        if ($dateTime === null) {
            throw InvalidPatternException::forPattern($pattern, sprintf('token "%s" requires a datetime value', $token));
        }

        return match ($token) {
            'H' => $number((string) $dateTime->hour),
            'HH' => $number(sprintf('%02d', $dateTime->hour)),
            'h' => $number((string) self::hour12($dateTime->hour)),
            'hh' => $number(sprintf('%02d', self::hour12($dateTime->hour))),
            'm' => $number((string) $dateTime->minute),
            'mm' => $number(sprintf('%02d', $dateTime->minute)),
            's' => $number((string) $dateTime->second),
            'ss' => $number(sprintf('%02d', $dateTime->second)),
            'a' => $dateTime->hour < 12 ? $locale->am : $locale->pm,
            'z' => $dateTime->toDateTimeImmutable()->format('T'),
            'Z' => $dateTime->toDateTimeImmutable()->format('P'),
            'X' => self::isoOffset($dateTime),
            default => $number(self::fraction($dateTime->microsecond, strlen($token))),
        };
    }

    private static function hour12(int $hour): int
    {
        $hour = $hour % 12;

        return $hour === 0 ? 12 : $hour;
    }

    private static function fraction(int $microsecond, int $digits): string
    {
        $fraction = str_pad((string) $microsecond, 6, '0', STR_PAD_LEFT);

        return substr($fraction, 0, $digits);
    }

    private static function isoOffset(JalaliDateTime $dateTime): string
    {
        $offset = $dateTime->toDateTimeImmutable()->format('O');

        return $offset === '+0000' ? 'Z' : $offset;
    }
}
