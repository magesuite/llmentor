<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model;

class Template extends \Magento\Framework\Model\AbstractModel implements
    \MageSuite\Llmentor\Api\Data\TemplateInterface,
    \Magento\Framework\DataObject\IdentityInterface
{
    public const CACHE_TAG = 'llmentor_template';

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Llmentor\Model\ResourceModel\Template::class);
    }

    public function getTemplateId(): ?int
    {
        $id = $this->getData(self::TEMPLATE_ID);
        return $id !== null ? (int) $id : null;
    }

    public function setTemplateId(?int $templateId): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::TEMPLATE_ID, $templateId);
    }

    public function getName(): ?string
    {
        $value = $this->getData(self::NAME);
        return $value !== null ? (string) $value : null;
    }

    public function setName(?string $name): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::NAME, $name);
    }

    public function getContentBlocks(): ?string
    {
        $value = $this->getData(self::CONTENT_BLOCKS);
        return $value !== null ? (string) $value : null;
    }

    public function setContentBlocks(?string $contentBlocks): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::CONTENT_BLOCKS, $contentBlocks);
    }

    public function getIsActive(): int
    {
        return (int) ($this->getData(self::IS_ACTIVE) ?? 0);
    }

    public function setIsActive(int $isActive): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::IS_ACTIVE, $isActive);
    }

    public function getCreatedAt(): ?string
    {
        $value = $this->getData(self::CREATED_AT);
        return $value !== null ? (string) $value : null;
    }

    public function setCreatedAt(?string $createdAt): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::CREATED_AT, $createdAt);
    }

    public function getUpdatedAt(): ?string
    {
        $value = $this->getData(self::UPDATED_AT);
        return $value !== null ? (string) $value : null;
    }

    public function setUpdatedAt(?string $updatedAt): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::UPDATED_AT, $updatedAt);
    }

    public function getStoreId(): ?int
    {
        $value = $this->getData(self::STORE_ID);
        return $value !== null ? (int) $value : null;
    }

    public function setStoreId(?int $storeId): \MageSuite\Llmentor\Api\Data\TemplateInterface
    {
        return $this->setData(self::STORE_ID, $storeId);
    }

    public function getIdentities(): array
    {
        return [self::CACHE_TAG];
    }
}
