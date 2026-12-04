<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Test\Unit\Model;

use Infrangible\CustomerCreateCheck\Model\Check;
use Infrangible\CustomerCreateCheck\Model\Pattern;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests checking values against the patterns of the settings.
 */
class CheckTest extends TestCase
{
    /** The preset deny pattern of the names, which rejects web addresses. */
    private const DOMAIN_PATTERN = '(?i)(http:\/\/www\.|https:\/\/www\.|http:\/\/|https:\/\/)?' .
        '[a-z0-9]+([\-\.][a-z0-9]+)*\.[a-z]{2,5}(:[0-9]{1,5})?(\/.*)?';

    /**
     * Returns the check with the given settings of store 1.
     *
     * @param array<string, string> $settings the values by path below infrangible_customercreatecheck
     * @param int $warnings the number of expected warnings
     *
     * @return Check
     */
    private function createCheck(array $settings, int $warnings = 0): Check
    {
        $getSetting = function (string $path, string $scope, int|string|null $storeId) use ($settings): ?string {
            $this->assertSame(ScopeInterface::SCOPE_STORE, $scope);

            $key = substr($path, strlen('infrangible_customercreatecheck/'));

            return $storeId === 1 ? $settings[ $key ] ?? null : null;
        };

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path, string $scope, int|string|null $storeId): bool => $getSetting($path, $scope, $storeId)
                === '1'
        );
        $scopeConfig->method('getValue')->willReturnCallback($getSetting);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->exactly($warnings))->method('warning');

        return new Check($scopeConfig, new Pattern(), $logger);
    }

    /**
     * The preset rejects web addresses in names, other values pass.
     */
    public function testRejectsDeniedValues(): void
    {
        $check = $this->createCheck(
            ['lastname/deny_check' => '1', 'lastname/deny_pattern' => self::DOMAIN_PATTERN]
        );

        $this->assertTrue($check->isAllowed(['firstname' => 'Jane', 'lastname' => 'St. Clair'], 1));
        $this->assertFalse($check->isAllowed(['firstname' => 'Jane', 'lastname' => 'WWW.SPAM.EXAMPLE'], 1));
        $this->assertFalse($check->isAllowed(['firstname' => 'Jane', 'lastname' => 'Visit spam.example'], 1));
        $this->assertFalse($check->isAllowed(['lastname' => 'https://www.spam.example/offer'], 1));
        $this->assertTrue($check->isAllowed(['lastname' => 'https://www.spam.example/offer'], 2));
        $this->assertTrue($check->isAllowed(['lastname' => ''], 1));
    }

    /**
     * With an allow pattern, values need to match it.
     */
    public function testRequiresAllowedValues(): void
    {
        $check = $this->createCheck(
            ['postcode/allow_check' => '1', 'postcode/allow_pattern' => '^\d{5}$', 'city/allow_check' => '0',
             'city/allow_pattern' => '^x$']
        );

        $this->assertTrue($check->isAllowedValue('postcode', '12345', 1));
        $this->assertFalse($check->isAllowedValue('postcode', '1234', 1));
        $this->assertTrue($check->isAllowedValue('city', 'Berlin', 1));
        $this->assertTrue($check->isAllowedValue('email', 'a', 1));
    }

    /**
     * Invalid patterns are logged and ignored instead of rejecting all registrations.
     */
    public function testIgnoresInvalidPatterns(): void
    {
        $check = $this->createCheck(
            ['firstname/allow_check' => '1', 'firstname/allow_pattern' => '(unclosed'],
            1
        );

        $this->assertTrue($check->isAllowedValue('firstname', 'Jane', 1));
    }
}
