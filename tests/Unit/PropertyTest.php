<?php

declare(strict_types=1);

use Alirezafallah\Jalali\Calendar\SolarHijri;
use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\Month;
use Alirezafallah\Jalali\MonthOverflow;
use Alirezafallah\Jalali\Weekday;

it('satisfies calendar invariants on deterministic pseudo-random dates', function () {
    mt_srand(20260321);

    $assert = static function (bool $condition, string $message): void {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    $dates = [];

    for ($i = 0; $i < 3000; $i++) {
        $year = mt_rand(1200, 1500);
        $month = mt_rand(1, 12);
        $day = mt_rand(1, SolarHijri::daysInMonth($year, $month));
        $dates[] = JalaliDate::of($year, $month, $day);
    }

    foreach ($dates as $date) {
        $label = $date->toJalaliString();

        $assert(GregorianDate::fromJdn($date->toJdn())->toJalali()->equals($date), "JDN round-trip failed for {$label}");
        $assert(JalaliDate::parse($date->toJalaliString())->equals($date), "parse round-trip failed for {$label}");
        $assert(JalaliDate::fromFormat($date->format('yyyy/MM/dd'), 'yyyy/MM/dd')->equals($date), "format round-trip failed for {$label}");

        $localized = $date->format('EEEE d MMMM yyyy', 'fa-IR');
        $assert(JalaliDate::fromFormat($localized, 'EEEE d MMMM yyyy', 'fa-IR')->equals($date), "localized round-trip failed for {$label}");
        $english = $date->format('EEEE, d MMMM yyyy', 'en');
        $assert(JalaliDate::fromFormat($english, 'EEEE, d MMMM yyyy', 'en')->equals($date), "English round-trip failed for {$label}");
        $afghan = $date->format('EEEE d MMMM yyyy', 'fa-AF');
        $assert(JalaliDate::fromFormat($afghan, 'EEEE d MMMM yyyy', 'fa-AF')->equals($date), "Afghan round-trip failed for {$label}");

        $offset = mt_rand(0, 5000);
        $assert($date->addDays($offset)->subDays($offset)->equals($date), "add/sub days failed for {$label}");

        $start = $date->startOfWeek();
        $end = $date->endOfWeek();
        $assert($start->isBeforeOrEqual($date) && $end->isAfterOrEqual($date), "week bounds failed for {$label}");
        $assert($start->weekday() === Weekday::Saturday, "week start weekday failed for {$label}");
        $assert($end->weekday() === Weekday::Friday, "week end weekday failed for {$label}");
        $assert($start->diffInDays($end) === 6, "week length failed for {$label}");
        $assert($date->dayOfYear() >= 1 && $date->dayOfYear() <= $date->daysInYear(), "day of year failed for {$label}");
        $assert($date->weekOfYear() >= 1 && $date->weekOfYear() <= 53, "week of year failed for {$label}");

        $delta = mt_rand(-36, 36);
        $clamped = $date->addMonths($delta);
        $assert(SolarHijri::isValidDate($clamped->year, $clamped->month, $clamped->day), "clamped month invalid for {$label}");
        $assert($date->subMonths($delta)->addMonths($delta)->month === $date->month, "month inverse failed for {$label}");

        $expectedMonthIndex = $date->year * 12 + ($date->month - 1) + $delta;
        $expectedYear = intdiv($expectedMonthIndex, 12);
        $expectedMonthRemainder = $expectedMonthIndex % 12;
        if ($expectedMonthRemainder < 0) {
            $expectedMonthRemainder += 12;
            $expectedYear--;
        }
        $assert($clamped->year === $expectedYear, "month shift year failed for {$label}");
        $assert($clamped->month === $expectedMonthRemainder + 1, "month shift month failed for {$label}");
        $assert($clamped->day <= SolarHijri::daysInMonth($clamped->year, $clamped->month), "clamped day invalid for {$label}");

        $overflowed = $date->addMonths($delta, MonthOverflow::Overflow);
        if ($delta >= 0) {
            $assert($overflowed->isAfterOrEqual($clamped), "overflow ordering failed for {$label}");
        }

        $other = $date->addDays(mt_rand(0, 2000));
        $period = $date->diff($other);
        $assert($period->years >= 0 && $period->months >= 0 && $period->days >= 0, "period signs failed for {$label}");
        $assert($date->addYears($period->years)->addMonths($period->months)->addDays($period->days)->equals($other), "period reconstruction failed for {$label}");
        $assert($date->diffInDays($other) >= 0, "diffInDays sign failed for {$label}");
        $assert($date->diff($other)->negate()->equals($other->diff($date)), "diff symmetry failed for {$label}");
        $assert($date->min($other)->equals($date), "min failed for {$label}");
        $assert($date->max($other)->equals($other), "max failed for {$label}");
        $assert(json_decode((string) json_encode($date), true) === $label, "json failed for {$label}");
    }

    expect(count($dates))->toBe(3000);
});

it('satisfies conversion invariants across the whole supported year range', function () {
    mt_srand(42);

    $assert = static function (bool $condition, string $message): void {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    };

    for ($i = 0; $i < 2000; $i++) {
        $year = mt_rand(SolarHijri::MIN_YEAR, SolarHijri::MAX_YEAR);
        $month = mt_rand(1, 12);
        $day = mt_rand(1, SolarHijri::daysInMonth($year, $month));
        $date = JalaliDate::of($year, $month, $day);
        $label = $date->toJalaliString();

        $assert(JalaliDate::fromJdn($date->toJdn())->equals($date), "wide JDN round-trip failed for {$label}");
        $assert(GregorianDate::fromJdn($date->toJdn())->toJalali()->equals($date), "wide Gregorian round-trip failed for {$label}");
        $assert($date->dayOfYear() === SolarHijri::dayOfYear($year, $month, $day), "wide dayOfYear failed for {$label}");
    }

    expect(true)->toBeTrue();
});

it('keeps month arithmetic consistent with clamp and overflow rules', function () {
    mt_srand(7);

    for ($i = 0; $i < 300; $i++) {
        $year = mt_rand(1350, 1450);
        $month = mt_rand(1, 12);
        $day = mt_rand(1, SolarHijri::daysInMonth($year, $month));
        $date = JalaliDate::of($year, $month, $day);

        foreach ([-24, -13, -12, -2, -1, 0, 1, 2, 12, 13, 24] as $delta) {
            $clamped = $date->addMonths($delta);
            $overflow = $date->addMonths($delta, MonthOverflow::Overflow);

            $index = $year * 12 + ($month - 1) + $delta;
            $targetYear = intdiv($index, 12);
            $remainder = $index % 12;

            if ($remainder < 0) {
                $remainder += 12;
                $targetYear--;
            }

            $targetMonth = $remainder + 1;
            $maxDay = SolarHijri::daysInMonth($targetYear, $targetMonth);
            $expectedClampedDay = min($day, $maxDay);

            expect($clamped->year)->toBe($targetYear)
                ->and($clamped->month)->toBe($targetMonth)
                ->and($clamped->day)->toBe($expectedClampedDay)
                ->and($overflow->equals($clamped->addDays(max(0, $day - $maxDay))))->toBeTrue()
                ->and(Month::from($clamped->month))->toBeInstanceOf(Month::class);
        }
    }
});
