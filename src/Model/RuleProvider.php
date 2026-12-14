<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule\CollectionFactory;
use Actiview\ProductRelationRules\Model\Rule\ConditionTreeValidator;
use Psr\Log\LoggerInterface;

/**
 * Loads active rules per link type once per request.
 */
class RuleProvider
{
    /** @var array<string, Rule[]> */
    private array $rules = [];

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly ConditionTreeValidator $conditionTreeValidator,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return Rule[] ordered by priority, lowest first
     */
    public function getRules(string $linkType, int $storeId, int $customerGroupId): array
    {
        if (!isset($this->rules[$linkType])) {
            $collection = $this->collectionFactory->create()
                ->addFieldToFilter('is_active', ['eq' => 1])
                ->addFieldToFilter('link_type', $linkType)
                ->setOrder('priority', 'ASC')
                ->setOrder('rule_id', 'ASC');

            /** @var Rule[] $items */
            $items = $collection->getItems();
            $this->rules[$linkType] = array_values(array_filter($items, [$this, 'hasValidConditions']));
        }

        return array_values(array_filter(
            $this->rules[$linkType],
            static fn (Rule $rule): bool => $rule->appliesToStore($storeId)
                && $rule->appliesToCustomerGroup($customerGroupId)
        ));
    }

    /**
     * A rule whose stored conditions contain unknown classes or attributes is skipped, not evaluated.
     */
    private function hasValidConditions(Rule $rule): bool
    {
        try {
            $this->conditionTreeValidator->assertTree($rule->getConditions(), 'conditions');
            $this->conditionTreeValidator->assertTree($rule->getActions(), 'actions');

            return true;
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('Product relation rule %d is skipped: %s', $rule->getId(), $e->getMessage())
            );

            return false;
        }
    }
}
