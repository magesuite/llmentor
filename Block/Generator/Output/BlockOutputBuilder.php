<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator\Output;

class BlockOutputBuilder
{
    public function render(string $template, BlockDataProviderInterface $provider): string
    {
        $replacements = $provider->getReplacements();

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
}
