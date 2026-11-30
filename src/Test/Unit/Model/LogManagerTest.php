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
use Infrangible\Smtp\Model\LogManager;
use Infrangible\Smtp\Model\MessageDetails;
use Infrangible\Smtp\Model\ResourceModel\Log as LogResource;
use Magento\Framework\Exception\AlreadyExistsException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Tests the entries of the sent emails.
 */
#[AllowMockObjectsWithoutExpectations]
class LogManagerTest extends TestCase
{
    /**
     * Returns the log manager that creates the given entry.
     *
     * @param Log         $log
     * @param bool        $logBody
     * @param LogResource $logResource
     *
     * @return LogManager
     */
    private function createLogManager(Log $log, bool $logBody, LogResource $logResource): LogManager
    {
        $logFactory = $this->createStub(LogFactory::class);
        $logFactory->method('create')->willReturn($log);

        $config = $this->createStub(Config::class);
        $config->method('isLogBody')->willReturn($logBody);

        return new LogManager($logFactory, $logResource, $config, new NullLogger());
    }

    /**
     * Returns a new entry.
     *
     * @return Log
     */
    private function createLog(): Log
    {
        return $this->getMockBuilder(Log::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
    }

    /**
     * Returns the details of an email.
     *
     * @return MessageDetails
     */
    private function createDetails(): MessageDetails
    {
        return new MessageDetails(
            ['Shop <shop@example.com>'],
            [],
            ['a@example.com', 'b@example.com'],
            [],
            [],
            [],
            'shop@example.com',
            str_repeat('x', 300),
            'utf-8',
            'text/html',
            '<p>Body</p>'
        );
    }

    /**
     * The entry is created with the addresses and the shortened subject, the content only if it is stored.
     *
     * @return void
     */
    public function testCreate(): void
    {
        foreach ([[true, '<p>Body</p>'], [false, null]] as [$logBody, $body]) {
            $log = $this->createLog();

            $this->createLogManager($log, $logBody, $this->createStub(LogResource::class))->create(
                $this->createDetails()
            );

            $this->assertSame('Shop <shop@example.com>', $log->getData('from'));
            $this->assertSame('a@example.com; b@example.com', $log->getData('to'));
            $this->assertSame(str_repeat('x', 255), $log->getData('subject'));
            $this->assertSame($body, $log->getData('body'));
            $this->assertSame(Log::STATUS_NEW, $log->getData('status'));
        }
    }

    /**
     * The result of the email is written to the entry.
     *
     * @return void
     */
    public function testMarkSuccessAndError(): void
    {
        $log = $this->createLog();
        $logManager = $this->createLogManager($log, false, $this->createStub(LogResource::class));

        $logManager->markSuccess($log, 'server2', 'server: down');

        $this->assertSame(Log::STATUS_SUCCESS, $log->getData('status'));
        $this->assertSame('server2', $log->getData('server'));
        $this->assertSame('server: down', $log->getData('message'));

        $logManager->markError($log, 'server: down');

        $this->assertSame(Log::STATUS_ERROR, $log->getData('status'));
        $this->assertSame('server: down', $log->getData('message'));
    }

    /**
     * An entry that cannot be saved does not stop the email.
     *
     * @return void
     */
    public function testSaveFailure(): void
    {
        $logResource = $this->createStub(LogResource::class);
        $logResource->method('save')->willThrowException(new AlreadyExistsException(__('Duplicate')));

        $log = $this->createLog();

        $this->assertSame(
            $log,
            $this->createLogManager($log, true, $logResource)->create($this->createDetails())
        );
    }
}
