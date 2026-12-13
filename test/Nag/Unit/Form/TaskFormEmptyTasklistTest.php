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
use Horde\Nag\NagConfig;
use PHPUnit\Framework\TestCase;

/**
 * The new-task form must not look up a share by an empty name when
 * the user has no task list (for example when share auto-creation
 * is disabled in the global Horde configuration).
 *
 * @coversNothing
 */
class Nag_Unit_Form_TaskFormEmptyTasklistTest extends TestCase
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

    public function testFormWithNoTasklistDoesNotCallGetShare(): void
    {
        $registry = $this->createMock(Horde_Registry::class);
        $registry->method('getAuth')->willReturn('alice@example.com');
        $registry->method('isAdmin')->willReturn(false);
        $GLOBALS['registry'] = $registry;

        $prefs = $this->createMock(Horde_Prefs::class);
        $prefs->method('getValue')->willReturn('');
        $prefs->method('isLocked')->willReturn(false);
        $GLOBALS['prefs'] = $prefs;

        $shares = $this->createMock(Horde_Share_Base::class);
        $shares->method('listShares')->willReturn([]);
        $shares->expects($this->never())->method('getShare');
        $GLOBALS['nag_shares'] = $shares;

        $identity = $this->createMock(Horde_Prefs_Identity::class);
        $identity->method('getValue')->willReturn('Alice');
        $identityFactory = $this->createMock(Horde_Core_Factory_Identity::class);
        $identityFactory->method('create')->willReturn($identity);

        $hooks = $this->createMock(Horde_Core_Hooks::class);
        $hooks->method('callHook')
            ->willThrowException(new Horde_Exception_HookNotSet());

        $injector = new Injector(new TopLevel());
        $injector->setInstance(NagConfig::class, new NagConfig([]));
        $injector->setInstance('Horde_Core_Factory_Identity', $identityFactory);
        $injector->setInstance('Horde_Group', $this->createMock(Horde_Group::class));
        $injector->setInstance(Horde_Core_Hooks::class, $hooks);
        $GLOBALS['injector'] = $injector;

        $form = new Nag_Form_Task(new Horde_Variables([]), 'New Task');

        $this->assertInstanceOf(Nag_Form_Task::class, $form);
    }
}
