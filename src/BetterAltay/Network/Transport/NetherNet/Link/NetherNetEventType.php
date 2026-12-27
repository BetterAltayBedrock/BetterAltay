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

/** What the thread of a NetherNet server tells the main thread. */
enum NetherNetEventType: int
{
    /** A message arrived. */
    case Message = 0;
    /** A player connected. The content is the IP address, the port, and the public key or null. */
    case Open = 1;
    /** A session ended. The content is the value of a CloseReason. */
    case Close = 2;
    /** The content is the round trip in milliseconds. */
    case Ping = 3;
    /** The content is the bytes sent and the bytes received. */
    case Traffic = 4;
}
