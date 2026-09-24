<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Service;

class TemplateContentStatusService
{
    public function __construct(
        protected \MageSuite\Llmentor\Model\TemplateContentDataResolver $templateContentDataResolver
    ) {
    }

    public function createWaitingRecord(
        \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData
    ): void {
        $this->setStatus($templateContentData, \MageSuite\Llmentor\Model\TemplateContent::STATUS_WAITING);
    }

    public function markProcessing(
        \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData
    ): void {
        $this->setStatus($templateContentData, \MageSuite\Llmentor\Model\TemplateContent::STATUS_PROCESSING);
    }

    public function saveGeneratedContent(
        \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData,
        string $content
    ): void {
        $model = $templateContentData->getTemplateContentModel();
        $model->setData('content', $content);
        $model->setData('status', \MageSuite\Llmentor\Model\TemplateContent::STATUS_UPDATED);
        $model->save();
    }

    public function markOutdatedForTemplate(\MageSuite\Llmentor\Api\Data\TemplateInterface $template): void
    {
        $templateContentData = $this->templateContentDataResolver->getForTemplate($template);

        if ($templateContentData === null) {
            return;
        }

        $this->markOutdated($templateContentData);
    }

    public function markOutdated(\MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData): void
    {
        $this->setStatus($templateContentData, \MageSuite\Llmentor\Model\TemplateContent::STATUS_OUTDATED);
    }

    protected function setStatus(
        \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData,
        string $status
    ): void {
        $model = $templateContentData->getTemplateContentModel();
        $model->setData('status', $status);
        $model->save();
    }
}
