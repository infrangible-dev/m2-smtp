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
 * The statuses of the sent emails.
 */
class LogStatus implements OptionSourceInterface
{
    /**
     * Returns the labels by value.
     *
     * @return array<int, string>
     */
    public function toArray(): array
    {
        return [
            Log::STATUS_NEW     => __('Sending')->render(),
            Log::STATUS_SUCCESS => __('Sent')->render(),
            Log::STATUS_ERROR   => __('Error')->render()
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
