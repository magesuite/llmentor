<?php

declare(strict_types=1);

$objectManager = \Magento\TestFramework\Helper\Bootstrap::getObjectManager();
$connection = $objectManager->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();

$connection->delete($connection->getTableName('llmentor_template_content'));
$connection->delete($connection->getTableName('llmentor_template'));
