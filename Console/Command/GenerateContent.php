<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Console\Command;

class GenerateContent extends \Symfony\Component\Console\Command\Command
{
    protected const ARGUMENT_STORE_ID = 'store_id';

    public function __construct(
        protected \Magento\Framework\App\State $appState,
        protected \MageSuite\Llmentor\Model\TemplateRepositoryFactory $templateRepositoryFactory,
        protected \MageSuite\Llmentor\Model\TemplateContentDataResolverFactory $templateContentDataResolverFactory,
        // phpcs:ignore Generic.Files.LineLength
        protected \MageSuite\Llmentor\Service\TemplateContentStatusServiceFactory $templateContentStatusServiceFactory,
        protected \MageSuite\Llmentor\Service\ContentGeneratorServiceFactory $contentGeneratorServiceFactory,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('llmentor:content:generate');
        $this->setDescription('Generate LLM template content for the given store.');
        $this->addArgument(
            self::ARGUMENT_STORE_ID,
            \Symfony\Component\Console\Input\InputArgument::REQUIRED,
            'Store ID'
        );
    }

    protected function execute(
        \Symfony\Component\Console\Input\InputInterface $input,
        \Symfony\Component\Console\Output\OutputInterface $output
    ): int {
        $storeId = (int) $input->getArgument(self::ARGUMENT_STORE_ID);

        return (int) $this->appState->emulateAreaCode(
            \Magento\Framework\App\Area::AREA_FRONTEND,
            [$this, 'generateContent'],
            [$storeId, $output]
        );
    }

    public function generateContent(int $storeId, \Symfony\Component\Console\Output\OutputInterface $output): int
    {
        $template = $this->templateRepositoryFactory->create()->getByStoreId($storeId);

        if ($template === null) {
            $output->writeln(sprintf('<error>No template found for store ID: %d</error>', $storeId));

            return \Symfony\Component\Console\Command\Command::FAILURE;
        }

        try {
            $templateContentData = $this->templateContentDataResolverFactory->create()
                ->getOrCreateForTemplate($template);
            $this->templateContentStatusServiceFactory->create()->createWaitingRecord($templateContentData);
            $this->contentGeneratorServiceFactory->create()->execute($templateContentData);
        } catch (\Throwable $exception) {
            $output->writeln(sprintf('<error>Error: %s</error>', $exception->getMessage()));

            return \Symfony\Component\Console\Command\Command::FAILURE;
        }

        $output->writeln(sprintf('<info>Content generated successfully for store ID: %d</info>', $storeId));

        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }
}
