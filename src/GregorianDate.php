<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Fallahalireza\Jalali\Calendar\SolarHijri;
use Fallahalireza\Jalali\Exceptions\InvalidDateException;
use JsonSerializable;
use Stringable;

/**
 * Immutable Gregorian civil date (year, month, day) without a time or timezone.
 */
final readonly class GregorianDate implements JsonSerializable, Stringable
{
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {
        if ($month < 1 || $month > 12) {
            throw InvalidDateException::forGregorianDate($year, $month, $day);
        }

        if ($day < 1 || $day > self::daysInMonth($year, $month)) {
            throw InvalidDateException::forGregorianDate($year, $month, $day);
        }
    }

    public static function of(int $year, int $month, int $day): self
    {
        return new self($year, $month, $day);
    }

    public static function fromJdn(int $jdn): self
    {
        return SolarHijri::jdnToGregorian($jdn);
    }

    public static function fromDateTimeInterface(DateTimeInterface $dateTime): self
    {
        return new self(
            (int) $dateTime->format('Y'),
            (int) $dateTime->format('n'),
            (int) $dateTime->format('j'),
        );
    }

    public static function isLeapYear(int $year): bool
    {
        return ($year % 4 === 0 && $year % 100 !== 0) || $year % 400 === 0;
    }

    public static function daysInMonth(int $year, int $month): int
    {
        if ($month < 1 || $month > 12) {
            throw InvalidDateException::forMonth($month);
        }

        return match ($month) {
            2 => self::isLeapYear($year) ? 29 : 28,
            4, 6, 9, 11 => 30,
            default => 31,
        };
    }

    public function toJdn(): int
    {
        return SolarHijri::gregorianToJdn($this->year, $this->month, $this->day);
    }

    public function toJalali(): JalaliDate
    {
        [$year, $month, $day] = SolarHijri::jdnToJalali($this->toJdn());

        return new JalaliDate($year, $month, $day);
    }

    public function addDays(int $days): self
    {
        return self::fromJdn($this->toJdn() + $days);
    }

    /**
     * Signed number of days from this date to $other (positive when $other is later).
     */
    public function diffInDays(self $other): int
    {
        return $other->toJdn() - $this->toJdn();
    }

    public function compareTo(self $other): int
    {
        return [$this->year, $this->month, $this->day] <=> [$other->year, $other->month, $other->day];
    }

    public function equals(self $other): bool
    {
        return $this->compareTo($other) === 0;
    }

    public function isBefore(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    public function isAfter(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function toDateTimeImmutable(DateTimeZone|string|null $timezone = null): DateTimeImmutable
    {
        $tz = $timezone instanceof DateTimeZone
            ? $timezone
            : new DateTimeZone($timezone ?? 'Asia/Tehran');

        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d 00:00:00', $this->year, $this->month, $this->day),
            $tz,
        );
    }

    public function toDateString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    public function jsonSerialize(): string
    {
        return $this->toDateString();
    }

    public function __toString(): string
    {
        return $this->toDateString();
    }
}
