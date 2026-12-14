<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Unit\Model;

use Actiview\ProductRelationRules\Model\Config;
use Actiview\ProductRelationRules\Model\CustomerGroupContext;
use Actiview\ProductRelationRules\Model\Product\CandidateLoader;
use Actiview\ProductRelationRules\Model\RelatedProductsResolver;
use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\RuleProvider;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Rule\Model\Condition\Combine;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class RelatedProductsResolverTest extends TestCase
{
    private const SOURCE_ID = 100;
    private const UNKNOWN_ID = 404;

    // Stubs by default; a test that checks calls replaces candidateLoader or logger with a mock first
    private Config&Stub $config;
    private RuleProvider&Stub $ruleProvider;
    private CandidateLoader&Stub $candidateLoader;
    private ProductRepositoryInterface&Stub $productRepository;
    private StoreManagerInterface&Stub $storeManager;
    private CustomerGroupContext&Stub $customerGroupContext;
    private LoggerInterface&Stub $logger;

    protected function setUp(): void
    {
        $this->config = $this->createStub(Config::class);
        $this->config->method('isEnabled')->willReturn(true);
        $this->config->method('getDefaultLimit')->willReturn(4);

        $this->ruleProvider = $this->createStub(RuleProvider::class);
        $this->candidateLoader = $this->createStub(CandidateLoader::class);

        $this->productRepository = $this->createStub(ProductRepositoryInterface::class);
        $this->productRepository->method('getById')->willReturnCallback(
            fn (int $id) => $id === self::UNKNOWN_ID ? throw new NoSuchEntityException() : $this->product($id)
        );

        $store = $this->createStub(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $this->storeManager = $this->createStub(StoreManagerInterface::class);
        $this->storeManager->method('getStore')->willReturn($store);

        $this->customerGroupContext = $this->createStub(CustomerGroupContext::class);
        $this->customerGroupContext->method('getCustomerGroupId')->willReturn(0);

        $this->logger = $this->createStub(LoggerInterface::class);
    }

    private function resolver(): RelatedProductsResolver
    {
        return new RelatedProductsResolver(
            $this->config,
            $this->ruleProvider,
            $this->candidateLoader,
            $this->productRepository,
            $this->storeManager,
            $this->customerGroupContext,
            $this->logger
        );
    }

    public function testNoRulesKeepsNativeList(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([]);

        self::assertNull($this->resolver()->resolve('related', self::SOURCE_ID, [$this->product(1)]));
    }

    public function testAddModeKeepsNativeItemsFirstAndFillsUpToLimit(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(limit: 3)]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::once())
            ->method('load')
            ->with(
                self::anything(),
                self::anything(),
                1,
                [self::SOURCE_ID, 1],
                2
            )
            ->willReturn($this->products(10, 11));

        $result = $this->resolver()->resolve('related', self::SOURCE_ID, [$this->product(1)]);

        self::assertSame([1, 10, 11], array_keys($result));
    }

    public function testAddModeWithFullListAddsNothing(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(limit: 1)]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::never())->method('load');

        self::assertNull($this->resolver()->resolve('related', self::SOURCE_ID, [$this->product(1)]));
    }

    public function testReplaceModeDropsNativeItems(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(replace: true, limit: 2)]);
        $this->candidateLoader->method('load')->willReturn($this->products(10, 11));

        $result = $this->resolver()->resolve('upsell', self::SOURCE_ID, [$this->product(1)]);

        self::assertSame([10, 11], array_keys($result));
    }

    public function testReplaceModeWithoutResultsKeepsNativeList(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(replace: true)]);
        $this->candidateLoader->method('load')->willReturn([]);

        self::assertNull($this->resolver()->resolve('upsell', self::SOURCE_ID, [$this->product(1)]));
    }

    public function testRuleWithoutResultsDoesNotStopNextRule(): void
    {
        $first = $this->rule(replace: true, stop: true);
        $fallback = $this->rule(replace: true, stop: true);
        $this->ruleProvider->method('getRules')->willReturn([$first, $fallback]);
        $this->candidateLoader->method('load')
            ->willReturnCallback(fn (Rule $rule) => $rule === $first ? [] : $this->products(20));

        self::assertSame([20], array_keys($this->resolver()->resolve('related', self::SOURCE_ID, [])));
    }

    public function testStopFlagDiscardsSubsequentRules(): void
    {
        $first = $this->rule(stop: true);
        $second = $this->rule();
        $this->ruleProvider->method('getRules')->willReturn([$first, $second]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::once())->method('load')->willReturn($this->products(10));

        self::assertSame([10], array_keys($this->resolver()->resolve('related', self::SOURCE_ID, [])));
    }

    public function testRulesWithoutStopFlagAreCombined(): void
    {
        $first = $this->rule(limit: 3);
        $second = $this->rule(limit: 3);
        $this->ruleProvider->method('getRules')->willReturn([$first, $second]);
        $this->candidateLoader->method('load')
            ->willReturnCallback(fn (Rule $rule) => $rule === $first ? $this->products(10) : $this->products(11, 12));

        self::assertSame([10, 11, 12], array_keys($this->resolver()->resolve('related', self::SOURCE_ID, [])));
    }

    public function testRuleNotMatchingTheSourceProductIsSkipped(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(matchesSource: false)]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::never())->method('load');

        self::assertNull($this->resolver()->resolve('related', self::SOURCE_ID, []));
    }

    public function testFaultyRuleIsSkippedAndLogged(): void
    {
        $broken = $this->rule();
        $broken->method('getConditions')->willThrowException(new \InvalidArgumentException('broken'));
        $working = $this->rule();
        $this->ruleProvider->method('getRules')->willReturn([$broken, $working]);
        $this->candidateLoader->method('load')->willReturn($this->products(10));
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->logger->expects(self::once())->method('error');

        self::assertSame([10], array_keys($this->resolver()->resolve('related', self::SOURCE_ID, [])));
    }

    public function testErrorOutsideRulesKeepsNativeListAndNeverThrows(): void
    {
        $this->ruleProvider->method('getRules')->willThrowException(new \RuntimeException('database gone'));
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->logger->expects(self::once())->method('error');

        self::assertNull($this->resolver()->resolve('related', self::SOURCE_ID, []));
    }

    public function testUnknownSourceProductKeepsNativeList(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule()]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::never())->method('load');

        self::assertNull($this->resolver()->resolve('related', self::UNKNOWN_ID, []));
    }

    public function testDefaultLimitIsUsedWhenRuleHasNoLimit(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule(replace: true, limit: 0)]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::once())
            ->method('load')
            ->with(self::anything(), self::anything(), 1, self::anything(), 6)
            ->willReturn($this->products(10));

        $this->resolver()->resolve('crosssell', self::SOURCE_ID, [], [], 6);
    }

    public function testSameListIsResolvedOncePerRequest(): void
    {
        $this->ruleProvider->method('getRules')->willReturn([$this->rule()]);
        $this->candidateLoader = $this->createMock(CandidateLoader::class);
        $this->candidateLoader->expects(self::once())->method('load')->willReturn($this->products(10));

        $resolver = $this->resolver();
        $first = $resolver->resolve('related', self::SOURCE_ID, []);
        $second = $resolver->resolve('related', self::SOURCE_ID, []);

        self::assertSame($first, $second);
    }

    private function rule(
        bool $replace = false,
        int $limit = 4,
        bool $stop = false,
        bool $matchesSource = true
    ): Rule&Stub {
        $conditions = $this->createStub(Combine::class);
        $conditions->method('validate')->willReturn($matchesSource);

        $rule = $this->createStub(Rule::class);
        $rule->method('getConditions')->willReturn($conditions);
        $rule->method('isReplaceMode')->willReturn($replace);
        $rule->method('getProductsLimit')->willReturn($limit);
        $rule->method('isStopRulesProcessing')->willReturn($stop);

        return $rule;
    }

    private function product(int $id): Product&Stub
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn($id);

        return $product;
    }

    /**
     * @return array<int, Product>
     */
    private function products(int ...$ids): array
    {
        $products = [];
        foreach ($ids as $id) {
            $products[$id] = $this->product($id);
        }

        return $products;
    }
}
