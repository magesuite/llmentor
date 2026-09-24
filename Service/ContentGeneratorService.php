<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Service;

class ContentGeneratorService
{
    protected const BLOCK_SEPARATOR = "\n\n";

    public function __construct(
        protected \MageSuite\Llmentor\Model\BlockGeneratorRegistry $generator,
        protected \MageSuite\Llmentor\Model\Data\ContentBlocksDataBuilder $contentBlocksDataBuilder,
        protected \MageSuite\Llmentor\Service\TemplateContentStatusService $templateContentStatusService,
        protected \MageSuite\Llmentor\Model\TemplateContentDataResolver $templateContentDataResolver,
        protected \Magento\Store\Model\App\Emulation $appEmulation,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function createWaitingRecord(\MageSuite\Llmentor\Api\Data\TemplateInterface $template): void
    {
        $templateContentData = $this->templateContentDataResolver->getOrCreateForTemplate($template);
        $this->templateContentStatusService->createWaitingRecord($templateContentData);
    }

    public function execute(\MageSuite\Llmentor\Api\Data\TemplateContentDataInterface $templateContentData): void
    {
        $template = $templateContentData->getTemplate();
        $storeId = (int) ($template->getStoreId() ?? 0);
        $contentBlocksData = $this->contentBlocksDataBuilder->buildFromJson(
            $template->getContentBlocks() ?? '',
            $storeId
        );

        $this->templateContentStatusService->markProcessing($templateContentData);

        try {
            $content = $this->renderBlocks($contentBlocksData->getBlocks(), $storeId);
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('LLMentor: content generation failed for store %d.', $storeId),
                ['exception' => $exception]
            );
            $this->templateContentStatusService->markOutdated($templateContentData);

            throw $exception;
        }

        $this->templateContentStatusService->saveGeneratedContent($templateContentData, $content);
    }

    protected function renderBlocks(array $blocks, int $storeId): string
    {
        $parts = [];
        $emulatedStoreId = null;

        try {
            foreach ($blocks as $block) {
                $blockGenerator = $this->generator->get($block->getType());

                if ($blockGenerator === null) {
                    continue;
                }

                $blockData = $block->getData();
                $emulatedStoreId = $this->switchEmulation(
                    (int) ($blockData['store_id'] ?? $storeId),
                    $emulatedStoreId
                );
                $text = $blockGenerator->execute($blockData);

                if ($text !== '') {
                    $parts[] = $text;
                }
            }
        } finally {
            if ($emulatedStoreId !== null) {
                $this->appEmulation->stopEnvironmentEmulation();
            }
        }

        return implode(self::BLOCK_SEPARATOR, $parts);
    }

    protected function switchEmulation(int $blockStoreId, ?int $emulatedStoreId): ?int
    {
        if ($blockStoreId === $emulatedStoreId) {
            return $emulatedStoreId;
        }

        if ($emulatedStoreId !== null) {
            $this->appEmulation->stopEnvironmentEmulation();
        }

        if ($blockStoreId <= 0) {
            return null;
        }

        $this->appEmulation->startEnvironmentEmulation(
            $blockStoreId,
            \Magento\Framework\App\Area::AREA_FRONTEND,
            true
        );

        return $blockStoreId;
    }
}
