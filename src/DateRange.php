<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali;

use ArrayIterator;
use Countable;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;

/**
 * Inclusive range of Jalali dates.
 *
 * @implements IteratorAggregate<int, JalaliDate>
 */
final readonly class DateRange implements Countable, IteratorAggregate, JsonSerializable
{
    public function __construct(
        public JalaliDate $start,
        public JalaliDate $end,
    ) {
        if ($end->isBefore($start)) {
            throw new InvalidArgumentException('The end date must not be before the start date.');
        }
    }

    /**
     * @return Generator<int, JalaliDate>
     */
    public function getIterator(): Generator
    {
        for ($date = $this->start; $date->isBeforeOrEqual($this->end); $date = $date->addDays(1)) {
            yield $date;
        }
    }

    public function count(): int
    {
        return max(0, $this->start->diffInDays($this->end) + 1);
    }

    public function contains(JalaliDate $date): bool
    {
        return $date->isBetween($this->start, $this->end);
    }

    /**
     * @return list<JalaliDate>
     */
    public function toArray(): array
    {
        return array_values(iterator_to_array($this->getIterator(), false));
    }

    /**
     * @return ArrayIterator<int, JalaliDate>
     */
    public function getArrayIterator(): ArrayIterator
    {
        return new ArrayIterator($this->toArray());
    }

    /**
     * @return array{start: string, end: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'start' => $this->start->toJalaliString(),
            'end' => $this->end->toJalaliString(),
        ];
    }
}
