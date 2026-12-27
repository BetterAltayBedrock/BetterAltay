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

namespace BetterAltay\Network\Transport\NetherNet\Settings;

use BetterAltay\Nethernet\XboxJoinability;

/** Who finds and joins a server that is published on Xbox Live, as server.properties says it. */
enum NetherNetXboxAudience: string
{
    /** Friends of the account */
    case Friends = "friends";
    /** Friends of the account and their friends */
    case FriendsOfFriends = "friends-of-friends";
    /** Only who is invited */
    case InviteOnly = "invite-only";

    public function toJoinability(): XboxJoinability
    {
        return match ($this) {
            self::Friends => XboxJoinability::Friends,
            self::FriendsOfFriends => XboxJoinability::FriendsOfFriends,
            self::InviteOnly => XboxJoinability::InviteOnly,
        };
    }
}
