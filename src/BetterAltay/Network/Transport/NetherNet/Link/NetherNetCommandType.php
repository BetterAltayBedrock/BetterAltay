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

namespace BetterAltay\Network\Transport\NetherNet\Link;

/** What the main thread asks of the thread of a NetherNet server. */
enum NetherNetCommandType: int
{
    /** Send a message. */
    case Send = 0;
    /** Close a session after its messages are sent. */
    case Close = 1;
    /** Change what players see. The content has the arguments of NetherNetAnnouncement. */
    case Announce = 2;
    /** The content is the IP address, and the seconds or null. */
    case BlockAddress = 3;
    case UnblockAddress = 4;
    /** Close everything and end the thread. */
    case Stop = 5;
}
