<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Adminhtml\Template;

class Index extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Llmentor::template';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \Magento\Framework\View\Result\PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
    }

    public function execute()
    {
        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('MageSuite_Llmentor::template');
        $resultPage->getConfig()->getTitle()->prepend(__('LLMs Template'));
        $resultPage->addBreadcrumb(__('LLMs Template'), __('LLMs Template'));

        return $resultPage;
    }
}
