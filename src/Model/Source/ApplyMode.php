<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class ApplyMode implements OptionSourceInterface
{
    public const APPEND = 'append';
    public const REPLACE = 'replace';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::APPEND, 'label' => __('Add to manually selected products')],
            ['value' => self::REPLACE, 'label' => __('Replace manually selected products')],
        ];
    }
}
