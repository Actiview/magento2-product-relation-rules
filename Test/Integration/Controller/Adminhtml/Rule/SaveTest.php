<?php

declare(strict_types=1);

namespace Actiview\ProductRelationRules\Test\Integration\Controller\Adminhtml\Rule;

use Actiview\ProductRelationRules\Model\ResourceModel\Rule\CollectionFactory;
use Actiview\ProductRelationRules\Model\Rule\Condition\Combine;
use Actiview\ProductRelationRules\Model\Rule\Condition\Product;
use Actiview\ProductRelationRules\Block\Adminhtml\Rule\Edit\DisplayConditions;
use Actiview\ProductRelationRules\Controller\Adminhtml\Rule\Save;
use Actiview\ProductRelationRules\Model\Rule\PostedConditions;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

#[DbIsolation(true)]
class SaveTest extends AbstractBackendController
{
    protected $resource = 'Actiview_ProductRelationRules::rules';
    protected $uri = 'backend/actiview_product_relation/rule/save';
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function testValidRuleIsSaved(): void
    {
        $this->post($this->ruleData('Saved rule'));

        $rule = $this->findRule('Saved rule');
        self::assertNotNull($rule);
        self::assertSame('1,2', $rule->getData('store_ids'));
        self::assertSame('', (string) $rule->getData('customer_group_ids'));
        self::assertCount(1, $rule->getActions()->getConditions());
        $this->assertSessionMessages(
            self::equalTo([(string) __('The rule has been saved.')]),
            MessageInterface::TYPE_SUCCESS
        );
    }

    public function testForeignConditionClassIsRejected(): void
    {
        $data = $this->ruleData('Rejected rule');
        $data['parameters']['actions']['1--1']['type'] = \Magento\SalesRule\Model\Rule\Condition\Address::class;

        $this->post($data);

        self::assertNull($this->findRule('Rejected rule'));
        $this->assertSessionMessages(
            self::equalTo([(string) __('Invalid condition type.')]),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testInvalidSelectValueIsRejected(): void
    {
        $data = $this->ruleData('Invalid list');
        $data['link_type'] = 'unknown';

        $this->post($data);

        self::assertNull($this->findRule('Invalid list'));
    }

    public function testFailedSaveKeepsThePostedConditionsForTheEditPage(): void
    {
        $data = $this->ruleData('Failed rule');
        $data['link_type'] = 'unknown';
        $this->post($data);

        $posted = $this->_objectManager->get(DataPersistorInterface::class)->get(Save::CONDITIONS_PERSISTOR_KEY);
        self::assertStringContainsString('POSTED-SKU', (string) json_encode($posted));

        // The edit controller hands them to the condition blocks
        $this->_objectManager->get(PostedConditions::class)->set($posted);
        $html = $this->_objectManager->get(LayoutInterface::class)
            ->createBlock(DisplayConditions::class)
            ->toHtml();

        self::assertStringContainsString('POSTED-SKU', $html);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function post(array $data): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST);
        $this->getRequest()->setPostValue($data);
        $this->dispatch($this->uri);
    }

    /**
     * @return array<string, mixed>
     */
    private function ruleData(string $name): array
    {
        return [
            'name' => $name,
            'is_active' => '1',
            'link_type' => 'related',
            'apply_mode' => 'append',
            'candidate_source' => 'conditions',
            'sort_order' => 'random',
            'products_limit' => '4',
            'priority' => '0',
            'store_ids' => ['1', '2'],
            'customer_group_ids' => [''],
            'parameters' => [
                'conditions' => ['1' => ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1']],
                'actions' => [
                    '1' => ['type' => Combine::class, 'aggregator' => 'all', 'value' => '1'],
                    '1--1' => [
                        'type' => Product::class,
                        'attribute' => 'sku',
                        'operator' => '==',
                        'value' => 'POSTED-SKU',
                    ],
                ],
            ],
        ];
    }

    private function findRule(string $name): ?\Actiview\ProductRelationRules\Model\Rule
    {
        $rule = $this->_objectManager->get(CollectionFactory::class)->create()
            ->addFieldToFilter('name', $name)
            ->getFirstItem();

        return $rule->getId() ? $rule : null;
    }
}
