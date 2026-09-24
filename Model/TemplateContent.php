<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class TemplateContent extends \Magento\Framework\Model\AbstractModel implements
    \Magento\Framework\DataObject\IdentityInterface
{
    public const STATUS_WAITING = 'waiting';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_UPDATED = 'updated';
    public const STATUS_OUTDATED = 'outdated';

    protected $_cacheTag = \MageSuite\Llmentor\Model\Template::CACHE_TAG;

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Llmentor\Model\ResourceModel\TemplateContent::class);
    }

    public function getIdentities(): array
    {
        return [\MageSuite\Llmentor\Model\Template::CACHE_TAG];
    }
}
