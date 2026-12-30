<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Calendar;

use Alirezafallah\Jalali\Exceptions\InvalidDateException;
use Alirezafallah\Jalali\Exceptions\UnsupportedYearException;
use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\Weekday;

/**
 * Pure, dependency-free Solar Hijri (Jalali) calendar arithmetic.
 *
 * Conversions use the Borkowski algorithm with the leap-year break table, which is
 * exact for Jalali years -61 through 3177 (inclusive). Gregorian <-> Julian Day Number
 * conversion is exact for the entire proleptic Gregorian calendar.
 *
 * @see spec/SPEC.md for the normative definition.
 */
final class SolarHijri
{
    public const int MIN_YEAR = -61;

    public const int MAX_YEAR = 3177;

    /**
     * Borkowski leap-year break years. The sentinel 3178 marks the exclusive upper bound.
     *
     * @var list<int>
     */
    private const array BREAKS = [
        -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635,
        2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178,
    ];

    public static function isSupportedYear(int $year): bool
    {
        return $year >= self::MIN_YEAR && $year <= self::MAX_YEAR;
    }

    public static function assertSupportedYear(int $year): void
    {
        if (! self::isSupportedYear($year)) {
            throw UnsupportedYearException::forYear($year, self::MIN_YEAR, self::MAX_YEAR);
        }
    }

    /**
     * @return array{leap: int, gy: int, march: int}
     */
    private static function jalCal(int $jy, bool $withoutLeap = false): array
    {
        self::assertSupportedYear($jy);

        $breaks = self::BREAKS;
        $bl = count($breaks);
        $gy = $jy + 621;
        $leapJ = -14;
        $jp = $breaks[0];
        $jm = 0;
        $jump = 0;
        $leap = 0;

        for ($i = 1; $i < $bl; $i++) {
            $jm = $breaks[$i];
            $jump = $jm - $jp;

            if ($jy < $jm) {
                break;
            }

            $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
            $jp = $jm;
        }

        $n = $jy - $jp;

        $leapJ += intdiv($n, 33) * 8 + intdiv(($n % 33) + 3, 4);

        if (($jump % 33) === 4 && $jump - $n === 4) {
            $leapJ++;
        }

        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;

        if (! $withoutLeap) {
            if ($jump - $n < 6) {
                $n = $n - $jump + intdiv($jump + 4, 33) * 33;
            }

            $leap = ((($n + 1) % 33) - 1) % 4;

            if ($leap === -1) {
                $leap = 4;
            }
        }

        return ['leap' => $leap, 'gy' => $gy, 'march' => $march];
    }

    public static function isLeapYear(int $year): bool
    {
        return self::jalCal($year, false)['leap'] === 0;
    }

    public static function daysInYear(int $year): int
    {
        return self::isLeapYear($year) ? 366 : 365;
    }

    public static function daysInMonth(int $year, int $month): int
    {
        self::assertSupportedYear($year);

        if ($month < 1 || $month > 12) {
            throw InvalidDateException::forMonth($month);
        }

        if ($month <= 6) {
            return 31;
        }

        if ($month <= 11) {
            return 30;
        }

        return self::isLeapYear($year) ? 30 : 29;
    }

    public static function isValidDate(int $year, int $month, int $day): bool
    {
        if (! self::isSupportedYear($year)) {
            return false;
        }

        if ($month < 1 || $month > 12) {
            return false;
        }

        if ($day < 1) {
            return false;
        }

        $max = $month <= 6
            ? 31
            : ($month <= 11 ? 30 : (self::isLeapYear($year) ? 30 : 29));

        return $day <= $max;
    }

    public static function assertValidDate(int $year, int $month, int $day): void
    {
        self::assertSupportedYear($year);

        if (! self::isValidDate($year, $month, $day)) {
            throw InvalidDateException::forJalaliDate($year, $month, $day);
        }
    }

    /**
     * Gregorian date of 1 Farvardin of the given Jalali year.
     */
    public static function nowruzGregorian(int $year): GregorianDate
    {
        $r = self::jalCal($year, true);

        return new GregorianDate($r['gy'], 3, $r['march']);
    }

    /**
     * Number of Gregorian days from 1970-01-01 to the given Gregorian date.
     */
    public static function gregorianToJdn(int $gy, int $gm, int $gd): int
    {
        $d = intdiv(($gy + intdiv($gm - 8, 6) + 100100) * 1461, 4)
            + intdiv(153 * (($gm + 9) % 12) + 2, 5)
            + $gd - 34840408;

        return $d - intdiv(intdiv($gy + 100100 + intdiv($gm - 8, 6), 100) * 3, 4) + 752;
    }

    public static function jdnToGregorian(int $jdn): GregorianDate
    {
        $j = 4 * $jdn + 139361631;
        $j = $j + intdiv(intdiv(4 * $jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = intdiv($j % 1461, 4) * 5 + 308;
        $gd = intdiv($i % 153, 5) + 1;
        $gm = (intdiv($i, 153) % 12) + 1;
        $gy = intdiv($j, 1461) - 100100 + intdiv(8 - $gm, 6);

        return new GregorianDate($gy, $gm, $gd);
    }

    public static function jalaliToJdn(int $jy, int $jm, int $jd): int
    {
        self::assertValidDate($jy, $jm, $jd);

        $r = self::jalCal($jy, true);

        return self::gregorianToJdn($r['gy'], 3, $r['march'])
            + ($jm - 1) * 31
            - intdiv($jm, 7) * ($jm - 7)
            + $jd
            - 1;
    }

    /**
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     */
    public static function jdnToJalali(int $jdn): array
    {
        $g = self::jdnToGregorian($jdn);
        $gy = $g->year;
        $jy = $gy - 621;

        // Dates near the upper boundary can fall in the Gregorian year after the last
        // supported Nowruz; they still belong to MAX_YEAR.
        if ($jy > self::MAX_YEAR) {
            $jy = self::MAX_YEAR;
        }

        if ($jy < self::MIN_YEAR) {
            throw UnsupportedYearException::forYear($jy, self::MIN_YEAR, self::MAX_YEAR);
        }

        $r = self::jalCal($jy, false);
        $jdn1f = self::gregorianToJdn($r['gy'], 3, $r['march']);

        $k = $jdn - $jdn1f;

        if ($k >= 0) {
            if ($k >= self::daysInYear($jy)) {
                throw UnsupportedYearException::forYear($jy + 1, self::MIN_YEAR, self::MAX_YEAR);
            }

            if ($k <= 185) {
                $jm = 1 + intdiv($k, 31);
                $jd = ($k % 31) + 1;

                return [$jy, $jm, $jd];
            }

            $k -= 186;
        } else {
            $jy -= 1;

            if ($jy < self::MIN_YEAR) {
                throw UnsupportedYearException::forYear($jy, self::MIN_YEAR, self::MAX_YEAR);
            }

            $k += 179;

            if ($r['leap'] === 1) {
                $k += 1;
            }
        }

        $jm = 7 + intdiv($k, 30);
        $jd = ($k % 30) + 1;

        return [$jy, $jm, $jd];
    }

    /**
     * Weekday of a Julian Day Number. JDN 0 (1970-01-01) was a Thursday.
     */
    public static function weekdayFromJdn(int $jdn): Weekday
    {
        $index = ((($jdn % 7) + 7) % 7 + 2) % 7;

        return Weekday::from($index);
    }

    /**
     * 1-based day of the Jalali year.
     */
    public static function dayOfYear(int $jy, int $jm, int $jd): int
    {
        return self::jalaliToJdn($jy, $jm, $jd) - self::jalaliToJdn($jy, 1, 1) + 1;
    }

    /**
     * Week number of the Jalali year.
     *
     * Week 1 is the week (starting on $weekStart) that contains 1 Farvardin.
     * Days of early Farvardin that fall before the first $weekStart belong to week 1.
     */
    public static function weekOfYear(
        int $jy,
        int $jm,
        int $jd,
        Weekday $weekStart = Weekday::Saturday,
    ): int {
        $dayOfYear = self::dayOfYear($jy, $jm, $jd);
        $firstWeekday = self::weekdayFromJdn(self::jalaliToJdn($jy, 1, 1));
        $offset = ($firstWeekday->value - $weekStart->value + 7) % 7;

        return intdiv($dayOfYear - 1 + $offset, 7) + 1;
    }

    /**
     * Shifts a (year, month) pair by a number of months with correct floor semantics.
     *
     * @return array{0: int, 1: int}
     */
    public static function shiftMonth(int $year, int $month, int $months): array
    {
        $index = $year * 12 + ($month - 1) + $months;
        $newYear = intdiv($index, 12);
        $newMonthIndex = $index % 12;

        if ($newMonthIndex < 0) {
            $newMonthIndex += 12;
            $newYear--;
        }

        return [$newYear, $newMonthIndex + 1];
    }
}
