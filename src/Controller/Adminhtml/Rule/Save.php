<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule as RuleResource;
use Actiview\ProductRelationRules\Model\Rule\ConditionTreeValidator;
use Actiview\ProductRelationRules\Model\RuleFactory;
use Actiview\ProductRelationRules\Model\Source\ApplyMode;
use Actiview\ProductRelationRules\Model\Source\LinkType;
use Actiview\ProductRelationRules\Model\Source\SortOrder;
use Actiview\ProductRelationRules\Model\Source\CandidateSource;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;

class Save extends AbstractRule implements HttpPostActionInterface
{
    public const DATA_PERSISTOR_KEY = 'actiview_product_relation_rule';
    public const CONDITIONS_PERSISTOR_KEY = 'actiview_product_relation_rule_conditions';

    /**
     * Form fields a rule accepts. Everything else that is posted, e.g. conditions_serialized, is dropped.
     */
    private const FIELDS = [
        'rule_id',
        'name',
        'is_active',
        'priority',
        'link_type',
        'apply_mode',
        'candidate_source',
        'products_limit',
        'sort_order',
        'include_out_of_stock',
        'stop_rules_processing',
        'store_ids',
        'customer_group_ids',
        'conditions',
        'actions',
    ];

    public function __construct(
        Context $context,
        private readonly RuleFactory $ruleFactory,
        private readonly RuleResource $ruleResource,
        private readonly DataPersistorInterface $dataPersistor,
        private readonly TypeListInterface $cacheTypeList,
        private readonly ConditionTreeValidator $conditionTreeValidator
    ) {
        parent::__construct($context);
    }

    public function execute(): Redirect
    {
        $redirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();
        if (!$data) {
            return $redirect->setPath('*/*/');
        }

        $id = (int) ($data['rule_id'] ?? 0);
        $rule = $this->ruleFactory->create();
        $postedTrees = $this->conditionTreeValidator->extractTrees($data);

        try {
            if ($id) {
                $this->ruleResource->load($rule, $id);
                if (!$rule->getId()) {
                    throw new LocalizedException(__('This rule no longer exists.'));
                }
            }

            $data = $this->prepareData($data);
            $rule->loadPost($data);
            // Checks the loaded objects too, the posted arrays alone do not cover every way to build a tree
            $this->conditionTreeValidator->assertTree($rule->getConditions(), 'conditions');
            $this->conditionTreeValidator->assertTree($rule->getActions(), 'actions');
            if (!$id) {
                $rule->setId(null);
            }

            $this->ruleResource->save($rule);
            $this->cacheTypeList->invalidate('full_page');
            $this->dataPersistor->clear(self::DATA_PERSISTOR_KEY);
            $this->dataPersistor->clear(self::CONDITIONS_PERSISTOR_KEY);
            $this->messageManager->addSuccessMessage(__('The rule has been saved.'));

            if ($this->getRequest()->getParam('back')) {
                return $redirect->setPath('*/*/edit', ['id' => $rule->getId()]);
            }

            return $redirect->setPath('*/*/');
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, __('Something went wrong while saving the rule.'));
        }

        $this->dataPersistor->set(self::DATA_PERSISTOR_KEY, $data);
        // Restored on the edit page, see Edit and AbstractConditions
        $this->dataPersistor->set(self::CONDITIONS_PERSISTOR_KEY, $postedTrees);

        return $id
            ? $redirect->setPath('*/*/edit', ['id' => $id])
            : $redirect->setPath('*/*/new');
    }

    /**
     * @throws LocalizedException
     */
    private function prepareData(array $data): array
    {
        // Product conditions post their trees as parameters[conditions] and parameters[actions]
        foreach ($this->conditionTreeValidator->extractTrees($data) as $tree => $conditions) {
            if (!isset($data[$tree])) {
                $data[$tree] = $conditions;
            }
        }
        unset(
            $data['parameters'],
            $data['rule'],
            $data['form_key'],
            $data['key'],
            $data['back'],
            // Let the database maintain the timestamps
            $data['created_at'],
            $data['updated_at']
        );
        $data = array_intersect_key($data, array_flip(self::FIELDS));

        if (empty($data['rule_id'])) {
            unset($data['rule_id']);
        }

        foreach (['store_ids', 'customer_group_ids'] as $field) {
            // An empty multiselect can be posted as '', which must not become ID 0
            $data[$field] = array_values(array_filter(
                isset($data[$field]) ? (array) $data[$field] : [],
                static fn ($value): bool => $value !== '' && $value !== null
            ));
        }

        $data['priority'] = (int) ($data['priority'] ?? 0);
        $data['products_limit'] = max(0, (int) ($data['products_limit'] ?? 0));

        $this->validateOption($data, 'link_type', new LinkType(), (string) __('Product List'));
        $this->validateOption($data, 'apply_mode', new ApplyMode(), (string) __('Mode'));
        $this->validateOption($data, 'candidate_source', new CandidateSource(), (string) __('Candidate Source'));
        $this->validateOption($data, 'sort_order', new SortOrder(), (string) __('Sort By'));

        foreach (['conditions', 'actions'] as $tree) {
            if (isset($data[$tree]) && is_array($data[$tree])) {
                $data[$tree] = $this->conditionTreeValidator->prepare($data[$tree], $tree);
            }
        }

        return $data;
    }

    /**
     * @throws LocalizedException
     */
    private function validateOption(array $data, string $field, OptionSourceInterface $source, string $label): void
    {
        $allowed = array_map('strval', array_column($source->toOptionArray(), 'value'));
        if (!in_array((string) ($data[$field] ?? ''), $allowed, true)) {
            throw new LocalizedException(__('Please select a valid value for "%1".', $label));
        }
    }
}
