<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

use Magento\Framework\Mail\Address;
use Magento\Framework\Mail\EmailMessageInterface;
use Magento\Framework\Mail\MimePartInterface;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\Part\AbstractMultipartPart;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * Reads the addresses, subject and content of an email of the Laminas messages of Magento 2.4.7 and older and the
 * Symfony messages of Magento 2.4.8 and newer.
 */
class MessageReader
{
    /**
     * Returns the addresses, subject and content of the message.
     *
     * @param EmailMessageInterface $message
     *
     * @return MessageDetails
     */
    public function getDetails(EmailMessageInterface $message): MessageDetails
    {
        $from = $message->getFrom() ?? [];
        $sender = $message->getSender();
        [$type, $body, $encoding] = $this->getContent($message);

        return new MessageDetails(
            $this->formatAddresses($from),
            $this->formatAddresses($sender === null ? [] : [$sender]),
            $this->formatAddresses($message->getTo()),
            $this->formatAddresses($message->getCc() ?? []),
            $this->formatAddresses($message->getBcc() ?? []),
            $this->formatAddresses($message->getReplyTo() ?? []),
            $this->getFirstEmail($from),
            (string)$message->getSubject(),
            $encoding,
            $type,
            $body
        );
    }

    /**
     * Returns the content type, the decoded content and the character encoding of the first text part.
     *
     * The first text part holds the text of the template. Magento 2.4.8 and newer build the message with Symfony Mime;
     * their getMessageBody() fails with a Symfony body and getEncoding() with a message without encoding, so both are
     * read from the Symfony message. Older versions build it with Laminas Mime.
     *
     * @param EmailMessageInterface $message
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function getContent(EmailMessageInterface $message): array
    {
        if (method_exists($message, 'getSymfonyMessage')) {
            $symfonyMessage = $message->getSymfonyMessage();

            /**
             * @noinspection PhpConditionAlreadyCheckedInspection The method exists since Magento 2.4.8 and returns a
             * Symfony message there; for PHPStan with older versions, after method_exists(), its result is mixed.
             */
            return $symfonyMessage instanceof Message ?
                $this->getSymfonyContent($symfonyMessage->getBody()) : ['', '', ''];
        }

        foreach ($message->getMessageBody()->getParts() as $part) {
            if ($part instanceof MimePartInterface) {
                return [$part->getType(), $part->getRawContent(), $message->getEncoding()];
            }
        }

        return ['', '', $message->getEncoding()];
    }

    /**
     * Returns the content type, the decoded content and the character encoding of a Symfony body.
     *
     * The first text part of a multipart body is used.
     *
     * @param AbstractPart|null $part
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function getSymfonyContent(?AbstractPart $part): array
    {
        if ($part instanceof TextPart) {
            $charset = $part->getPreparedHeaders()->getHeaderParameter('Content-Type', 'charset');

            return [
                sprintf('%s/%s', $part->getMediaType(), $part->getMediaSubtype()),
                $part->getBody(),
                is_string($charset) ? $charset : ''
            ];
        }

        if ($part instanceof AbstractMultipartPart) {
            foreach ($part->getParts() as $childPart) {
                $content = $this->getSymfonyContent($childPart);

                if ($content[0] !== '') {
                    return $content;
                }
            }
        }

        return ['', '', ''];
    }

    /**
     * Returns the email address of the first address, or an empty string.
     *
     * @param array $addresses
     *
     * @phpstan-param array<int|string, mixed> $addresses
     *
     * @return string
     */
    private function getFirstEmail(array $addresses): string
    {
        foreach ($addresses as $address) {
            if ($address instanceof Address) {
                return (string)$address->getEmail();
            }
        }

        return '';
    }

    /**
     * Formats the addresses as "Name <email>", or only the email address if there is no name.
     *
     * @param array $addresses
     *
     * @phpstan-param array<int|string, mixed> $addresses
     *
     * @return string[]
     */
    private function formatAddresses(array $addresses): array
    {
        $result = [];

        foreach ($addresses as $address) {
            if (!$address instanceof Address) {
                continue;
            }

            $email = (string)$address->getEmail();
            $name = (string)$address->getName();

            $result[] = $name === '' ? $email : sprintf('%s <%s>', $name, $email);
        }

        return $result;
    }
}
