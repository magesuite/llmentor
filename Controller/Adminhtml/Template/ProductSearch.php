<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Controller\Adminhtml\Template;

class ProductSearch extends \Magento\Backend\App\Action implements \Magento\Framework\App\Action\HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MageSuite_Llmentor::template';
    protected const VALUE_SEPARATOR = ',';

    public function __construct(
        \Magento\Backend\App\Action\Context $context,
        protected \MageSuite\Llmentor\Model\Product\SearchProvider $productSearchProvider,
        protected \Psr\Log\LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    public function execute(): \Magento\Framework\Controller\ResultInterface
    {
        try {
            return $this->createJsonResult(['items' => $this->getItems()]);
        } catch (\Throwable $exception) {
            $this->logger->error($exception->getMessage(), ['exception' => $exception]);

            return $this->createJsonResult(['error' => $exception->getMessage(), 'items' => []]);
        }
    }

    protected function getItems(): array
    {
        $limit = $this->getLimit();

        $productIds = $this->getListParam('ids');

        if (!empty($productIds)) {
            return $this->productSearchProvider->getByIds($productIds, $limit);
        }

        $skus = $this->getListParam('skus');

        if (!empty($skus)) {
            return $this->productSearchProvider->getBySkus($skus, $limit);
        }

        return $this->productSearchProvider->searchByPhrase((string) $this->getRequest()->getParam('q'), $limit);
    }

    protected function getListParam(string $paramName): array
    {
        $value = $this->getRequest()->getParam($paramName);

        if (is_array($value)) {
            return $value;
        }

        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        return explode(self::VALUE_SEPARATOR, $value);
    }

    protected function getLimit(): int
    {
        return (int) $this->getRequest()->getParam(
            'limit',
            \MageSuite\Llmentor\Model\Product\SearchProvider::DEFAULT_LIMIT
        );
    }

    protected function createJsonResult(array $data): \Magento\Framework\Controller\Result\Json
    {
        /** @var \Magento\Framework\Controller\Result\Json $result */
        $result = $this->resultFactory->create(\Magento\Framework\Controller\ResultFactory::TYPE_JSON);
        $result->setData($data);

        return $result;
    }
}
