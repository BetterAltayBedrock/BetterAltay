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

namespace BetterAltay\Thread\Signal;

use function fwrite;
use function stream_set_blocking;
use function stream_socket_client;

/** Wakes the thread that waits on a WakeUpReceiver. */
final class WakeUpSender
{
    private const string DATAGRAM = "w";

    /** @var array<string, self> The senders this thread opened, by address. */
    private static array $senders = [];

    /** @var resource */
    private $socket;

    private function __construct(string $address)
    {
        $socket = @stream_socket_client(WakeUpReceiver::SCHEME . $address, $code, $error);
        if ($socket === false) {
            throw new WakeUpException("Cannot open a local socket to wake a thread: $error");
        }

        stream_set_blocking($socket, false);
        $this->socket = $socket;
    }

    /** Returns the sender of this thread for the receiver with that address. */
    public static function to(string $address): self
    {
        return self::$senders[$address] ??= new self($address);
    }

    public function wake(): void
    {
        // fails when the buffer is full, and then there are wake-ups enough, or when nobody listens any more
        @fwrite($this->socket, self::DATAGRAM);
    }
}
