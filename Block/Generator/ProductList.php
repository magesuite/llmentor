<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator;

class ProductList implements \MageSuite\Llmentor\Api\BlockGeneratorInterface
{
    protected const TYPE_LINKS = 'links';
    protected const TYPE_BLOCK = 'block';
    protected const CATEGORIES_PLACEHOLDER = '{{product.categories}}';
    protected const BASE_ATTRIBUTES = ['name', 'sku', 'url_key'];
    protected const BLOCK_ATTRIBUTES = ['name', 'sku', 'short_description', 'created_at', 'updated_at', 'url_key'];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory $productCollectionFactory,
        protected \MageSuite\Llmentor\Block\Generator\Output\LinksOutputBuilder $linksOutputBuilder,
        protected \MageSuite\Llmentor\Block\Generator\Output\BlockOutputBuilder $blockOutputBuilder,
        protected \MageSuite\Llmentor\Model\ProductCategoryNamesResolver $productCategoryNamesResolver,
        // phpcs:ignore Generic.Files.LineLength
        protected \MageSuite\Llmentor\Block\Generator\Output\BlockDataProvider\ProductBlockDataProviderFactory $productBlockDataProviderFactory,
        protected \MageSuite\Llmentor\Model\DefaultStoreIdResolver $defaultStoreIdResolver
    ) {
    }

    public function execute(array $data): string
    {
        $storeId = (int) ($data['store_id'] ?? 0);

        if ($storeId <= 0) {
            $storeId = $this->defaultStoreIdResolver->resolve();
        }
        $header = trim((string) ($data['header'] ?? ''));
        $conditions = $this->normalizeConditions($data['conditions'] ?? []);
        $aggregator = (string) ($data['conditions_aggregator'] ?? 'any');

        $productIds = $this->resolveProductIds($conditions, $storeId, $aggregator);

        if (empty($productIds)) {
            return $header;
        }

        $type = (string) ($data['type'] ?? self::TYPE_LINKS);
        $template = trim((string) ($data['template'] ?? ''));
        $collection = $this->buildCollection(array_keys($productIds), $storeId, $type, $template);

        [$lines, $lineSeparator] = $this->buildLines($collection, $storeId, $type, $template);

        return $this->formatOutput($header, $lines, $lineSeparator);
    }

    protected function normalizeConditions(mixed $conditions): array
    {
        if (!is_array($conditions)) {
            return [];
        }

        $normalized = [];

        foreach ($conditions as $condition) {
            $normalizedCondition = $this->normalizeCondition($condition);

            if ($normalizedCondition !== null) {
                $normalized[] = $normalizedCondition;
            }
        }

        return $normalized;
    }

    protected function normalizeCondition(mixed $condition): ?array
    {
        if (!is_array($condition)) {
            return null;
        }

        $attribute = $condition['attribute'] ?? '';
        $value = (string) ($condition['value'] ?? '');

        if ($value === '') {
            return null;
        }

        if ($attribute === 'sku') {
            $skus = $this->parseSkus($value);

            return empty($skus) ? null : ['attribute' => 'sku', 'skus' => $skus];
        }

        if ($attribute === 'category') {
            $categoryIds = $this->parseCategoryIds($value);

            return empty($categoryIds) ? null : ['attribute' => 'category', 'categoryIds' => $categoryIds];
        }

        return null;
    }

    protected function parseSkus(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    protected function parseCategoryIds(string $value): array
    {
        return array_filter(array_map('intval', explode(',', $value)));
    }

    protected function resolveProductIds(array $conditions, int $storeId, string $aggregator = 'any'): array
    {
        $sets = [];

        foreach ($conditions as $condition) {
            if ($condition['attribute'] === 'sku') {
                $sets[] = array_flip($this->getProductIdsBySkus($condition['skus'], $storeId));
                continue;
            }

            $sets[] = array_flip($this->getProductIdsByCategoryIds($condition['categoryIds'], $storeId));
        }

        if (empty($sets)) {
            return [];
        }

        if ($aggregator === 'all') {
            return $this->intersectProductIdSets($sets);
        }

        return $this->mergeProductIdSets($sets);
    }

    protected function intersectProductIdSets(array $sets): array
    {
        $result = array_shift($sets);

        foreach ($sets as $set) {
            $result = array_intersect_key($result, $set);
        }

        return $result;
    }

    protected function mergeProductIdSets(array $sets): array
    {
        return array_replace(...$sets);
    }

    protected function getProductIdsBySkus(array $skus, int $storeId): array
    {
        $collection = $this->productCollectionFactory->create();
        $collection->setStoreId($storeId)
            ->addAttributeToFilter('sku', ['in' => $skus]);

        return array_map('intval', $collection->getAllIds());
    }

    protected function getProductIdsByCategoryIds(array $categoryIds, int $storeId): array
    {
        $collection = $this->productCollectionFactory->create();
        $collection->setStoreId($storeId)
            ->joinField(
                'category_id',
                'catalog_category_product',
                'category_id',
                'product_id=entity_id',
                [],
                'inner'
            )
            ->addFieldToFilter('category_id', ['in' => $categoryIds]);

        return array_unique(array_map('intval', $collection->getAllIds()));
    }

    protected function buildCollection(
        array $productIds,
        int $storeId,
        string $type,
        string $template
    ): \Magento\Catalog\Model\ResourceModel\Product\Collection {
        $collection = $this->productCollectionFactory->create();
        $collection->addStoreFilter($storeId)
            ->addFieldToFilter('status', \Magento\Catalog\Model\Product\Attribute\Source\Status::STATUS_ENABLED)
            ->addFieldToFilter(
                'visibility',
                ['neq' => \Magento\Catalog\Model\Product\Visibility::VISIBILITY_NOT_VISIBLE]
            )
            ->addFieldToFilter('entity_id', ['in' => $productIds])
            ->addAttributeToSelect($this->getRequiredAttributes($type, $template))
            ->addUrlRewrite();

        return $collection;
    }

    protected function getRequiredAttributes(string $type, string $template): array
    {
        if ($type !== self::TYPE_BLOCK || $template === '') {
            return self::BASE_ATTRIBUTES;
        }

        return self::BLOCK_ATTRIBUTES;
    }

    protected function buildLines(
        \Magento\Catalog\Model\ResourceModel\Product\Collection $collection,
        int $storeId,
        string $type,
        string $template
    ): array {
        if ($type === self::TYPE_LINKS) {
            return [$this->buildLinksLines($collection), "\n"];
        }

        if ($type === self::TYPE_BLOCK && $template !== '') {
            return [$this->buildBlockLines($collection, $storeId, $template), "\n\n"];
        }

        return [$this->buildDefaultLines($collection), "\n"];
    }

    protected function buildLinksLines(
        \Magento\Catalog\Model\ResourceModel\Product\Collection $collection
    ): array {
        return $this->linksOutputBuilder->buildLines(
            $collection,
            function ($product) {
                return $product->getProductUrl();
            },
            function ($product) {
                return $this->formatProductLabel($product);
            }
        );
    }

    protected function buildBlockLines(
        \Magento\Catalog\Model\ResourceModel\Product\Collection $collection,
        int $storeId,
        string $template
    ): array {
        $products = $collection->getItems();
        $categoryNames = $this->resolveCategoryNames(array_keys($products), $storeId, $template);
        $lines = [];

        foreach ($products as $product) {
            $provider = $this->productBlockDataProviderFactory->create([
                'product' => $product,
                'storeId' => $storeId,
                'categoryNames' => $categoryNames[(int) $product->getId()] ?? '',
            ]);
            $lines[] = $this->blockOutputBuilder->render($template, $provider);
        }

        return $lines;
    }

    protected function resolveCategoryNames(array $productIds, int $storeId, string $template): array
    {
        if (!str_contains($template, self::CATEGORIES_PLACEHOLDER)) {
            return [];
        }

        return $this->productCategoryNamesResolver->resolveMultiple($productIds, $storeId);
    }

    protected function buildDefaultLines(\Magento\Catalog\Model\ResourceModel\Product\Collection $collection): array
    {
        $lines = [];

        foreach ($collection as $product) {
            $lines[] = $this->formatProductLabel($product);
        }

        return $lines;
    }

    protected function formatProductLabel(\Magento\Catalog\Api\Data\ProductInterface $product): string
    {
        return trim(((string) $product->getSku()) . ' - ' . ((string) $product->getName()));
    }

    protected function formatOutput(string $header, array $lines, string $lineSeparator): string
    {
        $body = implode($lineSeparator, $lines);

        return $header !== '' ? $header . "\n\n" . $body : $body;
    }
}
