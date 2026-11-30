<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Block\Adminhtml\Widget\Grid\Column\Renderer;

use FeWeDev\Base\Strings;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

/**
 * Shows a value of the log shortened to a maximum length.
 */
abstract class LimitString extends AbstractRenderer
{
    /**
     * @param Context $context
     * @param Strings $strings
     * @param array   $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(Context $context, private readonly Strings $strings, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * Returns the escaped and shortened value.
     *
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row): string
    {
        $value = $row->getData($this->getFieldName());

        return $this->_escaper->escapeHtml(
            $this->strings->cutString(is_scalar($value) ? (string)$value : '', $this->getSize())
        );
    }

    /**
     * Returns the name of the field.
     *
     * @return string
     */
    abstract protected function getFieldName(): string;

    /**
     * Returns the maximum length.
     *
     * @return int
     */
    abstract protected function getSize(): int;
}
