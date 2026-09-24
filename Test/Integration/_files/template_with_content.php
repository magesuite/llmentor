<?php

declare(strict_types=1);

require __DIR__ . '/template.php';

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

/** @var \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository */
$templateRepository = $objectManager->get(\MageSuite\Llmentor\Api\TemplateRepositoryInterface::class);
$template = $templateRepository->getByStoreId(0);

/** @var \MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory $collectionFactory */
$collectionFactory = $objectManager->get(
    \MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory::class
);
$templateContentCollection = $collectionFactory->create();
$templateContentCollection->addFieldToFilter('template_id', $template->getTemplateId())
    ->setPageSize(1);

$templateContent = $templateContentCollection->getFirstItem();

if ($templateContent->getId() === null) {
    /** @var \MageSuite\Llmentor\Model\TemplateContentFactory $templateContentFactory */
    $templateContentFactory = $objectManager->get(\MageSuite\Llmentor\Model\TemplateContentFactory::class);
    $templateContent = $templateContentFactory->create();
}

$templateContent->setData('template_id', $template->getTemplateId());
$templateContent->setData('store_id', 0);
$templateContent->setData('content', 'Fixture paragraph block');
$templateContent->setData('status', \MageSuite\Llmentor\Model\TemplateContent::STATUS_UPDATED);
$templateContent->save();
