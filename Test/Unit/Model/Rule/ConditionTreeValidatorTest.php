<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Unit\Model\Rule;

use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\Product;
use Actiview\ProductRelationRules\Model\Rule\Condition\SameAsProduct;
use Actiview\ProductRelationRules\Model\Rule\ConditionTreeValidator;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

class ConditionTreeValidatorTest extends TestCase
{
    private ConditionTreeValidator $validator;

    protected function setUp(): void
    {
        $dateAttribute = $this->createStub(AbstractAttribute::class);
        $dateAttribute->method('getBackendType')->willReturn('datetime');
        $textAttribute = $this->createStub(AbstractAttribute::class);
        $textAttribute->method('getBackendType')->willReturn('varchar');

        $eavConfig = $this->createStub(EavConfig::class);
        $eavConfig->method('getAttribute')
            ->willReturnCallback(
                fn ($entity, string $code) => $code === 'news_from_date' ? $dateAttribute : $textAttribute
            );

        $this->validator = new ConditionTreeValidator($eavConfig);
    }

    public function testExtractsTreesPostedAsParameters(): void
    {
        $trees = $this->validator->extractTrees([
            'name' => 'Rule',
            'parameters' => ['conditions' => ['1' => []], 'actions' => ['1' => []]],
        ]);

        self::assertSame(['conditions', 'actions'], array_keys($trees));
    }

    public function testModuleConditionsAreAccepted(): void
    {
        $tree = [
            '1' => ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1'],
            '1--1' => ['type' => Product::class, 'attribute' => 'sku', 'operator' => '==', 'value' => 'ABC'],
        ];

        self::assertSame($tree, $this->validator->prepare($tree, 'conditions'));
    }

    public function testForeignConditionClassIsRejected(): void
    {
        $this->expectException(LocalizedException::class);

        $this->validator->prepare(['1' => ['type' => \stdClass::class]], 'actions');
    }

    public function testSameAsViewedProductIsOnlyAcceptedForProductsToShow(): void
    {
        $tree = ['1--1' => ['type' => SameAsProduct::class, 'attribute' => 'color', 'operator' => '==']];

        self::assertSame($tree, $this->validator->prepare($tree, 'actions'));

        $this->expectException(LocalizedException::class);
        $this->validator->prepare($tree, 'conditions');
    }

    public function testDateValuesAreNormalised(): void
    {
        $result = $this->validator->prepare(
            [
                '1--1' => [
                    'type' => Product::class,
                    'attribute' => 'news_from_date',
                    'operator' => '>=',
                    'value' => '1/31/2026',
                ],
            ],
            'actions'
        );

        self::assertSame('2026-01-31 00:00:00', $result['1--1']['value']);
    }

    public function testNestedTreeInsideANodeIsRejected(): void
    {
        $this->expectException(LocalizedException::class);

        $this->validator->prepare([
            '1' => [
                'type' => Combine::class,
                'aggregator' => 'all',
                'value' => '1',
                'actions' => ['x' => ['type' => \stdClass::class]],
            ],
        ], 'actions');
    }

    public function testNonScalarValueIsRejected(): void
    {
        $this->expectException(LocalizedException::class);

        $this->validator->prepare(
            ['1--1' => ['type' => Product::class, 'attribute' => 'sku', 'operator' => '()', 'value' => [['nested']]]],
            'actions'
        );
    }

    public function testLoadedTreeWithForeignClassIsRejected(): void
    {
        $foreign = $this->createStub(\Magento\Rule\Model\Condition\AbstractCondition::class);
        $root = $this->condition(
            Combine::class,
            ['prefix' => 'actions', 'aggregator' => 'all', 'actions' => [$foreign]]
        );

        $this->expectException(LocalizedException::class);
        $this->validator->assertTree($root, 'actions');
    }

    public function testLoadedTreeWithUnknownAttributeIsRejected(): void
    {
        $condition = $this->condition(Product::class, [
            'attribute' => 'unknown_attribute',
            'operator' => '==',
            'attribute_option' => ['sku' => 'SKU'],
            'operator_option' => ['==' => 'is'],
        ]);

        $this->expectException(LocalizedException::class);
        $this->validator->assertTree($condition, 'actions');
    }

    public function testValidLoadedTreeIsAccepted(): void
    {
        $child = $this->condition(Product::class, [
            'attribute' => 'sku',
            'operator' => '==',
            'attribute_option' => ['sku' => 'SKU'],
            'operator_option' => ['==' => 'is'],
        ]);
        $root = $this->condition(Combine::class, ['prefix' => 'actions', 'aggregator' => 'any', 'actions' => [$child]]);

        $this->validator->assertTree($root, 'actions');
        $this->addToAssertionCount(1);
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<string, mixed> $data
     * @return T
     */
    private function condition(string $class, array $data): object
    {
        // A real condition without its dependencies: the validator only reads its data
        $condition = (new \ReflectionClass($class))->newInstanceWithoutConstructor();
        $condition->setData($data);

        return $condition;
    }

    public function testSameAsViewedProductInWhereToApplyIsRejectedAfterLoading(): void
    {
        $condition = $this->createStub(SameAsProduct::class);

        $this->expectException(LocalizedException::class);
        $this->validator->assertTree($condition, 'conditions');
    }
}
