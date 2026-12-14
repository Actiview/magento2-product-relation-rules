<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Source\ApplyMode;
use Actiview\ProductRelationRules\Model\Source\CandidateSource;
use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\CombineFactory;
use Magento\Framework\Api\AttributeValueFactory;
use Magento\Framework\Api\ExtensionAttributesFactory;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Rule\Model\AbstractModel;

/**
 * Rule with two condition trees:
 *  - conditions: which source products (product page / last added cart product) the rule applies to
 *  - actions:    which products may be shown
 */
class Rule extends AbstractModel
{
    public const CACHE_TAG = 'actiview_product_relation_rule';

    protected $_eventPrefix = 'actiview_product_relation_rule';
    protected $_eventObject = 'rule';
    protected $_cacheTag = self::CACHE_TAG;

    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        TimezoneInterface $localeDate,
        private readonly CombineFactory $combineFactory,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?ExtensionAttributesFactory $extensionFactory = null,
        ?AttributeValueFactory $customAttributeFactory = null,
        ?Json $serializer = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $formFactory,
            $localeDate,
            $resource,
            $resourceCollection,
            $data,
            $extensionFactory,
            $customAttributeFactory,
            $serializer
        );
    }

    protected function _construct(): void
    {
        $this->_init(RuleResource::class);
        $this->setIdFieldName('rule_id');
    }

    public function getConditionsInstance(): Combine
    {
        return $this->combineFactory->create();
    }

    /**
     * Product conditions are used for both trees, so the displayed products can be filtered with the SQL builder
     */
    public function getActionsInstance(): Combine
    {
        return $this->combineFactory->create();
    }

    public function getConditionsFieldSetId(string $formName = ''): string
    {
        return $formName . 'rule_conditions_fieldset_' . $this->getId();
    }

    public function getActionsFieldSetId(string $formName = ''): string
    {
        return $formName . 'rule_actions_fieldset_' . $this->getId();
    }

    public function beforeSave()
    {
        parent::beforeSave();

        foreach (['store_ids', 'customer_group_ids'] as $field) {
            $value = $this->getData($field);
            if (is_array($value)) {
                $this->setData($field, implode(',', array_map('intval', $value)));
            }
        }

        return $this;
    }

    public function getName(): string
    {
        return (string) $this->getData('name');
    }

    public function isActive(): bool
    {
        return (bool) $this->getData('is_active');
    }

    public function getPriority(): int
    {
        return (int) $this->getData('priority');
    }

    public function getLinkType(): string
    {
        return (string) $this->getData('link_type');
    }

    public function isReplaceMode(): bool
    {
        return $this->getData('apply_mode') === ApplyMode::REPLACE;
    }

    public function isBoughtTogether(): bool
    {
        return $this->getData('candidate_source') === CandidateSource::BOUGHT_TOGETHER;
    }

    public function getProductsLimit(): int
    {
        return (int) $this->getData('products_limit');
    }

    public function getSortOrder(): string
    {
        return (string) $this->getData('sort_order');
    }

    public function includeOutOfStock(): bool
    {
        return (bool) $this->getData('include_out_of_stock');
    }

    public function isStopRulesProcessing(): bool
    {
        return (bool) $this->getData('stop_rules_processing');
    }

    /**
     * @return int[]
     */
    public function getStoreIds(): array
    {
        return $this->explodeIds($this->getData('store_ids'));
    }

    /**
     * @return int[]
     */
    public function getCustomerGroupIds(): array
    {
        return $this->explodeIds($this->getData('customer_group_ids'));
    }

    public function appliesToStore(int $storeId): bool
    {
        $storeIds = $this->getStoreIds();

        return in_array(0, $storeIds, true) || in_array($storeId, $storeIds, true);
    }

    /**
     * No customer groups selected means all customer groups
     */
    public function appliesToCustomerGroup(int $customerGroupId): bool
    {
        $customerGroupIds = $this->getCustomerGroupIds();

        return !$customerGroupIds || in_array($customerGroupId, $customerGroupIds, true);
    }

    public function getIdentities(): array
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * @return int[]
     */
    private function explodeIds(mixed $value): array
    {
        if (is_array($value)) {
            return array_map('intval', $value);
        }

        if ($value === null || $value === '') {
            return [];
        }

        return array_map('intval', explode(',', (string) $value));
    }
}
