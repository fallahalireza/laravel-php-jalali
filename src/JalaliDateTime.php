<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Fallahalireza\Jalali\Calendar\SolarHijri;
use Fallahalireza\Jalali\Exceptions\InvalidDateException;
use Fallahalireza\Jalali\Exceptions\JalaliException;
use Fallahalireza\Jalali\Exceptions\ParseException;
use Fallahalireza\Jalali\Formatting\Formatter;
use Fallahalireza\Jalali\Formatting\Parser;
use Fallahalireza\Jalali\Formatting\RelativeTime;
use Fallahalireza\Jalali\Formatting\TextNormalizer;
use Fallahalireza\Jalali\Support\OffsetTimezone;
use Fallahalireza\Jalali\Support\Timezone;
use InvalidArgumentException;
use JsonSerializable;
use Psr\Clock\ClockInterface;
use Stringable;

/**
 * Immutable Solar Hijri date and time with an explicit timezone.
 *
 * The value stores both the exact instant (a DateTimeImmutable) and its Jalali civil
 * components in the associated timezone. Wall-clock factories (of(), fromDate(), parse())
 * resolve ambiguous times to the post-transition offset and shift non-existent local
 * times forward, matching PHP's DateTimeImmutable behaviour. Instant factories
 * (fromDateTime(), fromInstant(), fromTimestamp()) always preserve the exact instant.
 */
final readonly class JalaliDateTime implements JsonSerializable, Stringable
{
    public const string DEFAULT_TIMEZONE = 'Asia/Tehran';

    private const string FLEXIBLE_PATTERN = '/^(\d{1,4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})(?:[T\s]+(\d{1,2}):(\d{2})(?::(\d{2})(?:\.(\d{1,6}))?)?\s*(ق\.ظ|ب\.ظ|AM|PM)?)?\s*(Z|[+-]\d{2}:?\d{2})?$/iu';

    public JalaliDate $date;

    public int $hour;

    public int $minute;

    public int $second;

    public int $microsecond;

    public DateTimeZone $timezone;

    private function __construct(
        private DateTimeImmutable $instant,
        JalaliDate $date,
        int $hour,
        int $minute,
        int $second,
        int $microsecond,
        DateTimeZone $timezone,
    ) {
        $this->date = $date;
        $this->hour = $hour;
        $this->minute = $minute;
        $this->second = $second;
        $this->microsecond = $microsecond;
        $this->timezone = $timezone;
    }

    public static function of(
        int $year,
        int $month,
        int $day,
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        int $microsecond = 0,
        DateTimeZone|string|null $timezone = null,
    ): self {
        return self::fromWall(
            new JalaliDate($year, $month, $day),
            $hour,
            $minute,
            $second,
            $microsecond,
            Timezone::resolve($timezone),
        );
    }

    public static function fromDate(
        JalaliDate $date,
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        int $microsecond = 0,
        DateTimeZone|string|null $timezone = null,
    ): self {
        return self::fromWall($date, $hour, $minute, $second, $microsecond, Timezone::resolve($timezone));
    }

    /**
     * Convert a DateTimeInterface preserving its exact instant and timezone.
     */
    public static function fromDateTime(DateTimeInterface $dateTime): self
    {
        return self::fromResolved(DateTimeImmutable::createFromInterface($dateTime));
    }

    /**
     * Convert an instant into the given timezone (default Asia/Tehran) and represent it in Jalali.
     */
    public static function fromInstant(DateTimeInterface $instant, DateTimeZone|string|null $timezone = null): self
    {
        return self::fromResolved(
            DateTimeImmutable::createFromInterface($instant)->setTimezone(Timezone::resolve($timezone)),
        );
    }

    public static function fromTimestamp(int $timestamp, DateTimeZone|string|null $timezone = null): self
    {
        return self::fromResolved(
            (new DateTimeImmutable('@'.$timestamp))->setTimezone(Timezone::resolve($timezone)),
        );
    }

    public static function now(DateTimeZone|string|null $timezone = null, ?ClockInterface $clock = null): self
    {
        $tz = Timezone::resolve($timezone);
        $now = $clock !== null
            ? $clock->now()->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        return self::fromResolved($now);
    }

    /**
     * Flexible parse: YYYY-MM-DD[T| ]HH:MM[:SS[.ffffff]][AM|PM|ق.ظ|ب.ظ][Z|±HH:MM].
     * With a format, strict pattern parsing is used.
     */
    public static function parse(
        string $input,
        ?string $format = null,
        Locale|string|null $locale = null,
        DateTimeZone|string|null $timezone = null,
    ): self {
        if ($format !== null) {
            return self::fromFormat($input, $format, $locale, $timezone);
        }

        $normalized = TextNormalizer::input($input);

        if (preg_match(self::FLEXIBLE_PATTERN, $normalized, $matches) !== 1) {
            throw ParseException::forInput($input, 'expected a Jalali date-time such as 1403-01-01 12:30:00');
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        SolarHijri::assertSupportedYear($year);

        if (! SolarHijri::isValidDate($year, $month, $day)) {
            throw ParseException::forInput($input, sprintf('date %d-%02d-%02d is not a valid Jalali date', $year, $month, $day));
        }

        $hour = (int) ($matches[4] ?? 0);
        $minute = (int) ($matches[5] ?? 0);
        $second = (int) ($matches[6] ?? 0);
        $fraction = $matches[7] ?? '';
        $microsecond = $fraction === '' ? 0 : (int) str_pad($fraction, 6, '0', STR_PAD_RIGHT);
        $ampm = $matches[8] ?? '';
        $offset = $matches[9] ?? '';

        if (($matches[4] ?? '') !== '') {
            if ($ampm !== '') {
                if ($hour < 1 || $hour > 12) {
                    throw ParseException::forInput($input, '12-hour value must be between 1 and 12');
                }

                $isPm = in_array(TextNormalizer::name($ampm), [
                    TextNormalizer::name(Locales::faIR()->pm),
                    'pm',
                ], true);

                $hour = ($hour % 12) + ($isPm ? 12 : 0);
            } elseif ($hour > 23) {
                throw ParseException::forInput($input, 'hour must be between 0 and 23');
            }
        }

        if ($minute > 59 || $second > 59) {
            throw ParseException::forInput($input, 'minute and second must be between 0 and 59');
        }

        if ($offset !== '') {
            $parsedTimezone = OffsetTimezone::parse($offset);

            if ($parsedTimezone === null) {
                throw ParseException::forInput($input, sprintf('invalid timezone offset "%s"', $offset));
            }

            $tz = $parsedTimezone;
        } else {
            $tz = Timezone::resolve($timezone);
        }

        return self::fromWall(new JalaliDate($year, $month, $day), $hour, $minute, $second, $microsecond, $tz);
    }

    public static function tryParse(
        string $input,
        ?string $format = null,
        Locale|string|null $locale = null,
        DateTimeZone|string|null $timezone = null,
    ): ?self {
        try {
            return self::parse($input, $format, $locale, $timezone);
        } catch (JalaliException) {
            return null;
        }
    }

    public static function fromFormat(
        string $input,
        string $pattern,
        Locale|string|null $locale = null,
        DateTimeZone|string|null $timezone = null,
    ): self {
        $defaultTimezone = Timezone::resolve($timezone);
        $parsed = Parser::parse($input, $pattern, Locales::get($locale), $defaultTimezone->getName());

        return self::fromWall(
            new JalaliDate($parsed->year, $parsed->month, $parsed->day),
            $parsed->hour,
            $parsed->minute,
            $parsed->second,
            $parsed->microsecond,
            $parsed->timezone ?? $defaultTimezone,
        );
    }

    public static function fromString(string $value): self
    {
        return self::parse($value);
    }

    public function toDate(): JalaliDate
    {
        return $this->date;
    }

    public function toGregorian(): GregorianDate
    {
        return $this->date->toGregorian();
    }

    public function timezoneName(): string
    {
        return $this->timezone->getName();
    }

    public function timestamp(): int
    {
        return $this->instant->getTimestamp();
    }

    public function offsetSeconds(): int
    {
        return $this->instant->getOffset();
    }

    public function toDateTimeImmutable(): DateTimeImmutable
    {
        return $this->instant;
    }

    public function toGregorianIso8601(): string
    {
        return $this->instant->format(DATE_ATOM);
    }

    public function withTimezone(DateTimeZone|string $timezone): self
    {
        return self::fromResolved($this->instant->setTimezone(Timezone::resolve($timezone)));
    }

    public function withDate(JalaliDate $date): self
    {
        return self::fromWall($date, $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
    }

    public function withTime(int $hour, int $minute, int $second = 0, int $microsecond = 0): self
    {
        return self::fromWall($this->date, $hour, $minute, $second, $microsecond, $this->timezone);
    }

    public function startOfDay(): self
    {
        return self::fromWall($this->date, 0, 0, 0, 0, $this->timezone);
    }

    public function endOfDay(): self
    {
        return self::fromWall($this->date, 23, 59, 59, 999_999, $this->timezone);
    }

    public function startOfHour(): self
    {
        return self::fromWall($this->date, $this->hour, 0, 0, 0, $this->timezone);
    }

    public function endOfHour(): self
    {
        return self::fromWall($this->date, $this->hour, 59, 59, 999_999, $this->timezone);
    }

    public function startOfWeek(Weekday|string|null $firstDay = null): self
    {
        return self::fromWall($this->date->startOfWeek($firstDay), 0, 0, 0, 0, $this->timezone);
    }

    public function endOfWeek(Weekday|string|null $firstDay = null): self
    {
        return self::fromWall($this->date->endOfWeek($firstDay), 23, 59, 59, 999_999, $this->timezone);
    }

    public function startOfMonth(): self
    {
        return self::fromWall($this->date->startOfMonth(), 0, 0, 0, 0, $this->timezone);
    }

    public function endOfMonth(): self
    {
        return self::fromWall($this->date->endOfMonth(), 23, 59, 59, 999_999, $this->timezone);
    }

    public function startOfYear(): self
    {
        return self::fromWall($this->date->startOfYear(), 0, 0, 0, 0, $this->timezone);
    }

    public function endOfYear(): self
    {
        return self::fromWall($this->date->endOfYear(), 23, 59, 59, 999_999, $this->timezone);
    }

    public function addDays(int $days): self
    {
        return self::fromWall($this->date->addDays($days), $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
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
        return self::fromWall($this->date->addMonths($months, $overflow), $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
    }

    public function subMonths(int $months, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        return self::fromWall($this->date->subMonths($months, $overflow), $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
    }

    public function addYears(int $years, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        return self::fromWall($this->date->addYears($years, $overflow), $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
    }

    public function subYears(int $years, MonthOverflow|string $overflow = MonthOverflow::Clamp): self
    {
        return self::fromWall($this->date->subYears($years, $overflow), $this->hour, $this->minute, $this->second, $this->microsecond, $this->timezone);
    }

    /**
     * Add elapsed hours (exact duration, may shift wall-clock time across DST transitions).
     */
    public function addHours(int $hours): self
    {
        return $this->addElapsedSeconds($hours * 3600);
    }

    public function subHours(int $hours): self
    {
        return $this->addElapsedSeconds(-$hours * 3600);
    }

    public function addMinutes(int $minutes): self
    {
        return $this->addElapsedSeconds($minutes * 60);
    }

    public function subMinutes(int $minutes): self
    {
        return $this->addElapsedSeconds(-$minutes * 60);
    }

    public function addSeconds(int $seconds): self
    {
        return $this->addElapsedSeconds($seconds);
    }

    public function subSeconds(int $seconds): self
    {
        return $this->addElapsedSeconds(-$seconds);
    }

    private function addElapsedSeconds(int $seconds): self
    {
        $instant = DateTimeImmutable::createFromFormat(
            'U.u',
            sprintf('%d.%06d', $this->timestamp() + $seconds, $this->microsecond),
            new DateTimeZone('UTC'),
        );

        if ($instant === false) {
            throw new InvalidArgumentException('Unable to add elapsed time.');
        }

        return self::fromResolved($instant->setTimezone($this->timezone));
    }

    public function compareTo(self $other): int
    {
        return [$this->timestamp(), $this->microsecond] <=> [$other->timestamp(), $other->microsecond];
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

    /**
     * Signed elapsed seconds from this instant to $other (positive when $other is later).
     */
    public function diffInSeconds(self $other): int
    {
        return $other->timestamp() - $this->timestamp();
    }

    public function diffInMinutes(self $other): int
    {
        return intdiv($this->diffInSeconds($other), 60);
    }

    public function diffInHours(self $other): int
    {
        return intdiv($this->diffInSeconds($other), 3600);
    }

    /**
     * Complete elapsed 24-hour periods (positive when $other is later).
     */
    public function diffInDays(self $other): int
    {
        return intdiv($this->diffInSeconds($other), 86400);
    }

    /**
     * Difference between the civil dates, ignoring times and timezones.
     */
    public function diffInCalendarDays(self $other): int
    {
        return $this->date->diffInDays($other->date);
    }

    public function diffForHumans(?self $other = null, Locale|string|null $locale = null, bool $absolute = false): string
    {
        $resolved = Locales::get($locale);
        $reference = $other ?? self::now($this->timezone);

        return RelativeTime::forDateTime($this, $reference, $resolved, $absolute);
    }

    public function format(
        string $pattern = 'yyyy/MM/dd HH:mm:ss',
        Locale|string|null $locale = null,
        Digits|string|null $digits = null,
    ): string {
        return Formatter::format(
            $this->date,
            $this,
            $pattern,
            Locales::get($locale),
            Digits::resolve($digits, Digits::Latin),
        );
    }

    public function toPersianString(string $pattern = 'yyyy/MM/dd HH:mm'): string
    {
        return $this->format($pattern, Locales::faIR(), Digits::Persian);
    }

    /**
     * Canonical Jalali date-time: 1403-01-01T12:30:00+03:30 (microseconds appended when non-zero).
     */
    public function toJalaliString(): string
    {
        $fraction = $this->microsecond > 0 ? sprintf('.%06d', $this->microsecond) : '';

        return sprintf(
            '%sT%02d:%02d:%02d%s%s',
            $this->date->toJalaliString(),
            $this->hour,
            $this->minute,
            $this->second,
            $fraction,
            $this->instant->format('P'),
        );
    }

    /**
     * @return array{date: string, time: string, timezone: string}
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date->toJalaliString(),
            'time' => sprintf('%02d:%02d:%02d', $this->hour, $this->minute, $this->second),
            'timezone' => $this->timezone->getName(),
        ];
    }

    public function jsonSerialize(): string
    {
        return $this->toJalaliString();
    }

    public function __toString(): string
    {
        return $this->toJalaliString();
    }

    /**
     * Build from an exact instant; components are derived in the instant's timezone.
     */
    private static function fromResolved(DateTimeImmutable $instant): self
    {
        $timezone = $instant->getTimezone();
        $tz = $timezone === false ? new DateTimeZone(self::DEFAULT_TIMEZONE) : $timezone;

        return new self(
            $instant,
            JalaliDate::fromDateTime($instant),
            (int) $instant->format('G'),
            (int) $instant->format('i'),
            (int) $instant->format('s'),
            (int) $instant->format('u'),
            $tz,
        );
    }

    /**
     * Build from wall-clock components in a timezone.
     *
     * Non-existent local times (DST gaps) are shifted forward and ambiguous local times
     * resolve to the post-transition offset, following PHP's DateTimeImmutable semantics.
     */
    private static function fromWall(
        JalaliDate $date,
        int $hour,
        int $minute,
        int $second,
        int $microsecond,
        DateTimeZone $timezone,
    ): self {
        if (
            $hour < 0 || $hour > 23
            || $minute < 0 || $minute > 59
            || $second < 0 || $second > 59
            || $microsecond < 0 || $microsecond > 999_999
        ) {
            throw InvalidDateException::forTime($hour, $minute, $second, $microsecond);
        }

        $gregorian = $date->toGregorian();
        $instant = new DateTimeImmutable(
            sprintf(
                '%04d-%02d-%02d %02d:%02d:%02d.%06d',
                $gregorian->year,
                $gregorian->month,
                $gregorian->day,
                $hour,
                $minute,
                $second,
                $microsecond,
            ),
            $timezone,
        );

        return self::fromResolved($instant);
    }
}
