<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Adminhtml\Template\Edit;

class GenericButton
{
    public function __construct(
        protected \Magento\Backend\Block\Widget\Context $context,
        protected \Magento\Framework\Registry $registry
    ) {
    }

    public function getTemplateId(): ?int
    {
        $template = $this->registry->registry('llmentor_template');

        return $template ? (int) $template->getId() : null;
    }

    public function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }
}
