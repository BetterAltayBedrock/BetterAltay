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
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetCommandType;
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetEventType;
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetLink;
use BetterAltay\Network\Transport\NetherNet\Thread\NetherNetThread;
use pocketmine\snooze\SleeperNotifier;
use ThreadedLogger;

use function strlen;

/**
 * A NetherNet server, whose network work happens on a thread of its own.
 *
 * Every method belongs to the main thread. The notifier wakes it when processEvents() has something to do.
 */
final class NetherNetServer
{
    /** After this many events the main thread does something else before it goes on. */
    private const int MAX_EVENTS_PER_ROUND = 5000;

    private NetherNetThread $thread;
    private NetherNetLink $link;
    private bool $isStopped = false;

    public function __construct(NetherNetConfiguration $configuration,
        private readonly NetherNetEventListener $listener, private readonly SleeperNotifier $notifier,
        ThreadedLogger $logger)
    {
        $this->link = NetherNetLink::create();
        $this->thread = new NetherNetThread($configuration, $this->link, $notifier, $logger);
    }

    /**
     * Returns once the server listens.
     *
     * @throws NetherNetException when it cannot
     */
    public function start(): void
    {
        $this->thread->start();
        try {
            $this->link->waitForStart($this->thread->isRunning(...));
        } catch (NetherNetException $exception) {
            $this->isStopped = true;
            $this->thread->quit();
            throw $exception;
        }
    }

    /**
     * Tells the listener what happened since the last call.
     *
     * @throws NetherNetException when the thread crashed
     */
    public function processEvents(): void
    {
        if ($this->isStopped) {
            return;
        }

        $isRunning = $this->thread->isRunning();

        $messages = $bytes = 0;
        for ($eventCount = 0; $eventCount < self::MAX_EVENTS_PER_ROUND; $eventCount++) {
            $event = $this->link->takeEvent();
            if ($event === null) {
                break;
            }

            [$type, $sessionId, $content] = $event;
            $type = NetherNetEventType::from($type);
            if ($type === NetherNetEventType::Message) {
                $messages++;
                $bytes += strlen($content);
            }

            $this->announceEvent($type, $sessionId, $content);
        }

        if ($messages > 0) {
            $this->link->confirmMessages($messages, $bytes);
        }

        if ($eventCount === self::MAX_EVENTS_PER_ROUND) {
            $this->notifier->wakeupSleeper();
        } elseif (!$isRunning && !$this->isStopped) {
            throw new NetherNetException("NetherNet thread crashed");
        }
    }

    private function announceEvent(NetherNetEventType $type, int $sessionId, mixed $content): void
    {
        match ($type) {
            NetherNetEventType::Message => $this->listener->onMessageReceive($sessionId, $content),
            NetherNetEventType::Open => $this->listener->onSessionOpen($sessionId, ...$content),
            NetherNetEventType::Close => $this->listener->onSessionClose($sessionId, CloseReason::from($content)),
            NetherNetEventType::Ping => $this->listener->onPingMeasure($sessionId, $content),
            NetherNetEventType::Traffic => $this->listener->onTrafficMeasure(...$content),
        };
    }

    public function sendMessage(int $sessionId, string $message): void
    {
        $this->command(NetherNetCommandType::Send, $sessionId, $message);
    }

    /** Closes a session after it sent what it was given. */
    public function closeSession(int $sessionId): void
    {
        $this->command(NetherNetCommandType::Close, $sessionId, null);
    }

    public function announce(NetherNetAnnouncement $announcement): void
    {
        $this->command(NetherNetCommandType::Announce, 0, [$announcement->serverName, $announcement->worldName,
            $announcement->gameVersion, $announcement->protocol, $announcement->playerCount,
            $announcement->maxPlayerCount, $announcement->gameType]);
    }

    /**
     * Closes the sessions of an IP address and refuses new ones.
     *
     * @param int|null $seconds null until it is unblocked
     */
    public function blockAddress(string $address, ?int $seconds): void
    {
        $this->command(NetherNetCommandType::BlockAddress, 0, [$address, $seconds]);
    }

    public function unblockAddress(string $address): void
    {
        $this->command(NetherNetCommandType::UnblockAddress, 0, $address);
    }

    private function command(NetherNetCommandType $type, int $sessionId, mixed $content): void
    {
        if (!$this->isStopped) {
            $this->link->sendCommand($type, $sessionId, $content);
        }
    }

    /** Closes every session, after it sent what it was given, and ends the thread. */
    public function stop(): void
    {
        if (!$this->isStopped) {
            $this->command(NetherNetCommandType::Stop, 0, null);
            $this->isStopped = true;
            $this->thread->quit();
        }
    }
}
