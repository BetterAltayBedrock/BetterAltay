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

use BetterAltay\Thread\ClassLoading\ClassReference;
use BetterAltay\Thread\ClassLoading\ObjectPropertyAccess;
use Closure;
use parallel\Channel;
use parallel\Sync;
use Random\RandomException;
use Threaded;

use function is_array;
use function is_object;
use function is_scalar;
use function serialize;
use function unserialize;

/**
 * Turns values into something parallel can copy between threads, and back.
 *
 * Scalars, arrays of them, closures and the channels of parallel stay as they are.
 */
final class SharedValueCodec
{
    /** Key that tells an encoded object from an array of the script. */
    private const string TYPE = "\0BetterAltay\\type";
    private const string DATA = "data";

    private function __construct() {}

    public static function encode(mixed $value): mixed
    {
        return match (true) {
            $value === null || is_scalar($value) => $value,
            is_array($value) => self::encodeArray($value),
            is_object($value) => self::encodeObject($value),
            // resources belong to the thread that opened them
            default => null,
        };
    }

    /**
     * @param array<int|string, mixed> $array
     *
     * @return array<int|string, mixed>
     */
    private static function encodeArray(array $array): array
    {
        $encoded = self::encodeElements($array);

        return isset($encoded[self::TYPE])
            ? [self::TYPE => SharedValueType::PlainArray->value, self::DATA => $encoded]
            : $encoded;
    }

    /**
     * Encodes every element of an array. Decode it with decodeElements().
     *
     * @param array<int|string, mixed> $array
     *
     * @return array<int|string, mixed>
     */
    public static function encodeElements(array $array): array
    {
        foreach ($array as $key => $element) {
            if ($element !== null && !is_scalar($element)) {
                $array[$key] = self::encode($element);
            }
        }

        return $array;
    }

    /**
     * Encodes the value of a property of a Threaded object, whose arrays are shared instead of copied.
     *
     * @throws RandomException when the system has no random bytes for the identifier of an array
     */
    public static function encodeProperty(mixed $value): mixed
    {
        return self::encode(is_array($value) ? SharedArray::fromArray($value) : $value);
    }

    private static function encodeObject(object $value): mixed
    {
        return match (true) {
            $value instanceof Closure, $value instanceof Channel, $value instanceof Sync => $value,
            $value instanceof Threaded => self::encodeThreaded($value),
            $value instanceof SharedArray => [
                self::TYPE => SharedValueType::SharedArray->value,
                self::DATA => $value->getState()->export(),
            ],
            default => [self::TYPE => SharedValueType::SerializedObject->value, self::DATA => serialize($value)],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function encodeThreaded(Threaded $object): array
    {
        $state = $object->shareThreadedState();

        return [
            self::TYPE => SharedValueType::ThreadedObject->value,
            self::DATA => [ClassReference::export($object), $state->export(),
                self::encodeElements(ObjectPropertyAccess::readOnlyValues($object))],
        ];
    }

    public static function decode(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (isset($value[self::TYPE])) {
            $data = $value[self::DATA];
            return match (SharedValueType::from($value[self::TYPE])) {
                SharedValueType::SerializedObject => unserialize($data),
                SharedValueType::ThreadedObject => self::decodeThreaded(...$data),
                SharedValueType::SharedArray => new SharedArray(SharedState::open($data)),
                SharedValueType::PlainArray => self::decodeElements($data),
            };
        }

        return self::decodeElements($value);
    }

    /**
     * Decodes every element of an array, but not the array itself: its keys may come from anywhere, also from a client.
     *
     * @param array<int|string, mixed> $array
     *
     * @return array<int|string, mixed>
     */
    public static function decodeElements(array $array): array
    {
        foreach ($array as $key => $element) {
            if (is_array($element)) {
                $array[$key] = self::decode($element);
            }
        }

        return $array;
    }

    /**
     * @param array{string, string|null, int}       $class
     * @param array{string, Channel, Channel, Sync} $exportedState
     * @param array<string, mixed>                  $readOnlyValues
     */
    private static function decodeThreaded(array $class, array $exportedState, array $readOnlyValues): Threaded
    {
        $state = SharedState::open($exportedState);
        $object = $state->getHandle();
        if ($object === null) {
            /** @var Threaded $object */
            $object = ClassReference::instantiate($class);
            $object->attachThreadedState($state);
            foreach ($readOnlyValues as $name => $value) {
                ObjectPropertyAccess::set($object, $name, self::decode($value));
            }
        }

        return $object;
    }
}
