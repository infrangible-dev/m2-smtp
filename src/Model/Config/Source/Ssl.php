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
 * The encryption of the connection to a server.
 */
class Ssl implements OptionSourceInterface
{
    /**
     * Returns the options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Server::SECURITY_NONE, 'label' => __('None')->render()],
            ['value' => Server::SECURITY_TLS, 'label' => __('STARTTLS')->render()],
            ['value' => Server::SECURITY_SSL, 'label' => __('SSL/TLS')->render()]
        ];
    }
}
