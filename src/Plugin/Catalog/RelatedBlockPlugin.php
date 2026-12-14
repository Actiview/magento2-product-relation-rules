<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Plugin\Catalog;

use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\Source\LinkType;
use Actiview\ProductRelationRules\Plugin\ItemCollectionBuilder;
use Magento\Catalog\Block\Product\ProductList\Related;

/**
 * Luma related products block.
 */
class RelatedBlockPlugin
{
    private const CACHE_KEY = 'actiview_product_relation_items';

    public function __construct(
        private readonly RelatedProductsResolver $resolver,
        private readonly ItemCollectionBuilder $collectionBuilder
    ) {
    }

    public function afterGetItems(Related $subject, mixed $result): mixed
    {
        if ($subject->hasData(self::CACHE_KEY)) {
            return $subject->getData(self::CACHE_KEY) ?? $result;
        }

        $product = $subject->getProduct();
        $resolved = $product
            ? $this->resolver->resolve(LinkType::RELATED, (int) $product->getId(), $result ?? [])
            : null;

        $collection = $resolved === null ? null : $this->collectionBuilder->build($resolved);
        $subject->setData(self::CACHE_KEY, $collection);

        return $collection ?? $result;
    }
}
