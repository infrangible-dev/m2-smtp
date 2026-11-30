<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Model;

use Infrangible\Smtp\Model\Sender\SenderInterface;
use Infrangible\Smtp\Model\Server;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * A sender that records the servers it sends through and fails for the configured servers.
 */
class RecordingSender implements SenderInterface
{
    /** @var string[] the names of the servers, with the return path */
    public array $sent = [];

    /**
     * @param string[] $failingServers
     * @param bool     $available
     */
    public function __construct(private readonly array $failingServers = [], private readonly bool $available = true)
    {
    }

    /**
     * Returns the configured availability.
     *
     * @param EmailMessageInterface $message
     *
     * @return bool
     */
    public function isAvailable(EmailMessageInterface $message): bool
    {
        return $this->available;
    }

    /**
     * Records the server, or fails for the configured servers.
     *
     * @param EmailMessageInterface $message
     * @param Server                $server
     * @param string                $returnPath
     *
     * @return void
     * @throws MailException
     */
    public function send(EmailMessageInterface $message, Server $server, string $returnPath): void
    {
        if (in_array($server->getName(), $this->failingServers, true)) {
            throw new MailException(__('%1 is down', $server->getName()));
        }

        $this->sent[] = sprintf('%s:%s', $server->getName(), $returnPath);
    }
}
