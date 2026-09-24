<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\ResourceModel\TemplateContent;

class Collection extends \Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection
{
    protected function _construct(): void
    {
        $this->_init(
            \MageSuite\Llmentor\Model\TemplateContent::class,
            \MageSuite\Llmentor\Model\ResourceModel\TemplateContent::class
        );
    }
}
