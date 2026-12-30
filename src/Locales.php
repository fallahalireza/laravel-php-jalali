<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use Fallahalireza\Jalali\Exceptions\InvalidLocaleException;
use JsonException;
use RuntimeException;

/**
 * Registry of built-in locales. Locale data is shared with the Go and Rust ports
 * through spec/data/locales/*.json (single source of truth).
 */
final class Locales
{
    /**
     * @var array<string, string>
     */
    private const array ALIASES = [
        'fa' => 'fa-IR',
        'fa-ir' => 'fa-IR',
        'fa_ir' => 'fa-IR',
        'fa-af' => 'fa-AF',
        'fa_af' => 'fa-AF',
        'en' => 'en',
        'en-us' => 'en',
        'en_us' => 'en',
        'en-gb' => 'en',
        'en_gb' => 'en',
    ];

    /**
     * @var array<string, Locale>
     */
    private static array $cache = [];

    public static function get(Locale|string|null $locale = null): Locale
    {
        if ($locale instanceof Locale) {
            return $locale;
        }

        return self::byCode($locale ?? 'fa-IR');
    }

    public static function byCode(string $code): Locale
    {
        $key = strtolower(str_replace('_', '-', trim($code)));
        $canonical = self::ALIASES[$key] ?? null;

        if ($canonical === null) {
            throw InvalidLocaleException::forCode($code);
        }

        return self::$cache[$canonical] ??= self::load($canonical);
    }

    public static function faIR(): Locale
    {
        return self::byCode('fa-IR');
    }

    public static function faAF(): Locale
    {
        return self::byCode('fa-AF');
    }

    public static function en(): Locale
    {
        return self::byCode('en');
    }

    public static function default(): Locale
    {
        return self::faIR();
    }

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        return ['fa-IR', 'fa-AF', 'en'];
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    private static function load(string $code): Locale
    {
        $path = dirname(__DIR__).'/spec/data/locales/'.$code.'.json';

        if (! is_file($path)) {
            throw new RuntimeException(sprintf('Locale data file is missing: %s', $path));
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException(sprintf('Invalid locale data in %s: %s', $path, $e->getMessage()), 0, $e);
        }

        if (! is_array($data)) {
            throw new RuntimeException(sprintf('Invalid locale data in %s.', $path));
        }

        $relative = $data['relative'] ?? null;

        if (! is_array($relative)) {
            throw new RuntimeException(sprintf('Invalid relative data in %s.', $path));
        }

        $relativeMap = [];

        foreach ($relative as $key => $value) {
            if (is_string($key)) {
                $relativeMap[$key] = $value;
            }
        }

        return new Locale(
            code: self::requireString($data, 'code'),
            label: self::requireString($data, 'label'),
            direction: self::requireString($data, 'direction'),
            months: self::stringList($data['months'] ?? null),
            monthsShort: self::stringList($data['monthsShort'] ?? null),
            weekdays: self::stringList($data['weekdays'] ?? null),
            weekdaysShort: self::stringList($data['weekdaysShort'] ?? null),
            weekdaysNarrow: self::stringList($data['weekdaysNarrow'] ?? null),
            am: self::requireString($data, 'am'),
            pm: self::requireString($data, 'pm'),
            digits: Digits::resolve(self::requireString($data, 'digits')),
            weekStart: Weekday::fromName(self::requireString($data, 'weekStart')),
            relative: $relativeMap,
        );
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private static function requireString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value)) {
            throw new RuntimeException(sprintf('Locale field "%s" must be a string.', $key));
        }

        return $value;
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            throw new RuntimeException('Locale list data must be an array.');
        }

        $result = [];

        foreach ($value as $item) {
            if (! is_string($item)) {
                throw new RuntimeException('Locale list items must be strings.');
            }

            $result[] = $item;
        }

        return $result;
    }
}
