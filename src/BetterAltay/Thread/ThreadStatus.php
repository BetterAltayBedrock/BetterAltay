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

namespace BetterAltay\Thread;

/** Where a thread is in its life. */
enum ThreadStatus: int
{
    case Created = 0;
    case Running = 1;
    case Finished = 2;
    /** An uncaught exception or a fatal error ended it. */
    case Crashed = 3;
}
