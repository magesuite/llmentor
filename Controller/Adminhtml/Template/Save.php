<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Adminhtml\Template;

class Save extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Llmentor::template';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Llmentor\Service\TemplateSaveService $templateSaveService,
        protected \MageSuite\Llmentor\Service\ContentGeneratorService $contentGeneratorService,
        protected \Psr\Log\LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $postData = (array)$this->getRequest()->getPostValue();
        $formData = is_array($postData['data'] ?? null) ? $postData['data'] : (is_array($postData) ? $postData : []);
        $isGenerate = isset($formData['llmentor_action']) && $formData['llmentor_action'] === 'generate';
        unset($formData['llmentor_action']);

        $row = $this->templateSaveService->extractFormRow($formData);
        $contentBlocks = $this->templateSaveService->extractContentBlocks($formData, $postData);

        if ($contentBlocks !== null) {
            $row['content_blocks'] = $contentBlocks;
        }

        $storeId = $this->resolveStoreId($row);

        try {
            $template = $this->templateSaveService->saveFromFormData($row, $storeId);
            if ($isGenerate) {
                $this->contentGeneratorService->createWaitingRecord($template);
                $this->messageManager->addSuccessMessage(__('Content generation has been queued.'));
            } else {
                $this->messageManager->addSuccessMessage(__('Template has been saved.'));
            }
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);

            if ($isGenerate) {
                $this->messageManager->addErrorMessage(__('An error occurred while queuing content generation.'));
            } else {
                $this->messageManager->addErrorMessage(__('An error occurred while saving the template.'));
            }
        }

        return $resultRedirect->setPath('*/*/index', ['store' => $storeId, '_current' => true]);
    }

    protected function resolveStoreId(array $row): int
    {
        if (isset($row['store_id']) && $row['store_id'] !== '') {
            return (int) $row['store_id'];
        }

        return (int) $this->getRequest()->getParam('store', 0);
    }
}
