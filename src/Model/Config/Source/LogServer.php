<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\Config\Source;

use Infrangible\Smtp\Model\Log;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The servers that sent the emails: the servers of the module or Magento's own transport.
 */
class LogServer implements OptionSourceInterface
{
    /**
     * Returns the labels by value.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return [
            'server'           => __('Server Priority #1')->render(),
            'server2'          => __('Server Priority #2')->render(),
            Log::SERVER_SYSTEM => __('Magento')->render()
        ];
    }

    /**
     * Returns the options.
     *
     * @return array<int, array{value: int|string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];

        foreach ($this->toArray() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }
}
