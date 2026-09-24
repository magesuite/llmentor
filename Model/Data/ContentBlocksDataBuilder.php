<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\Data;

class ContentBlocksDataBuilder
{
    public function __construct(
        protected \MageSuite\Llmentor\Model\Data\BlockDataFactory $blockDataFactory,
        protected \MageSuite\Llmentor\Model\Data\ContentBlocksDataFactory $contentBlocksDataFactory
    ) {
    }

    public function buildFromJson(string $json, int $storeId): ContentBlocksData
    {
        if ($json === '') {
            $json = '[]';
        }

        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            $decoded = [];
        }

        $blocks = [];

        foreach ($decoded as $block) {
            $type = $block['type'] ?? '';
            $data = $block['data'] ?? [];

            if (!is_array($data)) {
                $data = [];
            }

            if (!isset($data['store_id'])) {
                $data['store_id'] = $storeId;
            }
            $blocks[] = $this->blockDataFactory->create([
                'data' => [
                    BlockData::TYPE => $type,
                    BlockData::DATA => $data,
                ],
            ]);
        }

        return $this->contentBlocksDataFactory->create([
            'data' => [ContentBlocksData::BLOCKS => $blocks],
        ]);
    }
}
