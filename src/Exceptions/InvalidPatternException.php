<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Exceptions;

use InvalidArgumentException;

final class InvalidPatternException extends InvalidArgumentException implements JalaliException
{
    public static function forPattern(string $pattern, string $reason): self
    {
        return new self(sprintf('Invalid date pattern "%s": %s.', $pattern, $reason));
    }
}
