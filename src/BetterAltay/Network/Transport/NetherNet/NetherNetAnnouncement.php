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

namespace BetterAltay\Network\Transport\NetherNet;

/** What players see of the server before they join. */
final readonly class NetherNetAnnouncement
{
    public function __construct(public string $serverName, public string $worldName, public string $gameVersion,
        public int $protocol, public int $playerCount, public int $maxPlayerCount, public int $gameType) {}
}
