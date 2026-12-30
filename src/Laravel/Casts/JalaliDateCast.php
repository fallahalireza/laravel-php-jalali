<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Laravel\Casts;

use Alirezafallah\Jalali\GregorianDate;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\Laravel\JalaliManager;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts a database date column to/from a JalaliDate value object.
 *
 * @implements CastsAttributes<JalaliDate|null, mixed>
 */
final class JalaliDateCast implements CastsAttributes, SerializesCastableAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?JalaliDate
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof JalaliDate) {
            return $value;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Unsupported database value of type "%s" for JalaliDateCast.', get_debug_type($value)));
        }

        $manager = $this->manager();

        if ($manager->databaseFormat() === 'jalali') {
            return JalaliDate::parse($value, locale: $manager->locale());
        }

        $datePart = substr($value, 0, 10);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datePart, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('Unsupported Gregorian database date "%s".', $value));
        }

        return GregorianDate::of((int) $matches[1], (int) $matches[2], (int) $matches[3])->toJalali();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $manager = $this->manager();
        $date = $this->toJalaliDate($value, $manager);

        return $manager->databaseFormat() === 'jalali'
            ? $date->toJalaliString()
            : $date->toGregorian()->toDateString();
    }

    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value instanceof JalaliDate ? $value->toJalaliString() : null;
    }

    private function toJalaliDate(mixed $value, JalaliManager $manager): JalaliDate
    {
        if ($value instanceof JalaliDate) {
            return $value;
        }

        if ($value instanceof GregorianDate) {
            return $value->toJalali();
        }

        if ($value instanceof DateTimeInterface) {
            return JalaliDate::fromInstant($value, $manager->timezone());
        }

        if (is_string($value)) {
            return JalaliDate::parse($value, locale: $manager->locale());
        }

        if (is_int($value)) {
            return JalaliDate::fromTimestamp($value, $manager->timezone());
        }

        throw new InvalidArgumentException(sprintf('Unsupported value of type "%s" for JalaliDateCast.', get_debug_type($value)));
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        if (! $manager instanceof JalaliManager) {
            throw new InvalidArgumentException('JalaliManager is not available in the container.');
        }

        return $manager;
    }
}
