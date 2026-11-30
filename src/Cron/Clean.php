<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Cron;

use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Magento\Framework\Exception\LocalizedException;

/**
 * Deletes the log entries older than the retention time and removes the stored content if it is no longer stored.
 */
class Clean
{
    /**
     * @param Config      $config
     * @param LogResource $logResource
     */
    public function __construct(
        private readonly Config $config,
        private readonly LogResource $logResource
    ) {
    }

    /**
     * Cleans the log.
     *
     * @return void
     * @throws LocalizedException
     */
    public function execute(): void
    {
        $retentionDays = $this->config->getLogRetentionDays();

        if ($retentionDays > 0) {
            $this->logResource->deleteCreatedBefore(gmdate('Y-m-d H:i:s', time() - $retentionDays * 86400));
        }

        if (!$this->config->isLogBody()) {
            $this->logResource->removeBodies();
        }
    }
}
