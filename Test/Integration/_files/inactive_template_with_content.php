<?php

declare(strict_types=1);

require __DIR__ . '/template_with_content.php';

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();

/** @var \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository */
$templateRepository = $objectManager->get(\MageSuite\Llmentor\Api\TemplateRepositoryInterface::class);
$template = $templateRepository->getByStoreId(0);
$template->setIsActive(0);

$templateRepository->save($template);
