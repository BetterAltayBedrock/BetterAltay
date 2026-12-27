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

namespace BetterAltay\Network\Transport\NetherNet\Settings;

use Closure;

use function array_filter;
use function implode;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;

/** The settings of NetherNet in server.properties. */
enum NetherNetProperty: string
{
    case Enabled = "nethernet-enabled";
    /** Whether the local network sees the server */
    case Lan = "nethernet-lan";
    /** Whether the server is published on Xbox Live */
    case Xbox = "nethernet-xbox";
    /** Who finds it there, a NetherNetXboxAudience */
    case XboxAudience = "nethernet-xbox-audience";
    /** TCP port that players enter; 0 is the port of the server */
    case SignalingPort = "nethernet-signaling-port";
    /** UDP port of the game traffic; 0 is the port of the server, or any free one if RakLib is enabled */
    case SessionPort = "nethernet-session-port";
    /** Number of the server on the local network; 0 takes a random one */
    case NetworkId = "nethernet-network-id";
    /** Public IP addresses that players also try, separated by commas */
    case AdvertisedAddresses = "nethernet-advertised-addresses";
    /** Joins a second that one IP address may try; 0 is no limit */
    case JoinRatePerAddress = "nethernet-join-rate-per-address";
    /** Joins a second that all players together may try; 0 is no limit */
    case JoinRateTotal = "nethernet-join-rate-total";

    /** Where pocketmine.yml had the settings before. */
    public const string OLD_SECTION = "network.nethernet";

    public const string LIST_SEPARATOR = ",";

    /**
     * Returns what a server.properties without these settings gets: the values that pocketmine.yml had, if any.
     *
     * @param Closure $readOldProperty Reads a path of pocketmine.yml; null when it is not there
     * @phpstan-param Closure(string): mixed $readOldProperty
     *
     * @return array<string, bool|int|string>
     */
    public static function getDefaults(Closure $readOldProperty): array
    {
        $defaults = [];
        foreach (self::cases() as $property) {
            $oldName = $property->getOldName();
            $value = $oldName === null ? null : $readOldProperty(self::OLD_SECTION . "." . $oldName);
            if (is_array($value)) {
                $value = implode(self::LIST_SEPARATOR, array_filter($value, is_string(...)));
            }

            $defaults[$property->value] = is_bool($value) || is_int($value) || is_string($value)
                ? $value
                : $property->getDefault();
        }

        return $defaults;
    }

    public function getDefault(): bool|int|string
    {
        return match ($this) {
            self::Enabled, self::Lan => true,
            self::Xbox => false,
            self::XboxAudience => NetherNetXboxAudience::Friends->value,
            self::SignalingPort, self::SessionPort => 0,
            self::NetworkId => "0",
            self::AdvertisedAddresses => "",
            self::JoinRatePerAddress => 5,
            self::JoinRateTotal => 30,
        };
    }

    private function getOldName(): ?string
    {
        return match ($this) {
            self::Enabled => "enabled",
            self::Lan => "lan-discovery",
            self::Xbox, self::XboxAudience => null,
            self::SignalingPort => "signaling-port",
            self::SessionPort => "session-port",
            self::NetworkId => "network-id",
            self::AdvertisedAddresses => "advertised-addresses",
            self::JoinRatePerAddress => "join-rate-per-address",
            self::JoinRateTotal => "join-rate-total",
        };
    }
}
