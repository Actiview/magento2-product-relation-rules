<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Plugin\Hyva;

use Actiview\ProductRelationRules\Model\CartSourceResolver;
use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\Source\LinkType;

/**
 * Plugin for \Hyva\Theme\ViewModel\ProductList, used by the Hyva product sliders.
 *
 * The subject is not type hinted so the module also compiles without Hyva installed.
 */
class ProductListPlugin
{
    public function __construct(
        private readonly RelatedProductsResolver $resolver,
        private readonly CartSourceResolver $cartSourceResolver
    ) {
    }

    /**
     * getRelatedItems() and getUpsellItems() call getLinkedItems() through the interceptor, so they end up here too.
     * Cross-sells are handled in afterGetCrosssellItems(), which getLinkedItems('crosssell') also calls.
     */
    public function afterGetLinkedItems(object $subject, array $result, string $linkType, mixed ...$items): array
    {
        if ($linkType !== LinkType::RELATED && $linkType !== LinkType::UPSELL) {
            return $result;
        }

        $sourceProductId = $this->extractProductId($items[0] ?? null);

        return $this->resolver->resolve($linkType, $sourceProductId, $result) ?? $result;
    }

    public function afterGetCrosssellItems(object $subject, array $result, mixed ...$cartItems): array
    {
        if (!$cartItems) {
            return $result;
        }

        try {
            $sourceProductId = $this->cartSourceResolver->getSourceProductId($cartItems);
            $excludeIds = $this->cartSourceResolver->getProductIds($cartItems);
            // Rules with Products Limit 0 use the Hyva cross-sell limit
            $defaultLimit = method_exists($subject, 'getConfiguredMaxCrosssellItemCount')
                ? $subject->getConfiguredMaxCrosssellItemCount()
                : null;
        } catch (\Throwable) {
            return $result;
        }

        return $this->resolver->resolve(
            LinkType::CROSSSELL,
            $sourceProductId,
            $result,
            $excludeIds,
            $defaultLimit ? (int) $defaultLimit : null
        ) ?? $result;
    }

    private function extractProductId(mixed $item): int
    {
        if (!is_object($item)) {
            return 0;
        }

        if (method_exists($item, 'getProductId') && $item->getProductId()) {
            return (int) $item->getProductId();
        }

        return method_exists($item, 'getId') ? (int) $item->getId() : 0;
    }
}
