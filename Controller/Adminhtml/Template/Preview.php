<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Adminhtml\Template;

class Preview extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Llmentor::template';
    protected const ALLOWED_TYPES = ['category_list', 'product_list'];

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Llmentor\Model\BlockGeneratorRegistry $blockGeneratorRegistry,
        protected \Psr\Log\LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);

        $type = trim((string)$this->getRequest()->getParam('type'));
        $dataParam = $this->getRequest()->getParam('data');
        $storeId = (int)$this->getRequest()->getParam('store');

        if ($type === '' || !in_array($type, self::ALLOWED_TYPES, true)) {
            $result->setData(['error' => (string) __('Invalid block type.'), 'content' => '']);
            return $result;
        }

        $data = [];
        if (is_array($dataParam)) {
            $data = $dataParam;
        } elseif (is_string($dataParam)) {
            $decoded = json_decode($dataParam, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        if (!isset($data['store_id'])) {
            $data['store_id'] = $storeId;
        }

        try {
            $generator = $this->blockGeneratorRegistry->get($type);

            if ($generator === null) {
                $result->setData(['error' => (string) __('Generator not found.'), 'content' => '']);
                return $result;
            }

            $content = $generator->execute($data);
            $result->setData(['content' => $content, 'error' => null]);
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);
            $result->setData([
                'error' => $exception->getMessage(),
                'content' => '',
            ]);
        }

        return $result;
    }
}
