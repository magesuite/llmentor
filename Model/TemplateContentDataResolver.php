<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class TemplateContentDataResolver
{
    public function __construct(
        // phpcs:ignore Generic.Files.LineLength
        protected \MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory $templateContentCollectionFactory,
        protected \MageSuite\Llmentor\Model\TemplateContentFactory $templateContentFactory,
        protected \MageSuite\Llmentor\Model\Data\TemplateContentDataFactory $templateContentDataFactory
    ) {
    }

    public function getOrCreateForTemplate(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface {
        $model = $this->findModel($template) ?? $this->createModel($template);

        return $this->createData($model, $template);
    }

    public function getForTemplate(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): ?\MageSuite\Llmentor\Api\Data\TemplateContentDataInterface {
        $model = $this->findModel($template);

        return $model === null ? null : $this->createData($model, $template);
    }

    protected function findModel(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): ?\MageSuite\Llmentor\Model\TemplateContent {
        $collection = $this->templateContentCollectionFactory->create();
        $collection->addFieldToFilter('template_id', $template->getTemplateId())
            ->addFieldToFilter('store_id', $template->getStoreId() ?? 0)
            ->setPageSize(1);

        /** @var \MageSuite\Llmentor\Model\TemplateContent $model */
        $model = $collection->getFirstItem();

        return $model->getId() === null ? null : $model;
    }

    protected function createModel(
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): \MageSuite\Llmentor\Model\TemplateContent {
        $model = $this->templateContentFactory->create();
        $model->setData('template_id', $template->getTemplateId());
        $model->setData('store_id', $template->getStoreId() ?? 0);
        $model->save();

        return $model;
    }

    protected function createData(
        \MageSuite\Llmentor\Model\TemplateContent $model,
        \MageSuite\Llmentor\Api\Data\TemplateInterface $template
    ): \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface {
        return $this->templateContentDataFactory->create([
            \MageSuite\Llmentor\Model\Data\TemplateContentData::TEMPLATE_CONTENT_MODEL => $model,
            \MageSuite\Llmentor\Model\Data\TemplateContentData::TEMPLATE => $template,
        ]);
    }
}
