<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

/**
 * The connection settings of an SMTP server.
 */
class Server
{
    /** Encryption: none */
    public const SECURITY_NONE = '';

    /** Encryption: STARTTLS after connecting, usually on port 587 */
    public const SECURITY_TLS = 'tls';

    /** Encryption: TLS from the start (SMTPS), usually on port 465 */
    public const SECURITY_SSL = 'ssl';

    /** Authentication: none */
    public const AUTHENTICATION_NONE = 'smtp';

    /** Authentication: PLAIN */
    public const AUTHENTICATION_PLAIN = 'plain';

    /** Authentication: LOGIN */
    public const AUTHENTICATION_LOGIN = 'login';

    /** Authentication: CRAM-MD5 */
    public const AUTHENTICATION_CRAM_MD5 = 'crammd5';

    /**
     * @param string $name
     * @param string $host
     * @param int    $port
     * @param string $security
     * @param string $authentication
     * @param string $username
     * @param string $password
     */
    public function __construct(
        private readonly string $name,
        private readonly string $host,
        private readonly int $port,
        private readonly string $security,
        private readonly string $authentication,
        private readonly string $username,
        private readonly string $password
    ) {
    }

    /**
     * Returns the name of the server in the configuration: server or server2.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Returns the host name or IP address of the server.
     *
     * @return string
     */
    public function getHost(): string
    {
        return $this->host;
    }

    /**
     * Returns the port of the server.
     *
     * @return int
     */
    public function getPort(): int
    {
        return $this->port;
    }

    /**
     * Returns the encryption: one of the SECURITY_* constants.
     *
     * @return string
     */
    public function getSecurity(): string
    {
        return $this->security;
    }

    /**
     * Returns the authentication: one of the AUTHENTICATION_* constants.
     *
     * @return string
     */
    public function getAuthentication(): string
    {
        return $this->authentication;
    }

    /**
     * Returns the user name for the authentication.
     *
     * @return string
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * Returns the password for the authentication.
     *
     * @return string
     */
    public function getPassword(): string
    {
        return $this->password;
    }
}
