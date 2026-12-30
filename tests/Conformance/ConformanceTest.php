<?php

declare(strict_types=1);

use Fallahalireza\Jalali\Calendar\SolarHijri;
use Fallahalireza\Jalali\Digits;
use Fallahalireza\Jalali\Exceptions\JalaliException;
use Fallahalireza\Jalali\GregorianDate;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Locales;

/**
 * @return array<string, mixed>
 */
function conformanceJson(string $relativePath): array
{
    static $cache = [];

    if (! isset($cache[$relativePath])) {
        $path = dirname(__DIR__, 2).'/'.$relativePath;
        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException('Invalid JSON in '.$relativePath);
        }

        /** @var array<string, mixed> $decoded */
        $cache[$relativePath] = $decoded;
    }

    return $cache[$relativePath];
}

it('reproduces the shared calendar year table', function () {
    $table = conformanceJson('spec/data/calendar.json');
    $years = $table['years'];
    $errors = [];

    if (! is_array($years)) {
        $this->fail('calendar.json has no years array.');
    }

    if (($table['minYear'] ?? null) !== SolarHijri::MIN_YEAR || ($table['maxYear'] ?? null) !== SolarHijri::MAX_YEAR) {
        $errors[] = 'Year bounds do not match the specification.';
    }

    $expectedCount = SolarHijri::MAX_YEAR - SolarHijri::MIN_YEAR + 1;

    if (count($years) !== $expectedCount) {
        $errors[] = sprintf('Expected %d years, found %d.', $expectedCount, count($years));
    }

    foreach ($years as $row) {
        if (! is_array($row)) {
            continue;
        }

        $year = (int) $row['year'];

        if (SolarHijri::isLeapYear($year) !== $row['leap']) {
            $errors[] = sprintf('Leap mismatch for year %d.', $year);
        }

        if (SolarHijri::nowruzGregorian($year)->toDateString() !== $row['nowruz']) {
            $errors[] = sprintf('Nowruz mismatch for year %d.', $year);
        }

        if (SolarHijri::daysInYear($year) !== $row['days']) {
            $errors[] = sprintf('Days-in-year mismatch for year %d.', $year);
        }
    }

    expect($errors)->toBe([]);
});

it('passes the shared conversion vectors', function () {
    $data = conformanceJson('spec/conformance/v1/conversion.json');
    $cases = $data['cases'];
    $errors = [];

    if (! is_array($cases)) {
        $this->fail('conversion.json has no cases array.');
    }

    foreach ($cases as $row) {
        if (! is_array($row)) {
            continue;
        }

        [$jy, $jm, $jd, $gy, $gm, $gd, $jdn, $weekday] = $row;
        $date = JalaliDate::of((int) $jy, (int) $jm, (int) $jd);
        $gregorian = $date->toGregorian();

        if ($date->toJdn() !== $jdn) {
            $errors[] = sprintf('%d-%02d-%02d: JDN %d != %d', $jy, $jm, $jd, $date->toJdn(), $jdn);
        }

        if ($gregorian->year !== $gy || $gregorian->month !== $gm || $gregorian->day !== $gd) {
            $errors[] = sprintf('%d-%02d-%02d: Gregorian mismatch.', $jy, $jm, $jd);
        }

        if ($date->weekday()->name !== $weekday) {
            $errors[] = sprintf('%d-%02d-%02d: weekday %s != %s', $jy, $jm, $jd, $date->weekday()->name, (string) $weekday);
        }

        if (! GregorianDate::of((int) $gy, (int) $gm, (int) $gd)->toJalali()->equals($date)) {
            $errors[] = sprintf('%d-%02d-%02d: reverse conversion mismatch.', $jy, $jm, $jd);
        }

        if (SolarHijri::jdnToGregorian($jdn)->toDateString() !== $gregorian->toDateString()) {
            $errors[] = sprintf('%d-%02d-%02d: jdnToGregorian mismatch.', $jy, $jm, $jd);
        }
    }

    expect($errors)->toBe([]);
});

it('passes the shared arithmetic vectors', function () {
    $data = conformanceJson('spec/conformance/v1/arithmetic.json');
    $errors = [];

    $dateFromTuple = static function (mixed $tuple): JalaliDate {
        if (! is_array($tuple)) {
            throw new RuntimeException('Expected a date tuple.');
        }

        return JalaliDate::of((int) $tuple[0], (int) $tuple[1], (int) $tuple[2]);
    };

    foreach ($data['addDays'] ?? [] as $case) {
        $result = $dateFromTuple($case['from'])->addDays((int) $case['days']);

        if (! $result->equals($dateFromTuple($case['to']))) {
            $errors[] = 'addDays mismatch: '.json_encode($case);
        }
    }

    foreach ($data['addMonths'] ?? [] as $case) {
        $result = $dateFromTuple($case['from'])->addMonths((int) $case['months'], (string) $case['mode']);

        if (! $result->equals($dateFromTuple($case['to']))) {
            $errors[] = 'addMonths mismatch: '.json_encode($case);
        }
    }

    foreach ($data['addYears'] ?? [] as $case) {
        $result = $dateFromTuple($case['from'])->addYears((int) $case['years'], (string) $case['mode']);

        if (! $result->equals($dateFromTuple($case['to']))) {
            $errors[] = 'addYears mismatch: '.json_encode($case);
        }
    }

    foreach ($data['boundaries'] ?? [] as $case) {
        $date = $dateFromTuple($case['date']);
        $checks = [
            'startOfWeek' => $date->startOfWeek(),
            'endOfWeek' => $date->endOfWeek(),
            'startOfWeekMonday' => $date->startOfWeek('monday'),
            'endOfWeekMonday' => $date->endOfWeek('monday'),
            'startOfMonth' => $date->startOfMonth(),
            'endOfMonth' => $date->endOfMonth(),
            'startOfYear' => $date->startOfYear(),
            'endOfYear' => $date->endOfYear(),
        ];

        foreach ($checks as $key => $result) {
            if (! $result->equals($dateFromTuple($case[$key]))) {
                $errors[] = sprintf('%s mismatch for %s', $key, $date->toJalaliString());
            }
        }
    }

    foreach ($data['calendarInfo'] ?? [] as $case) {
        $date = $dateFromTuple($case['date']);
        $actual = [
            'weekday' => $date->weekday()->name,
            'dayOfYear' => $date->dayOfYear(),
            'weekOfYear' => $date->weekOfYear(),
            'weekOfYearMonday' => $date->weekOfYear('monday'),
            'daysInMonth' => $date->daysInMonth(),
            'daysInYear' => $date->daysInYear(),
            'isLeapYear' => $date->isLeapYear(),
        ];

        foreach ($actual as $key => $value) {
            if ($value !== $case[$key]) {
                $errors[] = sprintf('calendarInfo.%s mismatch for %s', $key, $date->toJalaliString());
            }
        }
    }

    foreach ($data['diffs'] ?? [] as $case) {
        $from = $dateFromTuple($case['from']);
        $to = $dateFromTuple($case['to']);
        $period = $from->diff($to);

        if (
            $from->diffInDays($to) !== $case['days']
            || $from->diffInMonths($to) !== $case['months']
            || $from->diffInYears($to) !== $case['years']
            || $period->toArray() !== $case['period']
        ) {
            $errors[] = 'diff mismatch: '.json_encode($case);
        }
    }

    expect($errors)->toBe([]);
});

it('passes the shared formatting vectors', function () {
    $data = conformanceJson('spec/conformance/v1/format.json');
    $errors = [];

    foreach ($data['cases'] ?? [] as $case) {
        $locale = Locales::get((string) $case['locale']);
        $digits = Digits::resolve((string) $case['digits']);
        $pattern = (string) $case['pattern'];
        [$y, $m, $d] = $case['date'];

        if ($case['kind'] === 'datetime') {
            [$hour, $minute, $second, $microsecond] = $case['time'];
            $value = JalaliDateTime::of((int) $y, (int) $m, (int) $d, (int) $hour, (int) $minute, (int) $second, (int) $microsecond, (string) $case['timezone']);
        } else {
            $value = JalaliDate::of((int) $y, (int) $m, (int) $d);
        }

        $actual = $value->format($pattern, $locale, $digits);

        if ($actual !== $case['expected']) {
            $errors[] = sprintf(
                'format mismatch (%s, %s, %s): expected "%s", got "%s"',
                $case['kind'],
                $case['locale'],
                $pattern,
                (string) $case['expected'],
                $actual,
            );
        }
    }

    expect($errors)->toBe([]);
});

it('passes the shared parsing vectors', function () {
    $data = conformanceJson('spec/conformance/v1/parse.json');
    $errors = [];

    foreach ($data['cases'] ?? [] as $case) {
        $input = (string) $case['input'];
        $pattern = $case['pattern'] ?? null;
        $expectedError = $case['error'] ?? null;

        try {
            $result = match ($case['kind']) {
                'date' => $pattern === null
                    ? JalaliDate::parse($input)
                    : JalaliDate::fromFormat($input, (string) $pattern, (string) $case['locale']),
                'dateFormat' => JalaliDate::fromFormat($input, (string) $pattern, (string) $case['locale']),
                'datetime' => JalaliDateTime::parse(
                    $input,
                    timezone: isset($case['timezone']) ? (string) $case['timezone'] : null,
                ),
                'datetimeFormat' => JalaliDateTime::fromFormat(
                    $input,
                    (string) $pattern,
                    (string) $case['locale'],
                    isset($case['timezone']) ? (string) $case['timezone'] : null,
                ),
                default => throw new RuntimeException('Unknown parse case kind '.((string) $case['kind'])),
            };

            if ($expectedError !== null) {
                $errors[] = sprintf('Expected %s for input "%s" but parsing succeeded.', (string) $expectedError, $input);

                continue;
            }

            $expected = $case['expected'];

            if ($result instanceof JalaliDateTime) {
                $actual = [
                    'date' => [$result->date->year, $result->date->month, $result->date->day],
                    'time' => [$result->hour, $result->minute, $result->second, $result->microsecond],
                    'offsetSeconds' => $result->offsetSeconds(),
                ];
            } else {
                $actual = ['date' => [$result->year, $result->month, $result->day]];
            }

            if ($actual !== $expected) {
                $errors[] = sprintf('Parse mismatch for "%s": expected %s, got %s', $input, json_encode($expected), json_encode($actual));
            }
        } catch (JalaliException $e) {
            $shortName = (new ReflectionClass($e))->getShortName();

            if ($expectedError === null) {
                $errors[] = sprintf('Unexpected %s for input "%s": %s', $shortName, $input, $e->getMessage());
            } elseif ($shortName !== $expectedError) {
                $errors[] = sprintf('Expected %s for input "%s", got %s.', (string) $expectedError, $input, $shortName);
            }
        }
    }

    expect($errors)->toBe([]);
});

it('passes the shared error vectors', function () {
    $data = conformanceJson('spec/conformance/v1/errors.json');
    $errors = [];

    foreach ($data['cases'] ?? [] as $case) {
        $args = $case['args'];

        try {
            match ($case['kind']) {
                'jalaliDate' => new JalaliDate(...$args),
                'monthLength' => SolarHijri::daysInMonth(...$args),
                'isLeapYear' => SolarHijri::isLeapYear(...$args),
                'dateTime' => JalaliDateTime::of(...$args),
                'gregorianDate' => new GregorianDate(...$args),
                'locale' => Locales::get(...$args),
                'pattern' => JalaliDate::of(1403, 1, 1)->format(...$args),
                default => throw new RuntimeException('Unknown error case kind '.((string) $case['kind'])),
            };

            $errors[] = sprintf('Error case %s did not throw.', (string) $case['kind']);
        } catch (JalaliException $e) {
            $shortName = (new ReflectionClass($e))->getShortName();

            if ($shortName !== $case['error']) {
                $errors[] = sprintf('Error case %s: expected %s, got %s.', (string) $case['kind'], (string) $case['error'], $shortName);
            }
        }
    }

    expect($errors)->toBe([]);
});
