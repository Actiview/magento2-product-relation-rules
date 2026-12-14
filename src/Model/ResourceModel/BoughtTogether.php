<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Index of products that were ordered together, per store.
 *
 * Only top level order items are used (parent_item_id IS NULL), so a configurable or bundle product
 * is counted as the parent product and not as its children.
 */
class BoughtTogether
{
    public const TABLE = 'actiview_product_relation_bought_together';
    private const MAX_IDS = 500;
    private const INSERT_BATCH_SIZE = 1000;
    private const SOURCE_PRODUCT_CHUNK = 500;
    private const COLUMNS = ['store_id', 'source_product_id', 'product_id', 'order_count'];

    public function __construct(
        private readonly ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Product IDs bought together with any of the source products, most often bought first.
     *
     * @param int[] $sourceProductIds
     * @return int[]
     */
    public function getProductIds(array $sourceProductIds, int $storeId, int $limit = self::MAX_IDS): array
    {
        if (!$sourceProductIds) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::TABLE), ['product_id'])
            ->where('store_id = ?', $storeId)
            ->where('source_product_id IN (?)', $sourceProductIds)
            ->where('product_id NOT IN (?)', $sourceProductIds)
            ->group('product_id')
            ->order(new \Zend_Db_Expr('SUM(order_count) DESC'))
            ->order('product_id ' . Select::SQL_ASC)
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Rebuild the index for one store.
     *
     * @param string[] $orderStatuses empty for all statuses
     * @return int number of product pairs written
     */
    public function rebuild(int $storeId, int $periodDays, array $orderStatuses, int $minOrderCount): int
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);
        $orderTable = $this->resourceConnection->getTableName('sales_order');
        $itemTable = $this->resourceConnection->getTableName('sales_order_item');

        $select = $connection->select()
            ->from(
                ['o' => $orderTable],
                [
                    'store_id' => 'o.store_id',
                    'source_product_id' => 'a.product_id',
                    'product_id' => 'b.product_id',
                    'order_count' => new \Zend_Db_Expr('COUNT(DISTINCT o.entity_id)'),
                ]
            )
            ->join(
                ['a' => $itemTable],
                'a.order_id = o.entity_id AND a.parent_item_id IS NULL AND a.product_id IS NOT NULL',
                []
            )
            ->join(
                ['b' => $itemTable],
                'b.order_id = o.entity_id AND b.parent_item_id IS NULL AND b.product_id IS NOT NULL'
                . ' AND b.product_id <> a.product_id',
                []
            )
            ->where('o.store_id = ?', $storeId)
            ->group(['o.store_id', 'a.product_id', 'b.product_id']);

        if ($periodDays > 0) {
            $select->where('o.created_at >= ?', gmdate('Y-m-d H:i:s', time() - $periodDays * 86400));
        }

        if ($orderStatuses) {
            $select->where('o.status IN (?)', $orderStatuses);
        }

        if ($minOrderCount > 1) {
            $select->having('COUNT(DISTINCT o.entity_id) >= ?', $minOrderCount);
        }

        // A plain SELECT is a non-locking consistent read, so orders can be placed while it runs.
        // INSERT ... SELECT would take shared locks on the sales tables.
        // The pairs are read per range of source product IDs, so memory use stays bounded on large order histories.
        $maxProductId = (int) $connection->fetchOne(
            $connection->select()->from($this->resourceConnection->getTableName('catalog_product_entity'), [
                new \Zend_Db_Expr('MAX(entity_id)'),
            ])
        );

        // Only the index table of this module is locked while it is replaced
        $connection->beginTransaction();
        try {
            $connection->delete($table, ['store_id = ?' => $storeId]);
            for ($from = 0; $from <= $maxProductId; $from += self::SOURCE_PRODUCT_CHUNK) {
                $chunk = clone $select;
                $chunk->where('a.product_id >= ?', $from)
                    ->where('a.product_id < ?', $from + self::SOURCE_PRODUCT_CHUNK);
                $rows = $connection->fetchAll($chunk, [], \PDO::FETCH_NUM);
                foreach (array_chunk($rows, self::INSERT_BATCH_SIZE) as $batch) {
                    $connection->insertArray($table, self::COLUMNS, $batch);
                }
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }

        return (int) $connection->fetchOne(
            $connection->select()
                ->from($table, [new \Zend_Db_Expr('COUNT(*)')])
                ->where('store_id = ?', $storeId)
        );
    }

    /**
     * Remove index rows of stores that no longer exist or are not rebuilt.
     *
     * @param int[] $storeIds
     */
    public function deleteExcept(array $storeIds): void
    {
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);
        $connection->delete($table, $storeIds ? ['store_id NOT IN (?)' => $storeIds] : []);
    }
}
