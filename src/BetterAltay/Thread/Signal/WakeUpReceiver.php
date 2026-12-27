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

use function intdiv;
use function stream_select;
use function stream_set_blocking;
use function stream_socket_get_name;
use function stream_socket_recvfrom;
use function stream_socket_server;

use const STREAM_SERVER_BIND;

/**
 * Lets a thread sleep until another one wakes it, or until a time limit, without using the processor meanwhile.
 *
 * It is a UDP socket of the loopback interface, because that is what every system can wait on together with other
 * sockets. A datagram says nothing by itself: the news travels in a channel, and has to be in it before the wake-up.
 * One from a foreign program only makes the thread look at its channel once more.
 */
final class WakeUpReceiver
{
    /** @internal What PHP writes before the address of a UDP socket. */
    public const string SCHEME = "udp://";
    private const string LOCAL_ADDRESS = self::SCHEME . "127.0.0.1:0";
    private const int DATAGRAM_SIZE = 1;

    /** @var resource */
    private $socket;
    private string $address;

    public function __construct()
    {
        $socket = @stream_socket_server(self::LOCAL_ADDRESS, $code, $error, STREAM_SERVER_BIND);
        if ($socket === false) {
            throw new WakeUpException("Cannot open a local socket to wake threads: $error");
        }

        stream_set_blocking($socket, false);
        $this->socket = $socket;
        $this->address = (string) stream_socket_get_name($socket, false);
    }

    /** What WakeUpSender needs to reach this receiver. */
    public function getAddress(): string
    {
        return $this->address;
    }

    /**
     * For those that wait on more than this. Call drain() when it can be read.
     *
     * @return resource
     */
    public function getSocket()
    {
        return $this->socket;
    }

    /**
     * Sleeps until a wake-up comes, one that came before included.
     *
     * @param int|null $timeoutMicroseconds null waits for as long as it takes
     */
    public function wait(?int $timeoutMicroseconds): void
    {
        $read = [$this->socket];
        $write = $except = null;
        $seconds = $timeoutMicroseconds === null ? null : intdiv($timeoutMicroseconds, 1000000);
        // a signal can interrupt it, which is like any other wake-up without news
        $microseconds = $timeoutMicroseconds === null ? null : $timeoutMicroseconds % 1000000;
        if ((int) @stream_select($read, $write, $except, $seconds, $microseconds) > 0) {
            $this->drain();
        }
    }

    /** Forgets the wake-ups that came. Look at the channel after this, not before. */
    public function drain(): void
    {
        do {
            $datagram = @stream_socket_recvfrom($this->socket, self::DATAGRAM_SIZE);
        } while ($datagram !== false && $datagram !== "");
    }
}
