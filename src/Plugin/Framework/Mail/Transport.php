<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Plugin\Framework\Mail;

use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\Mailer;
use Infrangible\Smtp\Model\TestServer;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\TransportInterface;

/**
 * Sends the emails of Magento through the SMTP servers of the module.
 */
class Transport
{
    /**
     * @param Config     $config
     * @param Mailer     $mailer
     * @param TestServer $testServer
     */
    public function __construct(
        private readonly Config $config,
        private readonly Mailer $mailer,
        private readonly TestServer $testServer
    ) {
    }

    /**
     * Sends the email through the servers of the module if it is enabled, with Magento's own transport otherwise.
     *
     * @param TransportInterface $subject
     * @param callable           $proceed
     *
     * @phpstan-param callable(): mixed $proceed
     *
     * @return void
     * @throws MailException
     */
    public function aroundSendMessage(TransportInterface $subject, callable $proceed): void
    {
        $message = $subject->getMessage();
        $testServer = $this->testServer->getServer();

        if (!$message instanceof EmailMessageInterface) {
            $proceed();
        } elseif ($testServer !== null) {
            $this->mailer->sendTest($message, $testServer);
        } elseif ($this->config->isEnabled()) {
            $this->mailer->send($message, $proceed);
        } else {
            $proceed();
        }
    }
}
