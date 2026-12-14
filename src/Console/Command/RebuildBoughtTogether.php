<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Console\Command;

use Actiview\ProductRelationRules\Model\BoughtTogetherIndexer;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class RebuildBoughtTogether extends Command
{
    public function __construct(
        private readonly BoughtTogetherIndexer $indexer,
        private readonly State $appState
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('actiview:product-relation-rules:rebuild-bought-together')
            ->setDescription('Rebuild the products bought together index used by product relation rules');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // The area code may already be set, e.g. when the command runs inside another command
        if (!$this->isAreaCodeSet()) {
            $this->appState->setAreaCode(Area::AREA_CRONTAB);
        }

        foreach ($this->indexer->rebuild() as $storeId => $pairs) {
            $output->writeln(sprintf('Store %d: %d product pairs', $storeId, $pairs));
        }

        return Command::SUCCESS;
    }

    private function isAreaCodeSet(): bool
    {
        try {
            $this->appState->getAreaCode();

            // Area code already set
            return true;
        } catch (LocalizedException) {
            return false;
        }
    }
}
