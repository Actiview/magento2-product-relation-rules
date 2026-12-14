<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\ResourceModel\Rule\Grid;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;
use Psr\Log\LoggerInterface;

class Collection extends SearchResult
{
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager
    ) {
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            RuleResource::TABLE,
            RuleResource::class,
            'rule_id'
        );
    }
}
