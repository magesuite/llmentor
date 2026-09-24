<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Api\Data;

interface TemplateInterface
{
    public const TEMPLATE_ID = 'template_id';
    public const NAME = 'name';
    public const CONTENT_BLOCKS = 'content_blocks';
    public const IS_ACTIVE = 'is_active';
    public const CREATED_AT = 'created_at';
    public const UPDATED_AT = 'updated_at';
    public const STORE_ID = 'store_id';

    /**
     * @return int|null
     */
    public function getTemplateId(): ?int;

    /**
     * @param int|null $templateId
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setTemplateId(?int $templateId): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * @param string|null $name
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setName(?string $name): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return string|null
     */
    public function getContentBlocks(): ?string;

    /**
     * @param string|null $contentBlocks
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setContentBlocks(?string $contentBlocks): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return int
     */
    public function getIsActive(): int;

    /**
     * @param int $isActive
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setIsActive(int $isActive): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * @param string|null $createdAt
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setCreatedAt(?string $createdAt): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return string|null
     */
    public function getUpdatedAt(): ?string;

    /**
     * @param string|null $updatedAt
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setUpdatedAt(?string $updatedAt): \MageSuite\Llmentor\Api\Data\TemplateInterface;

    /**
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * @param int|null $storeId
     * @return \MageSuite\Llmentor\Api\Data\TemplateInterface
     */
    public function setStoreId(?int $storeId): \MageSuite\Llmentor\Api\Data\TemplateInterface;
}
