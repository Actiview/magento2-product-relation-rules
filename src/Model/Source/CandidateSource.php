<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class CandidateSource implements OptionSourceInterface
{
    public const CONDITIONS = 'conditions';
    public const BOUGHT_TOGETHER = 'bought_together';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::CONDITIONS, 'label' => __('Products matching conditions')],
            ['value' => self::BOUGHT_TOGETHER, 'label' => __('Frequently bought together')],
        ];
    }
}
