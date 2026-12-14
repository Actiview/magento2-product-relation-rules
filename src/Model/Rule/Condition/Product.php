<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Rule\Condition;

use Magento\CatalogWidget\Model\Rule\Condition\Product as CatalogWidgetProduct;

/**
 * Own class name on purpose: other modules (for example search modules) swap the CatalogWidget condition classes
 * in Magento\Rule\Model\ConditionFactory for search engine based versions that do not work with the SQL builder.
 */
class Product extends CatalogWidgetProduct
{
    /**
     * Attributes that can not be used in the SQL filter of the displayed products.
     */
    private const UNSUPPORTED_FRONTEND_INPUTS = ['gallery', 'media_image', 'image'];
    private const UNSUPPORTED_ATTRIBUTES = ['tier_price', 'quantity_and_stock_status', 'media_gallery'];

    public function loadAttributeOptions()
    {
        parent::loadAttributeOptions();

        $options = $this->getAttributeOption();
        foreach (array_keys($options) as $code) {
            if (in_array($code, ['sku', 'category_ids', 'attribute_set_id'], true)) {
                continue;
            }

            $attribute = $this->_productResource->getAttribute($code);
            if (in_array($code, self::UNSUPPORTED_ATTRIBUTES, true)
                || !$attribute
                || in_array($attribute->getFrontendInput(), self::UNSUPPORTED_FRONTEND_INPUTS, true)
            ) {
                unset($options[$code]);
            }
        }
        $this->setAttributeOption($options);

        return $this;
    }
}
