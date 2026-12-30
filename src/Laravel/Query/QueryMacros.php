<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Laravel\Query;

use Closure;
use Fallahalireza\Jalali\JalaliDate;
use Illuminate\Database\Query\Builder;

/**
 * Query-builder macro closures. Laravel re-binds each closure to the actual query or
 * Eloquent builder instance, so $this is considered an Illuminate query builder here.
 *
 * @mixin Builder
 */
final class QueryMacros
{
    /**
     * @return array<string, Closure>
     */
    public function definitions(): array
    {
        return [
            'whereJalaliDate' => function (string $column, JalaliDate|string $value, string $operator = '='): mixed {
                $date = $value instanceof JalaliDate ? $value : JalaliDate::parse($value);

                return $this->whereDate($column, $operator, $date->toDateString());
            },
            'whereJalaliBetween' => function (string $column, JalaliDate|string $from, JalaliDate|string $to, bool $inclusive = true): mixed {
                $fromDate = $from instanceof JalaliDate ? $from : JalaliDate::parse($from);
                $toDate = $to instanceof JalaliDate ? $to : JalaliDate::parse($to);

                return $this->whereDate($column, '>=', $fromDate->toDateString())
                    ->whereDate($column, $inclusive ? '<=' : '<', $toDate->toDateString());
            },
        ];
    }
}
