<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Formatting;

use Alirezafallah\Jalali\Calendar\SolarHijri;
use Alirezafallah\Jalali\Exceptions\InvalidPatternException;
use Alirezafallah\Jalali\Exceptions\ParseException;
use Alirezafallah\Jalali\Locale;
use Alirezafallah\Jalali\Support\OffsetTimezone;
use Alirezafallah\Jalali\Weekday;
use DateTimeZone;

/**
 * Strict, pattern-based parser. Input is normalised (Persian/Arabic digits, Arabic
 * variants of Persian letters, ZWNJ removal) before matching.
 */
final class Parser
{
    public static function parse(
        string $input,
        string $pattern,
        Locale $locale,
        string $defaultTimezone = 'Asia/Tehran',
    ): ParsedDateTime {
        $tokens = PatternTokenizer::tokenize($pattern);

        $hasYear = false;
        $hasMonth = false;
        $hasDay = false;
        $has12h = false;
        $hasAmpm = false;

        /** @var array<string, string> $fieldTokens */
        $fieldTokens = [];

        foreach ($tokens as $token) {
            if ($token['type'] !== 'token') {
                continue;
            }

            $value = $token['value'];

            if ($value === 'yy') {
                throw InvalidPatternException::forPattern($pattern, 'token "yy" cannot be used for parsing (two-digit years are ambiguous)');
            }

            if ($value === 'z') {
                throw InvalidPatternException::forPattern($pattern, 'token "z" is format-only');
            }

            $field = self::fieldFor($value, $pattern);

            if (isset($fieldTokens[$field])) {
                throw InvalidPatternException::forPattern($pattern, sprintf('duplicate field "%s"', $field));
            }

            $fieldTokens[$field] = $value;

            if ($field === 'year') {
                $hasYear = true;
            } elseif ($field === 'month') {
                $hasMonth = true;
            } elseif ($field === 'day') {
                $hasDay = true;
            } elseif ($field === 'hour' && ($value === 'h' || $value === 'hh')) {
                $has12h = true;
            } elseif ($field === 'ampm') {
                $hasAmpm = true;
            }
        }

        if (! $hasYear || ! $hasMonth || ! $hasDay) {
            throw InvalidPatternException::forPattern($pattern, 'pattern must include year, month and day');
        }

        if ($has12h && ! $hasAmpm) {
            throw InvalidPatternException::forPattern($pattern, 'token "h"/"hh" requires token "a"');
        }

        if ($hasAmpm && ! $has12h) {
            throw InvalidPatternException::forPattern($pattern, 'token "a" requires token "h"/"hh"');
        }

        $normalizedInput = TextNormalizer::input($input);
        $regex = '';

        /** @var list<array{field: string, token: string}> $groups */
        $groups = [];

        foreach ($tokens as $token) {
            if ($token['type'] === 'literal') {
                $regex .= preg_quote($token['value'], '~');

                continue;
            }

            $value = $token['value'];
            $field = self::fieldFor($value, $pattern);
            $groups[] = ['field' => $field, 'token' => $value];
            $regex .= self::regexForToken($value, $locale, $pattern);
        }

        $matched = preg_match('~^'.$regex.'$~iu', $normalizedInput, $matches);

        if ($matched !== 1) {
            throw ParseException::forInput($input, 'input does not match the pattern', $pattern);
        }

        /** @var array<string, string> $fields */
        $fields = [];

        foreach ($groups as $index => $group) {
            $fields[$group['field']] = $matches[$index + 1] ?? '';
        }

        $year = (int) $fields['year'];
        SolarHijri::assertSupportedYear($year);

        $monthToken = $fieldTokens['month'];
        $month = match ($monthToken) {
            'M', 'MM' => (int) $fields['month'],
            'MMM', 'MMMM' => self::parseMonthName($fields['month'], $locale, $input, $pattern),
            default => throw InvalidPatternException::forPattern($pattern, sprintf('cannot parse month token "%s"', $monthToken)),
        };
        $day = (int) $fields['day'];

        if (! SolarHijri::isValidDate($year, $month, $day)) {
            throw ParseException::forInput(
                $input,
                sprintf('date %d-%02d-%02d is not a valid Jalali date', $year, $month, $day),
                $pattern,
            );
        }

        if (isset($fields['weekday'])) {
            $weekdayToken = $fieldTokens['weekday'];
            $derived = SolarHijri::weekdayFromJdn(SolarHijri::jalaliToJdn($year, $month, $day));
            $candidates = self::weekdayCandidates($fields['weekday'], $weekdayToken, $locale);

            if ($candidates === []) {
                throw ParseException::forInput($input, sprintf('unknown weekday name "%s"', $fields['weekday']), $pattern);
            }

            if (! in_array($derived, $candidates, true)) {
                throw ParseException::forInput($input, 'weekday does not match the date', $pattern);
            }
        }

        $hour = 0;
        $minute = 0;
        $second = 0;
        $microsecond = 0;

        if (isset($fields['hour'])) {
            $hourToken = $fieldTokens['hour'];
            $hourValue = (int) $fields['hour'];

            if ($hourToken === 'H' || $hourToken === 'HH') {
                if ($hourValue < 0 || $hourValue > 23) {
                    throw ParseException::forInput($input, 'hour must be between 0 and 23', $pattern);
                }

                $hour = $hourValue;
            } else {
                if ($hourValue < 1 || $hourValue > 12) {
                    throw ParseException::forInput($input, '12-hour value must be between 1 and 12', $pattern);
                }

                $isPm = self::isPm($fields['ampm'] ?? '', $locale);
                $hour = ($hourValue % 12) + ($isPm ? 12 : 0);
            }
        }

        if (isset($fields['minute'])) {
            $minute = (int) $fields['minute'];

            if ($minute < 0 || $minute > 59) {
                throw ParseException::forInput($input, 'minute must be between 0 and 59', $pattern);
            }
        }

        if (isset($fields['second'])) {
            $second = (int) $fields['second'];

            if ($second < 0 || $second > 59) {
                throw ParseException::forInput($input, 'second must be between 0 and 59', $pattern);
            }
        }

        if (isset($fields['fraction'])) {
            $microsecond = (int) str_pad($fields['fraction'], 6, '0', STR_PAD_RIGHT);
        }

        $timezone = isset($fields['timezone'])
            ? self::parseTimezone($fields['timezone'], $input, $pattern)
            : null;

        $hasTime = isset($fields['hour'])
            || isset($fields['minute'])
            || isset($fields['second'])
            || isset($fields['fraction'])
            || isset($fields['ampm']);

        return new ParsedDateTime(
            year: $year,
            month: $month,
            day: $day,
            hour: $hour,
            minute: $minute,
            second: $second,
            microsecond: $microsecond,
            timezone: $timezone ?? new DateTimeZone($defaultTimezone),
            hasTime: $hasTime,
        );
    }

    private static function fieldFor(string $token, string $pattern): string
    {
        return match ($token) {
            'y', 'yyyy' => 'year',
            'M', 'MM', 'MMM', 'MMMM' => 'month',
            'd', 'dd' => 'day',
            'E', 'EEE', 'EEEE' => 'weekday',
            'H', 'HH', 'h', 'hh' => 'hour',
            'm', 'mm' => 'minute',
            's', 'ss' => 'second',
            'S', 'SS', 'SSS', 'SSSS', 'SSSSS', 'SSSSSS' => 'fraction',
            'a' => 'ampm',
            'Z', 'X' => 'timezone',
            default => throw InvalidPatternException::forPattern($pattern, sprintf('cannot parse token "%s"', $token)),
        };
    }

    private static function regexForToken(string $token, Locale $locale, string $pattern): string
    {
        return match (true) {
            $token === 'y' => '(\d{1,4})',
            $token === 'yyyy' => '(\d{4})',
            $token === 'M', $token === 'd', $token === 'H', $token === 'h', $token === 'm', $token === 's' => '(\d{1,2})',
            $token === 'MM', $token === 'dd', $token === 'HH', $token === 'hh', $token === 'mm', $token === 'ss' => '(\d{2})',
            str_starts_with($token, 'S') => '(\d{'.strlen($token).'})',
            $token === 'MMM' => '('.self::alternatives(array_map(
                static fn (int $month): string => $locale->monthShortName($month),
                range(1, 12),
            )).')',
            $token === 'MMMM' => '('.self::alternatives(array_map(
                static fn (int $month): string => $locale->monthName($month),
                range(1, 12),
            )).')',
            $token === 'E' => '('.self::alternatives(array_map(
                static fn (Weekday $weekday): string => $locale->weekdayNarrowName($weekday),
                Weekday::cases(),
            )).')',
            $token === 'EEE' => '('.self::alternatives(array_map(
                static fn (Weekday $weekday): string => $locale->weekdayShortName($weekday),
                Weekday::cases(),
            )).')',
            $token === 'EEEE' => '('.self::alternatives(array_map(
                static fn (Weekday $weekday): string => $locale->weekdayName($weekday),
                Weekday::cases(),
            )).')',
            $token === 'a' => '('.self::alternatives(array_merge($locale->amVariants(), $locale->pmVariants())).')',
            $token === 'Z' => '(Z|[+-]\d{2}:\d{2})',
            $token === 'X' => '(Z|[+-]\d{2}:?\d{2})',
            $token === 'yy', $token === 'z' => throw InvalidPatternException::forPattern($pattern, sprintf('token "%s" cannot be parsed', $token)),
            default => throw InvalidPatternException::forPattern($pattern, sprintf('cannot parse token "%s"', $token)),
        };
    }

    /**
     * @param  list<string>  $names
     */
    private static function alternatives(array $names): string
    {
        $normalized = [];

        foreach ($names as $name) {
            $normalized[] = TextNormalizer::name($name);
        }

        $normalized = array_values(array_unique($normalized));
        usort($normalized, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return implode('|', array_map(static fn (string $name): string => preg_quote($name, '~'), $normalized));
    }

    /**
     * @return list<Weekday>
     */
    private static function weekdayCandidates(string $matched, string $token, Locale $locale): array
    {
        $needle = TextNormalizer::name($matched);
        $candidates = [];

        foreach (Weekday::cases() as $weekday) {
            $label = match ($token) {
                'E' => $locale->weekdayNarrowName($weekday),
                'EEE' => $locale->weekdayShortName($weekday),
                'EEEE' => $locale->weekdayName($weekday),
                default => throw InvalidPatternException::forPattern($token, sprintf('not a weekday token "%s"', $token)),
            };

            if (TextNormalizer::name($label) === $needle) {
                $candidates[] = $weekday;
            }
        }

        return $candidates;
    }

    private static function isPm(string $matched, Locale $locale): bool
    {
        $needle = TextNormalizer::name($matched);

        foreach ($locale->pmVariants() as $variant) {
            if (TextNormalizer::name($variant) === $needle) {
                return true;
            }
        }

        return false;
    }

    private static function parseMonthName(string $name, Locale $locale, string $input, string $pattern): int
    {
        $month = $locale->monthByName($name);

        if ($month === null) {
            throw ParseException::forInput($input, sprintf('unknown month name "%s"', $name), $pattern);
        }

        return $month->value;
    }

    private static function parseTimezone(string $value, string $input, string $pattern): DateTimeZone
    {
        $timezone = OffsetTimezone::parse($value);

        if ($timezone === null) {
            throw ParseException::forInput($input, sprintf('invalid timezone offset "%s"', $value), $pattern);
        }

        return $timezone;
    }
}
