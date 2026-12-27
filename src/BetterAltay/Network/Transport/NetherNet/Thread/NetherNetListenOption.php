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

/** The options of Runtime::listen() that a server uses. */
final class NetherNetListenOption
{
    public const string ENDPOINT = "endpoint";
    public const string SESSION_ADDRESS = "sessionAddress";
    public const string IDENTITY_KEY = "identityKey";
    public const string LAN = "lan";
    public const string NETWORK_ID = "networkId";
    public const string PUBLIC_ADDRESSES = "publicAddresses";
    public const string RATE_PER_ADDRESS = "offerRatePerAddress";
    public const string RATE_TOTAL = "offerRateTotal";
    public const string FILTER = "filter";
    public const string XBOX = "xbox";
    public const string XBOX_JOINABILITY = "xboxJoinability";

    private function __construct() {}
}
