<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Data;

class TemplateContentDataFactory
{
    public function create(array $data = []): \MageSuite\Llmentor\Api\Data\TemplateContentDataInterface
    {
        return new TemplateContentData($data);
    }
}
