<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\ResourceModel\Template;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    protected $_idFieldName = 'template_id';

    protected function _construct(): void
    {
        $this->_init(
            \MageSuite\Llmentor\Model\Template::class,
            \MageSuite\Llmentor\Model\ResourceModel\Template::class
        );
    }
}
