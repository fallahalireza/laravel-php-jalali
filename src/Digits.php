<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use InvalidArgumentException;

/**
 * Digit script conversion between ASCII (Latin), Persian (Extended Arabic-Indic)
 * and Arabic-Indic numerals.
 */
enum Digits: string
{
    case Latin = 'latin';
    case Persian = 'persian';
    case ArabicIndic = 'arabic';

    public function convert(string $value, self $source = self::Latin): string
    {
        if ($this === $source) {
            return $value;
        }

        $map = [];

        for ($i = 0; $i <= 9; $i++) {
            $map[$source->char($i)] = $this->char($i);
        }

        return strtr($value, $map);
    }

    public function char(int $digit): string
    {
        if ($digit < 0 || $digit > 9) {
            throw new InvalidArgumentException(sprintf('Digit must be between 0 and 9, got %d.', $digit));
        }

        $codePoint = match ($this) {
            self::Latin => 0x30 + $digit,
            self::Persian => 0x06F0 + $digit,
            self::ArabicIndic => 0x0660 + $digit,
        };

        return match ($this) {
            self::Latin => chr($codePoint & 0xFF),
            self::Persian => self::utf8($codePoint),
            self::ArabicIndic => self::utf8($codePoint),
        };
    }

    private static function utf8(int $codePoint): string
    {
        if ($codePoint >= 0 && $codePoint <= 0x7F) {
            return chr($codePoint & 0xFF);
        }

        if ($codePoint <= 0x7FF) {
            return chr((0xC0 | ($codePoint >> 6)) & 0xFF)
                .chr((0x80 | ($codePoint & 0x3F)) & 0xFF);
        }

        return chr((0xE0 | ($codePoint >> 12)) & 0xFF)
            .chr((0x80 | (($codePoint >> 6) & 0x3F)) & 0xFF)
            .chr((0x80 | ($codePoint & 0x3F)) & 0xFF);
    }

    /**
     * Convert every Persian and Arabic-Indic digit in the input to its ASCII equivalent.
     */
    public static function normalize(string $value): string
    {
        $map = [];

        for ($i = 0; $i <= 9; $i++) {
            $latin = (string) $i;
            $map[self::Persian->char($i)] = $latin;
            $map[self::ArabicIndic->char($i)] = $latin;
        }

        return strtr($value, $map);
    }

    public static function resolve(self|string|null $value, self $default = self::Latin): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null) {
            return $default;
        }

        return match (strtolower(trim($value))) {
            'latin', 'en', 'ascii', 'english' => self::Latin,
            'persian', 'fa', 'farsi' => self::Persian,
            'arabic', 'arabic-indic', 'arabic_indic', 'ar' => self::ArabicIndic,
            default => throw new InvalidArgumentException(sprintf('Unknown digit style "%s".', $value)),
        };
    }
}
