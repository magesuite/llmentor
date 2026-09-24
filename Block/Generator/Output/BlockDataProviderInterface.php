<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator\Output;

interface BlockDataProviderInterface
{
    public function getReplacements(): array;
}
