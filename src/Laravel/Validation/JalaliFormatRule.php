<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Laravel\Validation;

use Alirezafallah\Jalali\Exceptions\InvalidPatternException;
use Alirezafallah\Jalali\Exceptions\JalaliException;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\Laravel\JalaliManager;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class JalaliFormatRule implements ValidationRule
{
    public function __construct(
        private readonly string $pattern,
        private readonly ?string $locale = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('jalali::validation.invalid_format', ['format' => $this->pattern]));

            return;
        }

        try {
            JalaliDate::fromFormat($value, $this->pattern, $this->locale ?? $this->manager()->locale());
        } catch (InvalidPatternException $e) {
            throw $e;
        } catch (JalaliException) {
            $fail(__('jalali::validation.invalid_format', ['format' => $this->pattern]));
        }
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager : new JalaliManager;
    }
}
