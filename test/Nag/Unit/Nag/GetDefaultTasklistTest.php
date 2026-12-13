<?php

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @license   http://www.horde.org/licenses/gpl GPLv2
 * @package   Nag
 */

use Horde\Injector\Injector;
use Horde\Injector\TopLevel;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Nag::getDefaultTasklist() when the user has no task list.
 *
 * @coversNothing
 */
class Nag_Unit_Nag_GetDefaultTasklistTest extends TestCase
{
    private array $savedGlobals = [];

    protected function setUp(): void
    {
        foreach (['registry', 'nag_shares', 'prefs', 'injector'] as $name) {
            $this->savedGlobals[$name] = $GLOBALS[$name] ?? null;
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedGlobals as $name => $value) {
            if ($value === null) {
                unset($GLOBALS[$name]);
            } else {
                $GLOBALS[$name] = $value;
            }
        }
    }

    public function testReturnsNullWhenNoTasklistExistsAndAutoCreateDisabled(): void
    {
        $handler = $this->createMock(Nag_Tasklists_Base::class);
        $handler->method('ensureDefaultShare')->willReturn(null);
        $handler->method('getDefaultShare')->willReturn(null);
        $this->setupGlobals([[]], $handler);

        $this->assertNull(Nag::getDefaultTasklist(Horde_Perms::EDIT));
    }

    public function testReturnsAutoCreatedTasklist(): void
    {
        $share = $this->createMock(Horde_Share_Object::class);

        $handler = $this->createMock(Nag_Tasklists_Base::class);
        $handler->expects($this->once())
            ->method('ensureDefaultShare')
            ->willReturn('created123');
        $handler->method('getDefaultShare')->willReturn('created123');
        // First listShares call finds nothing, the refreshed call
        // after auto-creation finds the new share.
        $this->setupGlobals([[], ['created123' => $share]], $handler);

        $this->assertSame('created123', Nag::getDefaultTasklist(Horde_Perms::EDIT));
    }

    private function setupGlobals(array $listSharesReturns, Nag_Tasklists_Base $handler): void
    {
        $registry = $this->createMock(Horde_Registry::class);
        $registry->method('getAuth')->willReturn('alice@example.com');
        $registry->method('isAdmin')->willReturn(false);
        $GLOBALS['registry'] = $registry;

        $prefs = $this->createMock(Horde_Prefs::class);
        $prefs->method('getValue')->willReturn('');
        $GLOBALS['prefs'] = $prefs;

        $nagShares = $this->createMock(Horde_Share_Base::class);
        $nagShares->method('listShares')
            ->willReturnOnConsecutiveCalls(...$listSharesReturns);
        $GLOBALS['nag_shares'] = $nagShares;

        $factory = $this->createMock(Nag_Factory_Tasklists::class);
        $factory->method('create')->willReturn($handler);

        $injector = new Injector(new TopLevel());
        $injector->setInstance('Nag_Factory_Tasklists', $factory);
        $GLOBALS['injector'] = $injector;
    }
}
