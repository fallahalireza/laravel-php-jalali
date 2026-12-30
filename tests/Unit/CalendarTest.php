<?php

declare(strict_types=1);

use Fallahalireza\Jalali\Calendar\SolarHijri;
use Fallahalireza\Jalali\Exceptions\InvalidDateException;
use Fallahalireza\Jalali\Exceptions\UnsupportedYearException;
use Fallahalireza\Jalali\GregorianDate;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\Weekday;

it('converts known Jalali dates to Gregorian and back', function (int $jy, int $jm, int $jd, int $gy, int $gm, int $gd) {
    $jalali = JalaliDate::of($jy, $jm, $jd);
    $gregorian = GregorianDate::of($gy, $gm, $gd);

    expect($jalali->toGregorian()->toDateString())->toBe(sprintf('%04d-%02d-%02d', $gy, $gm, $gd))
        ->and($gregorian->toJalali()->toArray())->toBe(['year' => $jy, 'month' => $jm, 'day' => $jd])
        ->and($jalali->toJdn())->toBe($gregorian->toJdn());
})->with([
    'Nowruz 1403' => [1403, 1, 1, 2024, 3, 20],
    'last day of leap 1403' => [1403, 12, 30, 2025, 3, 20],
    'Nowruz 1404' => [1404, 1, 1, 2025, 3, 21],
    'Nowruz 1405' => [1405, 1, 1, 2026, 3, 21],
    'Nowruz 1402' => [1402, 1, 1, 2023, 3, 21],
    'Nowruz 1400' => [1400, 1, 1, 2021, 3, 21],
    'last day of leap 1399' => [1399, 12, 30, 2021, 3, 20],
    'Nowruz 1395' => [1395, 1, 1, 2016, 3, 20],
    'Nowruz 1391' => [1391, 1, 1, 2012, 3, 20],
    'Unix epoch' => [1348, 10, 11, 1970, 1, 1],
    'end of 6th month' => [1403, 6, 31, 2024, 9, 21],
]);

it('round-trips every day in a 20-year window', function () {
    $start = GregorianDate::of(2010, 1, 1)->toJdn();
    $end = GregorianDate::of(2030, 12, 31)->toJdn();

    for ($jdn = $start; $jdn <= $end; $jdn++) {
        $jalali = JalaliDate::fromJdn($jdn);
        expect($jalali->toJdn())->toBe($jdn);
    }
});

it('round-trips year boundaries across the full supported range', function () {
    for ($year = SolarHijri::MIN_YEAR; $year <= SolarHijri::MAX_YEAR; $year++) {
        foreach ([[1, 1], [6, 31], [12, SolarHijri::isLeapYear($year) ? 30 : 29]] as [$month, $day]) {
            $date = JalaliDate::of($year, $month, $day);
            $roundTrip = GregorianDate::fromJdn($date->toJdn())->toJalali();
            expect($roundTrip->equals($date))->toBeTrue();
        }
    }
});

it('round-trips every day across the full supported range', function () {
    $start = SolarHijri::jalaliToJdn(SolarHijri::MIN_YEAR, 1, 1);
    $end = SolarHijri::jalaliToJdn(SolarHijri::MAX_YEAR, 12, SolarHijri::isLeapYear(SolarHijri::MAX_YEAR) ? 30 : 29);
    $errors = 0;

    for ($jdn = $start; $jdn <= $end; $jdn++) {
        [$year, $month, $day] = SolarHijri::jdnToJalali($jdn);

        if (SolarHijri::jalaliToJdn($year, $month, $day) !== $jdn) {
            $errors++;
        }
    }

    expect($errors)->toBe(0)
        ->and($end - $start + 1)->toBe(1_183_020);
});

it('knows leap years', function (int $year, bool $expected) {
    expect(SolarHijri::isLeapYear($year))->toBe($expected);
})->with([
    [1390, false],
    [1391, true],
    [1392, false],
    [1394, false],
    [1395, true],
    [1399, true],
    [1400, false],
    [1403, true],
    [1404, false],
    [1408, true],
]);

it('reports month lengths', function () {
    foreach (range(1, 6) as $month) {
        expect(SolarHijri::daysInMonth(1403, $month))->toBe(31);
    }

    foreach (range(7, 11) as $month) {
        expect(SolarHijri::daysInMonth(1403, $month))->toBe(30);
    }

    expect(SolarHijri::daysInMonth(1403, 12))->toBe(30)
        ->and(SolarHijri::daysInMonth(1404, 12))->toBe(29)
        ->and(SolarHijri::daysInYear(1403))->toBe(366)
        ->and(SolarHijri::daysInYear(1404))->toBe(365);
});

it('validates dates', function (int $year, int $month, int $day, bool $valid) {
    expect(SolarHijri::isValidDate($year, $month, $day))->toBe($valid);
})->with([
    'valid first day' => [1403, 1, 1, true],
    '31st of month 6' => [1403, 6, 31, true],
    '31st of month 7' => [1403, 7, 31, false],
    'Esfand 30 in leap year' => [1403, 12, 30, true],
    'Esfand 30 in common year' => [1404, 12, 30, false],
    'Esfand 29 in common year' => [1404, 12, 29, true],
    'month 13' => [1403, 13, 1, false],
    'month 0' => [1403, 0, 1, false],
    'day 0' => [1403, 1, 0, false],
    'day 32' => [1403, 1, 32, false],
    'min year' => [SolarHijri::MIN_YEAR, 1, 1, true],
    'max year' => [SolarHijri::MAX_YEAR, 12, 29, true],
    'below min year' => [SolarHijri::MIN_YEAR - 1, 1, 1, false],
    'above max year' => [SolarHijri::MAX_YEAR + 1, 1, 1, false],
]);

it('throws for invalid dates and unsupported years', function () {
    expect(fn () => new JalaliDate(1404, 12, 30))->toThrow(InvalidDateException::class)
        ->and(fn () => new JalaliDate(1403, 7, 31))->toThrow(InvalidDateException::class)
        ->and(fn () => SolarHijri::daysInMonth(1403, 13))->toThrow(InvalidDateException::class)
        ->and(fn () => new JalaliDate(3178, 1, 1))->toThrow(UnsupportedYearException::class)
        ->and(fn () => SolarHijri::isLeapYear(-62))->toThrow(UnsupportedYearException::class);
});

it('computes weekdays', function (int $year, int $month, int $day, Weekday $expected) {
    expect(JalaliDate::of($year, $month, $day)->weekday())->toBe($expected);
})->with([
    'Nowruz 1403 is Wednesday' => [1403, 1, 1, Weekday::Wednesday],
    'first Saturday of 1403' => [1403, 1, 4, Weekday::Saturday],
    'Nowruz 1404 is Friday' => [1404, 1, 1, Weekday::Friday],
    'last day of leap 1403 is Thursday' => [1403, 12, 30, Weekday::Thursday],
]);

it('computes day of year and week of year', function () {
    expect(JalaliDate::of(1403, 1, 1)->dayOfYear())->toBe(1)
        ->and(JalaliDate::of(1403, 7, 1)->dayOfYear())->toBe(187)
        ->and(JalaliDate::of(1403, 12, 30)->dayOfYear())->toBe(366)
        ->and(JalaliDate::of(1403, 1, 3)->weekOfYear())->toBe(1)
        ->and(JalaliDate::of(1403, 1, 4)->weekOfYear())->toBe(2)
        ->and(JalaliDate::of(1403, 12, 29)->weekOfYear())->toBe(53);
});

it('computes Nowruz Gregorian dates', function () {
    expect(SolarHijri::nowruzGregorian(1403)->toDateString())->toBe('2024-03-20')
        ->and(SolarHijri::nowruzGregorian(1404)->toDateString())->toBe('2025-03-21')
        ->and(SolarHijri::nowruzGregorian(1405)->toDateString())->toBe('2026-03-21')
        ->and(SolarHijri::nowruzGregorian(3177)->toDateString())->toBe('3798-03-20');
});

it('handles Gregorian leap years and validation', function () {
    expect(GregorianDate::isLeapYear(2024))->toBeTrue()
        ->and(GregorianDate::isLeapYear(2025))->toBeFalse()
        ->and(GregorianDate::isLeapYear(1900))->toBeFalse()
        ->and(GregorianDate::isLeapYear(2000))->toBeTrue()
        ->and(GregorianDate::daysInMonth(2024, 2))->toBe(29)
        ->and(fn () => new GregorianDate(2025, 2, 29))->toThrow(InvalidDateException::class)
        ->and(fn () => new GregorianDate(2025, 13, 1))->toThrow(InvalidDateException::class)
        ->and(fn () => GregorianDate::daysInMonth(2025, 0))->toThrow(InvalidDateException::class);
});
