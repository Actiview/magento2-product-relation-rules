<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Unit\Model;

use Actiview\ProductRelationRules\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testOrderStatusesAreTrimmedAndEmptyValuesDropped(): void
    {
        self::assertSame(
            ['complete', 'processing'],
            $this->config(' complete, ,processing,')->getBoughtTogetherOrderStatuses()
        );
    }

    public function testEmptyOrderStatusesMeansAll(): void
    {
        self::assertSame([], $this->config('')->getBoughtTogetherOrderStatuses());
    }

    public function testLimitsHaveSafeMinimums(): void
    {
        $config = $this->config('-5');

        self::assertSame(1, $config->getDefaultLimit());
        self::assertSame(0, $config->getBoughtTogetherOrderPeriod());
        self::assertSame(1, $config->getBoughtTogetherMinOrderCount());
    }

    private function config(string $value): Config
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturn($value);

        return new Config($scopeConfig);
    }
}
