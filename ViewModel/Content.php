<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\ViewModel;

class Content implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    protected bool $isContentResolved = false;
    protected ?string $content = null;

    public function __construct(
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Llmentor\Service\ContentResolver $contentResolver,
        protected \MageSuite\Llmentor\Helper\Configuration $configuration
    ) {
    }

    public function getContent(): ?string
    {
        if ($this->isContentResolved) {
            return $this->content;
        }

        $this->isContentResolved = true;
        $storeId = $this->getStoreId();

        if ($this->configuration->isEnabled($storeId)) {
            $this->content = $this->contentResolver->resolve($storeId);
        }

        return $this->content;
    }

    public function getStoreId(): int
    {
        return (int) $this->storeManager->getStore()->getId();
    }
}
