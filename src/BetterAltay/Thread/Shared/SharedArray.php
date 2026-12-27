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

use ArrayIterator;
use ArrayObject;
use Iterator;
use Override;
use Random\RandomException;

use function count;

/**
 * An array that is a property of a Threaded object: every thread that uses it changes the same one.
 *
 * It also keeps a copy of what it held when it was read from the property, so that (array) works on it.
 */
final class SharedArray extends ArrayObject
{
    public function __construct(private readonly SharedState $state)
    {
        parent::__construct($this->readAll());
    }

    /**
     * @param array<int|string, mixed> $array
     *
     * @throws RandomException when the system has no random bytes for its identifier
     */
    public static function fromArray(array $array): self
    {
        $state = SharedState::createLocked();
        foreach ($array as $key => $value) {
            $state->setElement($key, SharedValueCodec::encode($value));
        }

        $state->unlock();

        return new self($state);
    }

    public function getState(): SharedState
    {
        return $this->state;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function readAll(): array
    {
        $this->state->lock();
        $elements = $this->state->elements;
        $this->state->unlock();

        return SharedValueCodec::decodeElements($elements);
    }

    #[Override]
    public function offsetExists(mixed $key): bool
    {
        return $this->offsetGet($key) !== null;
    }

    #[Override]
    public function offsetGet(mixed $key): mixed
    {
        $this->state->lock();
        $encoded = $this->state->elements[$key] ?? null;
        $this->state->unlock();

        return SharedValueCodec::decode($encoded);
    }

    #[Override]
    public function offsetSet(mixed $key, mixed $value): void
    {
        $encoded = SharedValueCodec::encode($value);
        $this->state->lock();
        $this->state->setElement($key, $encoded);
        $this->state->unlock();
        $this->exchangeArray($this->readAll());
    }

    #[Override]
    public function append(mixed $value): void
    {
        $this->offsetSet(null, $value);
    }

    #[Override]
    public function offsetUnset(mixed $key): void
    {
        $this->state->lock();
        unset($this->state->elements[$key]);
        $this->state->unlock();
        $this->exchangeArray($this->readAll());
    }

    public function shift(): mixed
    {
        return SharedValueCodec::decode($this->state->takeElement(true));
    }

    public function pop(): mixed
    {
        return SharedValueCodec::decode($this->state->takeElement(false));
    }

    #[Override]
    public function count(): int
    {
        $this->state->lock();
        $count = count($this->state->elements);
        $this->state->unlock();

        return $count;
    }

    /**
     * @return array<int|string, mixed>
     */
    #[Override]
    public function getArrayCopy(): array
    {
        return $this->readAll();
    }

    #[Override]
    public function getIterator(): Iterator
    {
        /** @noinspection PhpDeprecatedSincePhp85Inspection PhpStorm takes the array for an object */
        return new ArrayIterator($this->readAll());
    }
}
