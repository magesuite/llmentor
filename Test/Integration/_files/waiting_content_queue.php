<?php

declare(strict_types=1);

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

/** @var \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository */
$templateRepository = $objectManager->get(\MageSuite\Llmentor\Api\TemplateRepositoryInterface::class);
/** @var \MageSuite\Llmentor\Model\TemplateFactory $templateFactory */
$templateFactory = $objectManager->get(\MageSuite\Llmentor\Model\TemplateFactory::class);
/** @var \MageSuite\Llmentor\Model\TemplateContentFactory $templateContentFactory */
$templateContentFactory = $objectManager->get(\MageSuite\Llmentor\Model\TemplateContentFactory::class);
/** @var \Magento\Store\Api\StoreRepositoryInterface $storeRepository */
$storeRepository = $objectManager->get(\Magento\Store\Api\StoreRepositoryInterface::class);
$connection = $objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();

$contentBlocks = json_encode([
    ['type' => 'paragraph', 'data' => ['content' => 'Fixture paragraph block']],
]);

$fixtureStoreId = (int) $storeRepository->get('fixturestore')->getId();

/** @var \MageSuite\Llmentor\Api\Data\TemplateInterface $inactiveTemplate */
$inactiveTemplate = $templateRepository->getByStoreId(0) ?? $templateFactory->create();
$inactiveTemplate->setStoreId(0);
$inactiveTemplate->setIsActive(0);
$inactiveTemplate->setContentBlocks($contentBlocks);
$templateRepository->save($inactiveTemplate);

/** @var \MageSuite\Llmentor\Api\Data\TemplateInterface $activeTemplate */
$activeTemplate = $templateRepository->getByStoreId($fixtureStoreId) ?? $templateFactory->create();
$activeTemplate->setStoreId($fixtureStoreId);
$activeTemplate->setIsActive(1);
$activeTemplate->setContentBlocks($contentBlocks);
$templateRepository->save($activeTemplate);

$waitingRecords = [
    ['template_id' => $inactiveTemplate->getTemplateId(), 'store_id' => 0, 'updated_at' => '2020-01-01 00:00:00'],
    [
        'template_id' => $activeTemplate->getTemplateId(),
        'store_id' => $fixtureStoreId,
        'updated_at' => '2020-01-02 00:00:00',
    ],
];

foreach ($waitingRecords as $waitingRecord) {
    $templateContent = $templateContentFactory->create();
    $templateContent->setData('template_id', $waitingRecord['template_id']);
    $templateContent->setData('store_id', $waitingRecord['store_id']);
    $templateContent->setData('status', \MageSuite\Llmentor\Model\TemplateContent::STATUS_WAITING);
    $templateContent->save();

    $connection->update(
        $connection->getTableName('llmentor_template_content'),
        ['updated_at' => $waitingRecord['updated_at']],
        ['entity_id = ?' => (int) $templateContent->getId()]
    );
}
