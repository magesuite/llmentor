<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class ActiveTemplatesProvider
{
    public function __construct(
        protected \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository,
        protected \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    public function getActiveTemplates(): array
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter('is_active', 1)
            ->create();
        $searchResults = $this->templateRepository->getList($searchCriteria);

        return $searchResults->getItems();
    }
}
