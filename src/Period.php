<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali;

use JsonSerializable;
use Stringable;

/**
 * Signed calendar period (years, months, days) with all components sharing the same sign.
 */
final readonly class Period implements JsonSerializable, Stringable
{
    public function __construct(
        public int $years,
        public int $months,
        public int $days,
    ) {}

    public function isZero(): bool
    {
        return $this->years === 0 && $this->months === 0 && $this->days === 0;
    }

    public function isNegative(): bool
    {
        return $this->years < 0 || $this->months < 0 || $this->days < 0;
    }

    public function negate(): self
    {
        return new self(-$this->years, -$this->months, -$this->days);
    }

    public function invert(): self
    {
        return $this->negate();
    }

    public function equals(self $other): bool
    {
        return $this->years === $other->years
            && $this->months === $other->months
            && $this->days === $other->days;
    }

    /**
     * @return array{years: int, months: int, days: int}
     */
    public function toArray(): array
    {
        return ['years' => $this->years, 'months' => $this->months, 'days' => $this->days];
    }

    /**
     * @return array{years: int, months: int, days: int}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function __toString(): string
    {
        return sprintf('%dy %dm %dd', $this->years, $this->months, $this->days);
    }
}
