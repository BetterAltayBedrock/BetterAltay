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

namespace BetterAltay\Network\Transport\NetherNet;

use BetterAltay\Nethernet\CloseReason;

/** Told what happens on a NetherNet server, on the thread that calls NetherNetServer::processEvents(). */
interface NetherNetEventListener
{
    /**
     * A player connected.
     *
     * @param string|null $publicKey DER-encoded public key that signed the connection, or null when the player proved none
     */
    public function onSessionOpen(int $sessionId, string $address, int $port, ?string $publicKey): void;

    /** A session ended, whoever closed it. Nothing more comes from it. */
    public function onSessionClose(int $sessionId, CloseReason $reason): void;

    public function onMessageReceive(int $sessionId, string $message): void;

    public function onPingMeasure(int $sessionId, int $pingMilliseconds): void;

    /** Called about once a second with the traffic since the last time. */
    public function onTrafficMeasure(int $bytesSent, int $bytesReceived): void;
}
