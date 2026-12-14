<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Cron;

use Actiview\ProductRelationRules\Model\BoughtTogetherIndexer;

class RebuildBoughtTogether
{
    public function __construct(
        private readonly BoughtTogetherIndexer $indexer
    ) {
    }

    public function execute(): void
    {
        $this->indexer->rebuild();
    }
}
