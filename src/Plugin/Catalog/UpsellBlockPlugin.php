<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Plugin\Catalog;

use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\Source\LinkType;
use Actiview\ProductRelationRules\Plugin\ItemCollectionBuilder;
use Magento\Catalog\Block\Product\ProductList\Upsell;

/**
 * Luma up-sell block. getItems() reads getItemCollection(), so only that method needs a plugin.
 */
class UpsellBlockPlugin
{
    private const CACHE_KEY = 'actiview_product_relation_items';

    public function __construct(
        private readonly RelatedProductsResolver $resolver,
        private readonly ItemCollectionBuilder $collectionBuilder
    ) {
    }

    public function afterGetItemCollection(Upsell $subject, mixed $result): mixed
    {
        if ($subject->hasData(self::CACHE_KEY)) {
            return $subject->getData(self::CACHE_KEY) ?? $result;
        }

        $product = $subject->getProduct();
        $resolved = $product
            ? $this->resolver->resolve(LinkType::UPSELL, (int) $product->getId(), $result ?? [])
            : null;

        $collection = $resolved === null ? null : $this->collectionBuilder->build($resolved);
        $subject->setData(self::CACHE_KEY, $collection);

        return $collection ?? $result;
    }
}
