<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Test\Integration\Model\TemplateContent;

#[\Magento\TestFramework\Fixture\DbIsolation(true)]
#[\Magento\TestFramework\Fixture\AppIsolation(true)]
class PendingTemplateResolverTest extends \PHPUnit\Framework\TestCase
{
    protected ?\Magento\TestFramework\ObjectManager $objectManager = null;
    protected ?\Magento\Store\Api\StoreRepositoryInterface $storeRepository = null;

    protected function setUp(): void
    {
        $this->objectManager = \Magento\TestFramework\ObjectManager::getInstance();
        $this->storeRepository = $this->objectManager->get(\Magento\Store\Api\StoreRepositoryInterface::class);
    }

    #[\Magento\TestFramework\Fixture\DataFixture('Magento/Store/_files/core_fixturestore.php')]
    #[\Magento\TestFramework\Fixture\DataFixture('MageSuite_Llmentor::Test/Integration/_files/waiting_content_queue.php')]
    public function testItSkipsWaitingContentOfInactiveTemplateAndResolvesTheNextOne(): void
    {
        $fixtureStoreId = (int) $this->storeRepository->get('fixturestore')->getId();

        $templateContentData = $this->createResolver()->execute();

        $this->assertNotNull($templateContentData, 'Queue stalled on the content of an inactive template.');
        $this->assertSame($fixtureStoreId, $templateContentData->getTemplate()->getStoreId());
        $this->assertSame(
            \MageSuite\Llmentor\Model\TemplateContent::STATUS_OUTDATED,
            $this->getContentStatusForStore(0),
            'Content of an inactive template must leave the waiting queue.'
        );
    }

    protected function createResolver(): \MageSuite\Llmentor\Model\TemplateContent\PendingTemplateResolver
    {
        return $this->objectManager->create(
            \MageSuite\Llmentor\Model\TemplateContent\PendingTemplateResolver::class
        );
    }

    protected function getContentStatusForStore(int $storeId): ?string
    {
        $collection = $this->objectManager
            ->get(\MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory::class)
            ->create();
        $collection->addFieldToFilter('store_id', $storeId);
        $record = $collection->getFirstItem();

        return $record->getId() === null ? null : (string) $record->getData('status');
    }
}
