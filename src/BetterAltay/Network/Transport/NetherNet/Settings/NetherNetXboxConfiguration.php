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

/** How a NetherNet server is published on Xbox Live. */
final readonly class NetherNetXboxConfiguration
{
    /**
     * @param NetherNetXboxAudience $audience      Who finds and joins the server
     * @param string                $listenAddress IP address of the machine that the sessions use
     * @param string                $tokenPath     File that keeps the account signed in
     */
    public function __construct(public NetherNetXboxAudience $audience, public string $listenAddress,
        public string $tokenPath) {}
}
