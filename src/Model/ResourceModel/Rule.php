<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Rule extends AbstractDb
{
    public const TABLE = 'actiview_product_relation_rule';

    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'rule_id');
    }
}
