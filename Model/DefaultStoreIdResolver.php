<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class DefaultStoreIdResolver
{
    public function __construct(
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    public function resolve(): int
    {
        $defaultId = 0;

        foreach ($this->storeManager->getStores(true) as $store) {
            $id = (int) $store->getId();

            if ($id === 0) {
                continue;
            }

            if ($defaultId === 0 || $id < $defaultId) {
                $defaultId = $id;
            }
        }

        return $defaultId;
    }
}
