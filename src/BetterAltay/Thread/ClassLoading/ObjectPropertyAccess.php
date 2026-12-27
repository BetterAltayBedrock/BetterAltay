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

namespace BetterAltay\Thread\ClassLoading;

use Closure;
use ReflectionClass;
use Thread;
use Threaded;
use Worker;

use function array_key_exists;
use function array_keys;
use function get_mangled_object_vars;
use function in_array;
use function strrpos;
use function substr;

/**
 * Reads and writes the properties of an object whatever their visibility is, except those that Threaded, Thread and
 * Worker keep for themselves.
 *
 * Properties go by the names PHP gives them in an array cast, which tell private ones of different classes apart.
 */
final class ObjectPropertyAccess
{
    private const array INTERNAL_CLASSES = [Threaded::class, Thread::class, Worker::class];

    /** @var array<class-string, array<string, array{string, class-string, bool}>> class => mangled name => name, scope, read-only */
    private static array $properties = [];
    /** @var array<class-string, Closure(object, string, mixed): void> */
    private static array $writers = [];

    private function __construct() {}

    /**
     * @return array<string, array{string, class-string, bool}>
     */
    private static function describe(object $object): array
    {
        return self::$properties[$object::class] ??= self::readClass(new ReflectionClass($object));
    }

    /**
     * @return array<string, array{string, class-string, bool}>
     */
    private static function readClass(ReflectionClass $class): array
    {
        $properties = [];
        for ($scope = $class; $scope !== false; $scope = $scope->getParentClass()) {
            if (in_array($scope->getName(), self::INTERNAL_CLASSES, true)) {
                break;
            }

            foreach ($scope->getProperties() as $property) {
                if ($property->isStatic() || $property->getDeclaringClass()->getName() !== $scope->getName()) {
                    continue;
                }

                $name = $property->getName();
                $mangled = match (true) {
                    $property->isPrivate() => "\0" . $scope->getName() . "\0" . $name,
                    $property->isProtected() => "\0*\0" . $name,
                    default => $name,
                };
                $properties[$mangled] ??= [$name, $scope->getName(), $property->isReadOnly()];
            }
        }

        return $properties;
    }

    /**
     * Returns the properties that have a value, those that were added to the object included.
     *
     * @return array<string, mixed>
     */
    public static function values(object $object): array
    {
        $values = get_mangled_object_vars($object);
        $known = self::describe($object);
        foreach (array_keys($values) as $name) {
            if (!isset($known[$name]) && self::isInternal((string) $name)) {
                unset($values[$name]);
            }
        }

        return $values;
    }

    private static function isInternal(string $mangled): bool
    {
        $end = strrpos($mangled, "\0");

        return $end !== false && in_array(substr($mangled, 1, $end - 1), self::INTERNAL_CLASSES, true);
    }

    /**
     * @return array<string, mixed>
     */
    public static function readOnlyValues(object $object): array
    {
        $values = [];
        $all = null;
        foreach (self::describe($object) as $mangled => [, , $readOnly]) {
            if ($readOnly) {
                $all ??= get_mangled_object_vars($object);
                if (array_key_exists($mangled, $all)) {
                    $values[$mangled] = $all[$mangled];
                }
            }
        }

        return $values;
    }

    public static function set(object $object, string $mangled, mixed $value): void
    {
        [$name, $scope] = self::describe($object)[$mangled] ?? [$mangled, $object::class];
        (self::$writers[$scope] ??= Closure::bind(static function (object $object, string $name, mixed $value): void {
            $object->{$name} = $value;
        }, null, $scope))($object, $name, $value);
    }

    /**
     * Takes every property that is not read-only off the object, so that PHP asks __get() and __set() for them.
     *
     * @return array<string, mixed> name => value
     */
    public static function detach(object $object): array
    {
        $values = get_mangled_object_vars($object);
        $detached = [];
        foreach (self::describe($object) as $mangled => [$name, $scope, $readOnly]) {
            if ($readOnly) {
                continue;
            }

            if (array_key_exists($mangled, $values)) {
                $detached[$name] ??= $values[$mangled];
            }

            Closure::bind(static function (object $object, string $name): void {
                unset($object->{$name});
            }, null, $scope)($object, $name);
        }

        return $detached;
    }
}
