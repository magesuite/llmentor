<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Helper;

class Configuration
{
    protected const XML_PATH_ENABLED = 'llmentor/general/enabled';
    protected const XML_PATH_CRON_ENABLED = 'llmentor/cron/enabled';
    protected const XML_PATH_CRON_REGENERATE_ENABLED = 'llmentor/cron_regenerate/enabled';

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_ENABLED,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    public function isCronEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_CRON_ENABLED);
    }

    public function isRegenerateCronEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_CRON_REGENERATE_ENABLED);
    }
}
