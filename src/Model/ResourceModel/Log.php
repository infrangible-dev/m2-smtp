<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\ResourceModel;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table of the sent emails.
 */
class Log extends AbstractDb
{
    /**
     * Initializes the table and its primary key.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init('smtp_log', 'log_id');
    }

    /**
     * Sets the creation and update time in UTC.
     *
     * @param AbstractModel $object
     *
     * @return $this
     */
    protected function _beforeSave(AbstractModel $object): self
    {
        $now = gmdate('Y-m-d H:i:s');

        if (!$object->getId()) {
            $object->setData('created_at', $now);
        }

        $object->setData('updated_at', $now);

        return parent::_beforeSave($object);
    }

    /**
     * Deletes the entries created before the given time in UTC.
     *
     * @param string $createdBefore as Y-m-d H:i:s
     *
     * @return int the number of deleted entries
     * @throws LocalizedException
     */
    public function deleteCreatedBefore(string $createdBefore): int
    {
        $connection = $this->getConnection();

        return $connection === false ?
            0 : $connection->delete($this->getMainTable(), ['created_at < ?' => $createdBefore]);
    }

    /**
     * Removes the stored content of all entries.
     *
     * @return int the number of changed entries
     * @throws LocalizedException
     */
    public function removeBodies(): int
    {
        $connection = $this->getConnection();

        return $connection === false ?
            0 : $connection->update($this->getMainTable(), ['body' => null], ['body IS NOT NULL']);
    }
}
