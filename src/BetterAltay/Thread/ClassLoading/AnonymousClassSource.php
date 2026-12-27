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

/** The parts of a file that an anonymous class needs to be declared again. */
final readonly class AnonymousClassSource
{
    /**
     * @param string $namespace Empty if the file has none
     * @param string $imports   The use statements
     * @param string $body      What follows the name of the class
     */
    public function __construct(public string $namespace, public string $imports, public string $body) {}
}
