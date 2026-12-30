<?php

declare(strict_types=1);

use Carbon\Carbon;
use Fallahalireza\Jalali\Digits;
use Fallahalireza\Jalali\GregorianDate;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\Facades\Jalali;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Fallahalireza\Jalali\Tests\Support\FixedClock;
use Fallahalireza\Jalali\Tests\Support\Models\CalendarEvent;
use Fallahalireza\Jalali\Weekday;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Psr\Clock\ClockInterface;

beforeEach(function () {
    Schema::dropIfExists('calendar_events');
    Schema::create('calendar_events', function (Blueprint $table): void {
        $table->id();
        $table->string('title');
        $table->date('jdate')->nullable();
        $table->dateTime('jdatetime')->nullable();
        $table->timestamps();
    });
});

it('registers the manager, facade, helpers and default config', function () {
    $manager = app(JalaliManager::class);

    expect($manager)->toBeInstanceOf(JalaliManager::class)
        ->and(config('jalali.timezone'))->toBe('Asia/Tehran')
        ->and(config('jalali.locale'))->toBe('fa-IR')
        ->and(config('jalali.digits'))->toBe('latin')
        ->and(config('jalali.week_start'))->toBe('saturday')
        ->and(config('jalali.database_format'))->toBe('gregorian')
        ->and($manager->timezone()->getName())->toBe('Asia/Tehran')
        ->and($manager->locale()->code)->toBe('fa-IR')
        ->and($manager->digits())->toBe(Digits::Latin)
        ->and($manager->weekStart())->toBe(Weekday::Saturday)
        ->and($manager->isLeapYear(1403))->toBeTrue()
        ->and($manager->daysInMonth(1403, 12))->toBe(30)
        ->and(Jalali::parseDate('1403/01/01')->toJalaliString())->toBe('1403-01-01')
        ->and(Jalali::parseDateTime('1403-01-01 12:30')->toJalaliString())->toBe('1403-01-01T12:30:00+03:30')
        ->and(Jalali::toJalali('1403-01-01'))->toEqual(JalaliDate::of(1403, 1, 1))
        ->and(Jalali::toJalali('1403-01-01 12:30'))->toBeInstanceOf(JalaliDateTime::class)
        ->and(Jalali::toJalali(GregorianDate::of(2024, 3, 20)))->toEqual(JalaliDate::of(1403, 1, 1))
        ->and(Jalali::toJalali(new DateTimeImmutable('2024-03-20 12:00:00', new DateTimeZone('Asia/Tehran'))))->toBeInstanceOf(JalaliDateTime::class)
        ->and(Jalali::format('1403-01-01'))->toBe('1403/01/01')
        ->and(Jalali::format('1403-01-01', 'EEEE d MMMM yyyy'))->toBe('چهارشنبه 1 فروردین 1403')
        ->and(Jalali::formatDate(JalaliDate::of(1403, 1, 1), 'yyyy-MM-dd'))->toBe('1403-01-01')
        ->and(Jalali::formatDateTime(JalaliDateTime::of(1403, 1, 1, 8, 5), 'HH:mm'))->toBe('08:05')
        ->and(jalali_format('1403-01-01'))->toBe('1403/01/01')
        ->and(jalali_format('1403-01-01', 'd MMMM yyyy', 'fa-IR', 'persian'))->toBe('۱ فروردین ۱۴۰۳')
        ->and(jalali_format(JalaliDateTime::of(1403, 1, 1, 12, 30), 'yyyy/MM/dd HH:mm'))->toBe('1403/01/01 12:30')
        ->and(jalali_today())->toBeInstanceOf(JalaliDate::class)
        ->and(jalali_now())->toBeInstanceOf(JalaliDateTime::class);
});

it('respects configured locale, digits, week start and database format', function () {
    config()->set('jalali.locale', 'fa-AF');
    config()->set('jalali.digits', 'persian');
    config()->set('jalali.week_start', 'monday');
    config()->set('jalali.database_format', 'jalali');

    $manager = app(JalaliManager::class);

    expect($manager->locale()->code)->toBe('fa-AF')
        ->and($manager->digits())->toBe(Digits::Persian)
        ->and($manager->weekStart())->toBe(Weekday::Monday)
        ->and($manager->databaseFormat())->toBe('jalali')
        ->and($manager->formatDate(JalaliDate::of(1403, 1, 1), 'EEEE d MMMM yyyy'))->toBe('چهارشنبه ۱ حمل ۱۴۰۳')
        ->and(JalaliDate::of(1403, 1, 1)->startOfWeek($manager->weekStart())->toJalaliString())->toBe('1402-12-28');
});

it('uses a PSR-20 clock bound in the container', function () {
    $this->app->instance(ClockInterface::class, new FixedClock(new DateTimeImmutable('2024-03-20 21:00:00', new DateTimeZone('UTC'))));

    $manager = app(JalaliManager::class);

    expect($manager->today()->toJalaliString())->toBe('1403-01-02')
        ->and($manager->now()->toJalaliString())->toBe('1403-01-02T00:30:00+03:30')
        ->and(Jalali::now()->toJalaliString())->toBe('1403-01-02T00:30:00+03:30');
});

it('rejects an unsupported database format', function () {
    config()->set('jalali.database_format', 'unknown');

    app(JalaliManager::class)->databaseFormat();
})->throws(InvalidArgumentException::class);

it('casts JalaliDate values to and from the database', function () {
    $event = CalendarEvent::create([
        'title' => 'gregorian storage',
        'jdate' => JalaliDate::of(1403, 1, 1),
    ]);

    $raw = DB::table('calendar_events')->where('id', $event->id)->first();

    expect($raw->jdate)->toBe('2024-03-20')
        ->and($event->refresh()->jdate)->toEqual(JalaliDate::of(1403, 1, 1))
        ->and($event->toArray()['jdate'])->toBe('1403-01-01');

    $fromString = CalendarEvent::create(['title' => 'string', 'jdate' => '۱۴۰۳/۰۱/۰۲']);
    $fromGregorian = CalendarEvent::create(['title' => 'gregorian', 'jdate' => GregorianDate::of(2024, 3, 21)]);
    $fromDateTime = CalendarEvent::create(['title' => 'datetime', 'jdate' => new DateTimeImmutable('2024-03-21 10:00:00', new DateTimeZone('Asia/Tehran'))]);
    $fromTimestamp = CalendarEvent::create(['title' => 'timestamp', 'jdate' => (new DateTimeImmutable('2024-03-20 12:00:00', new DateTimeZone('Asia/Tehran')))->getTimestamp()]);
    $null = CalendarEvent::create(['title' => 'null', 'jdate' => null]);

    expect($fromString->refresh()->jdate?->toJalaliString())->toBe('1403-01-02')
        ->and($fromGregorian->refresh()->jdate?->toJalaliString())->toBe('1403-01-02')
        ->and($fromDateTime->refresh()->jdate?->toJalaliString())->toBe('1403-01-02')
        ->and($fromTimestamp->refresh()->jdate?->toJalaliString())->toBe('1403-01-01')
        ->and($null->refresh()->jdate)->toBeNull();

    $event->update(['jdate' => JalaliDate::of(1404, 5, 6)]);

    expect($event->refresh()->jdate?->toJalaliString())->toBe('1404-05-06');
});

it('casts JalaliDateTime values to and from the database', function () {
    $event = CalendarEvent::create([
        'title' => 'datetime',
        'jdatetime' => JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 0, 'Asia/Tehran'),
    ]);

    $raw = DB::table('calendar_events')->where('id', $event->id)->first();

    expect($raw->jdatetime)->toBe('2024-03-20 12:30:45')
        ->and($event->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-01T12:30:45+03:30')
        ->and($event->toArray()['jdatetime'])->toBe('1403-01-01T12:30:45+03:30');

    $fromString = CalendarEvent::create(['title' => 'string', 'jdatetime' => '1403-01-02 08:15']);
    $fromCarbon = CalendarEvent::create(['title' => 'carbon', 'jdatetime' => Carbon::parse('2024-03-21 08:15:00', 'Asia/Tehran')]);
    $fromUtc = CalendarEvent::create(['title' => 'utc', 'jdatetime' => new DateTimeImmutable('2024-03-20 21:00:00', new DateTimeZone('UTC'))]);
    $fromDate = CalendarEvent::create(['title' => 'date', 'jdatetime' => JalaliDate::of(1403, 1, 1)]);
    $null = CalendarEvent::create(['title' => 'null', 'jdatetime' => null]);

    expect($fromString->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-02T08:15:00+03:30')
        ->and($fromCarbon->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-02T08:15:00+03:30')
        ->and($fromUtc->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-02T00:30:00+03:30')
        ->and($fromDate->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-01T00:00:00+03:30')
        ->and($null->refresh()->jdatetime)->toBeNull();
});

it('can store dates and datetimes using the jalali database format', function () {
    config()->set('jalali.database_format', 'jalali');

    $event = CalendarEvent::create([
        'title' => 'jalali storage',
        'jdate' => JalaliDate::of(1403, 1, 1),
        'jdatetime' => JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 0, 'Asia/Tehran'),
    ]);

    $raw = DB::table('calendar_events')->where('id', $event->id)->first();

    expect($raw->jdate)->toBe('1403-01-01')
        ->and($raw->jdatetime)->toBe('1403-01-01 12:30:45')
        ->and($event->refresh()->jdate?->toJalaliString())->toBe('1403-01-01')
        ->and($event->jdatetime?->toJalaliString())->toBe('1403-01-01T12:30:45+03:30');

    $utc = JalaliDateTime::fromInstant(new DateTimeImmutable('2024-03-19 20:30:00', new DateTimeZone('UTC')), 'Asia/Tehran');
    $second = CalendarEvent::create(['title' => 'utc instant', 'jdatetime' => $utc]);

    expect($second->refresh()->jdatetime?->toJalaliString())->toBe('1403-01-01T00:00:00+03:30');
});

it('rejects unsupported cast values', function () {
    CalendarEvent::create(['title' => 'bad', 'jdate' => ['not', 'a', 'date']]);
})->throws(InvalidArgumentException::class);
