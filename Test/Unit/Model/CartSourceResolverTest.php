<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Unit\Model;

use Actiview\ProductRelationRules\Model\CartSourceResolver;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;

class CartSourceResolverTest extends TestCase
{
    public function testMostRecentlyAddedVisibleItemIsTheSource(): void
    {
        $items = [
            $this->item(1, 10, '2026-01-01 10:00:00'),
            $this->item(2, 20, '2026-01-02 10:00:00'),
            $this->item(3, 30, '2026-01-02 10:00:00'),
            $this->item(4, 40, '2026-01-03 10:00:00', parentItemId: 1),
        ];

        self::assertSame(30, (new CartSourceResolver())->getSourceProductId($items));
    }

    public function testEmptyCartHasNoSource(): void
    {
        self::assertSame(0, (new CartSourceResolver())->getSourceProductId([]));
    }

    public function testProductIdsIncludeChildItemsOfTheQuote(): void
    {
        $parent = $this->item(1, 10, '2026-01-01 10:00:00');
        $child = $this->item(2, 11, '2026-01-01 10:00:00', parentItemId: 1);
        $quote = $this->createStub(Quote::class);
        $quote->method('getAllItems')->willReturn([$parent, $child]);
        $parent->setQuote($quote);

        $ids = (new CartSourceResolver())->getProductIds([$parent]);
        sort($ids);

        self::assertSame([10, 11], $ids);
    }

    private function item(int $id, int $productId, string $createdAt, ?int $parentItemId = null): Item
    {
        // A real item without its dependencies: the getters read the item data
        $item = (new \ReflectionClass(Item::class))->newInstanceWithoutConstructor();
        $item->setData([
            'id' => $id,
            'product_id' => $productId,
            'parent_item_id' => $parentItemId,
            'created_at' => $createdAt,
        ]);

        return $item;
    }
}
