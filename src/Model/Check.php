<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Checks the values of a new customer account against the allow and deny patterns of the settings.
 */
class Check
{
    /** The fields with settings: the names of the customer and the fields of the addresses. */
    public const FIELDS = [
        'prefix',
        'firstname',
        'middlename',
        'lastname',
        'suffix',
        'street',
        'postcode',
        'city',
        'company',
        'telephone',
        'fax'
    ];

    /** The path of a setting of a field. */
    public const XML_PATH = 'infrangible_customercreatecheck/%s/%s';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param Pattern $pattern
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected ScopeConfigInterface $scopeConfig,
        protected Pattern $pattern,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Checks whether all values pass the patterns of their field in the store.
     *
     * @param array $values the values by field
     * @param int|string|null $storeId
     *
     * @phpstan-param array<string, string> $values
     *
     * @return bool
     */
    public function isAllowed(array $values, int|string|null $storeId = null): bool
    {
        foreach ($values as $field => $value) {
            if (! $this->isAllowedValue($field, $value, $storeId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks whether the value matches the allow pattern and does not match the deny pattern of the field.
     *
     * Empty values are not checked.
     *
     * @param string $field
     * @param string $value
     * @param int|string|null $storeId
     *
     * @return bool
     */
    public function isAllowedValue(string $field, string $value, int|string|null $storeId = null): bool
    {
        if ($value === '') {
            return true;
        }

        $allowPattern = $this->getPattern($field, 'allow', $storeId);

        // a value that is no valid UTF-8 text does not pass either
        if ($allowPattern !== null && $this->pattern->match($allowPattern, $value) !== 1) {
            return false;
        }

        $denyPattern = $this->getPattern($field, 'deny', $storeId);

        return $denyPattern === null || $this->pattern->match($denyPattern, $value) === 0;
    }

    /**
     * Returns the allow or deny pattern of the field if its check is enabled; invalid patterns are logged and ignored.
     *
     * @param string $field
     * @param string $type allow or deny
     * @param int|string|null $storeId
     *
     * @return string|null
     */
    public function getPattern(string $field, string $type, int|string|null $storeId = null): ?string
    {
        if (! in_array($field, self::FIELDS, true) ||
            ! $this->scopeConfig->isSetFlag(
                sprintf(self::XML_PATH, $field, $type . '_check'),
                ScopeInterface::SCOPE_STORE,
                $storeId
            )) {

            return null;
        }

        $pattern = $this->scopeConfig->getValue(
            sprintf(self::XML_PATH, $field, $type . '_pattern'),
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        if (! is_string($pattern) || $pattern === '') {
            return null;
        }

        if (! $this->pattern->isValid($pattern)) {
            $this->logger->warning(
                sprintf('Customer Create Check: the %s pattern of %s is no valid regular expression', $type, $field)
            );

            return null;
        }

        return $pattern;
    }
}
