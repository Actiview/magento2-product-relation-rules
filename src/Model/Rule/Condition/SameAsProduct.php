<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Rule\Condition;

use Magento\Catalog\Model\Product as CatalogProduct;
use Magento\Framework\Model\AbstractModel;

/**
 * "<attribute> is (not) same as viewed product", only for the Products to display tree.
 *
 * The value comes from the viewed product, see setSourceProduct(). The condition supplies its own match expression
 * as SQL field (1 when the product shares a value, 0 when not), because the SQL builder can not express
 * "shares no value" for multiselect attributes.
 */
class SameAsProduct extends Product
{
    public const OPERATOR_SAME = '==';
    public const OPERATOR_NOT_SAME = '!=';

    /** @var string[]|null values of the viewed product, null until setSourceProduct() is called */
    private ?array $sourceValues = null;

    public function setSourceProduct(CatalogProduct $product): self
    {
        $value = $product->getData((string) $this->getAttribute());
        $values = is_array($value) ? $value : explode(',', (string) $value);
        $this->sourceValues = array_values(array_unique(array_filter(
            array_map('trim', array_map('strval', $values)),
            static fn (string $value): bool => $value !== ''
        )));

        return $this;
    }

    public function loadAttributeOptions()
    {
        parent::loadAttributeOptions();

        $options = $this->getAttributeOption();
        unset($options['category_ids'], $options['sku']);
        $this->setAttributeOption($options);

        return $this;
    }

    public function loadOperatorOptions()
    {
        $this->setOperatorOption([
            self::OPERATOR_SAME => __('is same as viewed product'),
            self::OPERATOR_NOT_SAME => __('is not same as viewed product'),
        ]);

        return $this;
    }

    public function getOperatorSelectOptions()
    {
        $options = [];
        foreach ($this->getOperatorOption() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * No value input: the value is taken from the viewed product.
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml()
            . $this->getAttributeElementHtml()
            . $this->getOperatorElementHtml()
            . $this->getRemoveLinkHtml();
    }

    public function asString($format = '')
    {
        return (string) $this->getAttributeName() . ' ' . (string) $this->getOperatorName();
    }

    /**
     * An empty string makes the SQL builder use "1 = -1", so no product matches when the viewed product
     * has no value for the attribute.
     */
    public function getMappedSqlField()
    {
        if (!$this->sourceValues) {
            return '';
        }

        $field = parent::getMappedSqlField();
        if ($field === '' || $field === null) {
            return '';
        }

        $connection = $this->_productResource->getConnection();
        $quotedField = $field instanceof \Zend_Db_Expr ? (string) $field : $connection->quoteIdentifier($field);

        if ($this->getAttributeObject()->getFrontendInput() === 'multiselect') {
            $parts = [];
            foreach ($this->sourceValues as $value) {
                $parts[] = $connection->quoteInto('FIND_IN_SET(?, ' . $quotedField . ') > 0', $value);
            }
            $expression = implode(' OR ', $parts);
        } else {
            $expression = $connection->quoteInto($quotedField . ' IN (?)', $this->sourceValues);
        }

        return new \Zend_Db_Expr('(' . $expression . ')');
    }

    public function getOperatorForValidate()
    {
        return '==';
    }

    public function getBindArgumentValue()
    {
        return $this->getOperator() === self::OPERATOR_NOT_SAME ? 0 : 1;
    }

    /**
     * Only used in the Products to display tree, which is applied as SQL and never validated against a product.
     */
    public function validate(AbstractModel $model)
    {
        return true;
    }
}
