<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Model;

use Infrangible\Smtp\Model\MessageReader;
use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessage;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MimeMessageInterface;
use Magento\Framework\Mail\MimePartInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\Part\Multipart\MixedPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Tests the addresses, subject and content read from the messages of the Magento versions.
 */
class MessageReaderTest extends TestCase
{
    /**
     * The addresses are formatted with their names, the content of a Laminas message (Magento 2.4.7 and older) is read
     * from its parts.
     *
     * @return void
     */
    public function testLaminasMessage(): void
    {
        $part = $this->createStub(MimePartInterface::class);
        $part->method('getType')->willReturn('text/html');
        $part->method('getRawContent')->willReturn('<p>Body</p>');

        $body = $this->createStub(MimeMessageInterface::class);
        $body->method('getParts')->willReturn([$part]);

        $message = $this->createStub(EmailMessageInterface::class);
        $message->method('getFrom')->willReturn([new Address('shop@example.com', 'Shop')]);
        $message->method('getSender')->willReturn(null);
        $message->method('getTo')->willReturn(
            [new Address('first@example.com', 'First'), new Address('second@example.com', null)]
        );
        $message->method('getCc')->willReturn(null);
        $message->method('getBcc')->willReturn([new Address('bcc@example.com', null)]);
        $message->method('getReplyTo')->willReturn(null);
        $message->method('getSubject')->willReturn('Subject');
        $message->method('getEncoding')->willReturn('utf-8');
        $message->method('getMessageBody')->willReturn($body);

        $details = (new MessageReader())->getDetails($message);

        $this->assertSame(['Shop <shop@example.com>'], $details->getFrom());
        $this->assertSame('shop@example.com', $details->getFromEmail());
        $this->assertSame([], $details->getSender());
        $this->assertSame(['First <first@example.com>', 'second@example.com'], $details->getTo());
        $this->assertSame([], $details->getCc());
        $this->assertSame(['bcc@example.com'], $details->getBcc());
        $this->assertSame('Subject', $details->getSubject());
        $this->assertSame('utf-8', $details->getEncoding());
        $this->assertSame('text/html', $details->getType());
        $this->assertSame('<p>Body</p>', $details->getBody());
    }

    /**
     * The content of a Symfony message (Magento 2.4.8 and newer) is read from the Symfony message, also from the first
     * text part of a message with attachments, without getMessageBody() and getEncoding() of Magento, which fail. The
     * messages of Magento 2.4.7 and older are read from their parts.
     *
     * @return void
     */
    public function testSymfonyMessage(): void
    {
        // Magento builds Symfony messages since 2.4.8; the messages of older versions are read from their parts
        if (!method_exists(EmailMessage::class, 'getSymfonyMessage')) {
            $part = $this->createStub(MimePartInterface::class);
            $part->method('getType')->willReturn('text/html');
            $part->method('getRawContent')->willReturn('<p>Body äöü</p>');

            $body = $this->createStub(MimeMessageInterface::class);
            $body->method('getParts')->willReturn([$part]);

            $message = $this->createStub(EmailMessage::class);
            $message->method('getTo')->willReturn([new Address('customer@example.com', null)]);
            $message->method('getEncoding')->willReturn('utf-8');
            $message->method('getMessageBody')->willReturn($body);

            $this->assertSame('<p>Body äöü</p>', (new MessageReader())->getDetails($message)->getBody());

            return;
        }

        $textPart = new TextPart('<p>Body äöü</p>', 'utf-8', 'html');

        foreach ([$textPart, new MixedPart($textPart, new TextPart('attachment'))] as $symfonyBody) {
            $message = $this->createStub(EmailMessage::class);
            $message->method('getFrom')->willReturn([new Address('shop@example.com', null)]);
            $message->method('getTo')->willReturn([new Address('customer@example.com', null)]);
            $message->method('getSubject')->willReturn('Subject');
            $message->method('getSymfonyMessage')->willReturn(new Message(null, $symfonyBody));

            $details = (new MessageReader())->getDetails($message);

            $this->assertSame(['customer@example.com'], $details->getTo());
            $this->assertSame('text/html', $details->getType());
            $this->assertSame('<p>Body äöü</p>', $details->getBody());
            $this->assertSame('utf-8', $details->getEncoding());
        }
    }
}
