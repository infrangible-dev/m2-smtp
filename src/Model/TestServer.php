<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

/**
 * Holds the server of a test email from the configuration page while the email is sent.
 */
class TestServer
{
    /** @var Server|null */
    private ?Server $server = null;

    /**
     * Returns the server of the test email that is being sent, or null if no test email is sent.
     *
     * @return Server|null
     */
    public function getServer(): ?Server
    {
        return $this->server;
    }

    /**
     * Sets the server of the test email before it is sent, null after it was sent.
     *
     * @param Server|null $server
     *
     * @return void
     */
    public function setServer(?Server $server): void
    {
        $this->server = $server;
    }
}
