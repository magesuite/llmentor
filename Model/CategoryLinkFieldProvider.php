<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class CategoryLinkFieldProvider
{
    protected ?string $linkField = null;

    public function __construct(
        protected \Magento\Framework\EntityManager\MetadataPool $metadataPool
    ) {
    }

    public function get(): string
    {
        if ($this->linkField === null) {
            $this->linkField = $this->metadataPool
                ->getMetadata(\Magento\Catalog\Api\Data\CategoryInterface::class)
                ->getLinkField();
        }

        return $this->linkField;
    }
}
