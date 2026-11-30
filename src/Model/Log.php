<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;

/**
 * An email that was sent or could not be sent.
 */
class Log extends AbstractModel
{
    /** The email is being sent */
    public const STATUS_NEW = 1;

    /** The email was sent */
    public const STATUS_SUCCESS = 2;

    /** The email could not be sent */
    public const STATUS_ERROR = 3;

    /** The name of the "server" that sent the email with Magento's own transport */
    public const SERVER_SYSTEM = 'system';

    /**
     * Initializes the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Log::class);
    }
}
