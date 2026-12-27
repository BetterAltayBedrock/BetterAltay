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

namespace BetterAltay\Network\Transport\NetherNet\Thread;

/** What Listener::announce() calls the values of a NetherNetAnnouncement. */
final class NetherNetAnnouncementField
{
    public const string SERVER_NAME = "name";
    public const string WORLD_NAME = "level";
    public const string GAME_VERSION = "version";
    public const string PROTOCOL = "protocol";
    public const string PLAYER_COUNT = "players";
    public const string MAX_PLAYER_COUNT = "maxPlayers";
    public const string GAME_TYPE = "gameType";

    private function __construct() {}
}
