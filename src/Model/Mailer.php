<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

use Infrangible\Smtp\Model\Sender\SenderInterface;
use Magento\Email\Model\Transport;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends an email through the enabled servers in their order, falls back to Magento's own transport and logs the result.
 */
class Mailer
{
    /**
     * @param Config               $config
     * @param MessageReader        $messageReader
     * @param LogManager           $logManager
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface      $logger
     * @param SenderInterface[]    $senders the senders for the mail libraries of the Magento versions
     */
    public function __construct(
        private readonly Config $config,
        private readonly MessageReader $messageReader,
        private readonly LogManager $logManager,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly LoggerInterface $logger,
        private readonly array $senders = []
    ) {
    }

    /**
     * Sends the email through the first enabled server that accepts it.
     *
     * Without enabled servers, or if no server could send it and the system fallback is enabled, Magento's own
     * transport sends it.
     *
     * @param EmailMessageInterface $message
     * @param callable              $systemTransport sends the email with Magento's own transport
     *
     * @phpstan-param callable(): mixed $systemTransport
     *
     * @return void
     * @throws MailException
     */
    public function send(EmailMessageInterface $message, callable $systemTransport): void
    {
        $details = $this->messageReader->getDetails($message);
        $log = $this->logManager->create($details);
        $servers = $this->config->getServers();
        $errors = [];

        if ($servers !== []) {
            foreach ($servers as $server) {
                try {
                    $this->getSender($message)->send($message, $server, $this->getReturnPath($details));
                    $this->logManager->markSuccess($log, $server->getName(), implode("\n", $errors));

                    return;
                } catch (MailException $exception) {
                    $this->logger->error($exception);
                    $errors[] = sprintf('%s: %s', $server->getName(), $exception->getMessage());
                }
            }

            if (!$this->config->isSystemFallback()) {
                $this->logManager->markError($log, implode("\n", $errors));

                throw new MailException(__('The email could not be sent through the SMTP servers.'));
            }
        }

        try {
            $systemTransport();
        } catch (\Exception $exception) {
            $errors[] = sprintf('%s: %s', Log::SERVER_SYSTEM, $exception->getMessage());
            $this->logManager->markError($log, implode("\n", $errors));

            throw $exception instanceof MailException ?
                $exception : new MailException(__('%1', $exception->getMessage()), $exception);
        }

        $this->logManager->markSuccess($log, Log::SERVER_SYSTEM, implode("\n", $errors));
    }

    /**
     * Sends the email through the server only, without fallback, for a test of the settings.
     *
     * @param EmailMessageInterface $message
     * @param Server                $server
     *
     * @return void
     * @throws MailException
     */
    public function sendTest(EmailMessageInterface $message, Server $server): void
    {
        $details = $this->messageReader->getDetails($message);
        $log = $this->logManager->create($details);

        try {
            $this->getSender($message)->send($message, $server, $this->getReturnPath($details));
        } catch (MailException $exception) {
            $this->logManager->markError($log, sprintf('%s: %s', $server->getName(), $exception->getMessage()));

            throw $exception;
        }

        $this->logManager->markSuccess($log, $server->getName());
    }

    /**
     * Returns the sender for the mail library of the Magento version.
     *
     * @param EmailMessageInterface $message
     *
     * @return SenderInterface
     * @throws MailException
     */
    private function getSender(EmailMessageInterface $message): SenderInterface
    {
        foreach ($this->senders as $sender) {
            if ($sender->isAvailable($message)) {
                return $sender;
            }
        }

        throw new MailException(__('No mail library is available to send the email.'));
    }

    /**
     * Returns the return path of Magento's setting "Set Return-Path".
     *
     * The setting is in Advanced > System > Mail Sending Settings; an empty string if it is not set.
     *
     * @param MessageDetails $details
     *
     * @return string
     */
    private function getReturnPath(MessageDetails $details): string
    {
        $setReturnPath = $this->scopeConfig->getValue(
            Transport::XML_PATH_SENDING_SET_RETURN_PATH,
            ScopeInterface::SCOPE_STORE
        );
        $setReturnPath = is_numeric($setReturnPath) ? (int)$setReturnPath : 0;

        if ($setReturnPath === 1) {
            return $details->getFromEmail();
        }

        if ($setReturnPath === 2) {
            $returnPath = $this->scopeConfig->getValue(
                Transport::XML_PATH_SENDING_RETURN_PATH_EMAIL,
                ScopeInterface::SCOPE_STORE
            );

            return is_string($returnPath) ? trim($returnPath) : '';
        }

        return '';
    }
}
