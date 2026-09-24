<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Adminhtml\Template\Edit;

class GenerateButton extends GenericButton implements
    \Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface
{
    public function getButtonData(): array
    {
        return [
            'label' => __('Generate'),
            'class' => 'save primary llmentor-generate-btn',
            'sort_order' => 85,
        ];
    }
}
