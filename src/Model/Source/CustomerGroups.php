<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Model\Source;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class CustomerGroups implements OptionSourceInterface
{
    private ?array $options = null;

    public function __construct(
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    public function toOptionArray(): array
    {
        if ($this->options === null) {
            $this->options = [];
            foreach ($this->collectionFactory->create()->setRealGroupsFilter() as $group) {
                $this->options[] = [
                    'value' => (int) $group->getId(),
                    'label' => $group->getCode(),
                ];
            }

            // setRealGroupsFilter() skips NOT LOGGED IN, which is a valid target here
            array_unshift($this->options, ['value' => 0, 'label' => __('NOT LOGGED IN')]);
        }

        return $this->options;
    }
}
