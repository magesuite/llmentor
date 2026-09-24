<?php

declare(strict_types=1);

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

/** @var \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository */
$templateRepository = $objectManager->get(\MageSuite\Llmentor\Api\TemplateRepositoryInterface::class);
/** @var \MageSuite\Llmentor\Model\TemplateFactory $templateFactory */
$templateFactory = $objectManager->get(\MageSuite\Llmentor\Model\TemplateFactory::class);

/** @var \MageSuite\Llmentor\Api\Data\TemplateInterface $template */
$template = $templateRepository->getByStoreId(0) ?? $templateFactory->create();
$template->setStoreId(0);
$template->setIsActive(1);
$template->setContentBlocks(
    json_encode([
        ['type' => 'paragraph', 'data' => ['content' => 'Fixture paragraph block']],
    ])
);

$templateRepository->save($template);
