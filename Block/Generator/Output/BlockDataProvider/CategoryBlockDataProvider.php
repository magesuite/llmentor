<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator\Output\BlockDataProvider;

class CategoryBlockDataProvider implements \MageSuite\Llmentor\Block\Generator\Output\BlockDataProviderInterface
{
    public function __construct(
        protected \Magento\Catalog\Model\Category $category,
        protected int $storeId,
        protected \MageSuite\Llmentor\Helper\StripHtmlTagsHelper $stripHtmlTagsHelper
    ) {
    }

    public function getReplacements(): array
    {
        $url = $this->category->getUrl();

        return [
            '{{category.name}}' => (string) ($this->category->getName() ?? ''),
            '{{category.url}}' => $url,
            '{{category.id}}' => (string) ($this->category->getId() ?? ''),
            '{{category.description}}' => $this->stripHtmlTagsHelper->execute($this->category->getDescription()),
            '{{category.updated_at}}' => (string) ($this->category->getUpdatedAt() ?? ''),
        ];
    }
}
