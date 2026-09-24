<?php

declare(strict_types=1);

namespace MageSuite\Llmentor\Model\ResourceModel;

class TemplateContent extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    protected function _construct(): void
    {
        $this->_init('llmentor_template_content', 'entity_id');
    }

    public function getContentForStore(int $storeId): ?string
    {
        $connection = $this->getConnection();
        $contentTable = $this->getMainTable();
        $templateTable = $this->getTable('llmentor_template');
        $select = $connection->select()
            ->from(['main_table' => $contentTable], ['content'])
            ->joinInner(
                ['template' => $templateTable],
                'main_table.template_id = template.template_id AND main_table.store_id = template.store_id',
                []
            )
            ->where('template.is_active = ?', 1);

        if ($storeId > 0) {
            $select->where('main_table.store_id IN (?)', [$storeId, 0]);
        } else {
            $select->where('main_table.store_id = ?', 0);
        }

        $select->order('main_table.store_id ' . \Magento\Framework\DB\Select::SQL_DESC);
        $select->limit(1);
        $result = $connection->fetchOne($select);

        return !empty($result) ? (string)$result : null;
    }

    public function getStatusForStore(int $storeId): ?string
    {
        $connection = $this->getConnection();
        $contentTable = $this->getMainTable();
        $templateTable = $this->getTable('llmentor_template');
        $select = $connection->select()
            ->from(['main_table' => $contentTable], ['status'])
            ->joinInner(
                ['template' => $templateTable],
                'main_table.template_id = template.template_id AND main_table.store_id = template.store_id',
                []
            )
            ->where('template.store_id = ?', $storeId)
            ->limit(1);
        $result = $connection->fetchOne($select);

        return !empty($result) ? (string) $result : null;
    }
}
