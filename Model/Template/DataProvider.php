<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Template;

class DataProvider extends \Magento\Ui\DataProvider\AbstractDataProvider
{
    protected array $loadedData = [];

    protected \Magento\Framework\App\RequestInterface $request;

    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        \MageSuite\Llmentor\Model\ResourceModel\Template\CollectionFactory $collectionFactory,
        \Magento\Framework\App\RequestInterface $request,
        array $meta = [],
        array $data = []
    ) {
        $this->request = $request;
        $this->collection = $collectionFactory->create();
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    public function getData()
    {
        if (!empty($this->loadedData)) {
            return $this->loadedData;
        }

        $storeId = (int)$this->request->getParam('store');
        $requestId = $this->request->getParam($this->getRequestFieldName());
        $rowKey = $requestId !== null ? (string) $requestId : '';
        $template = $this->getTemplate($storeId);

        if ($template->getId() !== null) {
            $data = $template->getData();
            $contentJson = $template->getContentBlocks();
            $data['content_blocks'] = is_string($contentJson) && $contentJson !== '' ? $contentJson : '[]';
        } else {
            $data = [
                'content_blocks' => '[]',
            ];
        }

        $data['store_id'] = (string) $storeId;
        $this->loadedData[$rowKey] = $data;

        return $this->loadedData;
    }

    protected function getTemplate(int $storeId): \Magento\Framework\DataObject
    {
        $this->collection->getSelect()->reset(\Magento\Framework\DB\Select::WHERE);
        if ($storeId === 0) {
            $this->collection->addFieldToFilter('store_id', [['null' => true], ['eq' => 0]]);
        } else {
            $this->collection->addFieldToFilter('store_id', $storeId);
        }
        $template = $this->collection->getFirstItem();

        return $template;
    }
}
