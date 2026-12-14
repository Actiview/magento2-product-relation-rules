<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Rule\PostedConditions;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;

class Edit extends AbstractRule implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly PostedConditions $postedConditions
    ) {
        parent::__construct($context);
    }

    public function execute(): ResultInterface
    {
        $id = (int) $this->getRequest()->getParam('id');
        $rule = $this->ruleFactory->create();

        if ($id) {
            $this->ruleResource->load($rule, $id);
            if (!$rule->getId()) {
                $this->messageManager->addErrorMessage(__('This rule no longer exists.'));

                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }

        // Condition trees of a failed save, shown instead of the saved ones
        $posted = $this->dataPersistor->get(Save::CONDITIONS_PERSISTOR_KEY);
        $this->dataPersistor->clear(Save::CONDITIONS_PERSISTOR_KEY);
        $this->postedConditions->set(is_array($posted) ? $posted : []);

        $page = $this->pageFactory->create();
        $page->setActiveMenu('Actiview_ProductRelationRules::rules');
        $page->getConfig()->getTitle()->prepend(__('Product Relation Rules'));
        $page->getConfig()->getTitle()->prepend($rule->getId() ? $rule->getName() : __('New Rule'));

        return $page;
    }
}
