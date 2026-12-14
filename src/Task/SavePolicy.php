<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (GPL). If you
 * did not receive this file, see http://www.horde.org/licenses/gpl.
 *
 * @author    Torben Dannhauer <torben@dannhauer.de>
 * @category  Horde
 * @copyright 2026 The Horde Project
 * @license   http://www.horde.org/licenses/gpl GPL
 * @package   Nag
 */

namespace Horde\Nag\Task;

use Horde_Perms;
use Horde_Share_Object;

/**
 * Decides whether a user may save a task submitted from the task form.
 *
 * The save action receives two task list IDs from the request: the task
 * list that currently holds the task (old_tasklist) and the task list the
 * task should end up in (tasklist_id). Both are chosen by the client, so
 * both have to be authorized against the user's share permissions:
 *
 * - EDIT on the target task list, always.
 * - EDIT on the original task list when an existing task is saved. This
 *   is the same permission the task form itself requires.
 * - DELETE on the original task list when the task is moved to a
 *   different task list, because the move removes it from the original
 *   list. The caller may fall back to saving the task in place when only
 *   this check fails, since EDIT on the original list has been verified
 *   by then.
 *
 * Checking only the target task list allowed a user with EDIT on any
 * task list of their own to overwrite tasks in task lists they could not
 * edit (CWE-863).
 */
final class SavePolicy
{
    /** The user may save the task. */
    public const ALLOWED = 'allowed';

    /** No EDIT permission on the task list the task should be saved to. */
    public const DENIED_TARGET = 'target';

    /** No EDIT permission on the task list that currently holds the task. */
    public const DENIED_ORIGINAL = 'original';

    /** No DELETE permission on the original task list for a move. */
    public const DENIED_MOVE = 'move';

    /**
     * Checks the permissions needed to save a task.
     *
     * @param string $user                      The authenticated user.
     * @param Horde_Share_Object $target        Share of the task list the
     *                                          task is saved to.
     * @param Horde_Share_Object|null $original Share of the task list that
     *                                          currently holds the task,
     *                                          or null when a new task is
     *                                          created.
     *
     * @return string  One of the ALLOWED / DENIED_* constants.
     */
    public function check(
        string $user,
        Horde_Share_Object $target,
        ?Horde_Share_Object $original
    ): string {
        if (!$target->hasPermission($user, Horde_Perms::EDIT)) {
            return self::DENIED_TARGET;
        }

        if ($original === null) {
            return self::ALLOWED;
        }

        if (!$original->hasPermission($user, Horde_Perms::EDIT)) {
            return self::DENIED_ORIGINAL;
        }

        if ($original->getName() != $target->getName()
            && !$original->hasPermission($user, Horde_Perms::DELETE)) {
            return self::DENIED_MOVE;
        }

        return self::ALLOWED;
    }
}
