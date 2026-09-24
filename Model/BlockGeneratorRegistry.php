<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class BlockGeneratorRegistry
{
    public function __construct(
        protected array $generators = []
    ) {
    }

    public function get(string $type): ?\MageSuite\Llmentor\Api\BlockGeneratorInterface
    {
        $generator = $this->generators[$type] ?? null;

        if ($generator instanceof \MageSuite\Llmentor\Api\BlockGeneratorInterface) {
            return $generator;
        }

        return null;
    }
}
