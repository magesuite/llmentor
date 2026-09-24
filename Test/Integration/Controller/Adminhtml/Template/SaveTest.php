<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Test\Integration\Controller\Adminhtml\Template;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppIsolation(true)]
class SaveTest extends \Magento\TestFramework\TestCase\AbstractBackendController
{
    protected const CONTENT_BLOCKS = '[{"type":"paragraph","data":{"content":"Saved from the form"}}]';

    protected $uri = 'backend/llmentor/template/save';
    protected $resource = \MageSuite\Llmentor\Controller\Adminhtml\Template\Save::ADMIN_RESOURCE;
    protected $httpMethod = \Laminas\Http\Request::METHOD_POST;

    protected ?\MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository = null;
    protected ?\Magento\Store\Api\StoreRepositoryInterface $storeRepository = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->templateRepository = $this->_objectManager->get(
            \MageSuite\Llmentor\Api\TemplateRepositoryInterface::class
        );
        $this->storeRepository = $this->_objectManager->get(\Magento\Store\Api\StoreRepositoryInterface::class);
    }

    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Store/_files/core_fixturestore.php')]
    public function testItSavesTemplateForTheStoreSelectedInTheForm(): void
    {
        $storeId = (int) $this->storeRepository->get('fixturestore')->getId();

        $this->dispatchSave($storeId, ['is_active' => '1']);

        $template = $this->templateRepository->getByStoreId($storeId);

        $this->assertNotNull($template, 'Template was not saved for the store selected in the form.');
        $this->assertSame($storeId, $template->getStoreId());
        $this->assertSame(1, $template->getIsActive());
        $this->assertSame(self::CONTENT_BLOCKS, $template->getContentBlocks());

        $this->assertSessionMessages(
            $this->equalTo(['Template has been saved.']),
            \Magento\Framework\Message\MessageInterface::TYPE_SUCCESS
        );
        $this->assertRedirect($this->stringContains('llmentor/template/index'));
    }

    public function testItQueuesContentGenerationWhenGenerateActionIsRequested(): void
    {
        $this->dispatchSave(0, ['is_active' => '1'], 'generate');

        $template = $this->templateRepository->getByStoreId(0);

        $this->assertNotNull($template);
        $this->assertSame(
            \MageSuite\Llmentor\Model\TemplateContent::STATUS_WAITING,
            $this->getContentStatus((int) $template->getTemplateId())
        );
        $this->assertSessionMessages(
            $this->equalTo(['Content generation has been queued.']),
            \Magento\Framework\Message\MessageInterface::TYPE_SUCCESS
        );
    }

    public function testItDoesNotQueueContentGenerationOnPlainSave(): void
    {
        $this->dispatchSave(0, ['is_active' => '1']);

        $template = $this->templateRepository->getByStoreId(0);

        $this->assertNotNull($template);
        $this->assertNull(
            $this->getContentStatus((int) $template->getTemplateId()),
            'Plain save must not queue content generation.'
        );
    }

    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Llmentor::Test/Integration/_files/template_with_content.php')]
    public function testItMarksAlreadyGeneratedContentAsOutdated(): void
    {
        $templateId = (int) $this->templateRepository->getByStoreId(0)->getTemplateId();

        $this->assertSame(
            \MageSuite\Llmentor\Model\TemplateContent::STATUS_UPDATED,
            $this->getContentStatus($templateId)
        );

        $this->dispatchSave(0, ['is_active' => '1']);

        $this->assertSame(
            \MageSuite\Llmentor\Model\TemplateContent::STATUS_OUTDATED,
            $this->getContentStatus($templateId)
        );
    }

    protected function dispatchSave(int $storeId, array $row, ?string $action = null): void
    {
        $rowKey = $storeId === 0 ? '' : (string) $storeId;
        $data = [
            $rowKey => array_merge(['store_id' => (string) $storeId], $row),
        ];

        if ($action !== null) {
            $data['llmentor_action'] = $action;
        }

        $this->getRequest()->setMethod(\Laminas\Http\Request::METHOD_POST);
        $this->getRequest()->setPostValue([
            'data' => $data,
            'content_blocks' => self::CONTENT_BLOCKS,
        ]);

        $this->dispatch($this->uri);
    }

    protected function getContentStatus(int $templateId): ?string
    {
        $collection = $this->_objectManager
            ->get(\MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory::class)
            ->create();
        $collection->addFieldToFilter('template_id', $templateId);
        $record = $collection->getFirstItem();

        return $record->getId() === null ? null : (string) $record->getData('status');
    }
}
