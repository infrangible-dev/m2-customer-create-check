<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Test\Unit\Plugin\Customer\Api;

use Infrangible\CustomerCreateCheck\Model\Check;
use Infrangible\CustomerCreateCheck\Model\Pattern;
use Infrangible\CustomerCreateCheck\Plugin\Customer\Api\AccountManagement;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Tests checking new customer accounts.
 */
class AccountManagementTest extends TestCase
{
    /**
     * Returns the plugin with a deny pattern "spam" for the last name and the city.
     *
     * @param array<string, mixed>|null $delegatedData the data of an order in the session
     * @param bool $checkDelegatedAddresses
     *
     * @return AccountManagement
     */
    private function createPlugin(?array $delegatedData = null, bool $checkDelegatedAddresses = true): AccountManagement
    {
        $settings = [
            'infrangible_customercreatecheck/lastname/deny_check'   => '1',
            'infrangible_customercreatecheck/lastname/deny_pattern' => 'spam',
            'infrangible_customercreatecheck/city/deny_check'       => '1',
            'infrangible_customercreatecheck/city/deny_pattern'     => 'spam'
        ];

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path): bool => ($settings[ $path ] ?? null) === '1'
        );
        $scopeConfig->method('getValue')->willReturnCallback(
            fn(string $path): ?string => $settings[ $path ] ?? null
        );

        $session = $this->createStub(Session::class);
        $session->method('getData')->willReturnCallback(
            fn(string $key): ?array => $key === AccountManagement::SESSION_DELEGATED_DATA ? $delegatedData : null
        );

        return new AccountManagement(
            new Check($scopeConfig, new Pattern(), $this->createStub(LoggerInterface::class)),
            $session,
            $checkDelegatedAddresses
        );
    }

    /**
     * Returns a customer with the given last name and an address in the given city.
     *
     * @param string $lastname
     * @param string $city
     *
     * @return CustomerInterface
     */
    private function createCustomer(string $lastname, string $city = 'Berlin'): CustomerInterface
    {
        $address = $this->createStub(AddressInterface::class);
        $address->method('getLastname')->willReturn('Doe');
        $address->method('getCity')->willReturn($city);
        $address->method('getStreet')->willReturn(['Main St 1', 'Floor 2']);

        $customer = $this->createStub(CustomerInterface::class);
        $customer->method('getFirstname')->willReturn('Jane');
        $customer->method('getLastname')->willReturn($lastname);
        $customer->method('getStoreId')->willReturn(1);
        $customer->method('getAddresses')->willReturn([$address]);

        return $customer;
    }

    /**
     * Customers that pass the patterns are created.
     *
     * @throws LocalizedException
     */
    public function testAcceptsValidCustomers(): void
    {
        $plugin = $this->createPlugin(['addresses' => [['city' => 'Hamburg', 'street' => ['Harbour Rd 2']]]]);
        $subject = $this->createStub(AccountManagementInterface::class);

        $plugin->beforeCreateAccount($subject, $this->createCustomer('Doe'));
        $plugin->beforeCreateAccountWithPasswordHash($subject, $this->createCustomer('Doe'));

        $this->addToAssertionCount(2);
    }

    /**
     * A denied name of the customer rejects the account.
     *
     * @throws LocalizedException
     */
    public function testRejectsDeniedNames(): void
    {
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('We can\'t save the customer.');

        $this->createPlugin()->beforeCreateAccount(
            $this->createStub(AccountManagementInterface::class),
            $this->createCustomer('Buy spam now')
        );
    }

    /**
     * A denied value in an address of the registration form rejects the account.
     *
     * @throws LocalizedException
     */
    public function testRejectsDeniedAddresses(): void
    {
        $this->expectException(LocalizedException::class);

        $this->createPlugin()->beforeCreateAccountWithPasswordHash(
            $this->createStub(AccountManagementInterface::class),
            $this->createCustomer('Doe', 'spam city')
        );
    }

    /**
     * The addresses of an order in the session are checked in the storefront only.
     *
     * @throws LocalizedException
     */
    public function testChecksDelegatedAddressesInTheStorefront(): void
    {
        $delegatedData = ['addresses' => [['city' => 'Hamburg'], ['city' => 'spam town', 'unknown' => 'x']]];

        $this->assertSame(
            [['city' => 'Hamburg'], ['city' => 'spam town']],
            $this->createPlugin($delegatedData)->getDelegatedAddresses()
        );
        $this->assertSame([], $this->createPlugin($delegatedData, false)->getDelegatedAddresses());
        $this->assertSame([], $this->createPlugin(['addresses' => 'invalid'])->getDelegatedAddresses());

        $this->createPlugin($delegatedData, false)->checkCustomer($this->createCustomer('Doe'));

        $this->expectException(LocalizedException::class);

        $this->createPlugin($delegatedData)->checkCustomer($this->createCustomer('Doe'));
    }
}
