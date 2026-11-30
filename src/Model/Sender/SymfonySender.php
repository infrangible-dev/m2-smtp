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
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Transport\Smtp\Auth\CramMd5Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;

/**
 * Sends the emails of Magento 2.4.8 and newer, which build them with Symfony Mime, through Symfony Mailer like
 * Magento's own SMTP transport of these versions.
 */
class SymfonySender implements SenderInterface
{
    /**
     * Magento 2.4.8 and newer build Symfony messages and install Symfony Mailer.
     *
     * @param EmailMessageInterface $message
     *
     * @return bool
     */
    public function isAvailable(EmailMessageInterface $message): bool
    {
        return class_exists(EsmtpTransport::class) && method_exists($message, 'getSymfonyMessage');
    }

    /**
     * Sends the message with an envelope for the return path.
     *
     * The envelope keeps the message unchanged for Magento's own transport, which adds its own Sender header.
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
        $symfonyMessage = method_exists($message, 'getSymfonyMessage') ? $message->getSymfonyMessage() : null;

        /**
         * @noinspection PhpConditionAlreadyCheckedInspection The method exists since Magento 2.4.8 and returns a
         * Symfony message there; for PHPStan with older versions, after method_exists(), its result is mixed.
         */
        if (!$symfonyMessage instanceof Message) {
            throw new MailException(__('The message is not a Symfony message.'));
        }

        try {
            $envelope = Envelope::create($symfonyMessage);

            if ($returnPath !== '') {
                $envelope->setSender(new Address($returnPath));
            }

            $transport = $this->createTransport($server);
            $transport->send($symfonyMessage, $envelope);
            $transport->stop();
        } catch (\Exception $exception) {
            throw new MailException(__('%1', $exception->getMessage()), $exception);
        }
    }

    /**
     * Creates the SMTP transport of Symfony Mailer for the server.
     *
     * @param Server $server
     *
     * @return EsmtpTransport
     */
    private function createTransport(Server $server): EsmtpTransport
    {
        // TLS from the start (SMTPS), otherwise the transport switches to TLS with STARTTLS if the server offers it
        $transport = new EsmtpTransport(
            $server->getHost(),
            $server->getPort(),
            $server->getSecurity() === Server::SECURITY_SSL
        );

        // without encryption no STARTTLS; Symfony Mailer 6.4 of Magento 2.4.8 always uses it if the server offers it
        if ($server->getSecurity() === Server::SECURITY_NONE && method_exists($transport, 'setAutoTls')) {
            $transport->setAutoTls(false);
        }

        $authenticator = match ($server->getAuthentication()) {
            Server::AUTHENTICATION_PLAIN    => new PlainAuthenticator(),
            Server::AUTHENTICATION_LOGIN    => new LoginAuthenticator(),
            Server::AUTHENTICATION_CRAM_MD5 => new CramMd5Authenticator(),
            default                         => null
        };

        if ($authenticator === null) {
            $transport->setAuthenticators([]);
        } else {
            $transport->setAuthenticators([$authenticator]);
            $transport->setUsername($server->getUsername());
            $transport->setPassword($server->getPassword());
        }

        return $transport;
    }
}
