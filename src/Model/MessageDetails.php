<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

/**
 * The addresses, subject and content of an email, as they are logged.
 */
class MessageDetails
{
    /**
     * @param string[] $from      addresses as "Name <email>"
     * @param string[] $sender
     * @param string[] $to
     * @param string[] $cc
     * @param string[] $bcc
     * @param string[] $replyTo
     * @param string   $fromEmail the email address of the first sender, used as return path
     * @param string   $subject
     * @param string   $encoding
     * @param string   $type      the content type, for example text/html
     * @param string   $body      the decoded content
     */
    public function __construct(
        private readonly array $from,
        private readonly array $sender,
        private readonly array $to,
        private readonly array $cc,
        private readonly array $bcc,
        private readonly array $replyTo,
        private readonly string $fromEmail,
        private readonly string $subject,
        private readonly string $encoding,
        private readonly string $type,
        private readonly string $body
    ) {
    }

    /**
     * Returns the addresses of the From header.
     *
     * @return string[]
     */
    public function getFrom(): array
    {
        return $this->from;
    }

    /**
     * Returns the addresses of the Sender header.
     *
     * @return string[]
     */
    public function getSender(): array
    {
        return $this->sender;
    }

    /**
     * Returns the addresses of the To header.
     *
     * @return string[]
     */
    public function getTo(): array
    {
        return $this->to;
    }

    /**
     * Returns the addresses of the Cc header.
     *
     * @return string[]
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * Returns the addresses of the Bcc header.
     *
     * @return string[]
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    /**
     * Returns the addresses of the Reply-To header.
     *
     * @return string[]
     */
    public function getReplyTo(): array
    {
        return $this->replyTo;
    }

    /**
     * Returns the email address of the first sender, or an empty string.
     *
     * @return string
     */
    public function getFromEmail(): string
    {
        return $this->fromEmail;
    }

    /**
     * Returns the subject.
     *
     * @return string
     */
    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * Returns the character encoding.
     *
     * @return string
     */
    public function getEncoding(): string
    {
        return $this->encoding;
    }

    /**
     * Returns the content type.
     *
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Returns the decoded content.
     *
     * @return string
     */
    public function getBody(): string
    {
        return $this->body;
    }
}
