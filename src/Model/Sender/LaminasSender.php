<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model\Sender;

use Infrangible\Smtp\Model\Server;
use Laminas\Mail\Header\HeaderInterface;
use Laminas\Mail\Message;
use Laminas\Mail\Transport\Smtp;
use Laminas\Mail\Transport\SmtpOptions;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;

/**
 * Sends the emails of Magento 2.4.7 and older, which build them with Laminas Mime, through Laminas Mail like Magento's
 * own SMTP transport of these versions.
 */
class LaminasSender implements SenderInterface
{
    /**
     * Magento 2.4.8 and newer no longer install Laminas Mail and build Symfony messages.
     *
     * @param EmailMessageInterface $message
     *
     * @return bool
     */
    public function isAvailable(EmailMessageInterface $message): bool
    {
        return class_exists(Smtp::class) && !method_exists($message, 'getSymfonyMessage');
    }

    /**
     * Sends a copy of the message, so that Magento's own transport can still send the unchanged message afterwards.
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
        try {
            $laminasMessage = Message::fromString($message->toString());
            $laminasMessage->setEncoding('utf-8');

            // as Magento's transport: the file names of attachments are encoded by Magento already
            $contentDisposition = $laminasMessage->getHeaders()->get('Content-Disposition');

            if ($contentDisposition instanceof HeaderInterface) {
                $contentDisposition->setEncoding('ASCII');
            }

            if ($returnPath !== '') {
                $laminasMessage->setSender($returnPath);
            }

            $transport = new Smtp($this->createOptions($server));
            $transport->send($laminasMessage);
        } catch (\Exception $exception) {
            throw new MailException(__('%1', $exception->getMessage()), $exception);
        }
    }

    /**
     * Creates the connection options of Laminas Mail for the server.
     *
     * @param Server $server
     *
     * @return SmtpOptions
     */
    private function createOptions(Server $server): SmtpOptions
    {
        $connectionConfig = [];

        if ($server->getSecurity() !== Server::SECURITY_NONE) {
            $connectionConfig['ssl'] = $server->getSecurity();
        }

        if ($server->getAuthentication() !== Server::AUTHENTICATION_NONE) {
            $connectionConfig['username'] = $server->getUsername();
            $connectionConfig['password'] = $server->getPassword();
        }

        $options = new SmtpOptions();
        $options->setHost($server->getHost());
        $options->setPort($server->getPort());
        $options->setConnectionClass($server->getAuthentication());
        $options->setConnectionConfig($connectionConfig);

        return $options;
    }
}
