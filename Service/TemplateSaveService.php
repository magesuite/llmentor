<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Service;

class TemplateSaveService
{
    public function __construct(
        protected \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository,
        protected \MageSuite\Llmentor\Model\TemplateFactory $templateFactory,
        protected \MageSuite\Llmentor\Service\TemplateContentStatusService $templateContentStatusService
    ) {
    }

    public function saveFromFormData(array $row, int $storeId): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        $template = $this->templateRepository->getByStoreId($storeId);

        if ($template === null) {
            $template = $this->templateFactory->create();
        }

        $isActive = isset($row['is_active']) ? (int)$row['is_active'] : 0;
        $template->setIsActive($isActive);
        $template->setStoreId($storeId);

        if (isset($row['content_blocks']) && is_string($row['content_blocks'])) {
            $template->setContentBlocks($row['content_blocks']);
        }

        $template = $this->templateRepository->save($template);
        $this->templateContentStatusService->markOutdatedForTemplate($template);

        return $template;
    }

    public function extractFormRow(array $formData): array
    {
        if (isset($formData['template']) && is_array($formData['template'])) {
            return $formData['template'];
        }

        if (isset($formData['store_id']) || isset($formData['is_active'])) {
            return $formData;
        }

        $first = reset($formData);

        return is_array($first) ? $first : [];
    }

    public function extractContentBlocks(array $formData, array $postData): ?string
    {
        if (isset($postData['content_blocks']) && is_string($postData['content_blocks'])) {
            return $postData['content_blocks'];
        }

        if (isset($formData['content_blocks']) && is_string($formData['content_blocks'])) {
            return $formData['content_blocks'];
        }

        foreach ($formData as $value) {
            if (is_array($value) && isset($value['content_blocks']) && is_string($value['content_blocks'])) {
                return $value['content_blocks'];
            }
        }

        return null;
    }
}
