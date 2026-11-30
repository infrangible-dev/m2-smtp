<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer;

/**
 * Shows the field "subject" of the log shortened to 100 characters.
 */
class LogSubject extends LimitString
{
    /**
     * Returns the name of the field.
     *
     * @return string
     */
    protected function getFieldName(): string
    {
        return 'subject';
    }

    /**
     * Returns the maximum length.
     *
     * @return int
     */
    protected function getSize(): int
    {
        return 100;
    }
}
