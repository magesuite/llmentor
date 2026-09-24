<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Data;

class ContentBlocksData extends \Magento\Framework\DataObject
{
    public const BLOCKS = 'blocks';

    public function getBlocks(): array
    {
        $blocks = $this->getData(self::BLOCKS);

        return is_array($blocks) ? $blocks : [];
    }
}
