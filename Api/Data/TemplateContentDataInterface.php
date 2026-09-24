<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Api\Data;

interface TemplateContentDataInterface
{
    public function getTemplateContentModel(): \MageSuite\Llmentor\Model\TemplateContent;

    public function getTemplate(): \MageSuite\Llmentor\Api\Data\TemplateInterface;
}
