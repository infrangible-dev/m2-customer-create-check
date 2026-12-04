<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Model;

/**
 * A pattern of the settings: a regular expression without delimiters, matched in UTF-8 and with "." also matching line
 * breaks.
 */
class Pattern
{
    /**
     * Returns the regular expression of the pattern with delimiters and modifiers; slashes need no escaping.
     *
     * @param string $pattern
     *
     * @return string
     */
    public function toRegex(string $pattern): string
    {
        // a tilde after an even number of backslashes would end the regular expression
        $escapedPattern = preg_replace('/(?<!\\\\)((?:\\\\\\\\)*)~/', '$1\\~', $pattern) ?? $pattern;

        return sprintf('~%s~su', $escapedPattern);
    }

    /**
     * Checks whether the pattern is a valid regular expression.
     *
     * @param string $pattern
     *
     * @return bool
     */
    public function isValid(string $pattern): bool
    {
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- an invalid pattern is reported by the result
        return @preg_match($this->toRegex($pattern), '') !== false;
    }

    /**
     * Returns 1 if the value matches the valid pattern, 0 if not and false if the value is no valid UTF-8 text.
     *
     * @param string $pattern
     * @param string $value
     *
     * @return int|false
     */
    public function match(string $pattern, string $value): int|false
    {
        return preg_match($this->toRegex($pattern), $value);
    }
}
