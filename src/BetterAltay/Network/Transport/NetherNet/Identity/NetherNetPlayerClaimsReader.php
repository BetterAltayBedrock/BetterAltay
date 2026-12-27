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

use function base64_decode;
use function is_array;
use function is_string;
use function json_decode;
use function str_repeat;
use function strlen;
use function strtr;

/** Reads the public key from the identity that a player proved to the transport. */
final class NetherNetPlayerClaimsReader
{
    private const string CLAIM_PUBLIC_KEY = "cpk";
    private const string JWK_X = "x";
    private const string JWK_Y = "y";

    /** Bytes of each coordinate of a P-384 key. */
    private const int COORDINATE_SIZE = 48;
    /** A SubjectPublicKeyInfo of a P-384 key, up to its coordinates. */
    private const string PUBLIC_KEY_PREFIX = "\x30\x76\x30\x10\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x05\x2b\x81\x04\x00\x22\x03\x62\x00\x04";

    private function __construct() {}

    /**
     * @param string|null $claims Claims of the player token as JSON
     *
     * @return string|null DER-encoded, or null when the claims name no key
     */
    public static function readPublicKey(?string $claims): ?string
    {
        $decoded = $claims === null ? null : json_decode($claims, true);
        $key = is_array($decoded) ? ($decoded[self::CLAIM_PUBLIC_KEY] ?? null) : null;
        if (is_string($key)) {
            $publicKey = base64_decode($key, true);
            return $publicKey === false || $publicKey === "" ? null : $publicKey;
        }

        if (!is_array($key)) {
            return null;
        }

        $coordinateX = self::readCoordinate($key[self::JWK_X] ?? null);
        $coordinateY = self::readCoordinate($key[self::JWK_Y] ?? null);

        return $coordinateX === null || $coordinateY === null
            ? null
            : self::PUBLIC_KEY_PREFIX . $coordinateX . $coordinateY;
    }

    private static function readCoordinate(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $bytes = base64_decode(strtr($value, "-_", "+/") . str_repeat("=", (4 - strlen($value) % 4) % 4), true);

        return $bytes === false || strlen($bytes) !== self::COORDINATE_SIZE ? null : $bytes;
    }
}
