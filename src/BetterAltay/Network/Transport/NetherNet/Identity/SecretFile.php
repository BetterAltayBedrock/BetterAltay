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

namespace BetterAltay\Network\Transport\NetherNet\Identity;

use SensitiveParameter;

use function chmod;
use function file_get_contents;
use function file_put_contents;
use function is_file;
use function touch;
use function trim;
use function unlink;

use const PHP_EOL;

/** A file with one line that only its owner may read. */
final readonly class SecretFile
{
    private const int OWNER_ONLY = 0600;

    public function __construct(private string $path) {}

    public function getPath(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /** Returns the line, empty when it cannot be read. */
    public function read(): string
    {
        return $this->exists() ? trim((string) @file_get_contents($this->path)) : "";
    }

    /** Returns whether it was saved. */
    public function write(#[SensitiveParameter] string $secret): bool
    {
        // the owner first, so that nobody else can read it at any moment; Windows goes by the rights of the folder
        if (!@touch($this->path)) {
            return false;
        }

        @chmod($this->path, self::OWNER_ONLY);
        if (@file_put_contents($this->path, $secret . PHP_EOL) === false) {
            @unlink($this->path);
            return false;
        }

        return true;
    }
}
