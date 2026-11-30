<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Model;

use Infrangible\Smtp\Model\Config;
use Infrangible\Smtp\Model\Server;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests the settings of the module.
 */
class ConfigTest extends TestCase
{
    /**
     * Returns the configuration with the given values in the scope of the store.
     *
     * @param array<string, mixed> $values
     *
     * @return Config
     */
    private function createConfig(array $values): Config
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback(
            fn(string $path): mixed => $values[ $path ] ?? null
        );
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            fn(string $path): bool => (bool)($values[ $path ] ?? false)
        );

        return new Config($scopeConfig);
    }

    /**
     * Only the enabled servers are returned, in their order, with their trimmed settings.
     *
     * @return void
     */
    public function testGetServers(): void
    {
        $config = $this->createConfig(
            [
                'infrangible_smtp/server/enable'            => '0',
                'infrangible_smtp/server/host'              => 'first.example.com',
                'infrangible_smtp/server2/enable'           => '1',
                'infrangible_smtp/server2/host'             => ' second.example.com ',
                'infrangible_smtp/server2/port'             => '465',
                'infrangible_smtp/server2/ssl'              => 'ssl',
                'infrangible_smtp/server2/connection_class' => 'login',
                'infrangible_smtp/server2/username'         => 'user',
                'infrangible_smtp/server2/password'         => 'secret'
            ]
        );

        $servers = $config->getServers();

        $this->assertCount(1, $servers);
        $this->assertSame('server2', $servers[ 0 ]->getName());
        $this->assertSame('second.example.com', $servers[ 0 ]->getHost());
        $this->assertSame(465, $servers[ 0 ]->getPort());
        $this->assertSame(Server::SECURITY_SSL, $servers[ 0 ]->getSecurity());
        $this->assertSame(Server::AUTHENTICATION_LOGIN, $servers[ 0 ]->getAuthentication());
        $this->assertSame('user', $servers[ 0 ]->getUsername());
        $this->assertSame('secret', $servers[ 0 ]->getPassword());
    }

    /**
     * Both servers enabled: the first is tried first.
     *
     * @return void
     */
    public function testServerOrder(): void
    {
        $config = $this->createConfig(
            ['infrangible_smtp/server/enable' => '1', 'infrangible_smtp/server2/enable' => '1']
        );

        $this->assertSame(
            ['server', 'server2'],
            array_map(fn(Server $server): string => $server->getName(), $config->getServers())
        );
    }

    /**
     * The retention time is a number of days, 0 for invalid values.
     *
     * @return void
     */
    public function testGetLogRetentionDays(): void
    {
        foreach ([['30', 30], ['-5', 0], ['x', 0]] as [$value, $days]) {
            $config = $this->createConfig([Config::XML_PATH_LOG_RETENTION_DAYS => $value]);

            $this->assertSame($days, $config->getLogRetentionDays());
        }

        $this->assertSame(0, $this->createConfig([])->getLogRetentionDays());
    }

    /**
     * The flags of the general and log settings.
     *
     * @return void
     */
    public function testFlags(): void
    {
        $config = $this->createConfig(
            [Config::XML_PATH_ENABLE => '1', Config::XML_PATH_SYSTEM_FALLBACK => '0', Config::XML_PATH_LOG_BODY => '1']
        );

        $this->assertTrue($config->isEnabled());
        $this->assertFalse($config->isSystemFallback());
        $this->assertTrue($config->isLogBody());
    }
}
