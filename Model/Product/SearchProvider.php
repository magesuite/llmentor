<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Product;

class SearchProvider
{
    public const DEFAULT_LIMIT = 20;
    protected const MIN_LIMIT = 1;
    protected const MAX_LIMIT = 100;
    protected const SELECTED_ATTRIBUTES = ['sku', 'name'];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory
    ) {
    }

    public function getByIds(array $productIds, int $limit = self::DEFAULT_LIMIT): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));

        if (empty($productIds)) {
            return [];
        }

        $productCollection = $this->createProductCollection();
        $productCollection->addFieldToFilter('entity_id', ['in' => $productIds]);

        return $this->fetchItems($productCollection, $limit);
    }

    public function getBySkus(array $skus, int $limit = self::DEFAULT_LIMIT): array
    {
        $skus = array_values(array_unique(array_filter(array_map('trim', $skus), 'strlen')));

        if (empty($skus)) {
            return [];
        }

        $productCollection = $this->createProductCollection();
        $productCollection->addAttributeToFilter('sku', ['in' => $skus]);

        return $this->fetchItems($productCollection, $limit);
    }

    public function searchByPhrase(string $phrase, int $limit = self::DEFAULT_LIMIT): array
    {
        $phrase = trim($phrase);

        if ($phrase === '') {
            return [];
        }

        $pattern = '%' . addcslashes($phrase, '%_\\') . '%';

        $productCollection = $this->createProductCollection();
        $productCollection->addAttributeToFilter(
            [
                ['attribute' => 'sku', 'like' => $pattern],
                ['attribute' => 'name', 'like' => $pattern],
            ]
        );

        return $this->fetchItems($productCollection, $limit);
    }

    protected function createProductCollection(): \Magento\Catalog\Model\ResourceModel\Product\Collection
    {
        $productCollection = $this->productCollectionFactory->create();
        $productCollection->addAttributeToSelect(self::SELECTED_ATTRIBUTES);

        return $productCollection;
    }

    protected function fetchItems(
        \Magento\Catalog\Model\ResourceModel\Product\Collection $productCollection,
        int $limit
    ): array {
        $productCollection->setPageSize($this->normalizeLimit($limit));

        $items = [];

        foreach ($productCollection as $product) {
            $items[] = [
                'id' => (int) $product->getId(),
                'sku' => (string) $product->getSku(),
                'name' => (string) $product->getName(),
            ];
        }

        return $items;
    }

    protected function normalizeLimit(int $limit): int
    {
        return min(max($limit, self::MIN_LIMIT), self::MAX_LIMIT);
    }
}
