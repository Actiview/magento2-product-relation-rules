<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\Rule;

class MassDelete extends MassAction
{
    protected function process(Rule $rule): void
    {
        $this->ruleResource->delete($rule);
    }

    protected function getSuccessMessage(int $count): string
    {
        return (string) __('A total of %1 rule(s) have been deleted.', $count);
    }
}
