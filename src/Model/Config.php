<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH_ENABLED = 'actiview_product_relation/general/enabled';
    private const XML_PATH_DEFAULT_LIMIT = 'actiview_product_relation/general/default_limit';
    private const XML_PATH_BOUGHT_ORDER_PERIOD = 'actiview_product_relation/bought_together/order_period';
    private const XML_PATH_BOUGHT_ORDER_STATUSES = 'actiview_product_relation/bought_together/order_statuses';
    private const XML_PATH_BOUGHT_MIN_ORDER_COUNT = 'actiview_product_relation/bought_together/min_order_count';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(int|string|null $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getDefaultLimit(int|string|null $storeId = null): int
    {
        return max(1, (int) $this->getValue(self::XML_PATH_DEFAULT_LIMIT, $storeId));
    }

    public function getBoughtTogetherOrderPeriod(int|string|null $storeId = null): int
    {
        return max(0, (int) $this->getValue(self::XML_PATH_BOUGHT_ORDER_PERIOD, $storeId));
    }

    /**
     * @return string[]
     */
    public function getBoughtTogetherOrderStatuses(int|string|null $storeId = null): array
    {
        $value = $this->getValue(self::XML_PATH_BOUGHT_ORDER_STATUSES, $storeId);

        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $status): bool => $status !== ''
        ));
    }

    public function getBoughtTogetherMinOrderCount(int|string|null $storeId = null): int
    {
        return max(1, (int) $this->getValue(self::XML_PATH_BOUGHT_MIN_ORDER_COUNT, $storeId));
    }

    private function getValue(string $path, int|string|null $storeId): string
    {
        return (string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
