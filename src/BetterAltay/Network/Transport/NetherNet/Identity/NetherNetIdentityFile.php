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

use BetterAltay\Nethernet\Runtime;
use BetterAltay\Network\Transport\NetherNet\NetherNetException;

use function base64_decode;
use function base64_encode;
use function file_get_contents;
use function is_file;
use function is_string;
use function openssl_pkey_get_details;
use function openssl_pkey_get_private;
use function str_pad;
use function strlen;

use const STR_PAD_LEFT;

/**
 * Keeps the private key by which clients recognize the server, so that it stays the same after a restart.
 *
 * Up to version 1.48 the key was in a PEM file. It is taken over from there.
 */
final readonly class NetherNetIdentityFile
{
    private const string FILE_NAME = "nethernet-identity.key";
    private const string OLD_FILE_NAME = "nethernet-identity.pem";
    private const int KEY_SIZE = 48;

    /** Where openssl_pkey_get_details() has the private key. */
    private const string OPENSSL_CURVE_KEY = "ec";
    private const string OPENSSL_PRIVATE_SCALAR = "d";

    private SecretFile $file;

    /**
     * @param string $directory With the separator at its end
     */
    public function __construct(private string $directory)
    {
        $this->file = new SecretFile($directory . self::FILE_NAME);
    }

    public function getPath(): string
    {
        return $this->file->getPath();
    }

    /**
     * Returns the key of the server, a new one the first time. Saving that one can fail: see isSaved().
     *
     * @throws NetherNetException when there is a file that cannot be read
     */
    public function loadOrCreate(): string
    {
        $key = $this->load();
        if ($key === null) {
            $key = $this->loadOldFile() ?? Runtime::generateIdentityKey();
            $this->file->write(base64_encode($key));
        }

        return $key;
    }

    public function isSaved(): bool
    {
        return $this->file->exists();
    }

    private function load(): ?string
    {
        if (!$this->isSaved()) {
            return null;
        }

        $key = base64_decode($this->file->read(), true);
        if ($key === false || strlen($key) !== self::KEY_SIZE) {
            throw new NetherNetException("Cannot read the NetherNet identity in " . $this->getPath()
                . ". Delete the file to get a new one");
        }

        return $key;
    }

    private function loadOldFile(): ?string
    {
        $path = $this->directory . self::OLD_FILE_NAME;
        $key = is_file($path) ? openssl_pkey_get_private((string) @file_get_contents($path)) : false;
        $details = $key === false ? false : openssl_pkey_get_details($key);
        $scalar = $details === false ? null : ($details[self::OPENSSL_CURVE_KEY][self::OPENSSL_PRIVATE_SCALAR] ?? null);

        return is_string($scalar) && strlen($scalar) <= self::KEY_SIZE
            ? str_pad($scalar, self::KEY_SIZE, "\x00", STR_PAD_LEFT)
            : null;
    }
}
