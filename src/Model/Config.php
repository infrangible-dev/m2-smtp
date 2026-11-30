<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the settings of the module in the scope of the current store.
 */
class Config
{
    /** Path of the setting that enables sending through the servers of the module */
    public const XML_PATH_ENABLE = 'infrangible_smtp/general/enable';

    /** Path of the setting that sends with Magento's own transport if no server could send */
    public const XML_PATH_SYSTEM_FALLBACK = 'infrangible_smtp/general/system_fallback';

    /** Path of the setting that stores the content of the emails in the log */
    public const XML_PATH_LOG_BODY = 'infrangible_smtp/log/store_body';

    /** Path of the setting with the number of days after which log entries are deleted */
    public const XML_PATH_LOG_RETENTION_DAYS = 'infrangible_smtp/log/retention_days';

    /** The names of the servers in the order they are tried */
    public const SERVER_NAMES = ['server', 'server2'];

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Checks whether emails are sent through the servers of the module.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLE, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Checks whether emails are sent with Magento's own transport if no server of the module could send them.
     *
     * @return bool
     */
    public function isSystemFallback(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SYSTEM_FALLBACK, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Checks whether the content of the emails is stored in the log.
     *
     * @return bool
     */
    public function isLogBody(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_LOG_BODY);
    }

    /**
     * Returns the number of days after which log entries are deleted, 0 to keep them.
     *
     * @return int
     */
    public function getLogRetentionDays(): int
    {
        $days = $this->scopeConfig->getValue(self::XML_PATH_LOG_RETENTION_DAYS);

        return is_numeric($days) ? max(0, (int)$days) : 0;
    }

    /**
     * Returns the enabled servers in the order they are tried.
     *
     * @return Server[]
     */
    public function getServers(): array
    {
        $servers = [];

        foreach (self::SERVER_NAMES as $name) {
            if ($this->scopeConfig->isSetFlag($this->getPath($name, 'enable'), ScopeInterface::SCOPE_STORE)) {
                $servers[] = $this->getServer($name);
            }
        }

        return $servers;
    }

    /**
     * Returns the settings of a server, whether it is enabled or not.
     *
     * @param string $name
     *
     * @return Server
     */
    public function getServer(string $name): Server
    {
        return new Server(
            $name,
            $this->getValue($name, 'host'),
            (int)$this->getValue($name, 'port'),
            $this->getValue($name, 'ssl'),
            $this->getValue($name, 'connection_class'),
            $this->getValue($name, 'username'),
            $this->getPassword($name)
        );
    }

    /**
     * Returns the password of a server.
     *
     * Magento decrypts it when it reads the configuration (backend model Encrypted in config.xml).
     *
     * @param string $name
     *
     * @return string
     */
    public function getPassword(string $name): string
    {
        return $this->getValue($name, 'password');
    }

    /**
     * Returns the trimmed value of a setting of a server in the scope of the current store.
     *
     * @param string $name
     * @param string $field
     *
     * @return string
     */
    private function getValue(string $name, string $field): string
    {
        $value = $this->scopeConfig->getValue($this->getPath($name, $field), ScopeInterface::SCOPE_STORE);

        return is_scalar($value) ? trim((string)$value) : '';
    }

    /**
     * Returns the configuration path of a setting of a server.
     *
     * @param string $name
     * @param string $field
     *
     * @return string
     */
    private function getPath(string $name, string $field): string
    {
        return sprintf('infrangible_smtp/%s/%s', $name, $field);
    }
}
