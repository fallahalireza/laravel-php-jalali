<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use Fallahalireza\Jalali\Calendar\SolarHijri;

/**
 * Months of the Solar Hijri calendar in their canonical order.
 */
enum Month: int
{
    case Farvardin = 1;
    case Ordibehesht = 2;
    case Khordad = 3;
    case Tir = 4;
    case Mordad = 5;
    case Shahrivar = 6;
    case Mehr = 7;
    case Aban = 8;
    case Azar = 9;
    case Dey = 10;
    case Bahman = 11;
    case Esfand = 12;

    public function daysInYear(int $year): int
    {
        return SolarHijri::daysInMonth($year, $this->value);
    }

    public function isSummer(): bool
    {
        return $this->value >= 4 && $this->value <= 6;
    }

    public function label(Locale|string|null $locale = null): string
    {
        return Locales::get($locale)->monthName($this->value);
    }

    public function shortLabel(Locale|string|null $locale = null): string
    {
        return Locales::get($locale)->monthShortName($this->value);
    }

    public function toPersian(): string
    {
        return $this->label('fa-IR');
    }
}
