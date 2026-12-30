<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Laravel;

use Alirezafallah\Jalali\Calendar\SolarHijri;
use Alirezafallah\Jalali\Digits;
use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\JalaliDateTime;
use Alirezafallah\Jalali\Locale;
use Alirezafallah\Jalali\Locales;
use Alirezafallah\Jalali\Support\Timezone;
use Alirezafallah\Jalali\Weekday;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * Laravel-aware configuration wrapper around the framework-agnostic core.
 */
final class JalaliManager
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly array $config = [],
        private readonly ?ClockInterface $clock = null,
    ) {}

    public function timezone(): DateTimeZone
    {
        $timezone = $this->config['timezone'] ?? null;

        return Timezone::resolve($timezone instanceof DateTimeZone || is_string($timezone) ? $timezone : null);
    }

    public function locale(): Locale
    {
        return Locales::get(is_string($this->config['locale'] ?? null) ? $this->config['locale'] : 'fa-IR');
    }

    public function digits(): Digits
    {
        $digits = $this->config['digits'] ?? 'latin';

        return Digits::resolve(is_string($digits) || $digits instanceof Digits ? $digits : 'latin');
    }

    public function weekStart(): Weekday
    {
        $weekStart = $this->config['week_start'] ?? 'saturday';

        return Weekday::fromName(is_string($weekStart) ? $weekStart : 'saturday');
    }

    public function databaseFormat(): string
    {
        $format = strtolower(is_string($this->config['database_format'] ?? null) ? $this->config['database_format'] : 'gregorian');

        if (! in_array($format, ['gregorian', 'jalali'], true)) {
            throw new InvalidArgumentException(sprintf('Unsupported database format "%s" (expected "gregorian" or "jalali").', $format));
        }

        return $format;
    }

    public function today(): JalaliDate
    {
        return JalaliDate::today($this->timezone(), $this->clock);
    }

    public function now(): JalaliDateTime
    {
        return JalaliDateTime::now($this->timezone(), $this->clock);
    }

    public function parseDate(string $value): JalaliDate
    {
        return JalaliDate::parse($value, locale: $this->locale());
    }

    public function parseDateTime(string $value): JalaliDateTime
    {
        return JalaliDateTime::parse($value, locale: $this->locale(), timezone: $this->timezone());
    }

    public function isLeapYear(int $year): bool
    {
        return SolarHijri::isLeapYear($year);
    }

    public function daysInMonth(int $year, int $month): int
    {
        return SolarHijri::daysInMonth($year, $month);
    }

    /**
     * Convert supported date-like values into a JalaliDate or JalaliDateTime.
     */
    public function toJalali(mixed $value): JalaliDate|JalaliDateTime
    {
        if ($value instanceof JalaliDate || $value instanceof JalaliDateTime) {
            return $value;
        }

        if ($value instanceof GregorianDate) {
            return $value->toJalali();
        }

        if ($value instanceof DateTimeInterface) {
            return JalaliDateTime::fromDateTime($value);
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            if (preg_match('/[T\s]\d{1,2}:\d{2}/', $trimmed) === 1) {
                return $this->parseDateTime($trimmed);
            }

            return $this->parseDate($trimmed);
        }

        throw new InvalidArgumentException(sprintf(
            'Unsupported value of type "%s" for Jalali conversion.',
            get_debug_type($value),
        ));
    }

    public function format(mixed $value, ?string $pattern = null, Locale|string|null $locale = null, Digits|string|null $digits = null): string
    {
        $resolved = $this->toJalali($value);
        $locale ??= $this->locale();
        $digits ??= $this->digits();

        if ($resolved instanceof JalaliDateTime) {
            return $resolved->format($pattern ?? 'yyyy/MM/dd HH:mm', $locale, $digits);
        }

        return $resolved->format($pattern ?? 'yyyy/MM/dd', $locale, $digits);
    }

    public function formatDate(JalaliDate $date, ?string $pattern = null): string
    {
        return $date->format($pattern ?? 'yyyy/MM/dd', $this->locale(), $this->digits());
    }

    public function formatDateTime(JalaliDateTime $dateTime, ?string $pattern = null): string
    {
        return $dateTime->format($pattern ?? 'yyyy/MM/dd HH:mm', $this->locale(), $this->digits());
    }
}
