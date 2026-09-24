<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\TemplateContent;

class PendingTemplateResolver
{
    protected const MAX_RECORDS_PER_RUN = 20;

    protected ?\MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $pendingTemplate = null;

    public function __construct(
        // phpcs:ignore Generic.Files.LineLength
        protected \MageSuite\Llmentor\Model\ResourceModel\TemplateContent\CollectionFactory $templateContentCollectionFactory,
        protected \MageSuite\Llmentor\Api\TemplateRepositoryInterface $templateRepository,
        protected \MageSuite\Llmentor\Model\Data\TemplateContentDataFactory $templateContentDataFactory,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): ?\MageSuite\Llmentor\Api\Data\TemplateContentDataInterface
    {
        if ($this->pendingTemplate !== null) {
            return $this->pendingTemplate;
        }

        foreach ($this->getWaitingRecords() as $contentRecord) {
            $template = $this->getActiveTemplate($contentRecord);

            if ($template === null) {
                $this->skipUnusableRecord($contentRecord);
                continue;
            }

            $this->pendingTemplate = $this->templateContentDataFactory->create([
                \MageSuite\Llmentor\Model\Data\TemplateContentData::TEMPLATE_CONTENT_MODEL => $contentRecord,
                \MageSuite\Llmentor\Model\Data\TemplateContentData::TEMPLATE => $template,
            ]);

            return $this->pendingTemplate;
        }

        return null;
    }

    protected function getWaitingRecords(): array
    {
        $collection = $this->templateContentCollectionFactory->create();
        $collection->addFieldToFilter('status', \MageSuite\Llmentor\Model\TemplateContent::STATUS_WAITING)
            ->setOrder('updated_at', \Magento\Framework\DB\Select::SQL_ASC)
            ->setPageSize(self::MAX_RECORDS_PER_RUN);

        return $collection->getItems();
    }

    protected function getActiveTemplate(
        \MageSuite\Llmentor\Model\TemplateContent $contentRecord
    ): ?\MageSuite\Llmentor\Api\Data\TemplateInterface {
        $templateId = (int) $contentRecord->getData('template_id');

        if ($templateId <= 0) {
            return null;
        }

        try {
            $template = $this->templateRepository->getById($templateId);
        } catch (\Magento\Framework\Exception\NoSuchEntityException $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);

            return null;
        }

        return $template->getIsActive() === 1 ? $template : null;
    }

    protected function skipUnusableRecord(\MageSuite\Llmentor\Model\TemplateContent $contentRecord): void
    {
        $this->logger->warning(
            'LLMentor: skipping queued content of a missing or inactive template.',
            [
                'entity_id' => (int) $contentRecord->getId(),
                'template_id' => (int) $contentRecord->getData('template_id'),
            ]
        );

        try {
            $contentRecord->setData('status', \MageSuite\Llmentor\Model\TemplateContent::STATUS_OUTDATED);
            $contentRecord->save();
        } catch (\Exception $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
        }
    }
}
