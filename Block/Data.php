<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block;

class Data extends \Magento\Framework\View\Element\Template implements \Magento\Framework\DataObject\IdentityInterface
{
    protected function _toHtml(): string
    {
        return (string) $this->getContentViewModel()?->getContent() . PHP_EOL;
    }

    public function getIdentities(): array
    {
        return [\MageSuite\Llmentor\Model\Template::CACHE_TAG];
    }

    protected function getContentViewModel(): ?\MageSuite\Llmentor\ViewModel\Content
    {
        $viewModel = $this->getData('view_model');

        return $viewModel instanceof \MageSuite\Llmentor\ViewModel\Content ? $viewModel : null;
    }
}
