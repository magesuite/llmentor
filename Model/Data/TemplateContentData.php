<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Data;

class TemplateContentData extends \Magento\Framework\DataObject implements
    \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface
{
    public const TEMPLATE_CONTENT_MODEL = 'template_content_model';
    public const TEMPLATE = 'template';

    public function getTemplateContentModel(): \MageSuite\Llmentor\Model\TemplateContent
    {
        $model = $this->getData(self::TEMPLATE_CONTENT_MODEL);

        if (!$model instanceof \MageSuite\Llmentor\Model\TemplateContent) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Template content model is required.'));
        }

        return $model;
    }

    public function getTemplate(): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        $template = $this->getData(self::TEMPLATE);

        if (!$template instanceof \MageSuite\Llmentor\Api\Data\TemplateInterface) {
            throw new \Magento\Framework\Exception\LocalizedException(__('Template is required.'));
        }

        return $template;
    }
}
