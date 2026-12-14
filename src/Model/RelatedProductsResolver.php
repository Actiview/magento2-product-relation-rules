<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Actiview\ProductRelationRules\Model\Product\CandidateLoader;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Applies the matching rules to a native related / upsell / crosssell list.
 */
class RelatedProductsResolver
{
    public function __construct(
        private readonly Config $config,
        private readonly RuleProvider $ruleProvider,
        private readonly CandidateLoader $candidateLoader,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly CustomerGroupContext $customerGroupContext,
        private readonly LoggerInterface $logger
    ) {
    }

    /** @var array<string, array|null> */
    private array $results = [];

    /**
     * Never throws: on any error the native list is kept and the error is logged.
     *
     * @param iterable<\Magento\Catalog\Api\Data\ProductInterface> $nativeItems
     * @param int[] $excludeIds products that may never be shown, e.g. products already in the cart
     * @param int|null $defaultLimit list size for rules with Products Limit 0, null for the configured default
     * @return array<int, \Magento\Catalog\Api\Data\ProductInterface>|null null when no rule changed the list
     */
    public function resolve(
        string $linkType,
        int $sourceProductId,
        iterable $nativeItems,
        array $excludeIds = [],
        ?int $defaultLimit = null
    ): ?array {
        try {
            $native = [];
            foreach ($nativeItems as $item) {
                $native[(int) $item->getId()] = $item;
            }

            // Same list requested twice in one request (e.g. a slider rendered twice) gives the same result
            $key = implode('|', [
                $linkType,
                $sourceProductId,
                implode(',', array_keys($native)),
                implode(',', $excludeIds),
                (string) $defaultLimit,
                $this->customerGroupContext->getCustomerGroupId(),
                $this->storeManager->getStore()->getId(),
            ]);
            if (!array_key_exists($key, $this->results)) {
                $this->results[$key] = $this->doResolve(
                    $linkType,
                    $sourceProductId,
                    $native,
                    $excludeIds,
                    $defaultLimit
                );
            }

            return $this->results[$key];
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf(
                    'Product relation rules failed for %s of product %d: %s',
                    $linkType,
                    $sourceProductId,
                    $e->getMessage()
                ),
                ['exception' => $e]
            );

            return null;
        }
    }

    /**
     * @param array<int, \Magento\Catalog\Api\Data\ProductInterface> $items native items keyed by product ID
     * @param int[] $excludeIds
     * @return array<int, \Magento\Catalog\Api\Data\ProductInterface>|null
     */
    private function doResolve(
        string $linkType,
        int $sourceProductId,
        array $items,
        array $excludeIds,
        ?int $defaultLimit
    ): ?array {
        $storeId = (int) $this->storeManager->getStore()->getId();
        if (!$sourceProductId || !$this->config->isEnabled($storeId)) {
            return null;
        }

        $rules = $this->ruleProvider->getRules(
            $linkType,
            $storeId,
            $this->customerGroupContext->getCustomerGroupId()
        );
        if (!$rules) {
            return null;
        }

        try {
            $source = $this->productRepository->getById($sourceProductId, false, $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
        if (!$source instanceof Product) {
            return null;
        }

        $excludeIds[] = $sourceProductId;
        $defaultLimit = $defaultLimit ?: $this->config->getDefaultLimit($storeId);
        $applied = false;

        foreach ($rules as $rule) {
            try {
                if (!$rule->getConditions()->validate($source)) {
                    continue;
                }
            } catch (\Throwable $e) {
                // A faulty rule only skips itself
                $this->logRuleError($rule, $e);
                continue;
            }

            $limit = $rule->getProductsLimit() ?: $defaultLimit;
            $exclude = $excludeIds;
            $needed = $limit;

            if (!$rule->isReplaceMode()) {
                $exclude = [...$exclude, ...array_keys($items)];
                $needed = $limit - count($items);
                if ($needed <= 0) {
                    // List is already full, but the rule did match
                    if ($rule->isStopRulesProcessing()) {
                        break;
                    }
                    continue;
                }
            }

            try {
                $found = $this->candidateLoader->load($rule, $source, $storeId, $exclude, $needed);
            } catch (\Throwable $e) {
                $this->logRuleError($rule, $e);
                continue;
            }

            // A rule without results never replaces the list and never stops further rules
            if (!$found) {
                continue;
            }

            $items = $rule->isReplaceMode() ? $found : $items + $found;
            $applied = true;

            if ($rule->isStopRulesProcessing()) {
                break;
            }
        }

        return $applied ? $items : null;
    }

    private function logRuleError(Rule $rule, \Throwable $e): void
    {
        $this->logger->error(
            sprintf('Product relation rule %d failed: %s', $rule->getId(), $e->getMessage()),
            ['exception' => $e]
        );
    }
}
