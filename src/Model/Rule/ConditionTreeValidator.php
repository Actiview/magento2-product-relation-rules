<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Rule;

use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\Product;
use Actiview\ProductRelationRules\Model\Rule\Condition\SameAsProduct;
use Magento\Catalog\Model\Product as CatalogProduct;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Exception\LocalizedException;
use Magento\Rule\Model\Condition\AbstractCondition;

/**
 * Checks posted condition trees before a rule loads them.
 */
class ConditionTreeValidator
{
    public const TREES = ['conditions', 'actions'];

    /**
     * Keys a posted condition node may have. Anything else, such as a nested tree, is rejected.
     */
    private const NODE_KEYS = [
        'type',
        'attribute',
        'operator',
        'value',
        'aggregator',
        'is_value_processed',
        'new_child',
    ];

    public function __construct(
        private readonly EavConfig $eavConfig
    ) {
    }

    /**
     * Product conditions post their trees as parameters[conditions] and parameters[actions].
     *
     * @return array<string, array> the posted trees keyed by "conditions" / "actions"
     */
    public function extractTrees(array $post): array
    {
        $trees = [];
        foreach (['parameters', 'rule'] as $root) {
            foreach (self::TREES as $tree) {
                if (isset($post[$root][$tree]) && is_array($post[$root][$tree]) && !isset($trees[$tree])) {
                    $trees[$tree] = $post[$root][$tree];
                }
            }
        }

        return $trees;
    }

    /**
     * Only the condition classes of this module are accepted, and date values are stored as Y-m-d H:i:s.
     * "Same as viewed product" is only accepted for the products to display (actions).
     *
     * @throws LocalizedException
     */
    public function prepare(array $conditions, string $tree): array
    {
        $allowedTypes = [Combine::class, Product::class];
        if ($tree === 'actions') {
            $allowedTypes[] = SameAsProduct::class;
        }

        foreach ($conditions as $id => $condition) {
            if (!is_array($condition)) {
                continue;
            }

            $type = $condition['type'] ?? '';
            if (!in_array($type, $allowedTypes, true)) {
                throw new LocalizedException(__('Invalid condition type.'));
            }

            if (array_diff(array_keys($condition), self::NODE_KEYS) || !$this->hasScalarValues($condition)) {
                throw new LocalizedException(__('Invalid condition.'));
            }

            $attributeCode = $condition['attribute'] ?? '';
            $value = $condition['value'] ?? '';
            if ($type === Product::class && $attributeCode && is_string($value) && $value !== '') {
                $attribute = $this->eavConfig->getAttribute(CatalogProduct::ENTITY, $attributeCode);
                if ($attribute && $attribute->getBackendType() === 'datetime' && strtotime($value) !== false) {
                    $conditions[$id]['value'] = date('Y-m-d H:i:s', strtotime($value));
                }
            }
        }

        return $conditions;
    }

    /**
     * Checks the condition objects a rule loaded: only the classes of this module, with a known attribute,
     * operator and aggregator. Also covers trees that did not come from a posted form.
     *
     * @throws LocalizedException
     */
    public function assertTree(AbstractCondition $condition, string $tree): void
    {
        $isSameAs = $condition instanceof SameAsProduct;
        $allowed = $condition instanceof Combine
            || ($condition instanceof Product && (!$isSameAs || $tree === 'actions'));
        if (!$allowed) {
            throw new LocalizedException(__('Invalid condition type.'));
        }

        if ($condition instanceof Combine) {
            if (!in_array($condition->getAggregator(), ['all', 'any'], true)) {
                throw new LocalizedException(__('Invalid condition.'));
            }
        } elseif (!array_key_exists((string) $condition->getAttribute(), (array) $condition->getAttributeOption())
            || !array_key_exists((string) $condition->getOperator(), (array) $condition->getOperatorOption())
        ) {
            throw new LocalizedException(__('Invalid condition.'));
        }

        foreach ((array) $condition->getConditions() as $child) {
            if (!$child instanceof AbstractCondition) {
                throw new LocalizedException(__('Invalid condition type.'));
            }
            $this->assertTree($child, $tree);
        }
    }

    /**
     * @param array<string, mixed> $condition
     */
    private function hasScalarValues(array $condition): bool
    {
        foreach ($condition as $key => $value) {
            if (is_array($value) && $key === 'value') {
                foreach ($value as $item) {
                    if (!is_scalar($item)) {
                        return false;
                    }
                }
            } elseif (!is_scalar($value) && $value !== null) {
                return false;
            }
        }

        return true;
    }
}
