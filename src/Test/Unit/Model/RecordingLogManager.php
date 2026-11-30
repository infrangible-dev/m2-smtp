<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Model;

use Infrangible\Smtp\Model\Log;
use Infrangible\Smtp\Model\LogManager;
use Infrangible\Smtp\Model\MessageDetails;

/**
 * A log manager that records the results instead of saving them.
 */
class RecordingLogManager extends LogManager
{
    /** @var string[] the results as "success:<server>:<message>" or "error:<message>" */
    public array $results = [];

    /** @var Log|null */
    public ?Log $log = null;

    /**
     * Returns the log given to the constructor of the test.
     *
     * @param MessageDetails $details
     *
     * @return Log
     */
    public function create(MessageDetails $details): Log
    {
        return $this->log ?? throw new \LogicException('No log');
    }

    /**
     * Records the success.
     *
     * @param Log    $log
     * @param string $serverName
     * @param string $message
     *
     * @return void
     */
    public function markSuccess(Log $log, string $serverName, string $message = ''): void
    {
        $this->results[] = sprintf('success:%s:%s', $serverName, $message);
    }

    /**
     * Records the error.
     *
     * @param Log    $log
     * @param string $message
     *
     * @return void
     */
    public function markError(Log $log, string $message): void
    {
        $this->results[] = sprintf('error:%s', $message);
    }
}
