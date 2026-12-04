<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Plugin\Customer\Api;

use Infrangible\CustomerCreateCheck\Model\Check;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\AddressInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\LocalizedException;

/**
 * Rejects new customer accounts whose names or addresses do not pass the patterns of the settings.
 *
 * In the storefront, the addresses of an order that the customer creates the account for are checked as well. Magento
 * keeps them in the session until the account is saved.
 */
class AccountManagement
{
    /** The session key of the data of an account that is created for an order. */
    public const SESSION_DELEGATED_DATA = 'delegated_new_customer_data';

    /** The fields of the customer with settings; the addresses have all fields. */
    public const CUSTOMER_FIELDS = ['prefix', 'firstname', 'middlename', 'lastname', 'suffix'];

    /**
     * @param Check $check
     * @param Session $session
     * @param bool $checkDelegatedAddresses whether to check the addresses of an order in the session
     */
    public function __construct(
        protected Check $check,
        protected Session $session,
        protected bool $checkDelegatedAddresses = false
    ) {
    }

    /**
     * Checks the customer before the account is created.
     *
     * @param AccountManagementInterface $subject
     * @param CustomerInterface $customer
     *
     * @return void
     * @throws LocalizedException
     *
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeCreateAccount(AccountManagementInterface $subject, CustomerInterface $customer): void
    {
        $this->checkCustomer($customer);
    }

    /**
     * Checks the customer before the account is created with a password hash.
     *
     * @param AccountManagementInterface $subject
     * @param CustomerInterface $customer
     *
     * @return void
     * @throws LocalizedException
     *
     * @noinspection PhpUnusedParameterInspection
     */
    public function beforeCreateAccountWithPasswordHash(
        AccountManagementInterface $subject,
        CustomerInterface $customer
    ): void {
        $this->checkCustomer($customer);
    }

    /**
     * Throws an exception if the names of the customer or one of the addresses do not pass the patterns.
     *
     * @param CustomerInterface $customer
     *
     * @return void
     * @throws LocalizedException
     */
    public function checkCustomer(CustomerInterface $customer): void
    {
        $storeId = $customer->getStoreId();

        $valueLists = [
            [
                'prefix'     => $customer->getPrefix(),
                'firstname'  => $customer->getFirstname(),
                'middlename' => $customer->getMiddlename(),
                'lastname'   => $customer->getLastname(),
                'suffix'     => $customer->getSuffix()
            ]
        ];

        foreach ($customer->getAddresses() ?? [] as $address) {
            $valueLists[] = $this->getAddressValues($address);
        }

        foreach ($this->getDelegatedAddresses() as $address) {
            $valueLists[] = $address;
        }

        foreach ($valueLists as $values) {
            if (! $this->check->isAllowed(array_map($this->text(...), $values), $storeId)) {
                throw new LocalizedException(__('We can\'t save the customer.'));
            }
        }
    }

    /**
     * Returns the values of the address fields.
     *
     * @param AddressInterface $address
     *
     * @return array<string, mixed>
     */
    public function getAddressValues(AddressInterface $address): array
    {
        return [
            'prefix'     => $address->getPrefix(),
            'firstname'  => $address->getFirstname(),
            'middlename' => $address->getMiddlename(),
            'lastname'   => $address->getLastname(),
            'suffix'     => $address->getSuffix(),
            'street'     => $address->getStreet(),
            'postcode'   => $address->getPostcode(),
            'city'       => $address->getCity(),
            'company'    => $address->getCompany(),
            'telephone'  => $address->getTelephone(),
            'fax'        => $address->getFax()
        ];
    }

    /**
     * Returns the values of the addresses of an order that the account is created for.
     *
     * The data stays in the session, where Magento takes it from when it saves the account.
     *
     * @return list<array<string, mixed>>
     */
    public function getDelegatedAddresses(): array
    {
        if (! $this->checkDelegatedAddresses) {
            return [];
        }

        $delegatedData = $this->session->getData(self::SESSION_DELEGATED_DATA);

        if (! is_array($delegatedData) || ! is_array($delegatedData[ 'addresses' ] ?? null)) {
            return [];
        }

        $addresses = [];

        foreach ($delegatedData[ 'addresses' ] as $address) {
            if (is_array($address)) {
                $addresses[] = array_intersect_key($address, array_flip(Check::FIELDS));
            }
        }

        return $addresses;
    }

    /**
     * Returns the text of a value; the lines of a street are separated by a space.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function text(mixed $value): string
    {
        if (is_array($value)) {
            return implode(' ', array_map($this->text(...), $value));
        }

        return is_scalar($value) ? trim((string)$value) : '';
    }
}
