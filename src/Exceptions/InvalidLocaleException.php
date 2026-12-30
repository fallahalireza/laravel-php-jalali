<?php

declare(strict_types=1);

namespace Fallahalireza\Jalali\Exceptions;

use InvalidArgumentException;

final class InvalidLocaleException extends InvalidArgumentException implements JalaliException
{
    public static function forCode(string $code): self
    {
        return new self(sprintf('Unknown locale "%s". Supported locales: fa-IR, fa-AF, en.', $code));
    }
}
