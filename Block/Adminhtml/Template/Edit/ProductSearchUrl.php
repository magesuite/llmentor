<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Adminhtml\Template\Edit;

class ProductSearchUrl extends \Magento\Framework\View\Element\Template
{
    public function getProductSearchUrl(): string
    {
        return (string)$this->getData('product_search_url');
    }
}
