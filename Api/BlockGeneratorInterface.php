<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Api;

interface BlockGeneratorInterface
{
    public function execute(array $data): string;
}
