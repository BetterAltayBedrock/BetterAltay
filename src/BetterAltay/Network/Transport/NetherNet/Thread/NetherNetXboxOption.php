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

/** The options of Runtime::signInXbox() that a server uses. */
final class NetherNetXboxOption
{
    public const string REFRESH_TOKEN = "refreshToken";
    public const string ON_DEVICE_CODE = "onDeviceCode";
    public const string ON_REFRESH_TOKEN = "onRefreshToken";
    public const string ON_SIGNED_OUT = "onSignedOut";

    private function __construct() {}
}
