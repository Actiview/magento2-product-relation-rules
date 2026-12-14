<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Rule\Condition;

use Magento\CatalogWidget\Model\Rule\Condition\Combine as CatalogWidgetCombine;
use Magento\CatalogWidget\Model\Rule\Condition\Product as CatalogWidgetProduct;
use Magento\CatalogWidget\Model\Rule\Condition\ProductFactory;
use Magento\Rule\Model\Condition\Context;

/**
 * Own class name on purpose, see Product.
 */
class Combine extends CatalogWidgetCombine
{
    /**
     * @param ProductFactory $conditionFactory configured in di.xml to create Product conditions of this module
     */
    public function __construct(
        Context $context,
        ProductFactory $conditionFactory,
        private readonly SameAsProductFactory $sameAsProductFactory,
        array $data = [],
        array $excludedAttributes = []
    ) {
        parent::__construct($context, $conditionFactory, $data, $excludedAttributes);
        $this->setType(self::class);
    }

    public function getNewChildSelectOptions()
    {
        $options = $this->replaceTypes(parent::getNewChildSelectOptions());

        // Comparing with the viewed product only makes sense for the products to display
        if ($this->getPrefix() === 'actions') {
            $attributes = [];
            $attributeOptions = $this->sameAsProductFactory->create()->loadAttributeOptions()->getAttributeOption();
            foreach ($attributeOptions as $code => $label) {
                $attributes[] = ['value' => SameAsProduct::class . '|' . $code, 'label' => $label];
            }
            $options[] = ['label' => __('Same as Viewed Product'), 'value' => $attributes];
        }

        return $options;
    }

    /**
     * Point the new child options to the classes of this module.
     */
    private function replaceTypes(array $options): array
    {
        $map = [
            CatalogWidgetCombine::class => self::class,
            CatalogWidgetProduct::class => Product::class,
        ];

        foreach ($options as $key => $option) {
            if (is_array($option['value'] ?? null)) {
                $options[$key]['value'] = $this->replaceTypes($option['value']);
            } elseif (is_string($option['value'] ?? null)) {
                [$type, $attribute] = array_pad(explode('|', $option['value'], 2), 2, null);
                if (isset($map[$type])) {
                    $options[$key]['value'] = $map[$type] . ($attribute !== null ? '|' . $attribute : '');
                }
            }
        }

        return $options;
    }
}
