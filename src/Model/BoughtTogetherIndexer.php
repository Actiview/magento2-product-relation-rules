<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model;

use Actiview\ProductRelationRules\Model\ResourceModel\BoughtTogether;
use Magento\Store\Model\StoreManagerInterface;

class BoughtTogetherIndexer
{
    public function __construct(
        private readonly BoughtTogether $boughtTogether,
        private readonly StoreManagerInterface $storeManager,
        private readonly Config $config
    ) {
    }

    /**
     * @return array<int, int> number of product pairs per store ID
     */
    public function rebuild(): array
    {
        $result = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int) $store->getId();
            $result[$storeId] = $this->boughtTogether->rebuild(
                $storeId,
                $this->config->getBoughtTogetherOrderPeriod($storeId),
                $this->config->getBoughtTogetherOrderStatuses($storeId),
                $this->config->getBoughtTogetherMinOrderCount($storeId)
            );
        }

        $this->boughtTogether->deleteExcept(array_keys($result));

        return $result;
    }
}
