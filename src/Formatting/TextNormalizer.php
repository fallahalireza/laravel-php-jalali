<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Formatting;

use Fallahalireza\Jalali\Digits;

/**
 * Locale-independent input normalisation used by the parser.
 */
final class TextNormalizer
{
    /**
     * Convert Persian (U+06F0..U+06F9) and Arabic-Indic (U+0660..U+0669) digits to ASCII digits,
     * trim surrounding whitespace and normalise Arabic variants of Persian letters.
     */
    public static function input(string $value): string
    {
        return self::letters(trim(Digits::normalize($value)));
    }

    /**
     * Arabic yeh/kaf and tatweel -> Persian forms; removes ZWNJ.
     */
    public static function letters(string $value): string
    {
        return strtr($value, [
            "\u{064A}" => "\u{06CC}", // Arabic yeh -> Persian yeh
            "\u{0649}" => "\u{06CC}", // Alef maksura -> Persian yeh
            "\u{0643}" => "\u{06A9}", // Arabic kaf -> Persian keheh
            "\u{0640}" => '',         // Tatweel
            "\u{200C}" => '',         // ZWNJ
        ]);
    }

    /**
     * Normalise a localised name for lookup: letters, ZWNJ removal, whitespace collapse and lowercase.
     */
    public static function name(string $value): string
    {
        $value = self::letters(trim($value));
        $value = (string) preg_replace('/\s+/u', '', $value);

        return strtolower($value);
    }
}
