<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class DeleteButton extends GenericButton implements ButtonProviderInterface
{
    public function getButtonData(): array
    {
        if (!$this->getRuleId()) {
            return [];
        }

        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf(
                'deleteConfirm(%s, %s, {data: {}})',
                json_encode((string) __('Are you sure you want to delete this rule?'), JSON_HEX_APOS | JSON_HEX_QUOT),
                json_encode($this->getUrl('*/*/delete', ['id' => $this->getRuleId()]), JSON_HEX_APOS | JSON_HEX_QUOT)
            ),
            'sort_order' => 20,
        ];
    }
}
