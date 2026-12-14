<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Controller\Result\Redirect;

class Delete extends AbstractRule implements HttpPostActionInterface
{
    public function __construct(
        Context $context,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource,
        private readonly TypeListInterface $cacheTypeList
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        $rule = $this->ruleFactory->create();
        $this->ruleResource->load($rule, (int) $this->getRequest()->getParam('id'));

        if (!$rule->getId()) {
            $this->messageManager->addErrorMessage(__('This rule no longer exists.'));

            return $redirect;
        }

        try {
            $this->ruleResource->delete($rule);
            $this->cacheTypeList->invalidate('full_page');
            $this->messageManager->addSuccessMessage(__('The rule has been deleted.'));
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while deleting the rule.'));
        }

        return $redirect;
    }
}
