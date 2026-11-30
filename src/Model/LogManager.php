<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Psr\Log\LoggerInterface;

/**
 * Writes the log entries of the sent emails. A log entry that cannot be written does not stop the email: the error is
 * written to the system log instead.
 */
class LogManager
{
    /**
     * @param LogFactory      $logFactory
     * @param LogResource     $logResource
     * @param Config          $config
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly LogFactory $logFactory,
        private readonly LogResource $logResource,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Creates the entry of an email before it is sent. The content is only stored if the setting allows it.
     *
     * @param MessageDetails $details
     *
     * @return Log
     */
    public function create(MessageDetails $details): Log
    {
        $log = $this->logFactory->create();

        $log->setData('from', implode('; ', $details->getFrom()));
        $log->setData('sender', implode('; ', $details->getSender()));
        $log->setData('to', implode('; ', $details->getTo()));
        $log->setData('cc', implode('; ', $details->getCc()));
        $log->setData('bcc', implode('; ', $details->getBcc()));
        $log->setData('reply_to', implode('; ', $details->getReplyTo()));
        $log->setData('subject', mb_substr($details->getSubject(), 0, 255));
        $log->setData('encoding', $details->getEncoding());
        $log->setData('type', $details->getType());
        $log->setData('body', $this->config->isLogBody() ? $details->getBody() : null);
        $log->setData('status', Log::STATUS_NEW);

        $this->save($log);

        return $log;
    }

    /**
     * Marks the email as sent by the server.
     *
     * @param Log    $log
     * @param string $serverName the name of the server, or Log::SERVER_SYSTEM for Magento's own transport
     * @param string $message    the errors of servers that were tried before
     *
     * @return void
     */
    public function markSuccess(Log $log, string $serverName, string $message = ''): void
    {
        $log->setData('status', Log::STATUS_SUCCESS);
        $log->setData('server', $serverName);
        $log->setData('message', $message === '' ? null : $message);

        $this->save($log);
    }

    /**
     * Marks the email as not sent.
     *
     * @param Log    $log
     * @param string $message the errors of the servers
     *
     * @return void
     */
    public function markError(Log $log, string $message): void
    {
        $log->setData('status', Log::STATUS_ERROR);
        $log->setData('message', $message);

        $this->save($log);
    }

    /**
     * Saves the entry, or writes the error to the system log.
     *
     * @param Log $log
     *
     * @return void
     */
    private function save(Log $log): void
    {
        try {
            $this->logResource->save($log);
        } catch (\Exception $exception) {
            $this->logger->error($exception);
        }
    }
}
