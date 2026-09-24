<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Service;

class ContentResolver
{
    public function __construct(
        protected \MageSuite\Llmentor\Model\ResourceModel\TemplateContent $templateContentResource,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    public function resolve(int $storeId): ?string
    {
        $content = $this->templateContentResource->getContentForStore($storeId);

        if ($content !== null) {
            return $content;
        }

        $defaultStore = $this->storeManager->getDefaultStoreView();

        if ($defaultStore === null) {
            return null;
        }

        $defaultStoreId = (int) $defaultStore->getId();

        if ($defaultStoreId === $storeId) {
            return null;
        }

        return $this->templateContentResource->getContentForStore($defaultStoreId);
    }
}
