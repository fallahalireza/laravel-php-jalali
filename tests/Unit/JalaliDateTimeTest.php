<?php

declare(strict_types=1);

use Fallahalireza\Jalali\Exceptions\InvalidDateException;
use Fallahalireza\Jalali\Exceptions\InvalidPatternException;
use Fallahalireza\Jalali\Exceptions\ParseException;
use Fallahalireza\Jalali\Exceptions\UnsupportedYearException;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Tests\Support\FixedClock;

it('creates datetimes and validates time components', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');

    expect($dt->date->toJalaliString())->toBe('1403-01-01')
        ->and($dt->hour)->toBe(12)
        ->and($dt->minute)->toBe(30)
        ->and($dt->second)->toBe(45)
        ->and($dt->microsecond)->toBe(123456)
        ->and($dt->timezoneName())->toBe('Asia/Tehran')
        ->and($dt->toDate()->toJalaliString())->toBe('1403-01-01')
        ->and($dt->toGregorian()->toDateString())->toBe('2024-03-20')
        ->and($dt->toArray())->toBe(['date' => '1403-01-01', 'time' => '12:30:45', 'timezone' => 'Asia/Tehran'])
        ->and(JalaliDateTime::of(1403, 1, 1)->timezoneName())->toBe('Asia/Tehran')
        ->and(JalaliDateTime::fromDate(JalaliDate::of(1403, 1, 1), 8, 15, 0, 0, 'UTC')->toJalaliString())->toBe('1403-01-01T08:15:00+00:00');

    expect(fn () => JalaliDateTime::of(1403, 1, 1, 24))->toThrow(InvalidDateException::class)
        ->and(fn () => JalaliDateTime::of(1403, 1, 1, 0, 60))->toThrow(InvalidDateException::class)
        ->and(fn () => JalaliDateTime::of(1403, 1, 1, 0, 0, 60))->toThrow(InvalidDateException::class)
        ->and(fn () => JalaliDateTime::of(1403, 1, 1, 0, 0, 0, 1_000_000))->toThrow(InvalidDateException::class);
});

it('converts from DateTimeInterface, instants and timestamps', function () {
    $immutable = new DateTimeImmutable('2024-03-20 12:30:45.123456', new DateTimeZone('Asia/Tehran'));
    $dt = JalaliDateTime::fromDateTime($immutable);

    expect($dt->toJalaliString())->toBe('1403-01-01T12:30:45.123456+03:30')
        ->and($dt->timestamp())->toBe($immutable->getTimestamp())
        ->and($dt->offsetSeconds())->toBe(12600)
        ->and($dt->toDateTimeImmutable()->format('Y-m-d H:i:s.u P'))->toBe($immutable->format('Y-m-d H:i:s.u P'))
        ->and($dt->toGregorianIso8601())->toBe('2024-03-20T12:30:45+03:30');

    $utcInstant = new DateTimeImmutable('2024-03-19 20:30:00', new DateTimeZone('UTC'));

    expect(JalaliDateTime::fromInstant($utcInstant, 'Asia/Tehran')->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and(JalaliDateTime::fromInstant($utcInstant, 'Asia/Tehran')->timestamp())->toBe($utcInstant->getTimestamp())
        ->and(JalaliDateTime::fromInstant($utcInstant, 'UTC')->toJalaliString())->toBe('1402-12-29T20:30:00+00:00')
        ->and(JalaliDateTime::fromTimestamp($utcInstant->getTimestamp(), 'Asia/Tehran')->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and(JalaliDateTime::fromTimestamp($utcInstant->getTimestamp(), 'UTC')->toJalaliString())->toBe('1402-12-29T20:30:00+00:00');
});

it('creates now using an injected clock', function () {
    $clock = new FixedClock(new DateTimeImmutable('2024-03-20 21:00:00', new DateTimeZone('UTC')));

    expect(JalaliDateTime::now('Asia/Tehran', $clock)->toJalaliString())->toBe('1403-01-02T00:30:00+03:30')
        ->and(JalaliDateTime::now('UTC', $clock)->toJalaliString())->toBe('1403-01-01T21:00:00+00:00');
});

it('parses flexible datetime strings', function (string $input, string $expected) {
    expect(JalaliDateTime::parse($input)->toJalaliString())->toBe($expected);
})->with([
    ['1403-01-01', '1403-01-01T00:00:00+03:30'],
    ['1403/1/1 12:30', '1403-01-01T12:30:00+03:30'],
    ['1403-01-01 12:30:45', '1403-01-01T12:30:45+03:30'],
    ['1403-01-01T12:30:45.5', '1403-01-01T12:30:45.500000+03:30'],
    ['۱۴۰۳/۰۱/۰۱ ۱۲:۳۰', '1403-01-01T12:30:00+03:30'],
    ['1403-01-01T12:30:45+03:30', '1403-01-01T12:30:45+03:30'],
    ['1403-01-01T12:30:45.123456+03:30', '1403-01-01T12:30:45.123456+03:30'],
    ['1403-01-01 12:30:00 Z', '1403-01-01T12:30:00+00:00'],
    ['1403-01-01 12:30:00 +0330', '1403-01-01T12:30:00+03:30'],
    ['1403-01-01 12:30 ب.ظ', '1403-01-01T12:30:00+03:30'],
    ['1403-01-01 12:30 ق.ظ', '1403-01-01T00:30:00+03:30'],
    ['1403-01-01 01:30 PM', '1403-01-01T13:30:00+03:30'],
]);

it('uses the provided default timezone when parsing', function () {
    expect(JalaliDateTime::parse('1403-01-01 10:00', timezone: 'UTC')->toJalaliString())->toBe('1403-01-01T10:00:00+00:00')
        ->and(JalaliDateTime::parse('1403-01-01 10:00', timezone: 'Asia/Kabul')->toJalaliString())->toBe('1403-01-01T10:00:00+04:30');
});

it('parses with strict patterns and localized names', function () {
    $dt = JalaliDateTime::fromFormat('چهارشنبه ۱ فروردین ۱۴۰۳ ۱۲:۳۰:۴۵ ب.ظ', 'EEEE d MMMM yyyy hh:mm:ss a', 'fa-IR');

    expect($dt->toJalaliString())->toBe('1403-01-01T12:30:45+03:30')
        ->and($dt->date->weekday()->name)->toBe('Wednesday');

    $dt2 = JalaliDateTime::fromFormat('1403-01-01 13:05:06.123 +03:30', 'yyyy-MM-dd HH:mm:ss.SSS Z');

    expect($dt2->toJalaliString())->toBe('1403-01-01T13:05:06.123000+03:30')
        ->and($dt2->offsetSeconds())->toBe(12600);

    $dt3 = JalaliDateTime::fromFormat('1403-01-01 00:00:00 +0000', 'yyyy-MM-dd HH:mm:ss X');

    expect($dt3->offsetSeconds())->toBe(0);

    $dt4 = JalaliDateTime::fromFormat('1403-01-01 10:00', 'yyyy-MM-dd HH:mm', timezone: 'UTC');

    expect($dt4->toJalaliString())->toBe('1403-01-01T10:00:00+00:00')
        ->and(JalaliDateTime::fromFormat('Wednesday, 1 Farvardin 1403 01:30 AM', 'EEEE, d MMMM yyyy hh:mm a', 'en')->hour)->toBe(1)
        ->and(JalaliDateTime::fromFormat('1403-01-01T12:30:45Z', 'yyyy-MM-dd\'T\'HH:mm:ssX')->offsetSeconds())->toBe(0);
});

it('rejects invalid datetime parses and patterns', function () {
    expect(fn () => JalaliDateTime::parse('bad'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('1403-13-01'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('1404-12-30'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('1403-01-01 25:00'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('1403-01-01 12:60'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('1403-01-01 13:00 PM'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::parse('3178-01-01'))->toThrow(UnsupportedYearException::class)
        ->and(fn () => JalaliDateTime::fromFormat('1403-01-01 25:00', 'yyyy-MM-dd HH:mm'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::fromFormat('1403-01-01 12:30 PM', 'yyyy-MM-dd HH:mm'))->toThrow(ParseException::class)
        ->and(fn () => JalaliDateTime::fromFormat('1403-01-01', 'yyyy-MM-dd hh'))->toThrow(InvalidPatternException::class)
        ->and(fn () => JalaliDateTime::fromFormat('1403-01-01 12:30', 'yyyy-MM-dd'))->toThrow(ParseException::class);

    expect(JalaliDateTime::tryParse('bad'))->toBeNull()
        ->and(JalaliDateTime::tryParse('1403-01-01 12:30')?->hour)->toBe(12);
});

it('formats datetimes with all tokens', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');

    expect($dt->format('yyyy/MM/dd HH:mm:ss.SSS'))->toBe('1403/01/01 12:30:45.123')
        ->and($dt->format('h:mm a', 'fa-IR'))->toBe('12:30 ب.ظ')
        ->and($dt->format('hh:mm a', 'fa-IR', 'persian'))->toBe('۱۲:۳۰ ب.ظ')
        ->and($dt->format('S SS SSS SSSSSS'))->toBe('1 12 123 123456')
        ->and($dt->format('Z'))->toBe('+03:30')
        ->and($dt->format('X'))->toBe('+0330')
        ->and($dt->format('z'))->toBe('+0330')
        ->and($dt->toPersianString('yyyy/MM/dd HH:mm'))->toBe('۱۴۰۳/۰۱/۰۱ ۱۲:۳۰')
        ->and($dt->toJalaliString())->toBe('1403-01-01T12:30:45.123456+03:30')
        ->and(json_encode($dt))->toBe('"1403-01-01T12:30:45.123456+03:30"')
        ->and((string) $dt)->toBe('1403-01-01T12:30:45.123456+03:30');

    $midnight = JalaliDateTime::of(1403, 1, 1, 0, 5, 0, 0, 'Asia/Tehran');

    expect($midnight->format('h:mm a', 'fa-IR'))->toBe('12:05 ق.ظ')
        ->and($midnight->format('HH:mm'))->toBe('00:05');

    $afternoon = JalaliDateTime::of(1403, 1, 1, 13, 0, 0, 5, 'Asia/Tehran');

    expect($afternoon->format('h:mm a', 'fa-IR'))->toBe('1:00 ب.ظ')
        ->and($afternoon->format('SSS'))->toBe('000')
        ->and($afternoon->format('HH'))->toBe('13');

    $utc = JalaliDateTime::of(1403, 1, 1, 10, 0, 0, 0, 'UTC');

    expect($utc->toJalaliString())->toBe('1403-01-01T10:00:00+00:00')
        ->and($utc->format('X'))->toBe('Z')
        ->and($utc->format('Z'))->toBe('+00:00');
});

it('throws when formatting time tokens on date-only values', function () {
    JalaliDate::of(1403, 1, 1)->format('HH:mm');
})->throws(InvalidPatternException::class);

it('converts timezones while preserving the instant', function () {
    $tehran = JalaliDateTime::of(1403, 1, 1, 0, 0, 0, 0, 'Asia/Tehran');
    $utc = $tehran->withTimezone('UTC');

    expect($tehran->timestamp())->toBe(1710880200)
        ->and($utc->toJalaliString())->toBe('1402-12-29T20:30:00+00:00')
        ->and($utc->timestamp())->toBe($tehran->timestamp())
        ->and($utc->equals($tehran))->toBeTrue()
        ->and($tehran->compareTo($utc))->toBe(0)
        ->and($utc->withTimezone('Asia/Tehran')->toJalaliString())->toBe($tehran->toJalaliString());
});

it('replaces date and time immutably', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');

    expect($dt->withDate(JalaliDate::of(1404, 2, 3))->toJalaliString())->toBe('1404-02-03T12:30:00+03:30')
        ->and($dt->withTime(1, 2, 3, 400)->toJalaliString())->toBe('1403-01-01T01:02:03.000400+03:30')
        ->and($dt->toJalaliString())->toBe('1403-01-01T12:30:00+03:30');
});

it('computes start and end boundaries', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran');

    expect($dt->startOfDay()->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and($dt->endOfDay()->toJalaliString())->toBe('1403-01-01T23:59:59.999999+03:30')
        ->and($dt->startOfHour()->toJalaliString())->toBe('1403-01-01T12:00:00+03:30')
        ->and($dt->endOfHour()->toJalaliString())->toBe('1403-01-01T12:59:59.999999+03:30')
        ->and($dt->startOfWeek()->toJalaliString())->toBe('1402-12-26T00:00:00+03:30')
        ->and($dt->endOfWeek()->toJalaliString())->toBe('1403-01-03T23:59:59.999999+03:30')
        ->and($dt->startOfMonth()->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and($dt->endOfMonth()->toJalaliString())->toBe('1403-01-31T23:59:59.999999+03:30')
        ->and($dt->startOfYear()->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and($dt->endOfYear()->toJalaliString())->toBe('1403-12-30T23:59:59.999999+03:30');
});

it('handles day and month arithmetic while preserving wall-clock time', function () {
    $dt = JalaliDateTime::of(1403, 6, 31, 12, 30, 45, 500, 'Asia/Tehran');

    expect($dt->addMonths(1)->toJalaliString())->toBe('1403-07-30T12:30:45.000500+03:30')
        ->and($dt->addMonths(1, 'overflow')->toJalaliString())->toBe('1403-08-01T12:30:45.000500+03:30')
        ->and($dt->subMonths(1)->toJalaliString())->toBe('1403-05-31T12:30:45.000500+03:30')
        ->and($dt->addYears(1)->toJalaliString())->toBe('1404-06-31T12:30:45.000500+03:30')
        ->and($dt->addDays(1)->toJalaliString())->toBe('1403-07-01T12:30:45.000500+03:30')
        ->and($dt->subDays(1)->toJalaliString())->toBe('1403-06-30T12:30:45.000500+03:30')
        ->and($dt->addWeeks(2)->toJalaliString())->toBe('1403-07-14T12:30:45.000500+03:30')
        ->and($dt->subWeeks(2)->toJalaliString())->toBe('1403-06-17T12:30:45.000500+03:30');
});

it('handles elapsed-time arithmetic', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 0, 0, 500000, 'Asia/Tehran');

    expect($dt->addHours(2)->toJalaliString())->toBe('1403-01-01T14:00:00.500000+03:30')
        ->and($dt->subHours(2)->toJalaliString())->toBe('1403-01-01T10:00:00.500000+03:30')
        ->and($dt->addMinutes(90)->toJalaliString())->toBe('1403-01-01T13:30:00.500000+03:30')
        ->and($dt->subMinutes(30)->toJalaliString())->toBe('1403-01-01T11:30:00.500000+03:30')
        ->and($dt->addSeconds(1)->toJalaliString())->toBe('1403-01-01T12:00:01.500000+03:30')
        ->and($dt->subSeconds(1)->toJalaliString())->toBe('1403-01-01T11:59:59.500000+03:30');
});

it('handles DST transitions in Asia/Tehran correctly', function () {
    // Iran observed DST until 2022; Asia/Tehran jumped 00:00 -> 01:00 on 2021-03-22.
    $beforeSpring = JalaliDateTime::of(1400, 1, 1, 23, 30, 0, 0, 'Asia/Tehran');

    expect($beforeSpring->offsetSeconds())->toBe(12600)
        ->and($beforeSpring->addHours(1)->toJalaliString())->toBe('1400-01-02T01:30:00+04:30')
        ->and($beforeSpring->addHours(1)->offsetSeconds())->toBe(16200)
        ->and($beforeSpring->addDays(1)->toJalaliString())->toBe('1400-01-02T23:30:00+04:30')
        ->and($beforeSpring->diffInSeconds($beforeSpring->addDays(1)))->toBe(82_800)
        ->and($beforeSpring->diffInCalendarDays($beforeSpring->addDays(1)))->toBe(1);

    // Non-existent local time is shifted forward (compatible disambiguation).
    $gap = JalaliDateTime::of(1400, 1, 2, 0, 30, 0, 0, 'Asia/Tehran');

    expect($gap->hour)->toBe(1)
        ->and($gap->minute)->toBe(30)
        ->and($gap->offsetSeconds())->toBe(16200)
        ->and($gap->toDateTimeImmutable()->format('H:i P'))->toBe('01:30 +04:30');

    // Fall-back: adding one elapsed hour lands on the same wall-clock time with a new offset.
    $beforeFall = JalaliDateTime::fromInstant(new DateTimeImmutable('2021-09-21 19:00:00', new DateTimeZone('UTC')), 'Asia/Tehran');

    expect($beforeFall->toJalaliString())->toBe('1400-06-30T23:30:00+04:30')
        ->and($beforeFall->offsetSeconds())->toBe(16200)
        ->and($beforeFall->addMinutes(60)->toJalaliString())->toBe('1400-06-30T23:30:00+03:30')
        ->and($beforeFall->addMinutes(60)->offsetSeconds())->toBe(12600)
        ->and($beforeFall->addMinutes(60)->timestamp() - $beforeFall->timestamp())->toBe(3600)
        ->and($beforeFall->addMinutes(60)->equals($beforeFall))->toBeFalse();

    // Since 2022 Iran no longer observes DST: a full year stays at +03:30.
    $noDst = JalaliDateTime::of(1403, 1, 1, 12, 0, 0, 0, 'Asia/Tehran');

    expect($noDst->addMonths(6)->offsetSeconds())->toBe(12600)
        ->and($noDst->addMonths(6)->toJalaliString())->toBe('1403-07-01T12:00:00+03:30');
});

it('compares instants across timezones', function () {
    $a = JalaliDateTime::of(1403, 1, 1, 12, 0, 0, 0, 'Asia/Tehran');
    $b = $a->withTimezone('UTC');
    $later = $a->addSeconds(1);
    $laterMicro = $a->addMinutes(1);

    expect($a->equals($b))->toBeTrue()
        ->and($a->compareTo($b))->toBe(0)
        ->and($a->isBefore($later))->toBeTrue()
        ->and($later->isAfter($a))->toBeTrue()
        ->and($a->isBeforeOrEqual($b))->toBeTrue()
        ->and($a->isAfterOrEqual($b))->toBeTrue()
        ->and($a->equals($laterMicro))->toBeFalse()
        ->and($a->isBetween($b, $later))->toBeTrue()
        ->and($a->isBetween($b, $later, false))->toBeFalse()
        ->and($a->min($later))->toBe($a)
        ->and($a->max($later))->toBe($later);
});

it('computes elapsed and calendar differences', function () {
    $a = JalaliDateTime::of(1403, 1, 1, 10, 0, 0, 0, 'Asia/Tehran');
    $b = $a->addHours(25)->addMinutes(30);

    expect($a->diffInSeconds($b))->toBe(91_800)
        ->and($b->diffInSeconds($a))->toBe(-91_800)
        ->and($a->diffInMinutes($b))->toBe(1530)
        ->and($a->diffInHours($b))->toBe(25)
        ->and($a->diffInDays($b))->toBe(1)
        ->and($a->diffInCalendarDays($b))->toBe(1)
        ->and($a->diffInCalendarDays($a))->toBe(0);

    $late = JalaliDateTime::of(1403, 1, 1, 23, 0, 0, 0, 'Asia/Tehran');
    $afterMidnight = $late->addHours(2);

    expect($afterMidnight->toJalaliString())->toBe('1403-01-02T01:00:00+03:30')
        ->and($late->diffInHours($afterMidnight))->toBe(2)
        ->and($late->diffInDays($afterMidnight))->toBe(0)
        ->and($late->diffInCalendarDays($afterMidnight))->toBe(1);
});

it('produces relative human differences for datetimes', function () {
    $reference = JalaliDateTime::of(1403, 1, 10, 12, 0, 0, 0, 'Asia/Tehran');

    expect($reference->diffForHumans($reference))->toBe('همین لحظه')
        ->and($reference->diffForHumans($reference, 'en'))->toBe('just now')
        ->and($reference->addSeconds(-30)->diffForHumans($reference))->toBe('چند لحظه پیش')
        ->and($reference->addSeconds(30)->diffForHumans($reference))->toBe('چند لحظه بعد')
        ->and($reference->addMinutes(-5)->diffForHumans($reference))->toBe('۵ دقیقه پیش')
        ->and($reference->addMinutes(90)->diffForHumans($reference))->toBe('۱ ساعت بعد')
        ->and($reference->addHours(-3)->diffForHumans($reference))->toBe('۳ ساعت پیش')
        ->and($reference->addHours(-3)->diffForHumans($reference, 'en'))->toBe('3 hours ago')
        ->and($reference->addMinutes(5)->diffForHumans($reference, 'en'))->toBe('in 5 minutes')
        ->and($reference->addMinutes(-5)->diffForHumans($reference, 'en', true))->toBe('5 minutes')
        ->and($reference->addDays(-1)->diffForHumans($reference))->toBe('دیروز')
        ->and($reference->addDays(1)->diffForHumans($reference))->toBe('فردا')
        ->and($reference->addDays(-2)->diffForHumans($reference))->toBe('۲ روز پیش')
        ->and($reference->addMonths(-2)->diffForHumans($reference))->toBe('۲ ماه پیش');
});

it('serializes datetimes', function () {
    $dt = JalaliDateTime::of(1403, 1, 1, 12, 30, 0, 0, 'Asia/Tehran');

    expect(json_encode($dt))->toBe('"1403-01-01T12:30:00+03:30"')
        ->and(json_decode(json_encode($dt), true))->toBe('1403-01-01T12:30:00+03:30')
        ->and(unserialize(serialize($dt)))->toEqual($dt);
});
