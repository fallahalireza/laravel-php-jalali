<?php

declare(strict_types=1);

use Fallahalireza\Jalali\DateRange;
use Fallahalireza\Jalali\Digits;
use Fallahalireza\Jalali\Exceptions\InvalidDateException;
use Fallahalireza\Jalali\Exceptions\InvalidLocaleException;
use Fallahalireza\Jalali\Exceptions\InvalidPatternException;
use Fallahalireza\Jalali\Exceptions\ParseException;
use Fallahalireza\Jalali\Exceptions\UnsupportedYearException;
use Fallahalireza\Jalali\GregorianDate;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\Locales;
use Fallahalireza\Jalali\Month;
use Fallahalireza\Jalali\MonthOverflow;
use Fallahalireza\Jalali\Period;
use Fallahalireza\Jalali\Tests\Support\FixedClock;
use Fallahalireza\Jalali\Weekday;

it('creates dates and exposes calendar helpers', function () {
    $date = JalaliDate::of(1403, 1, 1);

    expect($date->year)->toBe(1403)
        ->and($date->month)->toBe(1)
        ->and($date->day)->toBe(1)
        ->and($date->month())->toBe(Month::Farvardin)
        ->and($date->weekday())->toBe(Weekday::Wednesday)
        ->and($date->dayOfWeek())->toBe(Weekday::Wednesday)
        ->and($date->isLeapYear())->toBeTrue()
        ->and($date->daysInMonth())->toBe(31)
        ->and($date->daysInYear())->toBe(366)
        ->and($date->isFirstDayOfMonth())->toBeTrue()
        ->and($date->isLastDayOfMonth())->toBeFalse()
        ->and(JalaliDate::of(1404, 12, 29)->isLastDayOfMonth())->toBeTrue()
        ->and($date->toArray())->toBe(['year' => 1403, 'month' => 1, 'day' => 1]);
});

it('rejects invalid dates', function () {
    expect(fn () => JalaliDate::of(1404, 12, 30))->toThrow(InvalidDateException::class)
        ->and(fn () => JalaliDate::of(1403, 13, 1))->toThrow(InvalidDateException::class)
        ->and(fn () => JalaliDate::of(3178, 1, 1))->toThrow(UnsupportedYearException::class);
});

it('converts from Gregorian, DateTime, instants and timestamps', function () {
    $date = JalaliDate::fromGregorian(2024, 3, 20);

    expect($date->toJalaliString())->toBe('1403-01-01')
        ->and($date->toGregorian()->toDateString())->toBe('2024-03-20')
        ->and($date->toDateString())->toBe('2024-03-20')
        ->and(JalaliDate::fromGregorianDate(GregorianDate::of(2024, 3, 20))->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromDateTime(new DateTimeImmutable('2024-03-20 15:00:00'))->toJalaliString())->toBe('1403-01-01');

    $utc = new DateTimeZone('UTC');
    $instant = new DateTimeImmutable('2024-03-19 20:30:00', $utc);

    expect(JalaliDate::fromInstant($instant, 'Asia/Tehran')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromInstant($instant, 'UTC')->toJalaliString())->toBe('1402-12-29');

    $timestamp = (new DateTimeImmutable('2024-03-20 00:00:00', new DateTimeZone('Asia/Tehran')))->getTimestamp();

    expect(JalaliDate::fromTimestamp($timestamp)->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromTimestamp($timestamp, 'UTC')->toJalaliString())->toBe('1402-12-29');

    expect($date->toDateTimeImmutable('Asia/Tehran')->format(DATE_ATOM))->toBe('2024-03-20T00:00:00+03:30');
});

it('creates today and now using an injected clock', function () {
    $clock = new FixedClock(new DateTimeImmutable('2024-03-20 21:00:00', new DateTimeZone('UTC')));

    expect(JalaliDate::today('Asia/Tehran', $clock)->toJalaliString())->toBe('1403-01-02')
        ->and(JalaliDate::today('UTC', $clock)->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::now('Asia/Tehran', $clock)->toJalaliString())->toBe('1403-01-02');
});

it('parses flexible date formats and digit scripts', function (string $input, string $expected) {
    expect(JalaliDate::parse($input)->toJalaliString())->toBe($expected);
})->with([
    ['1403-01-01', '1403-01-01'],
    ['1403/1/1', '1403-01-01'],
    ['1403.01.01', '1403-01-01'],
    [' 1403-1-1 ', '1403-01-01'],
    ['۱۴۰۳/۰۱/۰۱', '1403-01-01'],
    ['١٤٠٣/١/١', '1403-01-01'],
    ['1403-12-30', '1403-12-30'],
]);

it('parses with patterns, localized names and strict validation', function () {
    expect(JalaliDate::fromFormat('1403-01-01', 'yyyy-MM-dd')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::parse('۱۴۰۳/۰۱/۰۱', 'yyyy/MM/dd')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromFormat('Wednesday, 1 Farvardin 1403', 'EEEE, d MMMM yyyy', 'en')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromFormat('Wed, 1 Far 1403', 'EEE, d MMM yyyy', 'en')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromFormat('چهارشنبه ۱ حمل ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-AF')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromFormat('1403-01-01 12:30', 'yyyy-MM-dd HH:mm')->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::fromString('1403-01-01')->toJalaliString())->toBe('1403-01-01');
});

it('rejects invalid inputs, mismatched weekdays and bad patterns', function () {
    expect(fn () => JalaliDate::parse('not a date'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDate::parse('1403/13/01'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDate::parse('1404-12-30'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDate::parse('3178-01-01'))->toThrow(UnsupportedYearException::class)
        ->and(fn () => JalaliDate::fromFormat('پنجشنبه 1 فروردین 1403', 'EEEE d MMMM yyyy', 'fa-IR'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDate::fromFormat('1403/01/01', 'yyyy-MM-dd'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01', 'yyyy-MM'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yy-MM-dd'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yyyy-MM-dd yyyy'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yyyy/MM/dd hh'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yyyy/MM/dd a'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yyyy/MM/dd z'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDate::fromFormat('1403-01-01', 'yyyy/MM/dd'))->toThrow(ParseException::class);

    expect(JalaliDate::tryParse('1404-12-30'))->toBeNull()
        ->and(JalaliDate::tryParse('1403-01-01')?->toJalaliString())->toBe('1403-01-01');
});

it('formats with tokens, literals, locales and digits', function () {
    $date = JalaliDate::of(1403, 1, 1);

    expect($date->format('yyyy/MM/dd'))->toBe('1403/01/01')
        ->and($date->format('y-M-d'))->toBe('1403-1-1')
        ->and($date->format('yy'))->toBe('03')
        ->and($date->format('EEEE d MMMM yyyy', 'fa-IR'))->toBe('چهارشنبه 1 فروردین 1403')
        ->and($date->format('EEEE d MMMM yyyy', 'fa-IR', 'persian'))->toBe('چهارشنبه ۱ فروردین ۱۴۰۳')
        ->and($date->format('EEEE d MMMM yyyy', 'fa-AF', 'persian'))->toBe('چهارشنبه ۱ حمل ۱۴۰۳')
        ->and($date->format('EEEE, d MMMM yyyy', 'en'))->toBe('Wednesday, 1 Farvardin 1403')
        ->and($date->format('EEE d MMM yyyy', 'en'))->toBe('Wed 1 Far 1403')
        ->and($date->format('E', 'fa-IR'))->toBe('چ')
        ->and($date->format("'روز' EEEE، d MMMM yyyy", 'fa-IR', 'persian'))->toBe('روز چهارشنبه، ۱ فروردین ۱۴۰۳')
        ->and($date->format("'It''s' yyyy", 'en'))->toBe("It's 1403")
        ->and($date->format('yyyy/MM/dd', 'fa-IR', 'arabic'))->toBe('١٤٠٣/٠١/٠١')
        ->and($date->toPersianString())->toBe('۱۴۰۳/۰۱/۰۱')
        ->and($date->toPersianString('EEEE d MMMM yyyy'))->toBe('چهارشنبه ۱ فروردین ۱۴۰۳');
});

it('rejects invalid formatting patterns', function () {
    $date = JalaliDate::of(1403, 1, 1);

    expect(fn () => $date->format('yyyyy'))->toThrow(InvalidPatternException::class)
        ->and(fn () => $date->format('yyyy-MM-dd HH:mm'))->toThrow(InvalidPatternException::class)
        ->and(fn () => $date->format("'unterminated"))->toThrow(InvalidPatternException::class);
});

it('produces long localized strings', function () {
    expect(JalaliDate::of(1403, 1, 21)->toLongString())->toBe('بیست و یکم فروردین هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 1)->toLongString())->toBe('یکم فروردین هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 3)->toLongString())->toBe('سوم فروردین هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 30)->toLongString())->toBe('سیام فروردین هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 31)->toLongString())->toBe('سی و یکم فروردین هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 21)->toLongString('fa-AF'))->toBe('بیست و یکم حمل هزار و چهارصد و سه')
        ->and(JalaliDate::of(1403, 1, 21)->toLongString('en'))->toBe('Farvardin 21, 1403');
});

it('adds and subtracts days and weeks', function () {
    $date = JalaliDate::of(1403, 12, 30);

    expect($date->addDays(1)->toJalaliString())->toBe('1404-01-01')
        ->and($date->addDays(-1)->toJalaliString())->toBe('1403-12-29')
        ->and($date->subDays(30)->toJalaliString())->toBe('1403-11-30')
        ->and($date->addWeeks(1)->toJalaliString())->toBe('1404-01-07')
        ->and($date->subWeeks(1)->toJalaliString())->toBe('1403-12-23')
        ->and($date->addDays(0)->equals($date))->toBeTrue();
});

it('handles month arithmetic with clamp and overflow semantics', function () {
    $date = JalaliDate::of(1403, 6, 31);

    expect($date->addMonths(1)->toJalaliString())->toBe('1403-07-30')
        ->and($date->addMonths(1, MonthOverflow::Overflow)->toJalaliString())->toBe('1403-08-01')
        ->and($date->addMonths(1, 'overflow')->toJalaliString())->toBe('1403-08-01')
        ->and($date->subMonths(1)->toJalaliString())->toBe('1403-05-31')
        ->and(JalaliDate::of(1403, 1, 31)->subMonths(1)->toJalaliString())->toBe('1402-12-29')
        ->and(JalaliDate::of(1403, 1, 31)->subMonths(1, MonthOverflow::Overflow)->toJalaliString())->toBe('1403-01-02')
        ->and(JalaliDate::of(1403, 5, 31)->addMonths(3)->toJalaliString())->toBe('1403-08-30')
        ->and(JalaliDate::of(1403, 5, 31)->addMonths(3, MonthOverflow::Overflow)->toJalaliString())->toBe('1403-09-01')
        ->and(JalaliDate::of(1403, 12, 30)->addMonths(12)->toJalaliString())->toBe('1404-12-29')
        ->and(JalaliDate::of(1403, 12, 30)->addMonths(12, MonthOverflow::Overflow)->toJalaliString())->toBe('1405-01-01')
        ->and(JalaliDate::of(1403, 11, 30)->addMonths(3)->toJalaliString())->toBe('1404-02-30')
        ->and($date->addMonths(0)->equals($date))->toBeTrue();
});

it('handles year arithmetic with clamp and overflow semantics', function () {
    $date = JalaliDate::of(1403, 12, 30);

    expect($date->addYears(1)->toJalaliString())->toBe('1404-12-29')
        ->and($date->addYears(1, MonthOverflow::Overflow)->toJalaliString())->toBe('1405-01-01')
        ->and($date->subYears(1)->toJalaliString())->toBe('1402-12-29')
        ->and($date->subYears(1, MonthOverflow::Overflow)->toJalaliString())->toBe('1403-01-01')
        ->and(JalaliDate::of(1403, 1, 1)->addYears(2)->toJalaliString())->toBe('1405-01-01')
        ->and($date->addYears(0)->equals($date))->toBeTrue();
});

it('computes week, month and year boundaries', function () {
    $date = JalaliDate::of(1403, 1, 1);

    expect($date->startOfWeek()->toJalaliString())->toBe('1402-12-26')
        ->and($date->endOfWeek()->toJalaliString())->toBe('1403-01-03')
        ->and($date->startOfWeek('monday')->toJalaliString())->toBe('1402-12-28')
        ->and($date->endOfWeek(Weekday::Monday)->toJalaliString())->toBe('1403-01-05')
        ->and($date->startOfMonth()->toJalaliString())->toBe('1403-01-01')
        ->and($date->endOfMonth()->toJalaliString())->toBe('1403-01-31')
        ->and(JalaliDate::of(1404, 12, 10)->endOfMonth()->toJalaliString())->toBe('1404-12-29')
        ->and($date->startOfYear()->toJalaliString())->toBe('1403-01-01')
        ->and($date->endOfYear()->toJalaliString())->toBe('1403-12-30')
        ->and(JalaliDate::of(1404, 5, 5)->endOfYear()->toJalaliString())->toBe('1404-12-29');
});

it('compares dates', function () {
    $a = JalaliDate::of(1403, 1, 1);
    $b = JalaliDate::of(1403, 1, 2);
    $c = JalaliDate::of(1403, 1, 1);

    expect($a->equals($c))->toBeTrue()
        ->and($a->equals($b))->toBeFalse()
        ->and($a->compareTo($b))->toBe(-1)
        ->and($b->compareTo($a))->toBe(1)
        ->and($a->isBefore($b))->toBeTrue()
        ->and($a->isBeforeOrEqual($c))->toBeTrue()
        ->and($b->isAfter($a))->toBeTrue()
        ->and($b->isAfterOrEqual($b))->toBeTrue()
        ->and($b->isBetween($a, $c))->toBeFalse()
        ->and($b->isBetween($a, $b))->toBeTrue()
        ->and($b->isBetween($a, $b, false))->toBeFalse()
        ->and($a->min($b))->toBe($a)
        ->and($a->max($b))->toBe($b)
        ->and($b->clamp($a, $a)->toJalaliString())->toBe('1403-01-01')
        ->and($a->clamp($b, $b)->toJalaliString())->toBe('1403-01-02');
});

it('throws when clamping with reversed bounds', function () {
    JalaliDate::of(1403, 1, 1)->clamp(JalaliDate::of(1403, 1, 2), JalaliDate::of(1403, 1, 1));
})->throws(InvalidArgumentException::class);

it('computes day, month and year differences', function () {
    $a = JalaliDate::of(1403, 1, 1);
    $b = JalaliDate::of(1403, 1, 11);

    expect($a->diffInDays($b))->toBe(10)
        ->and($b->diffInDays($a))->toBe(-10)
        ->and(JalaliDate::of(1403, 1, 1)->diffInMonths(JalaliDate::of(1403, 2, 1)))->toBe(1)
        ->and(JalaliDate::of(1403, 1, 1)->diffInMonths(JalaliDate::of(1403, 1, 31)))->toBe(0)
        ->and(JalaliDate::of(1403, 6, 31)->diffInMonths(JalaliDate::of(1403, 7, 30)))->toBe(1)
        ->and(JalaliDate::of(1403, 1, 31)->diffInMonths(JalaliDate::of(1403, 2, 29)))->toBe(0)
        ->and(JalaliDate::of(1403, 2, 1)->diffInMonths(JalaliDate::of(1403, 1, 1)))->toBe(-1)
        ->and(JalaliDate::of(1403, 12, 30)->diffInYears(JalaliDate::of(1404, 12, 29)))->toBe(1)
        ->and(JalaliDate::of(1403, 12, 30)->diffInYears(JalaliDate::of(1405, 1, 1)))->toBe(1)
        ->and(JalaliDate::of(1403, 1, 1)->diffInYears(JalaliDate::of(1404, 1, 1)))->toBe(1)
        ->and(JalaliDate::of(1404, 1, 1)->diffInYears(JalaliDate::of(1403, 1, 1)))->toBe(-1);
});

it('decomposes differences into a period that reconstructs the target date', function () {
    $a = JalaliDate::of(1403, 1, 31);
    $b = JalaliDate::of(1404, 3, 1);
    $period = $a->diff($b);

    expect($period)->toBeInstanceOf(Period::class)
        ->and($a->addYears($period->years)->addMonths($period->months)->addDays($period->days)->equals($b))->toBeTrue()
        ->and($b->diff($a))->toEqual($period->negate())
        ->and($a->diff($a)->isZero())->toBeTrue()
        ->and($period->toArray())->toBe(['years' => $period->years, 'months' => $period->months, 'days' => $period->days])
        ->and($period->invert()->negate()->equals($period))->toBeTrue();

    $leap = JalaliDate::of(1403, 12, 30);
    $p = $leap->diff(JalaliDate::of(1405, 1, 1));

    expect($p->toArray())->toBe(['years' => 1, 'months' => 0, 'days' => 1])
        ->and($leap->addYears($p->years)->addMonths($p->months)->addDays($p->days)->toJalaliString())->toBe('1405-01-01');

    $p2 = JalaliDate::of(1403, 1, 31)->diff(JalaliDate::of(1403, 2, 29));

    expect($p2->toArray())->toBe(['years' => 0, 'months' => 0, 'days' => 29]);
});

it('iterates inclusive date ranges', function () {
    $range = JalaliDate::of(1403, 12, 29)->until(JalaliDate::of(1404, 1, 2));

    expect($range)->toBeInstanceOf(DateRange::class)
        ->and($range->count())->toBe(4)
        ->and(array_map(static fn (JalaliDate $d): string => $d->toJalaliString(), $range->toArray()))
        ->toBe(['1403-12-29', '1403-12-30', '1404-01-01', '1404-01-02'])
        ->and($range->contains(JalaliDate::of(1404, 1, 1)))->toBeTrue()
        ->and($range->contains(JalaliDate::of(1404, 1, 3)))->toBeFalse()
        ->and($range->getArrayIterator()->count())->toBe(4)
        ->and(json_encode($range))->toBe('{"start":"1403-12-29","end":"1404-01-02"}');

    expect(fn () => JalaliDate::of(1404, 1, 2)->until(JalaliDate::of(1404, 1, 1)))->toThrow(InvalidArgumentException::class);
});

it('produces relative human differences in Persian and English', function () {
    $janFirst = JalaliDate::of(1403, 1, 1);

    expect($janFirst->diffForHumans(JalaliDate::of(1403, 1, 2)))->toBe('دیروز')
        ->and(JalaliDate::of(1403, 1, 2)->diffForHumans($janFirst))->toBe('فردا')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 1)))->toBe('همین روز')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 6)))->toBe('۵ روز پیش')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 11)))->toBe('۱ هفته پیش')
        ->and(JalaliDate::of(1403, 1, 11)->diffForHumans($janFirst))->toBe('۱ هفته بعد')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 2, 15)))->toBe('۱ ماه پیش')
        ->and($janFirst->diffForHumans(JalaliDate::of(1405, 1, 1)))->toBe('۲ سال پیش')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 2), 'en'))->toBe('yesterday')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 11), 'en'))->toBe('1 week ago')
        ->and(JalaliDate::of(1403, 1, 11)->diffForHumans($janFirst, 'en'))->toBe('in 1 week')
        ->and($janFirst->diffForHumans(JalaliDate::of(1403, 1, 11), 'en', true))->toBe('1 week')
        ->and(JalaliDate::today()->diffForHumans())->toBe('امروز')
        ->and(JalaliDate::today()->diffForHumans(locale: 'en'))->toBe('today');
});

it('serializes to JSON and strings', function () {
    $date = JalaliDate::of(1403, 1, 1);

    expect(json_encode($date))->toBe('"1403-01-01"')
        ->and(json_encode(['date' => $date]))->toBe('{"date":"1403-01-01"}')
        ->and((string) $date)->toBe('1403-01-01')
        ->and(unserialize(serialize($date)))->toEqual($date);
});

it('exposes locale metadata and helpers', function () {
    $fa = Locales::faIR();
    $af = Locales::faAF();
    $en = Locales::en();

    expect($fa->monthName(1))->toBe('فروردین')
        ->and($af->monthName(1))->toBe('حمل')
        ->and($en->monthName(12))->toBe('Esfand')
        ->and($fa->weekdayName(Weekday::Saturday))->toBe('شنبه')
        ->and($fa->weekdayName(Weekday::Tuesday))->toBe('سه‌شنبه')
        ->and($en->weekdayName(Weekday::Wednesday))->toBe('Wednesday')
        ->and($fa->monthByName('فروردین'))->toBe(Month::Farvardin)
        ->and($fa->monthByName('فروردين'))->toBe(Month::Farvardin)
        ->and($af->monthByName('حمل'))->toBe(Month::Farvardin)
        ->and($fa->weekdayByName('سه شنبه'))->toBe(Weekday::Tuesday)
        ->and($fa->isRtl())->toBeTrue()
        ->and($en->isRtl())->toBeFalse()
        ->and(Locales::get('fa'))->toBe($fa)
        ->and(Locales::get('fa_IR'))->toBe($fa)
        ->and(Locales::get('en-US'))->toBe($en)
        ->and(Locales::codes())->toBe(['fa-IR', 'fa-AF', 'en'])
        ->and(fn () => Locales::get('de-DE'))->toThrow(InvalidLocaleException::class)
        ->and(Month::Farvardin->label('fa-IR'))->toBe('فروردین')
        ->and(Month::Esfand->daysInYear(1403))->toBe(30)
        ->and(Weekday::Wednesday->label('fa-IR'))->toBe('چهارشنبه')
        ->and(Weekday::Wednesday->shortLabel('en'))->toBe('Wed')
        ->and(Weekday::Wednesday->narrowLabel('fa-IR'))->toBe('چ')
        ->and(Weekday::Saturday->isoNumber())->toBe(6)
        ->and(Weekday::Sunday->isoNumber())->toBe(7)
        ->and(Weekday::Monday->isoNumber())->toBe(1)
        ->and(Weekday::fromIsoNumber(2))->toBe(Weekday::Tuesday)
        ->and(Weekday::Saturday->plus(3))->toBe(Weekday::Tuesday)
        ->and(Weekday::Friday->isWeekend())->toBeTrue()
        ->and(Weekday::Thursday->isWeekend())->toBeFalse()
        ->and(Digits::Persian->convert('1403'))->toBe('۱۴۰۳')
        ->and(Digits::ArabicIndic->convert('1403'))->toBe('١٤٠٣')
        ->and(Digits::normalize('۱۴۰۳/٠١'))->toBe('1403/01')
        ->and(Digits::resolve('persian'))->toBe(Digits::Persian);
});
