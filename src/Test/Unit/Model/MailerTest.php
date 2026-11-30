<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Model;

use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\Log;
use Infrangible\Smtp\Model\LogFactory;
use Infrangible\Smtp\Model\Mailer;
use Infrangible\Smtp\Model\MessageDetails;
use Infrangible\Smtp\Model\MessageReader;
use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Infrangible\Smtp\Model\Server;
use Magento\Email\Model\Transport;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\EmailMessageInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Tests the order of the servers, the fallback to Magento's own transport and the log of the result.
 */
#[AllowMockObjectsWithoutExpectations]
class MailerTest extends TestCase
{
    /** @var RecordingLogManager|null */
    private ?RecordingLogManager $logManager = null;

    /** @var int how often Magento's own transport was called */
    private int $systemCalls = 0;

    /**
     * Returns the mailer with the enabled servers and the sender.
     *
     * @param string[]        $serverNames
     * @param bool            $systemFallback
     * @param RecordingSender $sender
     * @param array<string, mixed> $settings
     *
     * @return Mailer
     */
    private function createMailer(
        array $serverNames,
        bool $systemFallback,
        RecordingSender $sender,
        array $settings = []
    ): Mailer {
        $config = $this->createStub(Config::class);
        $config->method('getServers')->willReturn(
            array_map(
                fn(string $name): Server => new Server($name, 'smtp.example.com', 587, 'tls', 'login', 'user', 'pass'),
                $serverNames
            )
        );
        $config->method('isSystemFallback')->willReturn($systemFallback);

        $messageReader = $this->createStub(MessageReader::class);
        $messageReader->method('getDetails')->willReturn(
            new MessageDetails([], [], [], [], [], [], 'shop@example.com', 'Subject', 'utf-8', 'text/html', 'Body')
        );

        $this->logManager = new RecordingLogManager(
            $this->createStub(LogFactory::class),
            $this->createStub(LogResource::class),
            $config,
            new NullLogger()
        );
        $this->logManager->log = $this->getMockBuilder(Log::class)
            ->disableOriginalConstructor()
            ->onlyMethods([])
            ->getMock();

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(fn(string $path): mixed => $settings[ $path ] ?? null);

        return new Mailer($config, $messageReader, $this->logManager, $scopeConfig, new NullLogger(), [$sender]);
    }

    /**
     * Returns Magento's own transport, which counts its calls.
     *
     * @return callable(): void
     */
    private function systemTransport(): callable
    {
        return function (): void {
            $this->systemCalls++;
        };
    }

    /**
     * The first server sends the email.
     *
     * @return void
     * @throws MailException
     */
    public function testFirstServer(): void
    {
        $sender = new RecordingSender();

        $this->createMailer(['server', 'server2'], true, $sender)->send(
            $this->createStub(EmailMessageInterface::class),
            $this->systemTransport()
        );

        $this->assertSame(['server:'], $sender->sent);
        $this->assertSame(['success:server:'], $this->logManager?->results);
        $this->assertSame(0, $this->systemCalls);
    }

    /**
     * The second server sends the email if the first fails, the error of the first is logged.
     *
     * @return void
     * @throws MailException
     */
    public function testSecondServer(): void
    {
        $sender = new RecordingSender(['server']);

        $this->createMailer(['server', 'server2'], true, $sender)->send(
            $this->createStub(EmailMessageInterface::class),
            $this->systemTransport()
        );

        $this->assertSame(['server2:'], $sender->sent);
        $this->assertSame(['success:server2:server: server is down'], $this->logManager?->results);
    }

    /**
     * Magento's own transport sends the email if no server could, and the fallback is enabled.
     *
     * @return void
     * @throws MailException
     */
    public function testSystemFallback(): void
    {
        $sender = new RecordingSender(['server', 'server2']);

        $this->createMailer(['server', 'server2'], true, $sender)->send(
            $this->createStub(EmailMessageInterface::class),
            $this->systemTransport()
        );

        $this->assertSame(1, $this->systemCalls);
        $this->assertSame(
            ['success:system:server: server is down' . "\n" . 'server2: server2 is down'],
            $this->logManager?->results
        );
    }

    /**
     * Without fallback, the email fails if no server could send it.
     *
     * @return void
     */
    public function testNoFallback(): void
    {
        $mailer = $this->createMailer(['server'], false, new RecordingSender(['server']));

        try {
            $mailer->send($this->createStub(EmailMessageInterface::class), $this->systemTransport());

            $this->fail('The email was sent.');
        } catch (MailException $exception) {
            $this->assertSame('The email could not be sent through the SMTP servers.', $exception->getMessage());
        }

        $this->assertSame(0, $this->systemCalls);
        $this->assertSame(['error:server: server is down'], $this->logManager?->results);
    }

    /**
     * Without enabled servers, Magento's own transport sends the email, whose error is logged and thrown.
     *
     * @return void
     */
    public function testNoServers(): void
    {
        $mailer = $this->createMailer([], false, new RecordingSender());

        try {
            $mailer->send(
                $this->createStub(EmailMessageInterface::class),
                function (): void {
                    throw new \RuntimeException('Sendmail failed');
                }
            );

            $this->fail('The email was sent.');
        } catch (MailException $exception) {
            $this->assertSame('Sendmail failed', $exception->getMessage());
        }

        $this->assertSame(['error:system: Sendmail failed'], $this->logManager?->results);
    }

    /**
     * The return path of Magento's settings is given to the sender.
     *
     * @return void
     * @throws MailException
     */
    public function testReturnPath(): void
    {
        foreach ([['1', 'shop@example.com'], ['2', 'bounces@example.com'], ['0', '']] as [$setting, $returnPath]) {
            $sender = new RecordingSender();

            $this->createMailer(
                ['server'],
                true,
                $sender,
                [
                    Transport::XML_PATH_SENDING_SET_RETURN_PATH   => $setting,
                    Transport::XML_PATH_SENDING_RETURN_PATH_EMAIL => ' bounces@example.com '
                ]
            )->send($this->createStub(EmailMessageInterface::class), $this->systemTransport());

            $this->assertSame(['server:' . $returnPath], $sender->sent);
        }
    }

    /**
     * A test email is only sent through the given server, its error is logged and thrown.
     *
     * @return void
     */
    public function testSendTest(): void
    {
        $sender = new RecordingSender(['server2']);
        $mailer = $this->createMailer(['server'], true, $sender);
        $server = new Server('server2', 'smtp.example.com', 587, 'tls', 'login', 'user', 'pass');

        try {
            $mailer->sendTest($this->createStub(EmailMessageInterface::class), $server);

            $this->fail('The email was sent.');
        } catch (MailException $exception) {
            $this->assertSame('server2 is down', $exception->getMessage());
        }

        $this->assertSame([], $sender->sent);
        $this->assertSame(['error:server2: server2 is down'], $this->logManager?->results);
    }

    /**
     * Without a sender for the messages of the Magento version, the servers fail like servers that are down.
     *
     * @return void
     * @throws MailException
     */
    public function testNoSender(): void
    {
        $this->createMailer(['server'], true, new RecordingSender([], false))->send(
            $this->createStub(EmailMessageInterface::class),
            $this->systemTransport()
        );

        $this->assertSame(1, $this->systemCalls);
        $this->assertSame(
            ['success:system:server: No mail library is available to send the email.'],
            $this->logManager?->results
        );
    }
}
