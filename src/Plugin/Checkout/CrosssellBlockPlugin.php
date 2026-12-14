<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Plugin\Checkout;

use Actiview\ProductRelationRules\Model\CartSourceResolver;
use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\Source\LinkType;
use Magento\Checkout\Block\Cart\Crosssell;

/**
 * Luma shopping cart cross-sell block.
 */
class CrosssellBlockPlugin
{
    private const CACHE_KEY = 'actiview_product_relation_items';

    public function __construct(
        private readonly RelatedProductsResolver $resolver,
        private readonly CartSourceResolver $cartSourceResolver
    ) {
    }

    public function afterGetItems(Crosssell $subject, mixed $result): mixed
    {
        if ($subject->hasData(self::CACHE_KEY)) {
            return $subject->getData(self::CACHE_KEY) ?? $result;
        }

        $resolved = null;
        try {
            $cartItems = $subject->getQuote()->getAllVisibleItems();
            if ($cartItems) {
                $resolved = $this->resolver->resolve(
                    LinkType::CROSSSELL,
                    $this->cartSourceResolver->getSourceProductId($cartItems),
                    is_iterable($result) ? $result : [],
                    $this->cartSourceResolver->getProductIds($cartItems)
                );
            }
        } catch (\Throwable) {
            $resolved = null;
        }

        $items = $resolved === null ? null : array_values($resolved);
        $subject->setData(self::CACHE_KEY, $items);

        return $items ?? $result;
    }
}
