<?php

declare(strict_types=1);

/**
 * Generates the shared, language-agnostic data and conformance vectors from the
 * PHP reference implementation.
 *
 * Usage: php tools/generate-vectors.php
 */

require dirname(__DIR__).'/vendor/autoload.php';

use Alirezafallah\Jalali\Calendar\SolarHijri;
use Alirezafallah\Jalali\Digits;
use Alirezafallah\Jalali\Exceptions\JalaliException;
use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Locales;
use Alirezafallah\Jalali\MonthOverflow;

$root = dirname(__DIR__);

/**
 * @param  array<string, mixed>  $data
 */
$writeJson = static function (string $relativePath, array $data, bool $pretty = true) use ($root): void {
    $path = $root.'/'.$relativePath;
    $directory = dirname($path);

    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }

    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    if ($pretty) {
        $flags |= JSON_PRETTY_PRINT;
    }

    file_put_contents($path, json_encode($data, $flags)."\n");

    echo "wrote {$relativePath}\n";
};

// ---------------------------------------------------------------------------
// spec/data/calendar.json — the complete year table
// ---------------------------------------------------------------------------

$years = [];

for ($year = SolarHijri::MIN_YEAR; $year <= SolarHijri::MAX_YEAR; $year++) {
    $years[] = [
        'year' => $year,
        'leap' => SolarHijri::isLeapYear($year),
        'nowruz' => SolarHijri::nowruzGregorian($year)->toDateString(),
        'days' => SolarHijri::daysInYear($year),
    ];
}

$writeJson('spec/data/calendar.json', [
    'version' => 1,
    'minYear' => SolarHijri::MIN_YEAR,
    'maxYear' => SolarHijri::MAX_YEAR,
    'years' => $years,
]);

// ---------------------------------------------------------------------------
// spec/conformance/v1/conversion.json
// ---------------------------------------------------------------------------

/** @var array<int, array<string, mixed>> $conversion */
$conversion = [];
/** @var array<int, true> $seenJdns */
$seenJdns = [];

$addConversion = static function (JalaliDate $date) use (&$conversion, &$seenJdns): void {
    $jdn = $date->toJdn();

    if (isset($seenJdns[$jdn])) {
        return;
    }

    $seenJdns[$jdn] = true;
    $gregorian = $date->toGregorian();

    $conversion[] = [
        $date->year,
        $date->month,
        $date->day,
        $gregorian->year,
        $gregorian->month,
        $gregorian->day,
        $jdn,
        $date->weekday()->name,
    ];
};

for ($year = SolarHijri::MIN_YEAR; $year <= SolarHijri::MAX_YEAR; $year++) {
    $addConversion(JalaliDate::of($year, 1, 1));
    $addConversion(JalaliDate::of($year, 12, SolarHijri::isLeapYear($year) ? 30 : 29));
}

$rangeStart = JalaliDate::of(1399, 1, 1);
$rangeEnd = JalaliDate::of(1403, 12, 30);

for ($date = $rangeStart; $date->isBeforeOrEqual($rangeEnd); $date = $date->addDays(1)) {
    $addConversion($date);
}

usort($conversion, static fn (array $a, array $b): int => $a[6] <=> $b[6]);

$writeJson('spec/conformance/v1/conversion.json', [
    'version' => 1,
    'columns' => ['jy', 'jm', 'jd', 'gy', 'gm', 'gd', 'jdn', 'weekday'],
    'cases' => $conversion,
], false);

// ---------------------------------------------------------------------------
// spec/conformance/v1/arithmetic.json
// ---------------------------------------------------------------------------

$edgeDates = [
    [1403, 1, 1],
    [1403, 1, 31],
    [1403, 5, 31],
    [1403, 6, 31],
    [1403, 7, 1],
    [1403, 7, 30],
    [1403, 12, 29],
    [1403, 12, 30],
    [1404, 1, 1],
    [1404, 12, 29],
    [1402, 12, 29],
    [1402, 6, 31],
    [1399, 12, 30],
    [1400, 1, 1],
    [1400, 6, 31],
    [1408, 12, 30],
    [1350, 1, 1],
    [1450, 12, 29],
];

mt_srand(20260321);

for ($i = 0; $i < 40; $i++) {
    $year = mt_rand(1350, 1450);
    $month = mt_rand(1, 12);
    $day = mt_rand(1, SolarHijri::daysInMonth($year, $month));
    $edgeDates[] = [$year, $month, $day];
}

$addDaysCases = [];
$addMonthsCases = [];
$addYearsCases = [];
$boundaryCases = [];
$calendarInfoCases = [];
$diffCases = [];

$tuple = static fn (JalaliDate $date): array => [$date->year, $date->month, $date->day];

foreach ($edgeDates as [$y, $m, $d]) {
    $date = JalaliDate::of($y, $m, $d);

    foreach ([-1000, -1, 0, 1, 365, 1000] as $days) {
        $target = $date->addDays($days);

        if (SolarHijri::isSupportedYear($target->year)) {
            $addDaysCases[] = ['from' => $tuple($date), 'days' => $days, 'to' => $tuple($target)];
        }
    }

    foreach ([-24, -13, -12, -2, -1, 0, 1, 2, 12, 13, 24] as $months) {
        foreach (MonthOverflow::cases() as $mode) {
            $target = $date->addMonths($months, $mode);

            if (SolarHijri::isSupportedYear($target->year)) {
                $addMonthsCases[] = [
                    'from' => $tuple($date),
                    'months' => $months,
                    'mode' => $mode->value,
                    'to' => $tuple($target),
                ];
            }
        }
    }

    foreach ([-8, -4, -1, 0, 1, 4, 8] as $yearsDelta) {
        if (! SolarHijri::isSupportedYear($y + $yearsDelta)) {
            continue;
        }

        foreach (MonthOverflow::cases() as $mode) {
            $target = $date->addYears($yearsDelta, $mode);
            $addYearsCases[] = [
                'from' => $tuple($date),
                'years' => $yearsDelta,
                'mode' => $mode->value,
                'to' => $tuple($target),
            ];
        }
    }

    $boundaryCases[] = [
        'date' => $tuple($date),
        'startOfWeek' => $tuple($date->startOfWeek()),
        'endOfWeek' => $tuple($date->endOfWeek()),
        'startOfWeekMonday' => $tuple($date->startOfWeek('monday')),
        'endOfWeekMonday' => $tuple($date->endOfWeek('monday')),
        'startOfMonth' => $tuple($date->startOfMonth()),
        'endOfMonth' => $tuple($date->endOfMonth()),
        'startOfYear' => $tuple($date->startOfYear()),
        'endOfYear' => $tuple($date->endOfYear()),
    ];

    $calendarInfoCases[] = [
        'date' => $tuple($date),
        'weekday' => $date->weekday()->name,
        'dayOfYear' => $date->dayOfYear(),
        'weekOfYear' => $date->weekOfYear(),
        'weekOfYearMonday' => $date->weekOfYear('monday'),
        'daysInMonth' => $date->daysInMonth(),
        'daysInYear' => $date->daysInYear(),
        'isLeapYear' => $date->isLeapYear(),
    ];

    foreach ([0, 1, 30, 31, 365, 1000, 3000] as $offset) {
        $other = $date->addDays($offset);

        if (! SolarHijri::isSupportedYear($other->year)) {
            continue;
        }

        $period = $date->diff($other);
        $diffCases[] = [
            'from' => $tuple($date),
            'to' => $tuple($other),
            'days' => $date->diffInDays($other),
            'months' => $date->diffInMonths($other),
            'years' => $date->diffInYears($other),
            'period' => $period->toArray(),
        ];

        if (in_array($offset, [30, 1000, 3000], true)) {
            $diffCases[] = [
                'from' => $tuple($other),
                'to' => $tuple($date),
                'days' => $other->diffInDays($date),
                'months' => $other->diffInMonths($date),
                'years' => $other->diffInYears($date),
                'period' => $other->diff($date)->toArray(),
            ];
        }
    }
}

$writeJson('spec/conformance/v1/arithmetic.json', [
    'version' => 1,
    'addDays' => $addDaysCases,
    'addMonths' => $addMonthsCases,
    'addYears' => $addYearsCases,
    'boundaries' => $boundaryCases,
    'calendarInfo' => $calendarInfoCases,
    'diffs' => $diffCases,
], false);

// ---------------------------------------------------------------------------
// spec/conformance/v1/format.json
// ---------------------------------------------------------------------------

$formatDates = [
    [1403, 1, 1],
    [1403, 1, 21],
    [1403, 1, 31],
    [1403, 6, 31],
    [1403, 7, 15],
    [1403, 12, 29],
    [1403, 12, 30],
    [1404, 1, 1],
    [1404, 12, 29],
    [1399, 12, 30],
];

$formatCases = [];

foreach ($formatDates as [$y, $m, $d]) {
    $date = JalaliDate::of($y, $m, $d);

    foreach (['fa-IR', 'fa-AF', 'en'] as $localeCode) {
        $locale = Locales::get($localeCode);

        $patterns = [
            ['yyyy/MM/dd', 'latin'],
            ['yyyy-MM-dd', 'latin'],
            ['y/M/d', 'latin'],
            ['yy', 'latin'],
            ['EEEE d MMMM yyyy', 'latin'],
            ['EEEE d MMMM yyyy', 'persian'],
            ['EEE, d MMM yyyy', 'latin'],
            ['E', 'latin'],
            ["'روز' EEEE d MMMM yyyy", 'latin'],
            ['yyyy/MM/dd', 'arabic'],
        ];

        foreach ($patterns as [$pattern, $digits]) {
            $formatCases[] = [
                'kind' => 'date',
                'date' => [$y, $m, $d],
                'locale' => $localeCode,
                'digits' => $digits,
                'pattern' => $pattern,
                'expected' => $date->format($pattern, $locale, Digits::resolve($digits)),
            ];
        }
    }
}

$formatDateTimes = [
    [1403, 1, 1, 0, 5, 9, 0, 'Asia/Tehran'],
    [1403, 1, 1, 12, 30, 45, 123456, 'Asia/Tehran'],
    [1403, 1, 1, 13, 5, 6, 5000, 'Asia/Tehran'],
    [1403, 1, 1, 23, 59, 59, 999999, 'Asia/Tehran'],
    [1403, 7, 15, 9, 0, 0, 0, 'UTC'],
    [1403, 1, 1, 10, 0, 0, 0, '+04:30'],
];

foreach ($formatDateTimes as [$y, $m, $d, $h, $i, $s, $u, $timezone]) {
    $dateTime = JalaliDateTime::of($y, $m, $d, $h, $i, $s, $u, $timezone);

    foreach (['fa-IR', 'fa-AF', 'en'] as $localeCode) {
        $locale = Locales::get($localeCode);

        $patterns = [
            ['yyyy/MM/dd HH:mm', 'latin'],
            ['yyyy-MM-dd HH:mm:ss', 'latin'],
            ['HH:mm:ss.SSS', 'latin'],
            ['HH:mm:ss.SSSSSS', 'latin'],
            ['hh:mm a', 'latin'],
            ['hh:mm a', 'persian'],
            ['yyyy-MM-dd HH:mm:ss Z', 'latin'],
            ["yyyy-MM-dd'T'HH:mm:ssX", 'latin'],
            ['EEEE d MMMM yyyy HH:mm', 'persian'],
        ];

        foreach ($patterns as [$pattern, $digits]) {
            $formatCases[] = [
                'kind' => 'datetime',
                'date' => [$y, $m, $d],
                'time' => [$h, $i, $s, $u],
                'timezone' => $timezone,
                'locale' => $localeCode,
                'digits' => $digits,
                'pattern' => $pattern,
                'expected' => $dateTime->format($pattern, $locale, Digits::resolve($digits)),
            ];
        }
    }
}

$writeJson('spec/conformance/v1/format.json', [
    'version' => 1,
    'cases' => $formatCases,
]);

// ---------------------------------------------------------------------------
// spec/conformance/v1/parse.json
// ---------------------------------------------------------------------------

$parseCases = [];

$addParseCase = static function (callable $parse, array $case) use (&$parseCases): void {
    try {
        $result = $parse();

        if ($result instanceof JalaliDateTime) {
            $expected = [
                'date' => [$result->date->year, $result->date->month, $result->date->day],
                'time' => [$result->hour, $result->minute, $result->second, $result->microsecond],
                'offsetSeconds' => $result->offsetSeconds(),
            ];
        } else {
            $expected = ['date' => [$result->year, $result->month, $result->day]];
        }

        $case['expected'] = $expected;
        $parseCases[] = $case;
    } catch (JalaliException $e) {
        $case['error'] = (new ReflectionClass($e))->getShortName();
        $parseCases[] = $case;
    }
};

$dateParseInputs = [
    '1403-01-01',
    '1403/1/1',
    '1403.01.01',
    ' 1403-12-30 ',
    '۱۴۰۳/۰۱/۰۱',
    '١٤٠٣/١/١',
    '1404-12-30',
    '1403-13-01',
    '1404-12-30',
    '3178-01-01',
    'not a date',
    '',
];

foreach ($dateParseInputs as $input) {
    $addParseCase(
        static fn () => JalaliDate::parse($input),
        ['kind' => 'date', 'input' => $input, 'pattern' => null, 'locale' => 'fa-IR'],
    );
}

$formatParseCases = [
    ['1403-01-01', 'yyyy-MM-dd', 'en'],
    ['۱۴۰۳/۰۱/۰۱', 'yyyy/MM/dd', 'fa-IR'],
    ['چهارشنبه ۱ فروردین ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-IR'],
    ['چهارشنبه ۱ حمل ۱۴۰۳', 'EEEE d MMMM yyyy', 'fa-AF'],
    ['Wednesday, 1 Farvardin 1403', 'EEEE, d MMMM yyyy', 'en'],
    ['Wed, 1 Far 1403', 'EEE, d MMM yyyy', 'en'],
    ['پنجشنبه 1 فروردین 1403', 'EEEE d MMMM yyyy', 'fa-IR'],
    ['1403-01-01', 'yyyy/MM/dd', 'en'],
    ['1403-01', 'yyyy-MM', 'en'],
    ['1403-01-01', 'yy-MM-dd', 'en'],
    ['1403-01-01', 'yyyy-MM-dd HH:mm', 'en'],
];

foreach ($formatParseCases as [$input, $pattern, $locale]) {
    $addParseCase(
        static fn () => JalaliDate::fromFormat($input, $pattern, $locale),
        ['kind' => 'dateFormat', 'input' => $input, 'pattern' => $pattern, 'locale' => $locale],
    );
}

$dateTimeParseInputs = [
    ['1403-01-01', 'Asia/Tehran'],
    ['1403/1/1 12:30', 'Asia/Tehran'],
    ['1403-01-01 12:30:45', 'Asia/Tehran'],
    ['1403-01-01T12:30:45.5', 'Asia/Tehran'],
    ['1403-01-01T12:30:45.123456+03:30', 'Asia/Tehran'],
    ['1403-01-01 12:30:00 Z', 'Asia/Tehran'],
    ['1403-01-01 12:30:00 +0330', 'Asia/Tehran'],
    ['1403-01-01 12:30 ب.ظ', 'Asia/Tehran'],
    ['1403-01-01 12:30 ق.ظ', 'Asia/Tehran'],
    ['1403-01-01 01:30 PM', 'Asia/Tehran'],
    ['1403-01-01 10:00', 'UTC'],
    ['1403-01-01 10:00', 'Asia/Kabul'],
    ['۱۴۰۳/۰۱/۰۱ ۱۲:۳۰', 'Asia/Tehran'],
    ['1403-01-01 25:00', 'Asia/Tehran'],
    ['1403-01-01 12:60', 'Asia/Tehran'],
    ['1403-01-01 13:00 PM', 'Asia/Tehran'],
    ['1403-13-01 10:00', 'Asia/Tehran'],
    ['bad', 'Asia/Tehran'],
];

foreach ($dateTimeParseInputs as [$input, $timezone]) {
    $addParseCase(
        static fn () => JalaliDateTime::parse($input, timezone: $timezone),
        ['kind' => 'datetime', 'input' => $input, 'pattern' => null, 'locale' => 'fa-IR', 'timezone' => $timezone],
    );
}

$dateTimeFormatParseCases = [
    ['1403-01-01 13:05:06.123 +03:30', 'yyyy-MM-dd HH:mm:ss.SSS Z', 'en', 'Asia/Tehran'],
    ['1403-01-01 00:00:00 +0000', 'yyyy-MM-dd HH:mm:ss X', 'en', 'Asia/Tehran'],
    ['1403-01-01 10:00', 'yyyy-MM-dd HH:mm', 'en', 'UTC'],
    ['چهارشنبه ۱ فروردین ۱۴۰۳ ۱۲:۳۰:۴۵ ب.ظ', 'EEEE d MMMM yyyy hh:mm:ss a', 'fa-IR', 'Asia/Tehran'],
    ['Wednesday, 1 Farvardin 1403 01:30 AM', 'EEEE, d MMMM yyyy hh:mm a', 'en', 'Asia/Tehran'],
    ['1403-01-01T12:30:45Z', "yyyy-MM-dd'T'HH:mm:ssX", 'en', 'Asia/Tehran'],
    ['1403-01-01 25:00', 'yyyy-MM-dd HH:mm', 'en', 'Asia/Tehran'],
    ['1403-01-01', 'yyyy-MM-dd hh', 'en', 'Asia/Tehran'],
];

foreach ($dateTimeFormatParseCases as [$input, $pattern, $locale, $timezone]) {
    $addParseCase(
        static fn () => JalaliDateTime::fromFormat($input, $pattern, $locale, $timezone),
        ['kind' => 'datetimeFormat', 'input' => $input, 'pattern' => $pattern, 'locale' => $locale, 'timezone' => $timezone],
    );
}

$writeJson('spec/conformance/v1/parse.json', [
    'version' => 1,
    'cases' => $parseCases,
]);

// ---------------------------------------------------------------------------
// spec/conformance/v1/errors.json
// ---------------------------------------------------------------------------

$errorCases = [
    ['kind' => 'jalaliDate', 'args' => [1404, 12, 30], 'error' => 'InvalidDateException'],
    ['kind' => 'jalaliDate', 'args' => [1403, 7, 31], 'error' => 'InvalidDateException'],
    ['kind' => 'jalaliDate', 'args' => [1403, 13, 1], 'error' => 'InvalidDateException'],
    ['kind' => 'jalaliDate', 'args' => [1403, 1, 0], 'error' => 'InvalidDateException'],
    ['kind' => 'jalaliDate', 'args' => [3178, 1, 1], 'error' => 'UnsupportedYearException'],
    ['kind' => 'jalaliDate', 'args' => [-62, 1, 1], 'error' => 'UnsupportedYearException'],
    ['kind' => 'monthLength', 'args' => [1403, 13], 'error' => 'InvalidDateException'],
    ['kind' => 'isLeapYear', 'args' => [3178], 'error' => 'UnsupportedYearException'],
    ['kind' => 'dateTime', 'args' => [1403, 1, 1, 24, 0, 0, 0], 'error' => 'InvalidDateException'],
    ['kind' => 'dateTime', 'args' => [1403, 1, 1, 0, 60, 0, 0], 'error' => 'InvalidDateException'],
    ['kind' => 'dateTime', 'args' => [1403, 1, 1, 0, 0, 60, 0], 'error' => 'InvalidDateException'],
    ['kind' => 'dateTime', 'args' => [1403, 1, 1, 0, 0, 0, 1_000_000], 'error' => 'InvalidDateException'],
    ['kind' => 'gregorianDate', 'args' => [2025, 2, 29], 'error' => 'InvalidDateException'],
    ['kind' => 'locale', 'args' => ['de-DE'], 'error' => 'InvalidLocaleException'],
    ['kind' => 'pattern', 'args' => ['yyyyy'], 'error' => 'InvalidPatternException'],
    ['kind' => 'pattern', 'args' => ["'unterminated"], 'error' => 'InvalidPatternException'],
];

foreach ($errorCases as $i => $case) {
    try {
        match ($case['kind']) {
            'jalaliDate' => new JalaliDate(...$case['args']),
            'monthLength' => SolarHijri::daysInMonth(...$case['args']),
            'isLeapYear' => SolarHijri::isLeapYear(...$case['args']),
            'dateTime' => JalaliDateTime::of(...$case['args']),
            'gregorianDate' => new GregorianDate(...$case['args']),
            'locale' => Locales::get(...$case['args']),
            'pattern' => JalaliDate::of(1403, 1, 1)->format(...$case['args']),
            default => throw new RuntimeException('Unknown error case kind.'),
        };
        throw new RuntimeException(sprintf('Error case #%d did not throw.', $i));
    } catch (JalaliException $e) {
        $actual = (new ReflectionClass($e))->getShortName();

        if ($actual !== $case['error']) {
            throw new RuntimeException(sprintf('Error case #%d: expected %s, got %s.', $i, $case['error'], $actual));
        }
    }
}

$writeJson('spec/conformance/v1/errors.json', [
    'version' => 1,
    'cases' => $errorCases,
]);

// ---------------------------------------------------------------------------
// spec/data/errors.json — error code catalogue shared across implementations
// ---------------------------------------------------------------------------

$writeJson('spec/data/errors.json', [
    'version' => 1,
    'errors' => [
        [
            'code' => 'InvalidDateException',
            'description' => 'The supplied date or time components do not form a valid Jalali/Gregorian date or time.',
        ],
        [
            'code' => 'UnsupportedYearException',
            'description' => 'The Jalali year is outside the supported range -61..3177.',
        ],
        [
            'code' => 'ParseException',
            'description' => 'The input string could not be parsed with the requested format.',
        ],
        [
            'code' => 'InvalidPatternException',
            'description' => 'The format pattern is malformed or uses an unsupported token.',
        ],
        [
            'code' => 'InvalidLocaleException',
            'description' => 'The requested locale code is not supported.',
        ],
    ],
]);

echo "done.\n";
