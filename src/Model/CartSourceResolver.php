<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Magento\Quote\Model\Quote\Item as QuoteItem;

/**
 * Determines the source product and the excluded products for cart cross-sells.
 */
class CartSourceResolver
{
    /**
     * The most recently added cart item is used as source product.
     *
     * @param QuoteItem[] $cartItems
     */
    public function getSourceProductId(array $cartItems): int
    {
        $latest = null;
        foreach ($cartItems as $item) {
            if (!$item instanceof QuoteItem || $item->getParentItemId()) {
                continue;
            }

            if ($latest === null || $this->compare($item, $latest) > 0) {
                $latest = $item;
            }
        }

        return $latest ? (int) $latest->getProductId() : 0;
    }

    /**
     * Product IDs of everything in the cart, including child items of configurable and bundle products.
     *
     * @param QuoteItem[] $cartItems
     * @return int[]
     */
    public function getProductIds(array $cartItems): array
    {
        $items = [];
        $quotes = [];
        foreach ($cartItems as $item) {
            if (!$item instanceof QuoteItem) {
                continue;
            }
            $items[] = $item;
            $quote = $item->getQuote();
            if ($quote) {
                // Each quote once, the visitor controls the number of cart items
                $quotes[spl_object_id($quote)] = $quote;
            }
        }
        foreach ($quotes as $quote) {
            foreach ($quote->getAllItems() as $quoteItem) {
                $items[] = $quoteItem;
            }
        }

        $ids = [];
        foreach ($items as $item) {
            if ($item->getProductId()) {
                $ids[(int) $item->getProductId()] = (int) $item->getProductId();
            }
        }

        return array_values($ids);
    }

    private function compare(QuoteItem $a, QuoteItem $b): int
    {
        return [(string) $a->getCreatedAt(), (int) $a->getId()] <=> [(string) $b->getCreatedAt(), (int) $b->getId()];
    }
}
