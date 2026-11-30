<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Test\Unit\Setup\Patch\Data;

use FeWeDev\Base\Variables;
use Infrangible\Smtp\Setup\Patch\Data\EncryptPasswords;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the passwords of the servers saved as plain text are encrypted.
 */
class EncryptPasswordsTest extends TestCase
{
    /**
     * Plain passwords of both servers are encrypted, encrypted and empty ones are left.
     *
     * @return void
     */
    public function testApply(): void
    {
        $updates = [];
        $wheres = [];

        $select = $this->createStub(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnCallback(
            function (string $condition, mixed $value) use (&$wheres, $select): Select {
                $wheres[] = [$condition, $value];

                return $select;
            }
        );

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchPairs')->willReturn(
            ['1' => 'plain', '2' => '0:3:already-encrypted', '3' => '', '4' => null, '5' => 'other']
        );
        $connection->method('update')->willReturnCallback(
            function (string $table, array $bind, array $where) use (&$updates): int {
                $updates[] = [$table, $bind, $where];

                return 1;
            }
        );

        $setup = $this->createStub(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('encrypt')->willReturnCallback(
            fn(string $value): string => sprintf('0:3:encrypted(%s)', $value)
        );

        (new EncryptPasswords($setup, $encryptor, new Variables()))->apply();

        $this->assertSame(
            [['path IN (?)', ['infrangible_smtp/server/password', 'infrangible_smtp/server2/password']]],
            $wheres
        );
        $this->assertSame(
            [
                ['core_config_data', ['value' => '0:3:encrypted(plain)'], ['config_id = ?' => 1]],
                ['core_config_data', ['value' => '0:3:encrypted(other)'], ['config_id = ?' => 5]]
            ],
            $updates
        );
    }
}
