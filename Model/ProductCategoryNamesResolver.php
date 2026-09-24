<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class ProductCategoryNamesResolver
{
    protected const NAME_SEPARATOR = ', ';

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $categoryCollectionFactory,
        protected \Magento\Framework\App\ResourceConnection $resourceConnection
    ) {
    }

    public function resolve(int $productId, int $storeId): string
    {
        $names = $this->resolveMultiple([$productId], $storeId);

        return $names[$productId] ?? '';
    }

    public function resolveMultiple(array $productIds, int $storeId): array
    {
        $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));

        if (empty($productIds)) {
            return [];
        }

        $categoryIdsByProduct = $this->getCategoryIdsByProduct($productIds);

        if (empty($categoryIdsByProduct)) {
            return [];
        }

        $categoryNames = $this->getCategoryNames($categoryIdsByProduct, $storeId);
        $result = [];

        foreach ($categoryIdsByProduct as $productId => $categoryIds) {
            $names = array_intersect_key($categoryNames, array_flip($categoryIds));
            $result[$productId] = implode(self::NAME_SEPARATOR, $names);
        }

        return $result;
    }

    protected function getCategoryIdsByProduct(array $productIds): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName('catalog_category_product'), ['product_id', 'category_id'])
            ->where('product_id IN (?)', $productIds)
            ->order('position ' . \Magento\Framework\DB\Select::SQL_ASC);

        $categoryIdsByProduct = [];

        foreach ($connection->fetchAll($select) as $row) {
            $categoryIdsByProduct[(int) $row['product_id']][] = (int) $row['category_id'];
        }

        return $categoryIdsByProduct;
    }

    protected function getCategoryNames(array $categoryIdsByProduct, int $storeId): array
    {
        $categoryIds = array_unique(array_merge(...array_values($categoryIdsByProduct)));

        $collection = $this->categoryCollectionFactory->create();
        $collection->setStoreId($storeId)
            ->addAttributeToSelect('name')
            ->addFieldToFilter('entity_id', ['in' => $categoryIds]);

        $names = [];

        foreach ($collection as $category) {
            $names[(int) $category->getId()] = (string) $category->getName();
        }

        return $names;
    }
}
