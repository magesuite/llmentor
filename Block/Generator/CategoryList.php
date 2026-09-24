<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator;

class CategoryList implements \MageSuite\Llmentor\Api\BlockGeneratorInterface
{
    protected const TYPE_LINKS = 'links';
    protected const TYPE_BLOCK = 'block';
    protected const BASE_ATTRIBUTES = ['name'];
    protected const BLOCK_ATTRIBUTES = ['name', 'description'];

    public function __construct(
        protected \Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $categoryCollectionFactory,
        protected \MageSuite\Llmentor\Model\CategoryLinkFieldProvider $categoryLinkFieldProvider,
        protected \MageSuite\Llmentor\Block\Generator\Output\LinksOutputBuilder $linksOutputBuilder,
        protected \MageSuite\Llmentor\Block\Generator\Output\BlockOutputBuilder $blockOutputBuilder,
        // phpcs:ignore Generic.Files.LineLength
        protected \MageSuite\Llmentor\Block\Generator\Output\BlockDataProvider\CategoryBlockDataProviderFactory $categoryBlockDataProviderFactory,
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
        $categoryIds = $this->resolveCategoryIds($data);

        if ($categoryIds === null) {
            return $header;
        }

        $blockType = (string) ($data['type'] ?? self::TYPE_LINKS);
        $template = trim((string) ($data['template'] ?? ''));
        $collection = $this->buildCollection($storeId, $categoryIds, $blockType, $template);

        [$lines, $lineSeparator] = $this->buildLines($collection, $storeId, $blockType, $template);

        return $this->formatOutput($header, $lines, $lineSeparator);
    }

    protected function buildLines(
        \Magento\Catalog\Model\ResourceModel\Category\Collection $collection,
        int $storeId,
        string $blockType,
        string $template
    ): array {
        if ($blockType === self::TYPE_LINKS) {
            return [$this->buildLinksLines($collection), "\n"];
        }

        if ($blockType === self::TYPE_BLOCK && $template !== '') {
            return [$this->buildBlockLines($collection, $storeId, $template), "\n\n"];
        }

        return [$this->buildNamesLines($collection), "\n"];
    }

    protected function buildLinksLines(
        \Magento\Catalog\Model\ResourceModel\Category\Collection $collection
    ): array {
        return $this->linksOutputBuilder->buildLines(
            $collection,
            function ($category) {
                return $category->getUrl();
            },
            function ($category) {
                return trim((string) ($category->getName() ?? ''));
            }
        );
    }

    protected function buildBlockLines(
        \Magento\Catalog\Model\ResourceModel\Category\Collection $collection,
        int $storeId,
        string $template
    ): array {
        $lines = [];

        foreach ($collection as $category) {
            $provider = $this->categoryBlockDataProviderFactory->create([
                'category' => $category,
                'storeId' => $storeId,
            ]);
            $lines[] = $this->blockOutputBuilder->render($template, $provider);
        }

        return $lines;
    }

    protected function buildNamesLines(
        \Magento\Catalog\Model\ResourceModel\Category\Collection $collection
    ): array {
        $lines = [];

        foreach ($collection as $category) {
            $lines[] = $category->getName();
        }

        return $lines;
    }

    protected function resolveCategoryIds(array $data): ?array
    {
        if (!empty($data['all']) || !empty($data['all_categories'])) {
            return [];
        }

        $categoryIds = $data['category_ids'] ?? (isset($data['category_id']) ? [$data['category_id']] : []);

        if (!is_array($categoryIds)) {
            $categoryIds = $categoryIds ? [$categoryIds] : [];
        }

        $categoryIds = array_filter(array_map('intval', $categoryIds));

        return empty($categoryIds) ? null : $categoryIds;
    }

    protected function buildCollection(
        int $storeId,
        array $categoryIds,
        string $blockType,
        string $template
    ): \Magento\Catalog\Model\ResourceModel\Category\Collection {
        $linkField = $this->categoryLinkFieldProvider->get();
        $collection = $this->categoryCollectionFactory->create();
        $collection->setStoreId($storeId)
            ->addIsActiveFilter()
            ->addAttributeToSelect($this->getRequiredAttributes($blockType, $template))
            ->addAttributeToFilter($linkField, ['neq' => \Magento\Catalog\Model\Category::TREE_ROOT_ID])
            ->addAttributeToFilter('parent_id', ['neq' => \Magento\Catalog\Model\Category::TREE_ROOT_ID])
            ->joinUrlRewrite();

        if (empty($categoryIds)) {
            $collection->addOrder('path', \Magento\Framework\DB\Select::SQL_ASC);

            return $collection;
        }

        $collection->addFieldToFilter($linkField, ['in' => $categoryIds]);

        return $collection;
    }

    protected function getRequiredAttributes(string $blockType, string $template): array
    {
        if ($blockType !== self::TYPE_BLOCK || $template === '') {
            return self::BASE_ATTRIBUTES;
        }

        return self::BLOCK_ATTRIBUTES;
    }

    protected function formatOutput(string $header, array $lines, string $lineSeparator = "\n"): string
    {
        $body = implode($lineSeparator, $lines);

        return $header !== '' ? $header . "\n\n" . $body : $body;
    }
}
