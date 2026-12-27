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

use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetXboxConfiguration;
use SensitiveParameter;

/** What a NetherNet server is started with. */
final readonly class NetherNetConfiguration
{
    /**
     * @param string   $signalingAddress      IP address and TCP port that players enter
     * @param string   $sessionAddress        IP address and UDP port of the game traffic of all players
     * @param string   $identityKey           Private key by which clients recognize the server
     * @param bool     $isLanDiscoveryEnabled Whether clients on the local network see the server
     * @param string   $networkId             Decimal ID of the server on the local network; "0" takes a random one
     * @param string[] $advertisedAddresses   IP addresses to announce besides those of the machine
     * @param int      $joinRatePerAddress    Joins a second that one IP address may try; 0 is no limit
     * @param int      $joinRateTotal         Joins a second that all players together may try; 0 is no limit
     * @param bool     $isDebugEnabled        Whether the log tells what the transport does
     * @param NetherNetXboxConfiguration|null $xbox null does not publish the server on Xbox Live
     *
     * @phpstan-param list<string> $advertisedAddresses
     */
    public function __construct(public string $signalingAddress, public string $sessionAddress,
        #[SensitiveParameter] public string $identityKey, public bool $isLanDiscoveryEnabled = true,
        public string $networkId = "0", public array $advertisedAddresses = [], public int $joinRatePerAddress = 5,
        public int $joinRateTotal = 30, public bool $isDebugEnabled = false,
        public ?NetherNetXboxConfiguration $xbox = null) {}
}
