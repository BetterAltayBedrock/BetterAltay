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

namespace BetterAltay\Network;

use function microtime;

use const INF;

/** IP addresses that are refused, each until some time. */
final class IpAddressBlocklist
{
    /** @var array<string, float> normalized IP address => time it is blocked until */
    private array $blockedUntil = [];

    /**
     * @param int|null $seconds null until it is unblocked
     */
    public function block(string $ipAddress, ?int $seconds): void
    {
        $this->blockedUntil[SocketAddress::normalizeIpAddress($ipAddress)] = $seconds === null
            ? INF
            : microtime(true) + $seconds;
    }

    public function unblock(string $ipAddress): void
    {
        unset($this->blockedUntil[SocketAddress::normalizeIpAddress($ipAddress)]);
    }

    public function isBlocked(string $ipAddress): bool
    {
        return ($this->blockedUntil[SocketAddress::normalizeIpAddress($ipAddress)] ?? 0) > microtime(true);
    }

    /** Forgets the addresses whose time is over. Call it now and then, so that they do not pile up. */
    public function removeExpired(): void
    {
        $now = microtime(true);
        foreach ($this->blockedUntil as $ipAddress => $until) {
            if ($until <= $now) {
                unset($this->blockedUntil[$ipAddress]);
            }
        }
    }
}
