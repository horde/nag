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

use Horde\Nag\Task\SavePolicy;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Stub/Share.php';

/**
 * Regression tests for the task save authorization.
 *
 * Task list "victim" belongs to alice. Task list "attacker" belongs to bob.
 * bob posts the task form with old_tasklist=victim and
 * tasklist_id=attacker; the task in the victim list must stay
 * untouched unless bob may edit it.
 *
 * @covers \Horde\Nag\Task\SavePolicy
 */
class Nag_Unit_Task_SavePolicyTest extends TestCase
{
    private const ALL = Horde_Perms::SHOW | Horde_Perms::READ
        | Horde_Perms::EDIT | Horde_Perms::DELETE;

    private SavePolicy $policy;

    public function setUp(): void
    {
        $this->policy = new SavePolicy();
    }

    private function share(string $name, array $perms): Nag_Stub_Share
    {
        return new Nag_Stub_Share($name, $perms);
    }

    public function testNewTaskNeedsEditOnTarget(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $foreign = $this->share('victim', ['alice' => self::ALL]);

        $this->assertSame(
            SavePolicy::ALLOWED,
            $this->policy->check('bob', $own, null)
        );
        $this->assertSame(
            SavePolicy::DENIED_TARGET,
            $this->policy->check('bob', $foreign, null)
        );
    }

    public function testOwnerMaySaveOwnTask(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);

        $this->assertSame(
            SavePolicy::ALLOWED,
            $this->policy->check('bob', $own, $own)
        );
    }

    public function testEditorMaySaveSharedTask(): void
    {
        $shared = $this->share('victim', [
            'alice' => self::ALL,
            'bob' => Horde_Perms::SHOW | Horde_Perms::READ | Horde_Perms::EDIT,
        ]);

        $this->assertSame(
            SavePolicy::ALLOWED,
            $this->policy->check('bob', $shared, $shared)
        );
    }

    /**
     * Original task list shared read-only: saving into an own list must
     * not overwrite the task in the original list.
     */
    public function testReadOnlyOriginalIsDenied(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $victim = $this->share('victim', [
            'alice' => self::ALL,
            'bob' => Horde_Perms::SHOW | Horde_Perms::READ,
        ]);

        $this->assertSame(
            SavePolicy::DENIED_ORIGINAL,
            $this->policy->check('bob', $own, $victim)
        );
    }

    /**
     * Original task list not shared at all.
     */
    public function testUnsharedOriginalIsDenied(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $victim = $this->share('victim', ['alice' => self::ALL]);

        $this->assertSame(
            SavePolicy::DENIED_ORIGINAL,
            $this->policy->check('bob', $own, $victim)
        );
    }

    /**
     * Target denied takes precedence; the original list is irrelevant
     * when the user may not write to the target.
     */
    public function testForeignTargetIsDeniedEvenForOwnTask(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $victim = $this->share('victim', ['alice' => self::ALL]);

        $this->assertSame(
            SavePolicy::DENIED_TARGET,
            $this->policy->check('bob', $victim, $own)
        );
    }

    /**
     * EDIT without DELETE on the original list allows saving in place
     * but not moving the task away.
     */
    public function testMoveNeedsDeleteOnOriginal(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $shared = $this->share('victim', [
            'alice' => self::ALL,
            'bob' => Horde_Perms::SHOW | Horde_Perms::READ | Horde_Perms::EDIT,
        ]);

        $this->assertSame(
            SavePolicy::ALLOWED,
            $this->policy->check('bob', $shared, $shared)
        );
        $this->assertSame(
            SavePolicy::DENIED_MOVE,
            $this->policy->check('bob', $own, $shared)
        );
    }

    public function testMoveAllowedWithDeleteOnOriginal(): void
    {
        $own = $this->share('attacker', ['bob' => self::ALL]);
        $shared = $this->share('victim', [
            'alice' => self::ALL,
            'bob' => self::ALL,
        ]);

        $this->assertSame(
            SavePolicy::ALLOWED,
            $this->policy->check('bob', $own, $shared)
        );
    }
}
