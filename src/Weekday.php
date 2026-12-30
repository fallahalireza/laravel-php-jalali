<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use InvalidArgumentException;

/**
 * Days of the week in the Persian week order (Saturday first).
 */
enum Weekday: int
{
    case Saturday = 0;
    case Sunday = 1;
    case Monday = 2;
    case Tuesday = 3;
    case Wednesday = 4;
    case Thursday = 5;
    case Friday = 6;

    public static function fromName(string $name): self
    {
        return match (strtolower(trim($name))) {
            'saturday', 'sat' => self::Saturday,
            'sunday', 'sun' => self::Sunday,
            'monday', 'mon' => self::Monday,
            'tuesday', 'tue' => self::Tuesday,
            'wednesday', 'wed' => self::Wednesday,
            'thursday', 'thu' => self::Thursday,
            'friday', 'fri' => self::Friday,
            default => throw new InvalidArgumentException(sprintf('Unknown weekday "%s".', $name)),
        };
    }

    public static function fromIsoNumber(int $iso): self
    {
        if ($iso < 1 || $iso > 7) {
            throw new InvalidArgumentException(sprintf('ISO weekday must be between 1 and 7, got %d.', $iso));
        }

        return self::from(($iso + 1) % 7);
    }

    public function isoNumber(): int
    {
        return (($this->value + 5) % 7) + 1;
    }

    public function plus(int $days): self
    {
        return self::from((($this->value + $days) % 7 + 7) % 7);
    }

    public function isFriday(): bool
    {
        return $this === self::Friday;
    }

    /**
     * Friday is the weekly day of rest in Iran.
     */
    public function isWeekend(): bool
    {
        return $this === self::Friday;
    }

    public function label(Locale|string|null $locale = null): string
    {
        return Locales::get($locale)->weekdayName($this);
    }

    public function shortLabel(Locale|string|null $locale = null): string
    {
        return Locales::get($locale)->weekdayShortName($this);
    }

    public function narrowLabel(Locale|string|null $locale = null): string
    {
        return Locales::get($locale)->weekdayNarrowName($this);
    }
}
