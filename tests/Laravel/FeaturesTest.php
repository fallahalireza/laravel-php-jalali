<?php

declare(strict_types=1);

use Alirezafallah\Jalali\Exceptions\InvalidPatternException;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliDateTimeRule;
use Alirezafallah\Jalali\Laravel\Validation\JalaliFormatRule;
use Alirezafallah\Jalali\Tests\Support\Models\CalendarEvent;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('validates dates with rule objects and localized messages', function () {
    $this->app->setLocale('fa');

    $passing = Validator::make(['birth' => '۱۴۰۳/۰۱/۰۱'], ['birth' => ['required', new JalaliDateRule]]);
    $failing = Validator::make(['birth' => '1404/12/30'], ['birth' => ['required', new JalaliDateRule]]);

    expect($passing->passes())->toBeTrue()
        ->and($failing->fails())->toBeTrue()
        ->and($failing->errors()->first('birth'))->toBe('مقدار birth باید یک تاریخ شمسی معتبر باشد.');

    $this->app->setLocale('en');

    $english = Validator::make(['birth_date' => 'not-a-date'], ['birth_date' => [new JalaliDateRule]]);

    expect($english->fails())->toBeTrue()
        ->and($english->errors()->first('birth_date'))->toBe('The birth date field must be a valid Jalali date.');
});

it('exposes fluent rule macros', function () {
    expect(Rule::jalaliDate())->toBeInstanceOf(JalaliDateRule::class)
        ->and(Rule::jalaliDateTime())->toBeInstanceOf(JalaliDateTimeRule::class)
        ->and(Rule::jalaliFormat('yyyy/MM/dd'))->toBeInstanceOf(JalaliFormatRule::class);

    $validator = Validator::make(
        ['birth' => '1403/01/01', 'at' => '1403-01-01 12:30', 'formatted' => '1403/01/01'],
        [
            'birth' => ['required', Rule::jalaliDate()],
            'at' => ['required', Rule::jalaliDateTime()],
            'formatted' => ['required', Rule::jalaliFormat('yyyy/MM/dd')],
        ],
    );

    expect($validator->passes())->toBeTrue();
});

it('validates Jalali datetimes', function () {
    $this->app->setLocale('en');

    expect(Validator::make(['at' => '1403-01-01 12:30'], ['at' => [new JalaliDateTimeRule]])->passes())->toBeTrue()
        ->and(Validator::make(['at' => '1403-01-01 12:30:45.123 +03:30'], ['at' => [new JalaliDateTimeRule]])->passes())->toBeTrue()
        ->and(Validator::make(['at' => '1403-01-01'], ['at' => [new JalaliDateTimeRule]])->passes())->toBeTrue()
        ->and(Validator::make(['at' => 'nonsense'], ['at' => [new JalaliDateTimeRule]])->fails())->toBeTrue()
        ->and(Validator::make(['at' => '1403-01-01 25:00'], ['at' => [new JalaliDateTimeRule]])->fails())->toBeTrue()
        ->and(Validator::make(['at' => 12345], ['at' => [new JalaliDateTimeRule]])->fails())->toBeTrue();
});

it('validates formatted Jalali dates', function () {
    $this->app->setLocale('en');

    expect(Validator::make(['d' => '1403/01/01'], ['d' => [new JalaliFormatRule('yyyy/MM/dd')]])->passes())->toBeTrue()
        ->and(Validator::make(['d' => '1403-01-01'], ['d' => [new JalaliFormatRule('yyyy/MM/dd')]])->fails())->toBeTrue()
        ->and(Validator::make(['d' => 'چهارشنبه 1 فروردین 1403'], ['d' => [new JalaliFormatRule('EEEE d MMMM yyyy', 'fa-IR')]])->passes())->toBeTrue();

    $failing = Validator::make(['d' => '1403-01-01'], ['d' => [new JalaliFormatRule('yyyy/MM/dd')]]);

    expect($failing->errors()->first('d'))->toBe('The d field must match the yyyy/MM/dd format.');
});

it('throws for invalid patterns used in format rules', function () {
    Validator::make(['d' => '1403/01/01'], ['d' => [new JalaliFormatRule('yyyyy')]])->passes();
})->throws(InvalidPatternException::class);

it('loads package translations', function () {
    expect(__('jalali::validation.invalid_date', [], 'fa'))->toBe('مقدار :attribute باید یک تاریخ شمسی معتبر باشد.')
        ->and(__('jalali::validation.invalid_date', [], 'en'))->toBe('The :attribute field must be a valid Jalali date.');
});

it('renders the Blade component', function () {
    $date = JalaliDate::of(1403, 1, 1);
    $dateTime = JalaliDateTime::of(1403, 1, 1, 12, 30, 45, 0, 'Asia/Tehran');

    $simple = trim(Blade::render('<x-jalali-date :value="$date" />', ['date' => $date]));

    expect($simple)->toContain('<time')
        ->and($simple)->toContain('datetime="2024-03-20"')
        ->and($simple)->toContain('>1403/01/01</time>');

    $formatted = Blade::render(
        '<x-jalali-date :value="$date" format="EEEE d MMMM yyyy" digits="persian" locale="fa-IR" class="date" />',
        ['date' => $date],
    );

    expect($formatted)->toContain('class="date"')
        ->and($formatted)->toContain('datetime="2024-03-20"')
        ->and($formatted)->toContain('>چهارشنبه ۱ فروردین ۱۴۰۳</time>');

    $withTime = Blade::render('<x-jalali-date :value="$dt" />', ['dt' => $dateTime]);

    expect($withTime)->toContain('datetime="2024-03-20T12:30:45+03:30"')
        ->and($withTime)->toContain('>1403/01/01 12:30</time>');

    $fromString = Blade::render('<x-jalali-date value="1403-01-01" />');

    expect($fromString)->toContain('datetime="2024-03-20">1403/01/01</time>');

    $fromDateTimeInterface = Blade::render('<x-jalali-date :value="$dt" format="yyyy/MM/dd" />', [
        'dt' => new DateTimeImmutable('2024-03-20 12:00:00', new DateTimeZone('Asia/Tehran')),
    ]);

    expect($fromDateTimeInterface)->toContain('datetime="2024-03-20T12:00:00+03:30">1403/01/01</time>');

    expect(trim(Blade::render('<x-jalali-date :value="null" />')))->toBe('');
});

it('adds Jalali query macros to Eloquent and the query builder', function () {
    Schema::dropIfExists('calendar_events');
    Schema::create('calendar_events', function (Blueprint $table): void {
        $table->id();
        $table->string('title');
        $table->date('jdate')->nullable();
        $table->dateTime('jdatetime')->nullable();
        $table->timestamps();
    });

    foreach (['1402-12-29', '1403-01-01', '1403-01-02', '1403-01-10', '1403-02-01'] as $date) {
        CalendarEvent::create(['title' => $date, 'jdate' => JalaliDate::parse($date)]);
    }

    expect(CalendarEvent::whereJalaliDate('jdate', '1403/01/01')->pluck('title')->all())->toBe(['1403-01-01'])
        ->and(CalendarEvent::whereJalaliDate('jdate', JalaliDate::of(1403, 1, 2))->pluck('title')->all())->toBe(['1403-01-02'])
        ->and(CalendarEvent::whereJalaliDate('jdate', '1403-01-01', '>=')->count())->toBe(4)
        ->and(CalendarEvent::whereJalaliDate('jdate', '1403-01-10', '<=')->count())->toBe(4)
        ->and(CalendarEvent::whereJalaliBetween('jdate', '1403-01-01', '1403-01-10')->pluck('title')->all())->toBe(['1403-01-01', '1403-01-02', '1403-01-10'])
        ->and(CalendarEvent::whereJalaliBetween('jdate', '1403-01-01', '1403-01-10', false)->pluck('title')->all())->toBe(['1403-01-01', '1403-01-02'])
        ->and(DB::table('calendar_events')->whereJalaliDate('jdate', '1403-02-01')->count())->toBe(1)
        ->and(DB::table('calendar_events')->whereJalaliBetween('jdate', '1402-12-29', '1403-01-01')->count())->toBe(2)
        ->and(DB::table('calendar_events')->whereJalaliBetween('jdate', '1403-01-01', '1403-02-01', false)->count())->toBe(3);
});
