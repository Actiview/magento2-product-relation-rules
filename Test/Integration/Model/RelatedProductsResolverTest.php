<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Integration\Model;

use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\ResourceModel\BoughtTogether;
use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\Product as ProductCondition;
use Actiview\ProductRelationRules\Model\Rule\Condition\SameAsProduct;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Actiview\ProductRelationRules\Model\RuleProvider;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\SelectAttribute;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * No database isolation: the price indexer writes through its own connection, which can not see data inside the
 * isolation transaction. Fixtures revert themselves, rules and orders are removed in tearDown().
 */
#[
    DbIsolation(false),
    DataFixture(
        SelectAttribute::class,
        ['attribute_code' => 'prr_brand', 'options' => ['brand_a', 'brand_b']],
        'brand'
    ),
    DataFixture(
        ProductFixture::class,
        [
            'sku' => 'prr-source',
            'name' => 'Source',
            'prr_brand' => '$brand.brand_a$',
            'category_links' => [['category_id' => 2, 'position' => 0]],
        ],
        'source'
    ),
    DataFixture(
        ProductFixture::class,
        [
            'sku' => 'prr-b',
            'name' => 'B product',
            'prr_brand' => '$brand.brand_a$',
            'category_links' => [['category_id' => 2, 'position' => 0]],
        ],
        'b'
    ),
    DataFixture(
        ProductFixture::class,
        [
            'sku' => 'prr-a',
            'name' => 'A product',
            'prr_brand' => '$brand.brand_a$',
            'category_links' => [['category_id' => 2, 'position' => 0]],
        ],
        'a'
    ),
    DataFixture(
        ProductFixture::class,
        [
            'sku' => 'prr-other',
            'name' => 'Other brand',
            'prr_brand' => '$brand.brand_b$',
            'category_links' => [['category_id' => 2, 'position' => 0]],
        ],
        'other'
    ),
]
class RelatedProductsResolverTest extends TestCase
{
    /**
     * Not typed: the test framework sets test case properties to null after each test.
     *
     * @var ObjectManagerInterface
     */
    private $objectManager;

    /** @var int[] */
    private $ruleIds = [];

    /** @var int[] */
    private $orderIds = [];

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
        $this->reindexFixtureProducts();
    }

    protected function tearDown(): void
    {
        $connection = $this->objectManager->get(ResourceConnection::class)->getConnection();
        if ($this->ruleIds) {
            $connection->delete(
                $connection->getTableName('actiview_product_relation_rule'),
                ['rule_id IN (?)' => $this->ruleIds]
            );
        }
        if ($this->orderIds) {
            $connection->delete($connection->getTableName('sales_order_item'), ['order_id IN (?)' => $this->orderIds]);
            $connection->delete($connection->getTableName('sales_order'), ['entity_id IN (?)' => $this->orderIds]);
        }
        $connection->delete($connection->getTableName(BoughtTogether::TABLE));
    }

    public function testSameAsViewedProductShowsProductsWithTheSameValue(): void
    {
        $this->createRule(
            ['apply_mode' => 'replace', 'sort_order' => 'name'],
            [['type' => SameAsProduct::class, 'attribute' => 'prr_brand', 'operator' => '==']]
        );

        self::assertSame(['prr-a', 'prr-b'], $this->resolveSkus('related', 'source'));
    }

    public function testNotSameAsViewedProductShowsProductsWithAnotherValue(): void
    {
        $this->createRule(
            ['apply_mode' => 'replace', 'sort_order' => 'name'],
            [
                ['type' => SameAsProduct::class, 'attribute' => 'prr_brand', 'operator' => '!='],
                [
                    'type' => ProductCondition::class,
                    'attribute' => 'sku',
                    'operator' => '()',
                    'value' => 'prr-a,prr-b,prr-other',
                ],
            ]
        );

        self::assertSame(['prr-other'], $this->resolveSkus('related', 'source'));
    }

    public function testAddModeKeepsManualProductsAndRespectsTheLimit(): void
    {
        $this->createRule(
            ['apply_mode' => 'append', 'sort_order' => 'name', 'products_limit' => 2],
            [['type' => ProductCondition::class, 'attribute' => 'sku', 'operator' => '()', 'value' => 'prr-a,prr-b']]
        );
        $manual = $this->product('other');

        self::assertSame(['prr-other', 'prr-a'], $this->resolveSkus('related', 'source', [$manual]));
    }

    public function testRuleForAnotherListDoesNothing(): void
    {
        $this->createRule(['link_type' => 'upsell'], []);

        self::assertNull($this->resolver()->resolve('related', (int) $this->product('source')->getId(), []));
    }

    public function testFrequentlyBoughtTogetherUsesTheOrderIndex(): void
    {
        $sourceId = (int) $this->product('source')->getId();
        $this->placeOrder([$sourceId, (int) $this->product('b')->getId()]);
        $this->placeOrder([$sourceId, (int) $this->product('b')->getId()]);
        $this->placeOrder([$sourceId, (int) $this->product('a')->getId()]);

        $pairs = $this->objectManager->get(BoughtTogether::class)->rebuild(1, 0, [], 1);
        // Two product pairs, stored in both directions
        self::assertSame(4, $pairs);

        $this->createRule(
            [
                'link_type' => 'upsell',
                'apply_mode' => 'replace',
                'candidate_source' => 'bought_together',
                'sort_order' => 'bought_count',
            ],
            []
        );

        self::assertSame(['prr-b', 'prr-a'], $this->resolveSkus('upsell', 'source'));
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array<string, string>> $actions
     */
    private function createRule(array $data, array $actions): Rule
    {
        $actionTree = ['1' => ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1']];
        foreach (array_values($actions) as $index => $condition) {
            $actionTree['1--' . ($index + 1)] = $condition;
        }

        $rule = $this->objectManager->get(RuleFactory::class)->create();
        $rule->loadPost($data + [
            'name' => 'Test rule',
            'is_active' => 1,
            'link_type' => 'related',
            'apply_mode' => 'append',
            'candidate_source' => 'conditions',
            'sort_order' => 'random',
            'products_limit' => 10,
            'include_out_of_stock' => 1,
            'stop_rules_processing' => 1,
            'store_ids' => [0],
            'customer_group_ids' => [],
            'conditions' => ['1' => ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1']],
            'actions' => $actionTree,
        ]);
        $this->objectManager->get(RuleResource::class)->save($rule);
        $this->ruleIds[] = (int) $rule->getId();

        return $rule;
    }

    /**
     * @param \Magento\Catalog\Api\Data\ProductInterface[] $native
     * @return string[]|null
     */
    private function resolveSkus(string $linkType, string $source, array $native = []): ?array
    {
        $result = $this->resolver()->resolve($linkType, (int) $this->product($source)->getId(), $native);

        return $result === null ? null : array_values(array_map(fn ($product) => $product->getSku(), $result));
    }

    /**
     * Shops may run the indexers on schedule; the module reads the price, category and stock indexes.
     */
    private function reindexFixtureProducts(): void
    {
        $ids = array_map(
            fn (string $fixture) => (int) $this->product($fixture)->getId(),
            ['source', 'a', 'b', 'other']
        );
        $registry = $this->objectManager->get(IndexerRegistry::class);
        $indexerIds = [
            'cataloginventory_stock',
            'inventory',
            'catalog_product_price',
            'catalog_category_product',
            'catalog_product_category',
        ];
        foreach ($indexerIds as $indexerId) {
            try {
                $registry->get($indexerId)->reindexList($ids);
            } catch (\InvalidArgumentException) {
                // Indexer not available in this installation
            }
        }
    }

    private function resolver(): RelatedProductsResolver
    {
        // New instances: the resolver keeps its results and the rule provider its rules per request, and all tests
        // run in one process
        return $this->objectManager->create(
            RelatedProductsResolver::class,
            ['ruleProvider' => $this->objectManager->create(RuleProvider::class)]
        );
    }

    private function product(string $fixture): \Magento\Catalog\Api\Data\ProductInterface
    {
        $sku = DataFixtureStorageManager::getStorage()->get($fixture)->getSku();

        return $this->objectManager->get(ProductRepositoryInterface::class)->get($sku, false, 1, true);
    }

    /**
     * Minimal order rows, enough for the frequently bought together index.
     *
     * @param int[] $productIds
     */
    private function placeOrder(array $productIds): void
    {
        $connection = $this->objectManager->get(ResourceConnection::class)->getConnection();
        $connection->insert($connection->getTableName('sales_order'), [
            'store_id' => 1,
            'state' => 'complete',
            'status' => 'complete',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $orderId = (int) $connection->lastInsertId();
        $this->orderIds[] = $orderId;

        foreach ($productIds as $productId) {
            $connection->insert($connection->getTableName('sales_order_item'), [
                'order_id' => $orderId,
                'store_id' => 1,
                'product_id' => $productId,
                'product_type' => 'simple',
                'qty_ordered' => 1,
            ]);
        }
    }
}
