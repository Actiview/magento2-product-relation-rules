<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\ResourceModel\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Rule;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'rule_id';

    protected function _construct(): void
    {
        $this->_init(Rule::class, RuleResource::class);
    }
}
