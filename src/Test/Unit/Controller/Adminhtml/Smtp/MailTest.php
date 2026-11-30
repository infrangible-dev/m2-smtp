<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Controller\Adminhtml\Smtp;

use FeWeDev\Base\Arrays;
use FeWeDev\Base\Json;
use FeWeDev\Base\Variables;
use Infrangible\SimpleMail\Model\EmailMessageFactory;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Smtp\Controller\Adminhtml\Smtp\Mail;
use Infrangible\Smtp\Model\Server;
use Infrangible\Smtp\Model\TestServer;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\Mail\AddressConverter;
use Magento\Framework\Mail\MimeMessageInterfaceFactory;
use Magento\Framework\Mail\MimePartInterfaceFactory;
use Magento\Framework\Mail\TransportInterfaceFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Tests the test email of the configuration: the input is checked, the email is sent through the entered settings of
 * the selected server only.
 */
class MailTest extends TestCase
{
    /** @var SentMail|null */
    private ?SentMail $mail = null;

    /** @var TestServer|null */
    private ?TestServer $testServer = null;

    /** The parameters of a valid test email */
    private const PARAMETERS = [
        'infrangible_smtp_test_mail_server'           => 'server2',
        'infrangible_smtp_test_mail_sender'           => 'sales',
        'infrangible_smtp_test_mail_receiver'         => ' a@example.com; b@example.com ',
        'infrangible_smtp_server2_host'               => ' smtp.example.com ',
        'infrangible_smtp_server2_port'               => '465',
        'infrangible_smtp_server2_ssl'                => 'ssl',
        'infrangible_smtp_server2_connection_class'   => 'login',
        'infrangible_smtp_server2_username'           => 'user',
        'infrangible_smtp_server2_password'           => 'entered'
    ];

    /**
     * Returns the controller with the request parameters of the configuration form.
     *
     * @param array<string, string> $parameters
     * @param string|null           $error
     *
     * @return Mail
     */
    private function createController(array $parameters, ?string $error = null): Mail
    {
        $request = $this->createStub(HttpRequest::class);
        $request->method('getParam')->willReturnCallback(fn(string $name): ?string => $parameters[ $name ] ?? null);

        $context = $this->createStub(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getResponse')->willReturn($this->createStub(HttpResponse::class));

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            fn(string $path): ?string => [
                'trans_email/ident_sales/email'     => 'sales@example.com',
                'trans_email/ident_sales/name'      => 'Sales',
                'infrangible_smtp/server2/password' => 'saved'
            ][ $path ] ?? null
        );

        $this->testServer = new TestServer();

        $mail = new SentMail(
            $this->createStub(MimePartInterfaceFactory::class),
            $this->createStub(MimeMessageInterfaceFactory::class),
            $this->createStub(EmailMessageFactory::class),
            $this->createStub(TransportInterfaceFactory::class),
            $this->createStub(AddressConverter::class)
        );
        $mail->error = $error;
        $mail->testServer = $this->testServer;
        $this->mail = $mail;

        $mailFactory = $this->createStub(MailFactory::class);
        $mailFactory->method('create')->willReturn($mail);

        return new Mail(
            new Arrays(new Variables()),
            new Json(),
            $context,
            new NullLogger(),
            $mailFactory,
            $this->testServer,
            $scopeConfig
        );
    }

    /**
     * The email is sent through the entered settings of the selected server, which are only set while it is sent.
     *
     * @return void
     */
    public function testSendsMail(): void
    {
        $controller = $this->createController(self::PARAMETERS);

        $controller->execute();

        $this->assertSame('The message was successfully sent.', $controller->getResponseValues()[ 'message' ] ?? null);
        $mail = $this->mail;

        $this->assertInstanceOf(SentMail::class, $mail);
        $this->assertSame(['sales@example.com' => 'Sales'], $mail->getSenders());
        $this->assertSame(['a@example.com' => null, 'b@example.com' => null], $mail->getReceivers());

        $server = $mail->sentServer;

        $this->assertInstanceOf(Server::class, $server);
        $this->assertSame('server2', $server->getName());
        $this->assertSame('smtp.example.com', $server->getHost());
        $this->assertSame(465, $server->getPort());
        $this->assertSame('ssl', $server->getSecurity());
        $this->assertSame('login', $server->getAuthentication());
        $this->assertSame('user', $server->getUsername());
        $this->assertSame('entered', $server->getPassword());
        $this->assertNull($this->testServer?->getServer());
    }

    /**
     * The obscured password of the form, which was not changed, is read from the configuration.
     *
     * @return void
     */
    public function testSavedPassword(): void
    {
        $parameters = self::PARAMETERS;
        $parameters[ 'infrangible_smtp_server2_password' ] = '******';

        $this->createController($parameters)->execute();

        $this->assertSame('saved', $this->mail?->sentServer?->getPassword());
    }

    /**
     * The error of the email is answered, the server is reset.
     *
     * @return void
     */
    public function testError(): void
    {
        $controller = $this->createController(self::PARAMETERS, 'Connection refused');

        $controller->execute();

        $this->assertSame('Connection refused', $controller->getResponseValues()[ 'message' ] ?? null);
        $this->assertNull($this->testServer?->getServer());
    }

    /**
     * Invalid input is answered without sending the email.
     *
     * @return void
     */
    public function testInvalidInput(): void
    {
        $cases = [
            'infrangible_smtp_test_mail_server'   => ['server3', 'Please select a server.'],
            'infrangible_smtp_test_mail_sender'   => ['../custom', 'Please select a sender.'],
            'infrangible_smtp_test_mail_receiver' => [' ; ', 'Please enter a receiver.']
        ];

        foreach ($cases as $parameter => [$value, $message]) {
            $parameters = self::PARAMETERS;
            $parameters[ $parameter ] = $value;

            $controller = $this->createController($parameters);
            $controller->execute();

            $this->assertSame($message, $controller->getResponseValues()[ 'message' ] ?? null);
            $this->assertNull($this->mail?->sentServer);
            $this->assertSame([], $this->mail?->getReceivers());
        }

        $parameters = self::PARAMETERS;
        $parameters[ 'infrangible_smtp_test_mail_receiver' ] = 'a@example.com; no-address';

        $controller = $this->createController($parameters);
        $controller->execute();

        $this->assertSame(
            '"no-address" is not a valid email address.',
            $controller->getResponseValues()[ 'message' ] ?? null
        );
    }
}
