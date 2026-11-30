<?php /** @noinspection PhpDeprecationInspection TransportInterface::getMessage() returns the deprecated interface. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Plugin\Framework\Mail;

use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\Mailer;
use Infrangible\Smtp\Model\Server;
use Infrangible\Smtp\Model\TestServer;
use Infrangible\Smtp\Plugin\Framework\Mail\Transport;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MessageInterface;
use Magento\Framework\Mail\TransportInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests which emails are sent through the servers of the module.
 */
class TransportTest extends TestCase
{
    /**
     * Returns what sent the message: "system", "mailer" or "test".
     *
     * @param MessageInterface $message
     * @param bool             $enabled
     * @param Server|null      $testServer
     *
     * @return string
     * @throws MailException
     */
    private function send(MessageInterface $message, bool $enabled, ?Server $testServer): string
    {
        $sentBy = '';

        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        $mailer = $this->createStub(Mailer::class);
        $mailer->method('send')->willReturnCallback(
            function () use (&$sentBy): void {
                $sentBy = 'mailer';
            }
        );
        $mailer->method('sendTest')->willReturnCallback(
            function () use (&$sentBy): void {
                $sentBy = 'test';
            }
        );

        $testServerHolder = new TestServer();
        $testServerHolder->setServer($testServer);

        $transport = $this->createStub(TransportInterface::class);
        $transport->method('getMessage')->willReturn($message);

        (new Transport($config, $mailer, $testServerHolder))->aroundSendMessage(
            $transport,
            function () use (&$sentBy): void {
                $sentBy = 'system';
            }
        );

        return $sentBy;
    }

    /**
     * Emails go through the module if it is enabled, test emails always, other messages never.
     *
     * @return void
     * @throws MailException
     */
    public function testAroundSendMessage(): void
    {
        $email = $this->createStub(EmailMessageInterface::class);
        $server = new Server('server', 'smtp.example.com', 587, 'tls', 'login', 'user', 'pass');

        $this->assertSame('mailer', $this->send($email, true, null));
        $this->assertSame('system', $this->send($email, false, null));
        $this->assertSame('test', $this->send($email, false, $server));
        $this->assertSame('system', $this->send($this->createStub(MessageInterface::class), true, null));
    }
}
