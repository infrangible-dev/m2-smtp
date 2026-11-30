<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\Sender;

use Infrangible\Smtp\Model\Server;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Sends the emails of Magento through an SMTP server with the mail library of the Magento version.
 */
interface SenderInterface
{
    /**
     * Checks whether the sender can send the message.
     *
     * Magento 2.4.8 and newer build it with Symfony Mime, older versions with Laminas Mime.
     *
     * @param EmailMessageInterface $message
     *
     * @return bool
     */
    public function isAvailable(EmailMessageInterface $message): bool;

    /**
     * Sends the message through the server.
     *
     * @param EmailMessageInterface $message
     * @param Server                $server
     * @param string                $returnPath the address for bounces, or an empty string for the sender of the email
     *
     * @return void
     * @throws MailException
     */
    public function send(EmailMessageInterface $message, Server $server, string $returnPath): void;
}
