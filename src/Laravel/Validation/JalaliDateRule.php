<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Laravel\Validation;

use Alirezafallah\Jalali\Exceptions\JalaliException;
use Alirezafallah\Jalali\JalaliDate;
use Alirezafallah\Jalali\Laravel\JalaliManager;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class JalaliDateRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('jalali::validation.invalid_date'));

            return;
        }

        try {
            JalaliDate::parse($value, locale: $this->manager()->locale());
        } catch (JalaliException) {
            $fail(__('jalali::validation.invalid_date'));
        }
    }

    private function manager(): JalaliManager
    {
        $manager = app(JalaliManager::class);

        return $manager instanceof JalaliManager ? $manager : new JalaliManager;
    }
}
