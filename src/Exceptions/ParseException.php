<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Exceptions;

use InvalidArgumentException;
use Throwable;

final class ParseException extends InvalidArgumentException implements JalaliException
{
    public static function forInput(
        string $input,
        string $reason,
        ?string $pattern = null,
        ?Throwable $previous = null,
    ): self {
        $context = $pattern === null
            ? sprintf('input "%s"', $input)
            : sprintf('input "%s" with pattern "%s"', $input, $pattern);

        return new self(sprintf('Unable to parse %s: %s.', $context, $reason), 0, $previous);
    }
}
