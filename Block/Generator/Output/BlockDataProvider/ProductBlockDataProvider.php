<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator\Output\BlockDataProvider;

class ProductBlockDataProvider implements \MageSuite\Llmentor\Block\Generator\Output\BlockDataProviderInterface
{
    public function __construct(
        protected \Magento\Catalog\Model\Product $product,
        protected int $storeId,
        protected \MageSuite\Llmentor\Helper\StripHtmlTagsHelper $stripHtmlTagsHelper,
        protected \MageSuite\Llmentor\Model\ProductCategoryNamesResolver $productCategoryNamesResolver,
        protected ?string $categoryNames = null
    ) {
    }

    public function getReplacements(): array
    {
        return [
            '{{product.id}}' => (string) ($this->product->getId() ?? ''),
            '{{product.name}}' => (string) ($this->product->getName() ?? ''),
            '{{product.sku}}' => (string) ($this->product->getSku() ?? ''),
            '{{product.url}}' => (string) $this->product->getProductUrl(),
            '{{product.categories}}' => $this->getCategoryNames(),
            '{{product.short_description}}' => $this->stripHtmlTagsHelper->execute(
                $this->product->getShortDescription()
            ),
            '{{product.created_at}}' => (string) ($this->product->getCreatedAt() ?? ''),
            '{{product.updated_at}}' => (string) ($this->product->getUpdatedAt() ?? ''),
        ];
    }

    protected function getCategoryNames(): string
    {
        if ($this->categoryNames !== null) {
            return $this->categoryNames;
        }

        $this->categoryNames = $this->productCategoryNamesResolver->resolve(
            (int) $this->product->getId(),
            $this->storeId
        );

        return $this->categoryNames;
    }
}
