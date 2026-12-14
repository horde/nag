<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author     Torben Dannhauer <torben@dannhauer.de>
 * @category   Horde
 * @copyright  2026 The Horde Project
 * @license    http://www.horde.org/licenses/gpl GPL
 * @package    Nag
 * @subpackage UnitTests
 */

/**
 * Task list share stub with a fixed per-user permission mask.
 */
class Nag_Stub_Share extends Horde_Share_Object
{
    /**
     * @param string $name         The share name (task list ID).
     * @param array<string,int> $perms  User => Horde_Perms bitmask.
     */
    public function __construct(
        private string $name,
        private array $perms
    ) {
    }

    public function hasPermission($userid, $permission, $creator = null)
    {
        return (bool) (($this->perms[$userid] ?? 0) & $permission);
    }

    public function getName()
    {
        return $this->name;
    }

    public function getId()
    {
        return $this->name;
    }

    public function set($attribute, $value, $update = false)
    {
    }

    public function get($attribute)
    {
        return null;
    }

    public function setPermission($perm, $update = true)
    {
    }

    public function getPermission()
    {
        return null;
    }

    protected function _save()
    {
        return true;
    }

    protected function _getAttributes()
    {
        return [];
    }

    public function serialize()
    {
        return serialize($this->__serialize());
    }

    public function __serialize(): array
    {
        return [$this->name, $this->perms];
    }

    public function unserialize($data)
    {
        $this->__unserialize(unserialize($data));
    }

    public function __unserialize(array $data): void
    {
        [$this->name, $this->perms] = $data;
    }
}
