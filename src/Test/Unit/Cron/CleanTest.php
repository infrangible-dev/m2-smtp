<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Cron;

use Infrangible\Smtp\Cron\Clean;
use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Tests the cleanup of the log.
 */
class CleanTest extends TestCase
{
    /**
     * Old entries are deleted after the retention time, stored contents are removed if they are no longer stored.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testExecute(): void
    {
        foreach ([[30, false], [0, true]] as [$retentionDays, $logBody]) {
            $calls = [];

            $config = $this->createStub(Config::class);
            $config->method('getLogRetentionDays')->willReturn($retentionDays);
            $config->method('isLogBody')->willReturn($logBody);

            $logResource = $this->createStub(LogResource::class);
            $logResource->method('deleteCreatedBefore')->willReturnCallback(
                function (string $createdBefore) use (&$calls): int {
                    $calls[] = 'delete:' . substr($createdBefore, 0, 10);

                    return 1;
                }
            );
            $logResource->method('removeBodies')->willReturnCallback(
                function () use (&$calls): int {
                    $calls[] = 'removeBodies';

                    return 1;
                }
            );

            (new Clean($config, $logResource))->execute();

            $expected = $retentionDays > 0 ? ['delete:' . gmdate('Y-m-d', time() - 30 * 86400)] : [];

            if (!$logBody) {
                $expected[] = 'removeBodies';
            }

            $this->assertSame($expected, $calls);
        }
    }
}
