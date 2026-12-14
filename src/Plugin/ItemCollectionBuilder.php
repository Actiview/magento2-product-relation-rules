<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Plugin;

use Magento\Framework\Data\Collection;
use Magento\Framework\Data\CollectionFactory;

/**
 * Luma templates call getSize() and iterate the related / up-sell items, so they need a collection.
 */
class ItemCollectionBuilder
{
    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * @param iterable<\Magento\Framework\DataObject|\Magento\Catalog\Api\Data\ProductInterface> $items
     */
    public function build(iterable $items): Collection
    {
        $collection = $this->collectionFactory->create();
        foreach ($items as $item) {
            $collection->addItem($item);
        }

        return $collection;
    }
}
