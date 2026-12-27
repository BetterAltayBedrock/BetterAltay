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

namespace BetterAltay\Network\Transport\NetherNet\Link;

use BetterAltay\Network\Transport\NetherNet\NetherNetException;
use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\Signal\WakeUpReceiver;
use BetterAltay\Thread\Signal\WakeUpSender;
use Closure;
use parallel\Channel;
use parallel\Sync;

use function strlen;

/**
 * What the main thread and the thread of a NetherNet server talk through. Each has an object of its own.
 *
 * Commands go to the server thread and events come from it. Both are arrays of the type, the ID of the session, or 0,
 * and the content that the type asks for.
 */
final class NetherNetLink
{
    /** Bytes of messages that the main thread may be behind before the server thread stops reading more. */
    private const int MAX_UNCONFIRMED_BYTES = 64 * 1024 * 1024;
    /** What a message takes up besides its content, so that many small ones count as well. */
    private const int MESSAGE_OVERHEAD_BYTES = 256;

    private ?WakeUpSender $wakeUpSender = null;
    private int $sentBytes = 0;
    private int $knownConfirmedBytes = 0;

    /**
     * @param Channel $startResult    The error of the start, or null, and the address to wake the server thread at
     * @param Sync    $isWoken        Whether the server thread was woken and did not look at the commands yet
     * @param Sync    $confirmedBytes Bytes of messages that the main thread dealt with
     */
    private function __construct(private readonly Channel $startResult, private readonly Channel $commands,
        private readonly Channel $events, private readonly Sync $isWoken, private readonly Sync $confirmedBytes) {}

    public static function create(): self
    {
        return new self(new Channel(1), new Channel(Channel::Infinite), new Channel(Channel::Infinite), new Sync(false),
            new Sync(0));
    }

    /**
     * Returns what fromExport() needs in the other thread.
     *
     * @return array{Channel, Channel, Channel, Sync, Sync}
     */
    public function export(): array
    {
        return [$this->startResult, $this->commands, $this->events, $this->isWoken, $this->confirmedBytes];
    }

    /**
     * @param iterable<int, Channel|Sync> $exported
     */
    public static function fromExport(iterable $exported): self
    {
        return new self(...$exported);
    }

    /**
     * Main thread: waits until the server listens.
     *
     * @param Closure(): bool $isThreadRunning
     *
     * @throws NetherNetException when it cannot
     */
    public function waitForStart(Closure $isThreadRunning): void
    {
        $result = ChannelReader::pollWhile($this->startResult, $isThreadRunning);
        if ($result === null) {
            throw new NetherNetException("The NetherNet thread crashed while it started");
        }

        [$error, $wakeUpAddress] = $result->value;
        if ($error !== null) {
            throw new NetherNetException($error);
        }

        $this->wakeUpSender = WakeUpSender::to($wakeUpAddress);
    }

    /** Server thread: ends the wait of the main thread. */
    public function reportStart(?string $error, string $wakeUpAddress): void
    {
        $this->startResult->send([$error, $wakeUpAddress]);
    }

    /** Main thread. */
    public function sendCommand(NetherNetCommandType $type, int $sessionId, mixed $content): void
    {
        $this->commands->send([$type->value, $sessionId, $content]);
        if (!$this->isWoken->get()) {
            $this->isWoken->set(true);
            $this->wakeUpSender?->wake();
        }
    }

    /** Server thread: whether the main thread sent a command and no wake-up was accepted since. */
    public function isWoken(): bool
    {
        return $this->isWoken->get() === true;
    }

    /** Server thread: call this when it wakes up, and take the commands afterwards. */
    public function acceptWakeUp(WakeUpReceiver $receiver): void
    {
        // in this order: a wake-up sent in between must not be drained while it still counts as sent
        $receiver->drain();
        $this->isWoken->set(false);
    }

    /**
     * Server thread.
     *
     * @return array{int, int, mixed}|null
     */
    public function takeCommand(): ?array
    {
        return ChannelReader::poll($this->commands)?->value;
    }

    /** Server thread. */
    public function sendEvent(NetherNetEventType $type, int $sessionId, mixed $content): void
    {
        $this->events->send([$type->value, $sessionId, $content]);
    }

    /**
     * Main thread.
     *
     * @return array{int, int, mixed}|null
     */
    public function takeEvent(): ?array
    {
        return ChannelReader::poll($this->events)?->value;
    }

    /** Server thread: counts a message that it sent, until the main thread confirms it. */
    public function countMessage(string $message): void
    {
        $this->sentBytes += strlen($message) + self::MESSAGE_OVERHEAD_BYTES;
    }

    /** Server thread: whether the main thread is so far behind that more messages would only fill the memory. */
    public function isMainThreadBehind(): bool
    {
        if ($this->sentBytes - $this->knownConfirmedBytes > self::MAX_UNCONFIRMED_BYTES) {
            $this->knownConfirmedBytes = $this->confirmedBytes->get();
        }

        return $this->sentBytes - $this->knownConfirmedBytes > self::MAX_UNCONFIRMED_BYTES;
    }

    /**
     * Main thread: tells that it dealt with messages.
     *
     * @param int $bytes The length of all of them
     */
    public function confirmMessages(int $count, int $bytes): void
    {
        $this->knownConfirmedBytes += $bytes + $count * self::MESSAGE_OVERHEAD_BYTES;
        $this->confirmedBytes->set($this->knownConfirmedBytes);
    }
}
