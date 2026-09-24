<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Api;

interface TemplateRepositoryInterface
{
    /**
     * @param int $templateId
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getById(int $templateId): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @param int $storeId
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface|null
     */
    public function getByStoreId(int $storeId): ?\MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @param \MageSuite\Llmentor\Api\Data\TemplateInterface $template
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     * @throws \Magento\Framework\Exception\CouldNotSaveException
     */
    public function save(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Magento\Framework\Api\SearchResultsInterface
     */
    public function getList(
        \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
    ): \Magento\Framework\Api\SearchResultsInterface;

    /**
     * @param \MageSuite\Llmentor\Api\Data\TemplateInterface $template
     * @return bool
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function delete(\MageSuite\Llmentor\Api\Data\TemplateInterface $template): bool;

    /**
     * @param int $templateId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\CouldNotDeleteException
     */
    public function deleteById(int $templateId): bool;
}
