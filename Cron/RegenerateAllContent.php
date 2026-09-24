<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Cron;

class RegenerateAllContent
{
    public function __construct(
        protected \MageSuite\Llmentor\Helper\Configuration $configuration,
        protected \MageSuite\Llmentor\Service\RegenerateContentService $regenerateContentService
    ) {
    }

    public function execute(): void
    {
        if (!$this->configuration->isRegenerateCronEnabled()) {
            return;
        }

        $this->regenerateContentService->execute();
    }
}
