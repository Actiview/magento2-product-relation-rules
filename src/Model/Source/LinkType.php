<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LinkType implements OptionSourceInterface
{
    public const RELATED = 'related';
    public const UPSELL = 'upsell';
    public const CROSSSELL = 'crosssell';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::RELATED, 'label' => __('Related Products')],
            ['value' => self::UPSELL, 'label' => __('Up-sells')],
            ['value' => self::CROSSSELL, 'label' => __('Cross-sells (shopping cart)')],
        ];
    }
}
