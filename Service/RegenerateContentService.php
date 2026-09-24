<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Service;

class RegenerateContentService
{
    public function __construct(
        protected \MageSuite\Llmentor\Model\ActiveTemplatesProvider $activeTemplatesProvider,
        protected \MageSuite\Llmentor\Model\TemplateContentDataResolver $templateContentDataResolver,
        protected \MageSuite\Llmentor\Service\TemplateContentStatusService $templateContentStatusService,
        protected \MageSuite\Llmentor\Service\ContentGeneratorService $contentGeneratorService,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        foreach ($this->activeTemplatesProvider->getActiveTemplates() as $template) {
            $this->regenerateTemplate($template);
        }
    }

    protected function regenerateTemplate(\MageSuite\Llmentor\Api\Data\TemplateInterface $template): void
    {
        try {
            $templateContentData = $this->templateContentDataResolver->getOrCreateForTemplate($template);
            $this->templateContentStatusService->createWaitingRecord($templateContentData);
            $this->contentGeneratorService->execute($templateContentData);
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('LLMentor: regeneration failed for template %d.', (int) $template->getTemplateId()),
                ['exception' => $exception]
            );
        }
    }
}
