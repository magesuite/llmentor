<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Cron;

class GenerateContent
{
    public function __construct(
        protected \MageSuite\Llmentor\Helper\Configuration $configuration,
        protected \MageSuite\Llmentor\Model\TemplateContent\PendingTemplateResolver $pendingTemplateResolver,
        protected \MageSuite\Llmentor\Service\ContentGeneratorService $contentGeneratorService,
        protected \Psr\Log\LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->configuration->isCronEnabled()) {
            return;
        }

        $templateContentData = $this->pendingTemplateResolver->execute();

        if ($templateContentData === null) {
            return;
        }

        try {
            $this->contentGeneratorService->execute($templateContentData);
        } catch (\Throwable $exception) {
            $this->logger->error('LLMentor: scheduled content generation failed.', ['exception' => $exception]);
        }
    }
}
