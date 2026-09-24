<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Block\Generator\Output;

class LinksOutputBuilder
{
    public function buildLines(
        iterable $entities,
        callable $getUrl,
        ?callable $getFallback = null
    ): array {
        $lines = [];

        foreach ($entities as $entity) {
            $url = $getUrl($entity);

            if ($url !== '' && $url !== null) {
                $lines[] = $url;
            } elseif ($getFallback !== null) {
                $lines[] = $getFallback($entity);
            }
        }

        return $lines;
    }
}
