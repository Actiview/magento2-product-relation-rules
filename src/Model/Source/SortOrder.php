<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class SortOrder implements OptionSourceInterface
{
    public const RANDOM = 'random';
    public const BOUGHT_COUNT = 'bought_count';
    public const NAME = 'name';
    public const PRICE_ASC = 'price_asc';
    public const PRICE_DESC = 'price_desc';
    public const NEWEST = 'newest';

    public function toOptionArray(): array
    {
        return [
            ['value' => self::RANDOM, 'label' => __('Random')],
            [
                'value' => self::BOUGHT_COUNT,
                'label' => __('Most often bought together (only with frequently bought together)'),
            ],
            ['value' => self::NAME, 'label' => __('Name')],
            ['value' => self::PRICE_ASC, 'label' => __('Price (low to high)')],
            ['value' => self::PRICE_DESC, 'label' => __('Price (high to low)')],
            ['value' => self::NEWEST, 'label' => __('Newest')],
        ];
    }
}
