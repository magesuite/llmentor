<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\ResourceModel;

class Template extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('llmentor_template', 'template_id');
    }
}
