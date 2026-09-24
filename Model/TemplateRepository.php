<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class TemplateRepository implements \MageSuite\Llmentor\Api\TemplateRepositoryInterface
{
    protected array $instancesById = [];

    public function __construct(
        protected \MageSuite\Llmentor\Model\TemplateFactory $templateFactory,
        protected \MageSuite\Llmentor\Model\ResourceModel\Template $resource,
        protected \Magento\Framework\Api\SearchResultsInterfaceFactory $searchResultsFactory,
        protected \MageSuite\Llmentor\Model\ResourceModel\Template\CollectionFactory $collectionFactory,
        protected \Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface $collectionProcessor,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function getById(int $templateId): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        if (!isset($this->instancesById[$templateId])) {
            $template = $this->templateFactory->create();
            $this->resource->load($template, $templateId);

            if (!$template->getTemplateId()) {
                throw new \Magento\Framework\Exception\NoSuchEntityException(
                    __('Template with id "%1" does not exist.', $templateId)
                );
            }

            $this->instancesById[$templateId] = $template;
        }

        return $this->instancesById[$templateId];
    }

    public function getByStoreId(int $storeId): ?\MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        $collection = $this->collectionFactory->create();

        if ($storeId === 0) {
            $collection->addFieldToFilter('store_id', [['null' => true], ['eq' => 0]]);
        } else {
            $collection->addFieldToFilter('store_id', $storeId);
        }

        $collection->setPageSize(1);
        /** @var \MageSuite\Llmentor\Model\Template $template */
        $template = $collection->getFirstItem();

        return $template->getTemplateId() ? $template : null;
    }

    public function save(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): \MageSuite\Llmentor\Api\Data\TemplateInterface {
        try {
            $this->resource->save($template);
        } catch (\Exception $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);

            throw new \Magento\Framework\Exception\CouldNotSaveException(__($exception->getMessage()), $exception);
        }

        unset($this->instancesById[(int) $template->getTemplateId()]);

        return $template;
    }

    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
    ): \Magento\Framework\Api\SearchResultsInterface {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function delete(\MageSuite\Llmentor\Api\Data\TemplateInterface $template): bool
    {
        $templateId = (int) $template->getTemplateId();

        try {
            $this->resource->delete($template);
        } catch (\Exception $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);

            throw new \Magento\Framework\Exception\CouldNotDeleteException(__($exception->getMessage()), $exception);
        }

        unset($this->instancesById[$templateId]);

        return true;
    }

    public function deleteById(int $templateId): bool
    {
        return $this->delete($this->getById($templateId));
    }
}
