<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\Rule;

class MassDisable extends MassAction
{
    protected function process(Rule $rule): void
    {
        $rule->setData('is_active', 0);
        $this->ruleResource->save($rule);
    }

    protected function getSuccessMessage(int $count): string
    {
        return (string) __('A total of %1 rule(s) have been disabled.', $count);
    }
}
