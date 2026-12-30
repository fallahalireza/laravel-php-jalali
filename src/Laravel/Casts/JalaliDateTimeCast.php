<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Casts;

use DateTimeImmutable;
use DateTimeInterface;
use Fallahalireza\Jalali\JalaliDate;
use Fallahalireza\Jalali\JalaliDateTime;
use Fallahalireza\Jalali\Laravel\JalaliManager;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Casts a database datetime column to/from a JalaliDateTime value object.
 *
 * Gregorian storage is interpreted and written in the configured jalali.timezone.
 *
 * @implements CastsAttributes<JalaliDateTime|null, mixed>
 */
final class JalaliDateTimeCast implements CastsAttributes, SerializesCastableAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?JalaliDateTime
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof JalaliDateTime) {
            return $value;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException(sprintf('Unsupported database value of type "%s" for JalaliDateTimeCast.', get_debug_type($value)));
        }

        $manager = $this->manager();

        if ($manager->databaseFormat() === 'jalali') {
            return JalaliDateTime::parse(
                $value,
                format: 'yyyy-MM-dd HH:mm:ss',
                locale: $manager->locale(),
                timezone: $manager->timezone(),
            );
        }

        return JalaliDateTime::fromDateTime(new DateTimeImmutable($value, $manager->timezone()));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $manager = $this->manager();
        $dateTime = $this->toJalaliDateTime($value, $manager)->withTimezone($manager->timezone());

        if ($manager->databaseFormat() === 'jalali') {
            return $dateTime->format('yyyy-MM-dd HH:mm:ss', locale: 'en');
        }

        return $dateTime->toDateTimeImmutable()->format('Y-m-d H:i:s');
    }

    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value instanceof JalaliDateTime ? $value->toJalaliString() : null;
    }

    private function toJalaliDateTime(mixed $value, JalaliManager $manager): JalaliDateTime
    {
        if ($value instanceof JalaliDateTime) {
            return $value;
        }

        if ($value instanceof JalaliDate) {
            return JalaliDateTime::fromDate($value, timezone: $manager->timezone());
        }

        if ($value instanceof DateTimeInterface) {
            return JalaliDateTime::fromDateTime($value);
        }

        if (is_string($value)) {
            return JalaliDateTime::parse($value, locale: $manager->locale(), timezone: $manager->timezone());
        }

        if (is_int($value)) {
            return JalaliDateTime::fromTimestamp($value, $manager->timezone());
        }

        throw new InvalidArgumentException(sprintf('Unsupported value of type "%s" for JalaliDateTimeCast.', get_debug_type($value)));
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
