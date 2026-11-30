<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Controller\Adminhtml\Smtp;

use Infrangible\SimpleMail\Model\Mail;
use Infrangible\Smtp\Model\Server;
use Infrangible\Smtp\Model\TestServer;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Phrase;

/**
 * A mail for the tests that is not sent: it records the server of the test email while it is sent, and fails with an
 * error if one is set.
 */
class SentMail extends Mail
{
    /** @var string|null */
    public ?string $error = null;

    /** @var TestServer|null */
    public ?TestServer $testServer = null;

    /** @var Server|null the server of the test email while the mail was sent */
    public ?Server $sentServer = null;

    /**
     * Records the server of the test email, fails with the error, if there is one.
     *
     * @return void
     * @throws MailException
     */
    public function send(): void
    {
        $this->sentServer = $this->testServer?->getServer();

        if ($this->error !== null) {
            throw new MailException(new Phrase($this->error));
        }
    }
}
