<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Unit\Model;

use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\Source\ApplyMode;
use Actiview\ProductRelationRules\Model\Source\CandidateSource;
use PHPUnit\Framework\TestCase;

class RuleTest extends TestCase
{
    public function testStoreZeroMeansAllStores(): void
    {
        $rule = $this->rule(['store_ids' => '0']);

        self::assertTrue($rule->appliesToStore(1));
        self::assertTrue($rule->appliesToStore(7));
    }

    public function testRuleOnlyAppliesToSelectedStores(): void
    {
        $rule = $this->rule(['store_ids' => '2,3']);

        self::assertTrue($rule->appliesToStore(3));
        self::assertFalse($rule->appliesToStore(1));
    }

    public function testNoCustomerGroupsMeansAllGroups(): void
    {
        self::assertTrue($this->rule(['customer_group_ids' => ''])->appliesToCustomerGroup(0));
        self::assertTrue($this->rule(['customer_group_ids' => null])->appliesToCustomerGroup(5));
    }

    public function testRuleOnlyAppliesToSelectedCustomerGroups(): void
    {
        $rule = $this->rule(['customer_group_ids' => '1,2']);

        self::assertTrue($rule->appliesToCustomerGroup(2));
        self::assertFalse($rule->appliesToCustomerGroup(0));
    }

    public function testModeAndCandidateSource(): void
    {
        $rule = $this->rule([
            'apply_mode' => ApplyMode::REPLACE,
            'candidate_source' => CandidateSource::BOUGHT_TOGETHER,
        ]);

        self::assertTrue($rule->isReplaceMode());
        self::assertTrue($rule->isBoughtTogether());
        self::assertFalse($this->rule(['apply_mode' => ApplyMode::APPEND])->isReplaceMode());
    }

    /**
     * @param array<string, mixed> $data
     */
    private function rule(array $data): Rule
    {
        // A real rule without its dependencies: the getters read the rule data
        $rule = (new \ReflectionClass(Rule::class))->newInstanceWithoutConstructor();
        $rule->setData($data);

        return $rule;
    }
}
