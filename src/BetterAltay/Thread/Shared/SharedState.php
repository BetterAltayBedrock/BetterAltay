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

namespace BetterAltay\Thread\Shared;

use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\ThreadStatus;
use parallel\Channel;
use parallel\Sync;
use Random\RandomException;
use Threaded;
use WeakReference;

use function array_key_first;
use function array_key_last;
use function bin2hex;
use function count;
use function is_int;
use function random_bytes;

/**
 * @internal
 *
 * Properties and elements that several threads share, and the lock that protects them.
 *
 * The content travels in a channel with room for one message, which makes the channel the lock: whoever took the
 * content out is the only one who has it, until it is put back. Holding the lock makes further access cheap.
 *
 * Each thread has one object of this class per state, so a thread can lock a state it already holds.
 */
final class SharedState
{
    /** @var array<string, WeakReference<self>> */
    private static array $known = [];

    /** @var array<string, mixed> Encoded with SharedValueCodec. Only valid while locked. */
    public array $properties = [];
    /** @var array<int|string, mixed> Encoded with SharedValueCodec. Only valid while locked. */
    public array $elements = [];

    /** @var WeakReference<Threaded>|null The object this thread uses the state through, if it is of one. */
    private ?WeakReference $handle = null;
    private int $nextIndex = 0;
    private int $waiters = 0;
    private int $depth = 0;

    private function __construct(public readonly string $id, private readonly Channel $content,
        private readonly Channel $wakeUps, public readonly Sync $status) {}

    /**
     * Makes a new state, locked by the caller.
     *
     * @throws RandomException when the system has no random bytes for the identifier
     */
    public static function createLocked(): self
    {
        $state = new self(bin2hex(random_bytes(12)), new Channel(1), new Channel(Channel::Infinite),
            new Sync(ThreadStatus::Created->value));
        $state->depth = 1;
        self::$known[$state->id] = WeakReference::create($state);

        return $state;
    }

    /**
     * Returns what another thread needs to open the state.
     *
     * @return array{string, Channel, Channel, Sync}
     */
    public function export(): array
    {
        return [$this->id, $this->content, $this->wakeUps, $this->status];
    }

    /**
     * @param array{string, Channel, Channel, Sync} $exported
     */
    public static function open(array $exported): self
    {
        $state = (self::$known[$exported[0]] ?? null)?->get();
        if ($state === null) {
            $state = new self(...$exported);
            self::$known[$state->id] = WeakReference::create($state);
        }

        return $state;
    }

    public function setHandle(Threaded $handle): void
    {
        $this->handle = WeakReference::create($handle);
    }

    public function getHandle(): ?Threaded
    {
        return $this->handle?->get();
    }

    public function __destruct()
    {
        unset(self::$known[$this->id]);
    }

    public function lock(): void
    {
        if ($this->depth === 0) {
            $this->take();
        }

        $this->depth++;
    }

    public function unlock(): void
    {
        if (--$this->depth === 0) {
            $this->put();
        }
    }

    private function take(): void
    {
        [$this->properties, $this->elements, $this->nextIndex, $this->waiters] = $this->content->recv();
    }

    private function put(): void
    {
        $this->content->send([$this->properties, $this->elements, $this->nextIndex, $this->waiters]);
        $this->properties = $this->elements = [];
    }

    /** Gives the lock up until another thread wakes this one. Returns false when the time ran out first. */
    public function wait(int $timeoutMicroseconds): bool
    {
        $this->lock();
        $depth = $this->depth;
        $this->waiters++;
        $this->depth = 0;
        $this->put();

        $woken = $this->receiveWakeUp($timeoutMicroseconds);

        $this->take();
        $this->depth = $depth;
        if (!$woken) {
            if ($this->waiters > 0) {
                $this->waiters--;
            } else {
                // somebody counted this thread as woken after its time ran out
                $this->wakeUps->recv();
            }
        }

        $this->unlock();

        return $woken;
    }

    private function receiveWakeUp(int $timeoutMicroseconds): bool
    {
        if ($timeoutMicroseconds <= 0) {
            $this->wakeUps->recv();
            return true;
        }

        return ChannelReader::pollFor($this->wakeUps, $timeoutMicroseconds) !== null;
    }

    /** Wakes the given number of waiting threads, or all of them. */
    public function notify(?int $limit = null): void
    {
        $this->lock();
        for ($left = $limit ?? $this->waiters; $left > 0 && $this->waiters > 0; $left--) {
            $this->waiters--;
            $this->wakeUps->send(true);
        }

        $this->unlock();
    }

    /** Stores an encoded element while locked; null as key appends it. */
    public function setElement(int|string|null $key, mixed $encoded): void
    {
        $key ??= $this->nextIndex;
        if (is_int($key) && $key >= $this->nextIndex) {
            $this->nextIndex = $key + 1;
        }

        $this->elements[$key] = $encoded;
    }

    /** Takes the first or the last element out, still encoded, or returns null when there is none. */
    public function takeElement(bool $first): mixed
    {
        $this->lock();
        $encoded = null;
        if (count($this->elements) > 0) {
            $key = $first ? array_key_first($this->elements) : array_key_last($this->elements);
            $encoded = $this->elements[$key];
            unset($this->elements[$key]);
        }

        $this->unlock();

        return $encoded;
    }
}
