<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\Smtp\Traits;

/**
 * The settings of the pages of the email log.
 */
trait Log
{
    /**
     * Returns the key of the module.
     *
     * @return string
     */
    protected function getModuleKey(): string
    {
        return 'Infrangible_Smtp';
    }

    /**
     * Returns the key of the ACL resource.
     *
     * @return string
     */
    protected function getResourceKey(): string
    {
        return 'smtp_log';
    }

    /**
     * Returns the key of the menu entry.
     *
     * @return string
     */
    protected function getMenuKey(): string
    {
        return 'smtp_log';
    }

    /**
     * Returns the title of the pages.
     *
     * @return string
     */
    protected function getTitle(): string
    {
        return __('SMTP Log')->render();
    }

    /**
     * Returns the name of the model.
     *
     * @return string
     */
    protected function getObjectName(): string
    {
        return 'Log';
    }

    /**
     * Returns the name of the request parameter with the ID of an entry.
     *
     * @return string|null
     */
    protected function getObjectField(): ?string
    {
        return 'log_id';
    }

    /**
     * Entries are written by the module only.
     *
     * @return bool
     */
    protected function allowAdd(): bool
    {
        return false;
    }

    /**
     * Entries are written by the module only.
     *
     * @return bool
     */
    protected function allowEdit(): bool
    {
        return false;
    }

    /**
     * Entries can be viewed.
     *
     * @return bool
     */
    protected function allowView(): bool
    {
        return true;
    }

    /**
     * Entries are deleted after the retention time of the settings.
     *
     * @return bool
     */
    protected function allowDelete(): bool
    {
        return false;
    }
}
