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

use InvalidArgumentException;
use Override;

use function inet_ntop;
use function inet_pton;
use function str_contains;
use function str_starts_with;
use function strlen;
use function strrpos;
use function substr;
use function trim;

/** An IP address and a port. */
final readonly class SocketAddress
{
    /** What an IPv4 address has before it when it is written as one of IPv6. */
    private const string MAPPED_IPV4_PREFIX = "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff";

    public function __construct(public string $ipAddress, public int $port) {}

    /** Reads an address such as "203.0.113.7:19132" or "[2001:db8::1]:19132". */
    public static function parse(string $address): self
    {
        $separator = strrpos($address, ":");
        if ($separator === false) {
            throw new InvalidArgumentException("Invalid socket address: $address");
        }

        return new self(self::normalizeIpAddress(substr($address, 0, $separator)),
            (int) substr($address, $separator + 1));
    }

    /** Returns the one way of writing an IP address that comparisons can rely on. */
    public static function normalizeIpAddress(string $ipAddress): string
    {
        $ipAddress = trim($ipAddress, "[]");
        $bytes = @inet_pton($ipAddress);
        if ($bytes === false) {
            return $ipAddress;
        }

        if (str_starts_with($bytes, self::MAPPED_IPV4_PREFIX)) {
            $bytes = substr($bytes, strlen(self::MAPPED_IPV4_PREFIX));
        }

        return (string) inet_ntop($bytes);
    }

    #[Override]
    public function __toString(): string
    {
        return (str_contains($this->ipAddress, ":") ? "[" . $this->ipAddress . "]" : $this->ipAddress)
            . ":" . $this->port;
    }
}
