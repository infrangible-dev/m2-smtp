<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Controller\Adminhtml\Log;

use Infrangible\Smtp\Traits\Log;

/**
 * Shows a sent email.
 */
class View extends \Infrangible\BackendWidget\Controller\Backend\Object\View
{
    use Log;

    /**
     * Returns the message if the entry was not found.
     *
     * @return string
     */
    protected function getObjectNotFoundMessage(): string
    {
        return __('Could not find log!')->render();
    }
}
