<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\Product;
use Actiview\ProductRelationRules\Model\Rule\Condition\SameAsProduct;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Framework\ObjectManagerInterface;
use Magento\Rule\Model\Condition\AbstractCondition;

/**
 * Renders a new condition row for either condition tree (prefix "conditions" or "actions").
 */
class NewConditionHtml extends AbstractRule implements HttpPostActionInterface
{
    private const ALLOWED_PREFIXES = ['conditions', 'actions'];
    private const ALLOWED_TYPES = [Combine::class, Product::class];

    public function __construct(
        Context $context,
        private readonly RawFactory $rawFactory,
        private readonly RuleFactory $ruleFactory,
        private readonly ObjectManagerInterface $objectManager
    ) {
        parent::__construct($context);
    }

    public function execute(): Raw
    {
        $result = $this->rawFactory->create();
        $request = $this->getRequest();

        $prefix = (string) $request->getParam('prefix', 'conditions');
        if (!in_array($prefix, self::ALLOWED_PREFIXES, true)) {
            return $result->setContents('');
        }

        $types = explode('|', str_replace('-', '/', (string) $request->getParam('type', '')));
        $type = $types[0];
        $allowedTypes = $prefix === 'actions' ? [...self::ALLOWED_TYPES, SameAsProduct::class] : self::ALLOWED_TYPES;
        if (!in_array($type, $allowedTypes, true)) {
            return $result->setContents('');
        }

        $condition = $this->objectManager->create($type)
            ->setId($request->getParam('id'))
            ->setType($type)
            ->setRule($this->ruleFactory->create())
            ->setPrefix($prefix);

        if (!empty($types[1])) {
            $condition->setAttribute($types[1]);
        }

        if (!$condition instanceof AbstractCondition) {
            return $result->setContents('');
        }

        $condition->setJsFormObject($request->getParam('form'));
        $condition->setFormName($request->getParam('form_namespace'));

        return $result->setContents($condition->asHtmlRecursive());
    }
}
