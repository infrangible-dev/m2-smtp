<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\ResourceModel\Log;

use Infrangible\Smtp\Model\Log;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * The sent emails.
 */
class Collection extends AbstractCollection
{
    /**
     * Initializes the model and resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Log::class, \Infrangible\Smtp\Model\ResourceModel\Log::class);
    }
}
