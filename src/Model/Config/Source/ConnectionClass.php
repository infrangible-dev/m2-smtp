<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\Config\Source;

use Infrangible\Smtp\Model\Server;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The authentication at a server.
 */
class ConnectionClass implements OptionSourceInterface
{
    /**
     * Returns the options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Server::AUTHENTICATION_NONE, 'label' => __('None')->render()],
            ['value' => Server::AUTHENTICATION_PLAIN, 'label' => __('PLAIN')->render()],
            ['value' => Server::AUTHENTICATION_LOGIN, 'label' => __('LOGIN')->render()],
            ['value' => Server::AUTHENTICATION_CRAM_MD5, 'label' => __('CRAM-MD5')->render()]
        ];
    }
}
