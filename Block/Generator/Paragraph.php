<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator;

class Paragraph implements \MageSuite\Llmentor\Api\BlockGeneratorInterface
{
    public function execute(array $data): string
    {
        $content = $data['content'] ?? '';

        return is_string($content) ? trim($content) : '';
    }
}
