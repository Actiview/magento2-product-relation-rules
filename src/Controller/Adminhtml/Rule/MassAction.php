<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\ResourceModel\Rule\CollectionFactory;
use Actiview\ProductRelationRules\Model\Rule;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Ui\Component\MassAction\Filter;

abstract class MassAction extends AbstractRule implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        protected readonly RuleResource $ruleResource,
        private readonly TypeListInterface $cacheTypeList
    ) {
        parent::__construct($context);
    }

    abstract protected function process(Rule $rule): void;

    abstract protected function getSuccessMessage(int $count): string;

    public function execute(): Redirect
    {
        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $count = 0;
            /** @var Rule $rule */
            foreach ($collection as $rule) {
                // Let the database maintain updated_at
                $rule->unsetData('updated_at');
                $this->process($rule);
                $count++;
            }
            $this->cacheTypeList->invalidate('full_page');
            $this->messageManager->addSuccessMessage($this->getSuccessMessage($count));
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while updating the rules.'));
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
