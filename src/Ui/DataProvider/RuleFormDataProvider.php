<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Ui\DataProvider;

use Actiview\ProductRelationRules\Controller\Adminhtml\Rule\Save;
use Actiview\ProductRelationRules\Model\ResourceModel\Rule\CollectionFactory;
use Actiview\ProductRelationRules\Model\Rule;
use Actiview\ProductRelationRules\Model\Source\ApplyMode;
use Actiview\ProductRelationRules\Model\Source\SortOrder;
use Actiview\ProductRelationRules\Model\Source\CandidateSource;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

class RuleFormDataProvider extends AbstractDataProvider
{
    private ?array $loadedData = null;

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        CollectionFactory $collectionFactory,
        private readonly DataPersistorInterface $dataPersistor,
        array $meta = [],
        array $data = []
    ) {
        $this->collection = $collectionFactory->create();
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    public function getData(): array
    {
        if ($this->loadedData !== null) {
            return $this->loadedData;
        }

        // Defaults for a new rule
        $this->loadedData = [
            '' => [
                'is_active' => '1',
                'priority' => '0',
                'apply_mode' => ApplyMode::APPEND,
                'candidate_source' => CandidateSource::CONDITIONS,
                'sort_order' => SortOrder::RANDOM,
                'products_limit' => '0',
                'include_out_of_stock' => '0',
                'stop_rules_processing' => '1',
                'store_ids' => ['0'],
            ],
        ];

        /** @var Rule $rule */
        foreach ($this->collection->getItems() as $rule) {
            $data = $rule->getData();
            unset($data['conditions_serialized'], $data['actions_serialized']);
            $data['store_ids'] = array_map('strval', $rule->getStoreIds());
            $data['customer_group_ids'] = array_map('strval', $rule->getCustomerGroupIds());
            $this->loadedData[$rule->getId()] = $data;
        }

        // Restore the posted values after a failed save
        $persisted = $this->dataPersistor->get(Save::DATA_PERSISTOR_KEY);
        if (is_array($persisted)) {
            unset($persisted['conditions'], $persisted['actions']);
            $this->loadedData[$persisted['rule_id'] ?? ''] = $persisted;
            $this->dataPersistor->clear(Save::DATA_PERSISTOR_KEY);
        }

        return $this->loadedData;
    }
}
