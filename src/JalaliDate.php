<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali;

use Alirezafallah\Jalali\Calendar\SolarHijri;
use Alirezafallah\Jalali\Exceptions\JalaliException;
use Alirezafallah\Jalali\Exceptions\ParseException;
use Alirezafallah\Jalali\Exceptions\UnsupportedYearException;
use Alirezafallah\Jalali\Formatting\Formatter;
use Alirezafallah\Jalali\Formatting\Parser;
use Alirezafallah\Jalali\Formatting\PersianNumberToWords;
use Alirezafallah\Jalali\Formatting\RelativeTime;
use Alirezafallah\Jalali\Formatting\TextNormalizer;
use Alirezafallah\Jalali\Support\Timezone;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use JsonSerializable;
use Psr\Clock\ClockInterface;
use Stringable;

/**
 * Immutable Solar Hijri (Jalali) civil date: year, month and day with no time or timezone.
 */
final readonly class JalaliDate implements JsonSerializable, Stringable
{
    public const string DEFAULT_TIMEZONE = 'Asia/Tehran';

    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {
        SolarHijri::assertValidDate($year, $month, $day);
    }

    public static function of(int $year, int $month, int $day): self
    {
        return new self($year, $month, $day);
    }

    public static function fromJdn(int $jdn): self
    {
        [$year, $month, $day] = SolarHijri::jdnToJalali($jdn);

        return new self($year, $month, $day);
    }

    public static function fromGregorian(int $year, int $month, int $day): self
    {
        return (new GregorianDate($year, $month, $day))->toJalali();
    }

    public static function fromGregorianDate(GregorianDate $date): self
    {
        return $date->toJalali();
    }

    /**
     * Jalali date of the civil date represented by the given DateTimeInterface (in its own timezone).
     */
    public static function fromDateTime(DateTimeInterface $dateTime): self
    {
        return self::fromGregorian(
            (int) $dateTime->format('Y'),
            (int) $dateTime->format('n'),
            (int) $dateTime->format('j'),
        );
    }

    /**
     * Jalali date of the given instant in the specified timezone (default Asia/Tehran).
     */
    public static function fromInstant(DateTimeInterface $instant, DateTimeZone|string|null $timezone = null): self
    {
        $immutable = DateTimeImmutable::createFromInterface($instant)
            ->setTimezone(Timezone::resolve($timezone));

        return self::fromDateTime($immutable);
    }

    public static function fromTimestamp(int $timestamp, DateTimeZone|string|null $timezone = null): self
    {
        $immutable = (new DateTimeImmutable('@'.$timestamp))
            ->setTimezone(Timezone::resolve($timezone));

        return self::fromDateTime($immutable);
    }

    public static function today(DateTimeZone|string|null $timezone = null, ?ClockInterface $clock = null): self
    {
        $tz = Timezone::resolve($timezone);
        $now = $clock !== null
            ? $clock->now()->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        return self::fromDateTime($now);
    }

    public static function now(DateTimeZone|string|null $timezone = null, ?ClockInterface $clock = null): self
    {
        return self::today($timezone, $clock);
    }

    /**
     * Parse a date.
     *
     * Without a format: accepts YYYY-MM-DD, YYYY/MM/DD and YYYY.MM.DD (Latin, Persian or
     * Arabic-Indic digits; 1-4 digit year and 1-2 digit month/day).
     * With a format: strict parsing using the package's pattern language.
     */
    public static function parse(string $input, ?string $format = null, Locale|string|null $locale = null): self
    {
        if ($format !== null) {
            return self::fromFormat($input, $format, $locale);
        }

        $normalized = TextNormalizer::input($input);

        if (preg_match('/^(\d{1,4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/u', $normalized, $matches) !== 1) {
            throw ParseException::forInput($input, 'expected a date in YYYY-MM-DD, YYYY/MM/DD or YYYY.MM.DD format');
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        SolarHijri::assertSupportedYear($year);

        if (! SolarHijri::isValidDate($year, $month, $day)) {
            throw ParseException::forInput($input, sprintf('date %d-%02d-%02d is not a valid Jalali date', $year, $month, $day));
        }

        return new self($year, $month, $day);
    }

    public static function tryParse(string $input, ?string $format = null, Locale|string|null $locale = null): ?self
    {
        try {
            return self::parse($input, $format, $locale);
        } catch (JalaliException) {
            return null;
        }
    }

    public static function fromFormat(string $input, string $pattern, Locale|string|null $locale = null): self
    {
        $parsed = Parser::parse($input, $pattern, Locales::get($locale));

        return new self($parsed->year, $parsed->month, $parsed->day);
    }

    public static function fromString(string $value): self
    {
        return self::parse($value);
    }

    public function month(): Month
    {
        return Month::from($this->month);
    }

    public function weekday(): Weekday
    {
        return SolarHijri::weekdayFromJdn($this->toJdn());
    }

    public function dayOfWeek(): Weekday
    {
        return $this->weekday();
    }

    public function isLeapYear(): bool
    {
        return SolarHijri::isLeapYear($this->year);
    }

    public function daysInMonth(): int
    {
        return SolarHijri::daysInMonth($this->year, $this->month);
    }

    public function daysInYear(): int
    {
        return SolarHijri::daysInYear($this->year);
    }

    public function isFirstDayOfMonth(): bool
    {
        return $this->day === 1;
    }

    public function isLastDayOfMonth(): bool
    {
        return $this->day === $this->daysInMonth();
    }

    public function dayOfYear(): int
    {
        return SolarHijri::dayOfYear($this->year, $this->month, $this->day);
    }

    public function weekOfYear(Weekday|string|null $weekStart = null): int
    {
        $firstDay = $weekStart instanceof Weekday
            ? $weekStart
            : ($weekStart === null ? Weekday::Saturday : Weekday::fromName($weekStart));

        return SolarHijri::weekOfYear($this->year, $this->month, $this->day, $firstDay);
    }

    public function addDays(int $days): self
    {
        if ($days === 0) {
            return $this;
        }

        return self::fromJdn($this->toJdn() + $days);
    }

    public function subDays(int $days): self
    {
        return $this->addDays(-$days);
    }

    public function addWeeks(int $weeks): self
    {
        return $this->addDays($weeks * 7);
    }

    public function subWeeks(int $weeks): self
    {
        return $this->addDays(-$weeks * 7);
    }

    public function addMonths(int $months, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        $mode = MonthOverflow::resolve($overflow);

        if ($months === 0) {
            return $this;
        }

        [$newYear, $newMonth] = SolarHijri::shiftMonth($this->year, $this->month, $months);
        SolarHijri::assertSupportedYear($newYear);

        $maxDay = SolarHijri::daysInMonth($newYear, $newMonth);

        if ($this->day <= $maxDay) {
            return new self($newYear, $newMonth, $this->day);
        }

        if ($mode === MonthOverflow::Clamp) {
            return new self($newYear, $newMonth, $maxDay);
        }

        return (new self($newYear, $newMonth, $maxDay))->addDays($this->day - $maxDay);
    }

    public function subMonths(int $months, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        return $this->addMonths(-$months, $overflow);
    }

    public function addYears(int $years, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        $mode = MonthOverflow::resolve($overflow);

        if ($years === 0) {
            return $this;
        }

        $newYear = $this->year + $years;
        SolarHijri::assertSupportedYear($newYear);

        $maxDay = SolarHijri::daysInMonth($newYear, $this->month);

        if ($this->day <= $maxDay) {
            return new self($newYear, $this->month, $this->day);
        }

        if ($mode === MonthOverflow::Clamp) {
            return new self($newYear, $this->month, $maxDay);
        }

        return (new self($newYear, $this->month, $maxDay))->addDays($this->day - $maxDay);
    }

    public function subYears(int $years, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        return $this->addYears(-$years, $overflow);
    }

    public function startOfWeek(Weekday|string|null $firstDay = null): self
    {
        $start = $firstDay instanceof Weekday
            ? $firstDay
            : ($firstDay === null ? Weekday::Saturday : Weekday::fromName($firstDay));

        $diff = ($this->weekday()->value - $start->value + 7) % 7;

        return $this->subDays($diff);
    }

    public function endOfWeek(Weekday|string|null $firstDay = null): self
    {
        return $this->startOfWeek($firstDay)->addDays(6);
    }

    public function startOfMonth(): self
    {
        return new self($this->year, $this->month, 1);
    }

    public function endOfMonth(): self
    {
        return new self($this->year, $this->month, $this->daysInMonth());
    }

    public function startOfYear(): self
    {
        return new self($this->year, 1, 1);
    }

    public function endOfYear(): self
    {
        return new self($this->year, 12, $this->isLeapYear() ? 30 : 29);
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

    public function isBeforeOrEqual(self $other): bool
    {
        return $this->compareTo($other) <= 0;
    }

    public function isAfter(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function isAfterOrEqual(self $other): bool
    {
        return $this->compareTo($other) >= 0;
    }

    public function isBetween(self $start, self $end, bool $inclusive = true): bool
    {
        return $inclusive
            ? $this->isAfterOrEqual($start) && $this->isBeforeOrEqual($end)
            : $this->isAfter($start) && $this->isBefore($end);
    }

    public function min(self $other): self
    {
        return $this->isBefore($other) ? $this : $other;
    }

    public function max(self $other): self
    {
        return $this->isAfter($other) ? $this : $other;
    }

    public function clamp(self $min, self $max): self
    {
        if ($min->isAfter($max)) {
            throw new InvalidArgumentException('The minimum date must not be after the maximum date.');
        }

        if ($this->isBefore($min)) {
            return $min;
        }

        if ($this->isAfter($max)) {
            return $max;
        }

        return $this;
    }

    /**
     * Signed number of days from this date to $other (positive when $other is later).
     */
    public function diffInDays(self $other): int
    {
        return $other->toJdn() - $this->toJdn();
    }

    /**
     * Signed number of complete months from this date to $other, using clamped month arithmetic.
     */
    public function diffInMonths(self $other): int
    {
        if ($this->equals($other)) {
            return 0;
        }

        if ($other->isBefore($this)) {
            return -$other->diffInMonths($this);
        }

        $months = ($other->year - $this->year) * 12 + ($other->month - $this->month);

        if ($this->addMonths($months, MonthOverflow::Clamp)->isAfter($other)) {
            $months--;
        }

        try {
            while ($this->addMonths($months + 1, MonthOverflow::Clamp)->isBeforeOrEqual($other)) {
                $months++;
            }
        } catch (UnsupportedYearException) {
            // We reached the upper supported year; the current count is final.
        }

        return $months;
    }

    /**
     * Signed number of complete years from this date to $other, using clamped year arithmetic.
     */
    public function diffInYears(self $other): int
    {
        if ($this->equals($other)) {
            return 0;
        }

        if ($other->isBefore($this)) {
            return -$other->diffInYears($this);
        }

        $years = $other->year - $this->year;

        if ($this->addYears($years, MonthOverflow::Clamp)->isAfter($other)) {
            $years--;
        }

        try {
            while ($this->addYears($years + 1, MonthOverflow::Clamp)->isBeforeOrEqual($other)) {
                $years++;
            }
        } catch (UnsupportedYearException) {
            // We reached the upper supported year; the current count is final.
        }

        return $years;
    }

    /**
     * Signed calendar period from this date to $other.
     *
     * Invariant: start->addYears(years)->addMonths(months)->addDays(days) equals the later date.
     */
    public function diff(self $other): Period
    {
        if ($other->isBefore($this)) {
            return $other->diff($this)->negate();
        }

        $years = $this->diffInYears($other);
        $cursor = $this->addYears($years, MonthOverflow::Clamp);
        $months = $cursor->diffInMonths($other);
        $cursor = $cursor->addMonths($months, MonthOverflow::Clamp);
        $days = $cursor->diffInDays($other);

        return new Period($years, $months, $days);
    }

    public function diffForHumans(?self $other = null, Locale|string|null $locale = null, bool $absolute = false): string
    {
        $resolved = Locales::get($locale);

        if ($other === null) {
            $today = self::today();

            if ($this->equals($today)) {
                return $resolved->relativeWord('today');
            }

            return RelativeTime::forDate($this, $today, $resolved, $absolute);
        }

        return RelativeTime::forDate($this, $other, $resolved, $absolute);
    }

    public function until(self $end): DateRange
    {
        return new DateRange($this, $end);
    }

    public function format(
        string $pattern = 'yyyy/MM/dd',
        Locale|string|null $locale = null,
        Digits|string|null $digits = null,
    ): string {
        return Formatter::format(
            $this,
            null,
            $pattern,
            Locales::get($locale),
            Digits::resolve($digits, Digits::Latin),
        );
    }

    public function toPersianString(string $pattern = 'yyyy/MM/dd'): string
    {
        return $this->format($pattern, Locales::faIR(), Digits::Persian);
    }

    public function toLongString(Locale|string|null $locale = null): string
    {
        $resolved = Locales::get($locale);

        if ($resolved->code === 'en') {
            return sprintf('%s %d, %d', $resolved->monthName($this->month), $this->day, $this->year);
        }

        return sprintf(
            '%s %s %s',
            PersianNumberToWords::convert($this->day, true),
            $resolved->monthName($this->month),
            PersianNumberToWords::convert($this->year),
        );
    }

    public function toJdn(): int
    {
        return SolarHijri::jalaliToJdn($this->year, $this->month, $this->day);
    }

    public function toGregorian(): GregorianDate
    {
        return SolarHijri::jdnToGregorian($this->toJdn());
    }

    /**
     * Gregorian date string in Y-m-d format.
     */
    public function toDateString(): string
    {
        return $this->toGregorian()->toDateString();
    }

    public function toDateTimeImmutable(DateTimeZone|string|null $timezone = null): DateTimeImmutable
    {
        return $this->toGregorian()->toDateTimeImmutable($timezone);
    }

    /**
     * Canonical Jalali representation: YYYY-MM-DD (e.g. 1403-01-01).
     */
    public function toJalaliString(): string
    {
        return sprintf(
            '%s%04d-%02d-%02d',
            $this->year < 0 ? '-' : '',
            abs($this->year),
            $this->month,
            $this->day,
        );
    }

    /**
     * @return array{year: int, month: int, day: int}
     */
    public function toArray(): array
    {
        return ['year' => $this->year, 'month' => $this->month, 'day' => $this->day];
    }

    public function jsonSerialize(): string
    {
        return $this->toJalaliString();
    }

    public function __toString(): string
    {
        return $this->toJalaliString();
    }
}
