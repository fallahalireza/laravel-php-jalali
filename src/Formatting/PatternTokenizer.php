<?php

declare(strict_types=1);

namespace Alirezafallah\Jalali\Formatting;

use Alirezafallah\Jalali\Exceptions\InvalidPatternException;

/**
 * Splits a date pattern into literal chunks and letter runs (tokens).
 */
final class PatternTokenizer
{
    private const string SUPPORTED_TOKEN_REGEX = '/^(?:y|yy|yyyy|M|MM|MMM|MMMM|d|dd|E|EEE|EEEE|H|HH|h|hh|m|mm|s|ss|S|SS|SSS|SSSS|SSSSS|SSSSSS|a|z|Z|X)$/';

    /**
     * @return list<array{type: string, value: string}>
     */
    public static function tokenize(string $pattern): array
    {
        $tokens = [];
        $literal = '';
        $length = strlen($pattern);
        $i = 0;

        while ($i < $length) {
            $char = $pattern[$i];

            if ($char === "'") {
                $i++;
                $closed = false;

                while ($i < $length) {
                    if ($pattern[$i] === "'") {
                        if ($i + 1 < $length && $pattern[$i + 1] === "'") {
                            $literal .= "'";
                            $i += 2;

                            continue;
                        }

                        $closed = true;
                        $i++;

                        break;
                    }

                    $literal .= $pattern[$i];
                    $i++;
                }

                if (! $closed) {
                    throw InvalidPatternException::forPattern($pattern, 'unterminated quoted literal');
                }

                continue;
            }

            if (self::isAsciiLetter($char)) {
                if ($literal !== '') {
                    $tokens[] = ['type' => 'literal', 'value' => $literal];
                    $literal = '';
                }

                $run = '';

                while ($i < $length && self::isAsciiLetter($pattern[$i])) {
                    $run .= $pattern[$i];
                    $i++;
                }

                foreach (self::splitRun($run, $pattern) as $part) {
                    $tokens[] = ['type' => 'token', 'value' => $part];
                }

                continue;
            }

            $literal .= $char;
            $i++;
        }

        if ($literal !== '') {
            $tokens[] = ['type' => 'literal', 'value' => $literal];
        }

        return $tokens;
    }

    public static function assertSupported(string $token, string $pattern): void
    {
        if (preg_match(self::SUPPORTED_TOKEN_REGEX, $token) !== 1) {
            throw InvalidPatternException::forPattern($pattern, sprintf('unsupported token "%s"', $token));
        }
    }

    /**
     * Splits a maximal letter run (such as "yyyyMMddHHmmss" or "ssX") into supported tokens.
     * A run made of a single repeated letter that is not itself a token (e.g. "yyyyy") is rejected.
     *
     * @return list<string>
     */
    private static function splitRun(string $run, string $pattern): array
    {
        if (preg_match(self::SUPPORTED_TOKEN_REGEX, $run) === 1) {
            return [$run];
        }

        if (count(array_unique(str_split($run))) === 1) {
            throw InvalidPatternException::forPattern($pattern, sprintf('unsupported token "%s"', $run));
        }

        /** @var list<string> $parts */
        $parts = [];
        $remaining = $run;

        while ($remaining !== '') {
            $matched = null;

            for ($length = min(strlen($remaining), 6); $length >= 1; $length--) {
                $candidate = substr($remaining, 0, $length);

                if (preg_match(self::SUPPORTED_TOKEN_REGEX, $candidate) === 1) {
                    $matched = $candidate;

                    break;
                }
            }

            if ($matched === null) {
                throw InvalidPatternException::forPattern($pattern, sprintf('unsupported token "%s"', $remaining));
            }

            $parts[] = $matched;
            $remaining = substr($remaining, strlen($matched));
        }

        return $parts;
    }

    public static function isAsciiLetter(string $char): bool
    {
        return ($char >= 'A' && $char <= 'Z') || ($char >= 'a' && $char <= 'z');
    }
}
