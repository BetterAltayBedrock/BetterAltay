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

use ReflectionClass;
use ReflectionException;

use function class_exists;
use function is_file;
use function str_contains;
use function substr;

/**
 * Names a class for another thread, which may not have loaded it.
 *
 * A class that no autoloader finds, such as one of a plugin in a single file, is loaded from the file that has it.
 */
final class ClassReference
{
    /** Part of the name that PHP gives to every anonymous class. */
    private const string ANONYMOUS_MARK = "@anonymous";

    /** @var array<class-string, array{string, string|null, int}> */
    private static array $exported = [];
    /** @var array<string, ReflectionClass<object>> */
    private static array $classes = [];

    private function __construct() {}

    /**
     * @return array{string, string|null, int} name, file and line
     */
    public static function export(object $object): array
    {
        return self::$exported[$object::class] ??= self::describe(new ReflectionClass($object));
    }

    /**
     * @return array{string, string|null, int}
     */
    private static function describe(ReflectionClass $class): array
    {
        $file = $class->getFileName();
        // a copy, because PHP notes on the original which class it names, and that note is wrong in another thread
        $name = substr($class->getName() . " ", 0, -1);

        return [$name, $file === false ? null : $file, (int) $class->getStartLine()];
    }

    /**
     * @param array{string, string|null, int} $reference
     *
     * @throws ClassLoadingException when this thread cannot have the class, or an object of it without its constructor
     */
    public static function instantiate(array $reference): object
    {
        $name = $reference[0];
        try {
            self::$classes[$name] ??= new ReflectionClass(self::load(...$reference));

            return self::$classes[$name]->newInstanceWithoutConstructor();
        } catch (ReflectionException $exception) {
            throw new ClassLoadingException("Cannot make an object of $name in this thread", 0, $exception);
        }
    }

    /**
     * @return class-string
     *
     * @throws ClassLoadingException when no file has it
     */
    private static function load(string $name, ?string $file, int $line): string
    {
        if ($file !== null && str_contains($name, self::ANONYMOUS_MARK)) {
            return AnonymousClassLoader::load($file, $line);
        }

        if (!class_exists($name) && $file !== null && is_file($file)) {
            require_once $file;
        }

        if (!class_exists($name, false)) {
            throw new ClassLoadingException("Class $name cannot be loaded in this thread");
        }

        return $name;
    }
}
