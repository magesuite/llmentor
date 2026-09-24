<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Adminhtml\Template\Edit;

class ContentBlocksConstructor extends \Magento\Framework\View\Element\Template
{
    public function __construct(
        \Magento\Framework\View\Element\Template\Context $context,
        protected \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository,
        protected \Magento\Framework\App\RequestInterface $request,
        protected \Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $categoryCollectionFactory,
        protected \MageSuite\Llmentor\Model\CategoryLinkFieldProvider $categoryLinkFieldProvider,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    protected function _prepareLayout(): \Magento\Framework\View\Element\Template
    {
        $viewModel = $this->getData('view_model');

        if ($viewModel !== null) {
            foreach ($this->getChildNames() as $childName) {
                $child = $this->getChildBlock($childName);
                if ($child !== null) {
                    $child->setData('view_model', $viewModel);
                }
            }
        }

        return parent::_prepareLayout();
    }

    public function getCategoryOptionsJson(): string
    {
        $rootId = \Magento\Catalog\Model\Category::TREE_ROOT_ID;
        $categoryById = [$rootId => ['value' => $rootId, 'optgroup' => []]];

        foreach ($this->getCategoryCollection() as $category) {
            $categoryId = (int) $category->getId();
            $parentId = (int) $category->getParentId();

            foreach ([$categoryId, $parentId] as $id) {
                if (!isset($categoryById[$id])) {
                    $categoryById[$id] = ['value' => $id, 'optgroup' => []];
                }
            }

            $categoryById[$categoryId]['label'] = $category->getName();
            $categoryById[$categoryId]['is_active'] = $category->getIsActive();
            $categoryById[$parentId]['optgroup'][] = &$categoryById[$categoryId];
        }

        return (string) json_encode($categoryById[$rootId]['optgroup'] ?? []);
    }

    protected function getCategoryCollection(): \Magento\Catalog\Model\ResourceModel\Category\Collection
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->setStoreId((int)$this->request->getParam('store'))
            ->addAttributeToSelect(['name', 'is_active'])
            ->addAttributeToFilter(
                $this->categoryLinkFieldProvider->get(),
                ['neq' => \Magento\Catalog\Model\Category::TREE_ROOT_ID]
            )
            ->addOrder('path', \Magento\Framework\DB\Select::SQL_ASC);

        return $collection;
    }

    public function getStoresJson(): string
    {
        $storesData = [];

        foreach ($this->storeManager->getStores(true) as $store) {
            $storesData[] = [
                'id' => (int) $store->getId(),
                'name' => (string) $store->getName(),
                'code' => (string) $store->getCode(),
            ];
        }

        return json_encode($storesData);
    }

    public function getDefaultBlockStoreId(): int
    {
        $stores = $this->storeManager->getStores(true);
        $defaultId = 0;

        foreach ($stores as $store) {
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

    public function getProductSearchUrl(): string
    {
        $urlBlock = $this->getLayout()->getBlock('llmentor.product.search.url');

        if ($urlBlock instanceof \MageSuite\Llmentor\Block\Adminhtml\Template\Edit\ProductSearchUrl) {
            return $urlBlock->getProductSearchUrl();
        }

        return $this->getUrl('llmentor/template/productSearch', ['_secure' => true]);
    }

    public function getInitialBlocks(): string
    {
        $storeId = (int) $this->request->getParam('store');
        $template = $this->templateRepository->getByStoreId($storeId);

        if ($template === null) {
            return '[]';
        }

        $contentBlocks = $template->getContentBlocks();

        if ($contentBlocks === null || $contentBlocks === '' || !is_string($contentBlocks)) {
            return '[]';
        }

        $decoded = json_decode($contentBlocks, true);

        return is_array($decoded) ? json_encode($decoded) : '[]';
    }

    public function getCurrentStoreId(): int
    {
        return (int)$this->request->getParam('store');
    }

    public function getContentStatusUrl(): string
    {
        $storeId = (int)$this->request->getParam('store');

        return $this->getUrl('llmentor/template/status', ['_query' => ['store' => $storeId]]);
    }

    public function getBlockPreviewUrl(): string
    {
        return $this->getUrl('llmentor/template/preview', ['_secure' => true, '_current' => true]);
    }
}
