<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use Fallahalireza\Jalali\Formatting\TextNormalizer;
use InvalidArgumentException;

/**
 * Localised calendar names and relative-time phrases.
 */
final readonly class Locale
{
    /**
     * @param  list<string>  $months
     * @param  list<string>  $monthsShort
     * @param  list<string>  $weekdays
     * @param  list<string>  $weekdaysShort
     * @param  list<string>  $weekdaysNarrow
     * @param  array<string, mixed>  $relative
     */
    public function __construct(
        public string $code,
        public string $label,
        public string $direction,
        public array $months,
        public array $monthsShort,
        public array $weekdays,
        public array $weekdaysShort,
        public array $weekdaysNarrow,
        public string $am,
        public string $pm,
        public Digits $digits,
        public Weekday $weekStart,
        public array $relative,
    ) {}

    public function isRtl(): bool
    {
        return $this->direction === 'rtl';
    }

    public function monthName(int $month): string
    {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException(sprintf('Month must be between 1 and 12, got %d.', $month));
        }

        return $this->months[$month - 1];
    }

    public function monthShortName(int $month): string
    {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException(sprintf('Month must be between 1 and 12, got %d.', $month));
        }

        return $this->monthsShort[$month - 1];
    }

    public function weekdayName(Weekday $weekday): string
    {
        return $this->weekdays[$weekday->value];
    }

    public function weekdayShortName(Weekday $weekday): string
    {
        return $this->weekdaysShort[$weekday->value];
    }

    public function weekdayNarrowName(Weekday $weekday): string
    {
        return $this->weekdaysNarrow[$weekday->value];
    }

    /**
     * Find a month by its localised name or short name (case-insensitive, Arabic letters normalised).
     */
    public function monthByName(string $name): ?Month
    {
        $needle = TextNormalizer::name($name);

        foreach ($this->months as $index => $label) {
            if (TextNormalizer::name($label) === $needle) {
                return Month::from($index + 1);
            }
        }

        foreach ($this->monthsShort as $index => $label) {
            if (TextNormalizer::name($label) === $needle) {
                return Month::from($index + 1);
            }
        }

        return null;
    }

    /**
     * Find a weekday by its localised name, short name or narrow name.
     */
    public function weekdayByName(string $name): ?Weekday
    {
        $needle = TextNormalizer::name($name);

        foreach (Weekday::cases() as $weekday) {
            $candidates = [
                $this->weekdayName($weekday),
                $this->weekdayShortName($weekday),
                $this->weekdayNarrowName($weekday),
            ];

            foreach ($candidates as $candidate) {
                if (TextNormalizer::name($candidate) === $needle) {
                    return $weekday;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string> every accepted spelling of the locale's AM marker
     */
    public function amVariants(): array
    {
        return array_values(array_unique([$this->am, 'AM']));
    }

    /**
     * @return list<string> every accepted spelling of the locale's PM marker
     */
    public function pmVariants(): array
    {
        return array_values(array_unique([$this->pm, 'PM']));
    }

    public function relativeWord(string $key): string
    {
        $value = $this->relative[$key] ?? null;

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Missing relative word "%s" for locale "%s".', $key, $this->code));
        }

        return $value;
    }

    public function relativePhrase(string $direction, string $unit, int $count): string
    {
        if ($direction === 'moment_past' || $direction === 'moment_future') {
            return $this->relativeWord($direction);
        }

        if ($direction === 'moment_absolute') {
            $phrase = $this->pickPlural($this->relative['moment_absolute'] ?? null, $count, 'moment_absolute');
        } else {
            $group = $this->relative[$direction] ?? null;
            $entry = is_array($group) ? ($group[$unit] ?? null) : null;
            $phrase = $this->pickPlural($entry, $count, $direction.'.'.$unit);
        }

        return str_replace(':count', $this->digits->convert((string) $count), $phrase);
    }

    private function pickPlural(mixed $entry, int $count, string $path): string
    {
        if (is_string($entry)) {
            return $entry;
        }

        if (! is_array($entry)) {
            throw new InvalidArgumentException(sprintf('Missing relative phrase "%s" for locale "%s".', $path, $this->code));
        }

        $form = $count === 1 ? 'one' : 'other';
        $value = $entry[$form] ?? $entry['other'] ?? null;

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Missing relative phrase "%s" for locale "%s".', $path, $this->code));
        }

        return $value;
    }
}
