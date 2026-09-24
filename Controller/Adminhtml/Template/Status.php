<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Adminhtml\Template;

class Status extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Llmentor::template';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Llmentor\Model\ResourceModel\TemplateContent $templateContentResource
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\Result\Json
    {
        $storeId = (int) $this->getRequest()->getParam('store', 0);
        $status = $this->templateContentResource->getStatusForStore($storeId);

        /** @var \Magento\Framework\Controller\Result\Json $result */
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);
        $result->setData(['status' => $status]);

        return $result;
    }
}
