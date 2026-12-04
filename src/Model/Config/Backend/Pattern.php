<?php /** @noinspection PhpDeprecationInspection Magento's config value model still requires the registry. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerCreateCheck\Model\Config\Backend;

use Infrangible\CustomerCreateCheck\Model\Pattern as PatternModel;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * Saves a pattern only if it is a valid regular expression.
 */
class Pattern extends Value
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param PatternModel $pattern
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     *
     * @phpstan-param AbstractDb<Value>|null $resourceCollection
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        protected PatternModel $pattern,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * Rejects invalid patterns.
     *
     * @return $this
     * @throws ValidatorException
     */
    public function beforeSave(): self
    {
        $pattern = $this->getData('value');

        if (is_string($pattern) && $pattern !== '' && ! $this->pattern->isValid($pattern)) {
            throw new ValidatorException(
                __('The pattern "%1" is not a valid regular expression.', $pattern)
            );
        }

        parent::beforeSave();

        return $this;
    }
}
