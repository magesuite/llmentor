<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Data;

class BlockData extends \Magento\Framework\DataObject
{
    public const TYPE = 'type';
    public const DATA = 'data';

    public function getType(): string
    {
        return (string) ($this->getData(self::TYPE) ?? '');
    }

    public function getData($key = null, $index = null): mixed
    {
        if (($key === null || $key === '') && $index === null) {
            $data = parent::getData(self::DATA);

            return is_array($data) ? $data : [];
        }

        return parent::getData($key, $index);
    }
}
