<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\Rule\ConditionTreeValidator;
use Actiview\ProductRelationRules\Model\Rule\PostedConditions;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Form\Renderer\Fieldset;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Data\Form\Element\Renderer\RendererInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Rule\Block\Actions as ActionsRenderer;
use Magento\Rule\Block\Conditions as ConditionsRenderer;
use Magento\Rule\Model\Condition\AbstractCondition;

/**
 * Renders one condition tree of the rule inside the UI form.
 */
abstract class AbstractConditions extends Generic
{
    public const FORM_NAME = 'actiview_product_relation_rule_form';

    private ?Rule $rule = null;

    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource,
        private readonly ConditionsRenderer $conditionsRenderer,
        private readonly ActionsRenderer $actionsRenderer,
        private readonly PostedConditions $postedConditions,
        private readonly ConditionTreeValidator $conditionTreeValidator,
        array $data = []
    ) {
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * "conditions" or "actions"
     */
    abstract protected function getPrefix(): string;

    abstract protected function getLegend(): string;

    protected function _prepareForm()
    {
        $rule = $this->getRule();
        $prefix = $this->getPrefix();
        $fieldSetId = $prefix === 'actions'
            ? $rule->getActionsFieldSetId(self::FORM_NAME)
            : $rule->getConditionsFieldSetId(self::FORM_NAME);

        $newChildUrl = $this->getUrl(
            'actiview_product_relation/rule/newConditionHtml',
            [
                'form' => $fieldSetId,
                'form_namespace' => self::FORM_NAME,
                'prefix' => $prefix,
            ]
        );

        /** @var Form $form */
        $form = $this->_formFactory->create();
        $form->setHtmlIdPrefix('rule_' . $prefix . '_');

        /** @var Fieldset $renderer */
        $renderer = $this->getLayout()->createBlock(Fieldset::class);
        $renderer->setTemplate('Actiview_ProductRelationRules::rule/fieldset.phtml')
            ->setNewChildUrl($newChildUrl)
            ->setFieldSetId($fieldSetId);

        $fieldset = $form->addFieldset($prefix . '_fieldset', ['legend' => $this->getLegend()])
            ->setRenderer($renderer);

        $fieldset->addField(
            $prefix,
            'text',
            [
                'name' => $prefix,
                'label' => $this->getLegend(),
                'title' => $this->getLegend(),
                'required' => true,
                'data-form-part' => self::FORM_NAME,
            ]
        )->setRule($rule)->setRenderer($this->getElementRenderer($prefix));

        $tree = $prefix === 'actions' ? $rule->getActions() : $rule->getConditions();
        $this->setConditionFormName($tree, $fieldSetId);

        $this->setForm($form);

        return parent::_prepareForm();
    }

    private function getElementRenderer(string $prefix): RendererInterface
    {
        return $prefix === 'actions' ? $this->actionsRenderer : $this->conditionsRenderer;
    }

    protected function getRule(): Rule
    {
        if ($this->rule === null) {
            $this->rule = $this->ruleFactory->create();
            $id = (int) $this->getRequest()->getParam('id');
            if ($id) {
                $this->ruleResource->load($this->rule, $id);
            }
            $this->restorePostedConditions($this->rule);
        }

        return $this->rule;
    }

    /**
     * After a failed save the posted trees are shown, so the admin keeps the edits. Invalid trees are skipped.
     */
    private function restorePostedConditions(Rule $rule): void
    {
        $trees = [];
        foreach ($this->postedConditions->get() as $tree => $conditions) {
            if (!in_array($tree, ConditionTreeValidator::TREES, true) || !is_array($conditions)) {
                continue;
            }
            try {
                $trees[$tree] = $this->conditionTreeValidator->prepare($conditions, $tree);
            } catch (LocalizedException) {
                continue;
            }
        }

        if (!$trees) {
            return;
        }

        $rule->loadPost($trees);
        try {
            $this->conditionTreeValidator->assertTree($rule->getConditions(), 'conditions');
            $this->conditionTreeValidator->assertTree($rule->getActions(), 'actions');
        } catch (LocalizedException) {
            // Show the saved trees instead
            $saved = $this->ruleFactory->create();
            if ($rule->getId()) {
                $this->ruleResource->load($saved, $rule->getId());
            }
            $this->rule = $saved;
        }
    }

    private function setConditionFormName(AbstractCondition $condition, string $jsFormName): void
    {
        $condition->setFormName(self::FORM_NAME);
        $condition->setJsFormObject($jsFormName);

        foreach ((array) $condition->getConditions() as $child) {
            if ($child instanceof AbstractCondition) {
                $this->setConditionFormName($child, $jsFormName);
            }
        }
    }
}
