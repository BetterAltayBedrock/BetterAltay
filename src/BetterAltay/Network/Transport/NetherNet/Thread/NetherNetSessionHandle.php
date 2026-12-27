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

use BetterAltay\Nethernet\Runtime;
use BetterAltay\Nethernet\Session;
use BetterAltay\Nethernet\TransportException;
use NoDiscard;
use SplQueue;

use function count;
use function strlen;

/** A session on the thread of the server, with the messages that do not fit in its send queue yet. */
final class NetherNetSessionHandle
{
    /** A client that is this far behind is not going to catch up. */
    private const int MAX_WAITING_BYTES = 16 * 1024 * 1024;

    /** What Session::metrics() calls them. */
    private const string METRIC_ROUND_TRIP = "roundTripMs";
    private const string METRIC_BYTES_SENT = "bytesSent";
    private const string METRIC_BYTES_RECEIVED = "bytesReceived";

    /** @var SplQueue<string> */
    private SplQueue $waitingMessages;
    private int $waitingBytes = 0;
    private bool $isDraining = false;
    private bool $isClosing = false;
    /** Traffic at the last call of measureTraffic(). */
    private int $measuredSentBytes = 0;
    private int $measuredReceivedBytes = 0;

    public function __construct(private readonly Runtime $runtime, public readonly Session $session,
        public readonly string $ipAddress)
    {
        $this->waitingMessages = new SplQueue();
    }

    /** Returns false when the session was closed because the client does not keep up. */
    #[NoDiscard]
    public function send(string $message): bool
    {
        if ($this->isClosing || !$this->session->isOpen() || (!$this->isDraining && $this->trySend($message))) {
            return true;
        }

        $this->queue($message);
        if (!$this->isDraining) {
            $this->isDraining = true;
            $this->runtime->spawn($this->sendWaitingMessages(...));
        } elseif ($this->waitingBytes > self::MAX_WAITING_BYTES) {
            $this->waitingMessages = new SplQueue();
            $this->isClosing = true;
            $this->session->close();

            return false;
        }

        return true;
    }

    private function queue(string $message): void
    {
        $this->waitingMessages->enqueue($message);
        $this->waitingBytes += strlen($message);
    }

    /** Returns false when the message has to wait. One that cannot be sent at all is dropped with its session. */
    private function trySend(string $message): bool
    {
        try {
            return $this->session->send($message);
        } catch (TransportException) {
            $this->session->close();

            return true;
        }
    }

    private function sendWaitingMessages(): void
    {
        while (count($this->waitingMessages) > 0) {
            if (!$this->session->drain()) {
                return;
            }

            while (count($this->waitingMessages) > 0 && $this->trySend($this->waitingMessages->bottom())) {
                $this->waitingBytes -= strlen($this->waitingMessages->dequeue());
            }
        }

        $this->isDraining = false;
        if ($this->isClosing) {
            $this->session->close();
        }
    }

    /** Closes the session once its messages are sent. */
    public function close(): void
    {
        $this->isClosing = true;
        if (!$this->isDraining) {
            $this->session->close();
        }
    }

    /**
     * Returns the round trip in milliseconds, and the bytes sent and received since the last call; null once the session
     * is closed.
     *
     * @return array{int, int, int}|null
     */
    public function measureTraffic(): ?array
    {
        if (!$this->session->isOpen()) {
            return null;
        }

        $metrics = $this->session->metrics();
        $sent = $metrics[self::METRIC_BYTES_SENT] - $this->measuredSentBytes;
        $received = $metrics[self::METRIC_BYTES_RECEIVED] - $this->measuredReceivedBytes;
        $this->measuredSentBytes = $metrics[self::METRIC_BYTES_SENT];
        $this->measuredReceivedBytes = $metrics[self::METRIC_BYTES_RECEIVED];

        return [$metrics[self::METRIC_ROUND_TRIP], $sent, $received];
    }
}
