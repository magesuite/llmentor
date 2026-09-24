<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Index;

class Index implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    protected const HTTP_NOT_FOUND = 404;
    protected const LAYOUT_HANDLE = 'llmentor_index_index';
    protected const CONTENT_TYPE = 'text/plain';

    public function __construct(
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory,
        protected \Magento\Framework\Controller\Result\RawFactory $resultRawFactory,
        protected \MageSuite\Llmentor\ViewModel\Content $content
    ) {
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        if ($this->content->getContent() === null) {
            return $this->createNotFoundResult();
        }

        $resultPage = $this->resultPageFactory->create(true);
        $resultPage->addHandle(self::LAYOUT_HANDLE);
        $resultPage->setHeader('Content-Type', self::CONTENT_TYPE);

        return $resultPage;
    }

    protected function createNotFoundResult(): \Magento\Framework\Controller\Result\Raw
    {
        $result = $this->resultRawFactory->create();
        $result->setHttpResponseCode(self::HTTP_NOT_FOUND);
        $result->setHeader('Content-Type', self::CONTENT_TYPE);
        $result->setContents('');

        return $result;
    }
}
