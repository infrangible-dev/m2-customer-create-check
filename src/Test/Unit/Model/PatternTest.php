<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Test\Unit\Model;

use Infrangible\CustomerCreateCheck\Model\Pattern;
use PHPUnit\Framework\TestCase;

/**
 * Tests the regular expressions of the patterns.
 */
class PatternTest extends TestCase
{
    /**
     * Slashes and tildes need no escaping, escaped ones keep working.
     */
    public function testMatchesSlashesAndTildes(): void
    {
        $pattern = new Pattern();

        $this->assertSame(1, $pattern->match('https?://', 'see https://spam.test'));
        $this->assertSame(1, $pattern->match('https?:\/\/', 'see https://spam.test'));
        $this->assertSame(1, $pattern->match('a~b', 'a~b'));
        $this->assertSame(1, $pattern->match('a\~b', 'a~b'));
        $this->assertSame(1, $pattern->match('a\\\\~b', 'a\~b'));
        $this->assertSame(0, $pattern->match('^[a-z]+$', 'Name'));
    }

    /**
     * Letters of all languages can be matched, and "." also matches line breaks.
     */
    public function testMatchesUtf8AndLineBreaks(): void
    {
        $pattern = new Pattern();

        $this->assertSame(1, $pattern->match('^\p{L}+$', 'Café'));
        $this->assertSame(1, $pattern->match('^.{4}$', 'Café'));
        $this->assertSame(1, $pattern->match('a.b', "a\nb"));
        $this->assertFalse($pattern->match('^\p{L}+$', "Caf\xE9"));
    }

    /**
     * Patterns that are no regular expression are detected.
     */
    public function testDetectsInvalidPatterns(): void
    {
        $pattern = new Pattern();

        $this->assertTrue($pattern->isValid('^[\p{L} .\'-]+$'));
        $this->assertTrue($pattern->isValid('a/b~c'));
        $this->assertFalse($pattern->isValid('(unclosed'));
        $this->assertFalse($pattern->isValid('[a-'));
    }
}
