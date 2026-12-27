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

namespace BetterAltay\Thread\Task;

use BetterAltay\Thread\ClassLoading\ClassReference;
use BetterAltay\Thread\ClassLoading\ObjectPropertyAccess;
use BetterAltay\Thread\Shared\SharedValueCodec;
use Threaded;

use function array_diff_key;
use function array_key_exists;
use function array_keys;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Lends a Threaded object to another thread by copying it, and brings back what that thread changed.
 *
 * The other thread works on ordinary properties, which is much faster than sharing them, and the object that was lent
 * stays the same one, with the values nobody touched. Threaded objects in its properties are shared as always.
 *
 * An object that is shared already is not copied: both threads go on using the same one.
 */
final readonly class TaskCopy
{
    /**
     * @param array<int|string, mixed> $properties Encoded, as they came
     * @param array<int|string, mixed> $elements   Encoded, as they came
     */
    private function __construct(public Threaded $object, private bool $isShared, private string $lentClass,
        private array $properties, private array $elements) {}

    /**
     * Returns what receive() needs in the other thread.
     *
     * @param array<string, true> $localProperties Public properties that mean something else in each thread
     *
     * @return array{mixed}|array{array{string, string|null, int}, array<string, mixed>, array<int|string, mixed>}
     */
    public static function lend(Threaded $object, array $localProperties): array
    {
        if ($object->isThreadedStateShared()) {
            return [SharedValueCodec::encode($object)];
        }

        [$properties, $elements] = $object->readThreadedContent();
        return [ClassReference::export($object),
            SharedValueCodec::encodeElements(array_diff_key($properties, $localProperties)),
            SharedValueCodec::encodeElements($elements)];
    }

    /**
     * @param array{mixed}|array{array{string, string|null, int}, array<string, mixed>, array<int|string, mixed>} $lent
     */
    public static function receive(array $lent): self
    {
        if (!isset($lent[1])) {
            return new self(SharedValueCodec::decode($lent[0]), true, "", [], []);
        }

        [$class, $properties, $elements] = $lent;
        /** @var Threaded $object */
        $object = ClassReference::instantiate($class);
        self::write($object, self::renameScope($properties, $class[0], $object::class), $elements);

        return new self($object, false, $class[0], $properties, $elements);
    }

    /**
     * Returns what bring() needs in the thread that lent the object.
     *
     * @param array<string, true> $localProperties As given to lend()
     *
     * @return array{array<int|string, mixed>, array<int|string, mixed>, list<int|string>}
     */
    public function readChanges(array $localProperties): array
    {
        if ($this->isShared) {
            return [[], [], []];
        }

        [$properties, $elements] = $this->object->readThreadedContent();
        $properties = self::renameScope($properties, $this->object::class, $this->lentClass);
        $removed = [];
        foreach (array_keys($this->elements) as $key) {
            if (!array_key_exists($key, $elements)) {
                $removed[] = $key;
            }
        }

        return [self::findChanges($this->properties, array_diff_key($properties, $localProperties)),
            self::findChanges($this->elements, $elements), $removed];
    }

    /**
     * An anonymous class has another name in each thread, and the names of private properties have that of their class.
     *
     * @param array<int|string, mixed> $properties The name is a number when that is all it has
     *
     * @return array<int|string, mixed>
     */
    private static function renameScope(array $properties, string $from, string $to): array
    {
        if ($from === $to) {
            return $properties;
        }

        $prefix = "\0" . $from . "\0";
        $renamed = [];
        foreach ($properties as $name => $value) {
            if (str_starts_with((string) $name, $prefix)) {
                $name = "\0" . $to . "\0" . substr((string) $name, strlen($prefix));
            }

            $renamed[$name] = $value;
        }

        return $renamed;
    }

    /**
     * @param array<int|string, mixed> $before Encoded
     * @param array<int|string, mixed> $after
     *
     * @return array<int|string, mixed>
     */
    private static function findChanges(array $before, array $after): array
    {
        $changes = [];
        foreach ($after as $name => $value) {
            $encoded = SharedValueCodec::encode($value);
            if (!array_key_exists($name, $before) || $before[$name] !== $encoded) {
                $changes[$name] = $encoded;
            }
        }

        return $changes;
    }

    /**
     * Makes the changes on the object that was lent.
     *
     * @param array{array<int|string, mixed>, array<int|string, mixed>, list<int|string>} $changes
     */
    public static function bring(Threaded $object, array $changes): void
    {
        [$properties, $elements, $removed] = $changes;
        foreach ($removed as $key) {
            unset($object[$key]);
        }

        self::write($object, $properties, $elements);
    }

    /**
     * @param array<int|string, mixed> $properties Encoded
     * @param array<int|string, mixed> $elements   Encoded
     */
    private static function write(Threaded $object, array $properties, array $elements): void
    {
        foreach ($properties as $name => $value) {
            ObjectPropertyAccess::set($object, (string) $name, SharedValueCodec::decode($value));
        }

        foreach ($elements as $key => $value) {
            $object[$key] = SharedValueCodec::decode($value);
        }
    }
}
