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

namespace BetterAltay\Thread\Signal;

use Closure;
use parallel\Channel;
use parallel\Events;
use parallel\Events\Event;

use function hrtime;
use function min;
use function usleep;

/**
 * Reads channels without waiting, or with a longest wait, which Channel::recv() cannot do.
 *
 * Events::poll() of parallel 1.2.16 has a timeout, but it can take up to a second more than it was asked for, so the
 * time is measured here.
 */
final class ChannelReader
{
    private const int SHORTEST_PAUSE_MICROSECONDS = 50;
    private const int LONGEST_PAUSE_MICROSECONDS = 2000;

    private const int SENDER_CHECK_MICROSECONDS = 100000;

    private function __construct() {}

    /** Takes the next message, or returns null when there is none. */
    public static function poll(Channel $channel): ?Event
    {
        $events = new Events();
        $events->setBlocking(false);
        $events->addChannel($channel);

        return $events->poll();
    }

    /**
     * Takes the next message, or returns null when none came in time.
     *
     * It looks again every two milliseconds at most. What has to react faster waits on a WakeUpReceiver.
     */
    public static function pollFor(Channel $channel, int $microseconds): ?Event
    {
        $deadline = hrtime(true) + $microseconds * 1000;
        $pause = self::SHORTEST_PAUSE_MICROSECONDS;
        while (($event = self::poll($channel)) === null) {
            $left = (int) (($deadline - hrtime(true)) / 1000);
            if ($left <= 0) {
                return null;
            }

            usleep(min($left, $pause));
            $pause = min($pause * 2, self::LONGEST_PAUSE_MICROSECONDS);
        }

        return $event;
    }

    /**
     * Waits for the next message as long as there is somebody who can send it, or returns null when there is not.
     *
     * @param Closure(): bool $isSenderRunning
     */
    public static function pollWhile(Channel $channel, Closure $isSenderRunning): ?Event
    {
        do {
            $isRunning = $isSenderRunning();
            $event = self::pollFor($channel, self::SENDER_CHECK_MICROSECONDS);
        } while ($event === null && $isRunning);

        return $event;
    }
}
