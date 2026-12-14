<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Product;

use Actiview\ProductRelationRules\Model\ResourceModel\BoughtTogether;
use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\Source\SortOrder;
use Magento\Catalog\Model\Config as CatalogConfig;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Model\ResourceModel\Stock\Status as StockStatusResource;
use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\SameAsProduct;
use Magento\Framework\DB\Select;
use Magento\Review\Model\Review;
use Magento\Review\Model\ResourceModel\Review\Summary as ReviewSummary;
use Magento\Rule\Model\Condition\AbstractCondition;
use Magento\Rule\Model\Condition\Sql\Builder as SqlBuilder;

/**
 * Loads the products a rule wants to show.
 */
class CandidateLoader
{
    /**
     * Up to this many candidates the IDs are fetched and shuffled in PHP, above it the database samples them.
     */
    private const SHUFFLE_IN_PHP_MAX = 2000;

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly Visibility $visibility,
        private readonly CatalogConfig $catalogConfig,
        private readonly StockStatusResource $stockStatusResource,
        private readonly StockConfigurationInterface $stockConfiguration,
        private readonly SqlBuilder $sqlBuilder,
        private readonly BoughtTogether $boughtTogether,
        private readonly ReviewSummary $reviewSummary
    ) {
    }

    /**
     * @param int[] $excludeIds
     * @return array<int, Product> keyed by product ID, in display order
     */
    public function load(Rule $rule, Product $source, int $storeId, array $excludeIds, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        $boughtIds = [];
        if ($rule->isBoughtTogether()) {
            $boughtIds = $this->boughtTogether->getProductIds($this->getSourceIds($source), $storeId);
            $boughtIds = array_values(array_diff($boughtIds, $excludeIds));
            if (!$boughtIds) {
                return [];
            }
        }

        $collection = $this->createCollection($rule, $source, $storeId, $excludeIds);
        if ($boughtIds) {
            $collection->addIdFilter($boughtIds);
        }

        $sortOrder = $rule->getSortOrder();
        $orderedIds = null;
        switch ($sortOrder) {
            case SortOrder::NAME:
                $collection->addAttributeToSort('name', Select::SQL_ASC);
                break;
            case SortOrder::PRICE_ASC:
                $collection->addAttributeToSort('price', Select::SQL_ASC);
                break;
            case SortOrder::PRICE_DESC:
                $collection->addAttributeToSort('price', Select::SQL_DESC);
                break;
            case SortOrder::NEWEST:
                $collection->addAttributeToSort('created_at', Select::SQL_DESC);
                break;
            case SortOrder::BOUGHT_COUNT:
                if ($boughtIds) {
                    $matchingIds = array_flip(array_map('intval', $collection->getAllIds()));
                    $orderedIds = array_values(array_filter(
                        $boughtIds,
                        static fn (int $id): bool => isset($matchingIds[$id])
                    ));
                    break;
                }
                // no bought together data to sort on, fall through to random
            case SortOrder::RANDOM:
            default:
                $orderedIds = $this->getRandomIds($collection, $limit);
        }

        if ($orderedIds !== null) {
            $orderedIds = array_slice($orderedIds, 0, $limit);
            if (!$orderedIds) {
                return [];
            }
            $collection->addIdFilter($orderedIds);
        } else {
            $collection->addAttributeToSort('entity_id', Select::SQL_ASC);
        }

        $collection->setPageSize($limit)->setCurPage(1);
        $this->reviewSummary->appendSummaryFieldsToCollection($collection, $storeId, Review::ENTITY_PRODUCT_CODE);

        $products = [];
        /** @var Product $product */
        foreach ($collection as $product) {
            $product->setDoNotUseCategoryId(true);
            $products[(int) $product->getId()] = $product;
        }

        if ($orderedIds === null) {
            return $products;
        }

        $sorted = [];
        foreach ($orderedIds as $id) {
            if (isset($products[$id])) {
                $sorted[$id] = $products[$id];
            }
        }

        return $sorted;
    }

    /**
     * @param int[] $excludeIds
     */
    private function createCollection(Rule $rule, Product $source, int $storeId, array $excludeIds): Collection
    {
        $collection = $this->collectionFactory->create();
        $collection->setStoreId($storeId)
            ->addStoreFilter($storeId)
            ->addAttributeToFilter('status', ['eq' => Status::STATUS_ENABLED])
            ->setVisibility($this->visibility->getVisibleInCatalogIds())
            ->addAttributeToSelect($this->catalogConfig->getProductAttributes())
            ->addAttributeToSelect('required_options')
            ->addTaxPercents()
            ->addUrlRewrite();

        // With "Display Out of Stock Products" set to No, Magento removes out of stock products from the price index,
        // so joining it would hide them. Their prices are then calculated from the product attributes.
        if ($rule->includeOutOfStock() && !$this->stockConfiguration->isShowOutOfStock($storeId)) {
            $collection->addAttributeToSelect(['price', 'special_price', 'special_from_date', 'special_to_date']);
        } else {
            $collection->addMinimalPrice()->addFinalPrice();
        }

        if ($excludeIds) {
            $collection->addIdFilter(array_values(array_unique($excludeIds)), true);
        }

        // The rule decides about stock, not "Display Out of Stock Products". The flag stops the frontend plugin
        // AddStockStatusToCollection from adding that config based filter on load: getAllIds() does not load,
        // so IDs picked for random sorting would otherwise include products the load drops.
        $this->stockStatusResource->addStockDataToCollection($collection, !$rule->includeOutOfStock());
        $collection->setFlag('has_stock_status_filter', true);

        /** @var Combine $actions getActions() returns the product condition combine, see Rule::getActionsInstance() */
        $actions = $rule->getActions();
        if ($actions->getConditions()) {
            $this->applySourceProduct($actions, $source);
            $actions->collectValidatedAttributes($collection);
            $this->sqlBuilder->attachConditionToCollection($collection, $actions);
            // The SQL builder orders by FIELD(sku) for "SKU is one of", which would override the rule's sorting
            $collection->getSelect()->reset(Select::ORDER);
        }

        return $collection;
    }

    /**
     * Random product IDs of the collection, at most $limit.
     *
     * @return int[]
     */
    private function getRandomIds(Collection $collection, int $limit): array
    {
        $ids = array_values(array_unique(array_map('intval', $collection->getAllIds(self::SHUFFLE_IN_PHP_MAX + 1))));
        if (count($ids) <= self::SHUFFLE_IN_PHP_MAX) {
            // Shuffle in PHP instead of ORDER BY RAND(), the ID list is cheap to fetch
            shuffle($ids);

            return $ids;
        }

        // Large candidate sets: let the database pick, so only $limit IDs are transferred
        $select = $collection->getAllIdsSql()
            ->order(new \Zend_Db_Expr('RAND()'))
            ->limit($limit);

        return array_values(array_unique(array_map('intval', $collection->getConnection()->fetchCol($select))));
    }

    /**
     * "Same as viewed product" conditions take their value from the source product.
     */
    private function applySourceProduct(AbstractCondition $condition, Product $source): void
    {
        if ($condition instanceof SameAsProduct) {
            $condition->setSourceProduct($source);
        }

        foreach ((array) $condition->getConditions() as $child) {
            if ($child instanceof AbstractCondition) {
                $this->applySourceProduct($child, $source);
            }
        }
    }

    /**
     * A grouped product is ordered as its associated simple products.
     *
     * @return int[]
     */
    private function getSourceIds(Product $source): array
    {
        $ids = [(int) $source->getId()];

        $typeInstance = $source->getTypeInstance();
        if ($source->getTypeId() === 'grouped' && method_exists($typeInstance, 'getAssociatedProductIds')) {
            foreach ($typeInstance->getAssociatedProductIds($source) as $id) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
