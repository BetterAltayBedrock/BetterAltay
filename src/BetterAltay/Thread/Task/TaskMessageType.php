<?php

/*
 * BetterAltay - Minecraft: Bedrock Edition server software
 * https://github.com/BetterAltayBedrock/BetterAltay
 *
 * Developed and maintained by the BetterAltay contributors.
 *
 * SPDX-License-Identifier: LGPL-3.0-or-later
 * See the LICENSE file for the full license text.
 */

declare(strict_types=1);

namespace BetterAltay\Thread\Task;

/** What a worker tells the thread that gave it a task. */
enum TaskMessageType: int
{
    /** The task published progress. The content is what it published. */
    case Progress = 0;
    /** The task ended. The content is what it changed on itself. */
    case Finished = 1;
}
