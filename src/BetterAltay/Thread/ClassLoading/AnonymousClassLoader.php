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

use function class_exists;
use function file_get_contents;
use function hash;
use function preg_match;

/**
 * Declares an anonymous class of another thread under a name.
 *
 * PHP only declares an anonymous class when the "new class" runs, which never happens in the thread that receives the
 * object, so the class is taken from the source.
 */
final class AnonymousClassLoader
{
    private const string NAME_PREFIX = "AnonymousClass_";
    private const string NAME_HASH = "sha256";

    private function __construct() {}

    /**
     * @return class-string
     *
     * @throws ClassLoadingException when the file does not have the class
     */
    public static function load(string $file, int $line): string
    {
        $source = file_get_contents($file);
        if ($source === false) {
            throw new ClassLoadingException("Cannot read $file, which has an anonymous class");
        }

        $parser = new AnonymousClassParser($source, $file);
        $class = $parser->parse($line);
        $name = self::NAME_PREFIX . hash(self::NAME_HASH, $file . ":" . $line);
        $fullName = ($class->namespace === "" ? "" : $class->namespace . "\\") . $name;
        if (!class_exists($fullName, false)) {
            $strict = preg_match('/declare\s*\(\s*strict_types\s*=\s*1\s*\)/', $source) === 1
                ? "declare(strict_types=1);\n"
                : "";
            $namespace = $class->namespace === "" ? "" : "namespace " . $class->namespace . ";\n";
            // Safe: this is code of a file that another thread of the server already runs. Nothing comes from players.
            eval($strict . $namespace . $class->imports . "class $name " . $class->body); // NOSONAR
        }

        return $fullName;
    }
}
