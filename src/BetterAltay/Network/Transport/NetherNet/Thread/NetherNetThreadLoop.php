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

namespace BetterAltay\Network\Transport\NetherNet\Thread;

use BetterAltay\Nethernet\CloseReason;
use BetterAltay\Nethernet\JoinRequest;
use BetterAltay\Nethernet\Listener;
use BetterAltay\Nethernet\LogLevel;
use BetterAltay\Nethernet\Runtime;
use BetterAltay\Nethernet\Session;
use BetterAltay\Nethernet\SignalingForm;
use BetterAltay\Nethernet\TransportException;
use BetterAltay\Nethernet\TransportStatus;
use BetterAltay\Network\IpAddressBlocklist;
use BetterAltay\Network\SocketAddress;
use BetterAltay\Network\Transport\NetherNet\Identity\NetherNetPlayerClaimsReader;
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetCommandType;
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetEventType;
use BetterAltay\Network\Transport\NetherNet\Link\NetherNetLink;
use BetterAltay\Network\Transport\NetherNet\NetherNetConfiguration;
use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetXboxConfiguration;
use BetterAltay\Thread\Signal\WakeUpReceiver;
use pocketmine\snooze\SleeperNotifier;
use ThreadedLogger;
use Throwable;
use ValueError;

use function count;
use function hrtime;
use function json_encode;

use const JSON_INVALID_UTF8_SUBSTITUTE;

/**
 * Drives the network of a NetherNet server until it is told to stop.
 *
 * BetterAltay\Nethernet is the extension that does the networking; what is in BetterAltay\Network uses it.
 */
final class NetherNetThreadLoop
{
    /** Longest wait for the network when nothing happens. Commands and network traffic end it. */
    private const int POLL_TIMEOUT_MILLISECONDS = 1000;
    private const int MEASURE_INTERVAL_MILLISECONDS = 1000;
    /** How often a session looks whether the main thread caught up. */
    private const int CATCH_UP_INTERVAL_MILLISECONDS = 10;
    /** Longest wait for the sessions to send what they have before everything is torn down. */
    private const int STOP_TIMEOUT_NANOSECONDS = 3_000_000_000;
    private const int STOP_POLL_TIMEOUT_MILLISECONDS = 50;

    private Runtime $runtime;
    private WakeUpReceiver $wakeUps;
    /** @var list<Listener> One for players who come directly, and one for those from Xbox Live */
    private array $listeners = [];
    /** @var array<string, int|string> What players see of the server */
    private array $announcement = [];
    /** @var array<int, NetherNetSessionHandle> */
    private array $sessions = [];
    private int $nextSessionId = 1;
    private readonly IpAddressBlocklist $blocklist;
    private bool $isStopping = false;
    private bool $hasEvents = false;

    public function __construct(private readonly NetherNetConfiguration $configuration,
        private readonly NetherNetLink $link, private readonly SleeperNotifier $notifier,
        private readonly ThreadedLogger $logger)
    {
        $this->blocklist = new IpAddressBlocklist();
    }

    /**
     * Returns once it was told to stop.
     *
     * @throws Throwable what a session or a listener did not catch
     */
    public function run(): void
    {
        try {
            $this->wakeUps = new WakeUpReceiver();
            $this->runtime = new Runtime(logger: $this->log(...),
                logLevel: $this->configuration->isDebugEnabled ? LogLevel::Debug : LogLevel::Warning);
            $watch = $this->runtime->watch($this->wakeUps->getSocket());
            $this->runtime->setWatchInterest($watch, Runtime::WATCH_READABLE);
        } catch (Throwable $exception) {
            $this->link->reportStart($exception->getMessage(), "");
            return;
        }

        $this->runtime->spawn($this->serve(...));
        while (!$this->isStopping) {
            // both, because the system may lose the datagram that wakes the thread
            if (isset($this->runtime->poll(self::POLL_TIMEOUT_MILLISECONDS)[$watch]) || $this->link->isWoken()) {
                $this->link->acceptWakeUp($this->wakeUps);
                $this->executeCommands();
            }

            $this->notifyMainThread();
        }

        $this->runtime->cancelWatch($watch);
        $this->stop();
    }

    /**
     * @throws Throwable what a session or a listener did not catch
     */
    private function stop(): void
    {
        foreach ($this->sessions as $session) {
            $session->close();
        }

        $deadline = hrtime(true) + self::STOP_TIMEOUT_NANOSECONDS;
        while (count($this->sessions) > 0 && hrtime(true) < $deadline) {
            $this->runtime->poll(self::STOP_POLL_TIMEOUT_MILLISECONDS);
        }

        foreach ($this->listeners as $listener) {
            $listener->close();
        }
    }

    /** Events are announced once for each round of the network, not once each. */
    private function notifyMainThread(): void
    {
        if ($this->hasEvents) {
            $this->hasEvents = false;
            $this->notifier->wakeupSleeper();
        }
    }

    private function sendEvent(NetherNetEventType $type, int $sessionId, mixed $content): void
    {
        $this->link->sendEvent($type, $sessionId, $content);
        $this->hasEvents = true;
    }

    private function serve(): void
    {
        try {
            $listener = $this->listen();
        } catch (Throwable $exception) {
            $this->isStopping = true;
            $this->link->reportStart($exception->getMessage(), "");
            return;
        }

        $this->link->reportStart(null, $this->wakeUps->getAddress());
        $this->runtime->spawn($this->measureTraffic(...));
        if ($this->configuration->xbox !== null) {
            $this->runtime->spawn($this->serveXbox(...), $this->configuration->xbox);
        }

        $this->acceptSessions($listener);
    }

    /** Has a listener of its own, because signing in may take minutes and what goes wrong here concerns nobody else. */
    private function serveXbox(NetherNetXboxConfiguration $xbox): void
    {
        try {
            $signIn = new NetherNetXboxSignIn($this->runtime, $xbox->tokenPath, $this->logger);
            $account = $signIn->wait();
            $listener = $this->runtime->listen([
                NetherNetListenOption::XBOX => $account,
                NetherNetListenOption::XBOX_JOINABILITY => $xbox->audience->toJoinability(),
                NetherNetListenOption::SESSION_ADDRESS => (string) new SocketAddress($xbox->listenAddress, 0),
                NetherNetListenOption::IDENTITY_KEY => $this->configuration->identityKey,
                NetherNetListenOption::RATE_TOTAL => $this->configuration->joinRateTotal,
            ] + $this->announcement);
        } catch (TransportException $exception) {
            $this->logger->warning("This server is not published on Xbox Live: " . $exception->getMessage()
                . ". Restart it to try again");
            return;
        }

        $this->logger->info("Signed in to Xbox Live as " . $account->profile()["gamertag"]
            . ". Publishing this server for: " . $xbox->audience->value);
        $this->acceptSessions($listener);
    }

    private function acceptSessions(Listener $listener): void
    {
        $this->listeners[] = $listener;
        while (($session = $listener->accept()) !== null) {
            $this->runtime->spawn($this->serveSession(...), $session);
        }
    }

    private function listen(): Listener
    {
        $options = [
            NetherNetListenOption::ENDPOINT => $this->configuration->signalingAddress,
            NetherNetListenOption::SESSION_ADDRESS => $this->configuration->sessionAddress,
            NetherNetListenOption::IDENTITY_KEY => $this->configuration->identityKey,
            NetherNetListenOption::NETWORK_ID => $this->configuration->networkId,
            NetherNetListenOption::PUBLIC_ADDRESSES => $this->configuration->advertisedAddresses,
            NetherNetListenOption::RATE_PER_ADDRESS => $this->configuration->joinRatePerAddress,
            NetherNetListenOption::RATE_TOTAL => $this->configuration->joinRateTotal,
            NetherNetListenOption::FILTER => $this->canJoin(...),
        ];
        if (!$this->configuration->isLanDiscoveryEnabled) {
            return $this->runtime->listen($options);
        }

        try {
            return $this->runtime->listen([NetherNetListenOption::LAN => true] + $options);
        } catch (TransportException $exception) {
            if ($exception->status !== TransportStatus::AddressInUse) {
                throw $exception;
            }
        }

        // another server of this machine answers the local network, unless one of the other ports is the one in use
        $listener = $this->runtime->listen($options);
        $this->logger->warning("Players on the local network will not see this server, because another one uses the port for that");

        return $listener;
    }

    private function canJoin(JoinRequest $request): bool
    {
        // the address of a player from Xbox Live is not known before the session opens
        return $request->form === SignalingForm::Xbox
            || !$this->blocklist->isBlocked(SocketAddress::parse($request->remoteAddress)->ipAddress);
    }

    /** Nothing that goes wrong with one player may end the thread, which is that of all of them. */
    private function serveSession(Session $session): void
    {
        try {
            // it may have closed before its turn came, and then it has no address any more
            $remoteAddress = $session->remoteAddress();
            if ($remoteAddress === "") {
                return;
            }

            // the request to join may have come from another address
            $address = SocketAddress::parse($remoteAddress);
            if (!$this->blocklist->isBlocked($address->ipAddress)) {
                $this->receiveMessages($session, $address);
            }
        } catch (Throwable $exception) {
            $this->logger->logException($exception);
        } finally {
            $session->close();
        }
    }

    private function receiveMessages(Session $session, SocketAddress $address): void
    {
        $sessionId = $this->nextSessionId++;
        $this->sessions[$sessionId] = new NetherNetSessionHandle($this->runtime, $session, $address->ipAddress);
        $this->sendEvent(NetherNetEventType::Open, $sessionId, [$address->ipAddress, $address->port,
            NetherNetPlayerClaimsReader::readPublicKey($session->playerClaims())]);
        try {
            while (($message = $session->receive()) !== null) {
                $this->link->countMessage($message);
                $this->sendEvent(NetherNetEventType::Message, $sessionId, $message);
                while ($this->link->isMainThreadBehind()) {
                    $this->notifyMainThread();
                    $this->runtime->sleep(self::CATCH_UP_INTERVAL_MILLISECONDS);
                }
            }
        } finally {
            unset($this->sessions[$sessionId]);
            $this->sendEvent(NetherNetEventType::Close, $sessionId,
                ($session->closeReason() ?? CloseReason::Local)->value);
        }
    }

    private function measureTraffic(): void
    {
        while (!$this->isStopping) {
            $this->runtime->sleep(self::MEASURE_INTERVAL_MILLISECONDS);
            $sent = $received = 0;
            $this->blocklist->removeExpired();
            foreach ($this->sessions as $sessionId => $session) {
                $traffic = $session->measureTraffic();
                if ($traffic === null) {
                    continue;
                }

                [$pingMilliseconds, $sessionSent, $sessionReceived] = $traffic;
                $sent += $sessionSent;
                $received += $sessionReceived;
                $this->sendEvent(NetherNetEventType::Ping, $sessionId, $pingMilliseconds);
            }

            if ($sent + $received > 0) {
                $this->sendEvent(NetherNetEventType::Traffic, 0, [$sent, $received]);
            }
        }
    }

    private function executeCommands(): void
    {
        while (($command = $this->link->takeCommand()) !== null) {
            try {
                $this->execute(NetherNetCommandType::from($command[0]), $command[1], $command[2]);
            } catch (Throwable $exception) {
                $this->logger->logException($exception);
            }
        }
    }

    private function execute(NetherNetCommandType $type, int $sessionId, mixed $content): void
    {
        match ($type) {
            NetherNetCommandType::Send => $this->sendMessage($sessionId, $content),
            NetherNetCommandType::Close => ($this->sessions[$sessionId] ?? null)?->close(),
            NetherNetCommandType::Announce => $this->announce(...$content),
            NetherNetCommandType::BlockAddress => $this->blockAddress(...$content),
            NetherNetCommandType::UnblockAddress => $this->blocklist->unblock($content),
            NetherNetCommandType::Stop => $this->isStopping = true,
        };
    }

    private function sendMessage(int $sessionId, string $message): void
    {
        $session = $this->sessions[$sessionId] ?? null;
        if ($session !== null && !$session->send($message)) {
            $this->logger->debug("Closed the NetherNet session of " . $session->ipAddress
                . ": too many messages wait to be sent");
        }
    }

    private function announce(string $serverName, string $worldName, string $gameVersion, int $protocol,
        int $playerCount, int $maxPlayerCount, int $gameType): void
    {
        $this->announcement = [
            NetherNetAnnouncementField::SERVER_NAME => $serverName,
            NetherNetAnnouncementField::WORLD_NAME => $worldName,
            NetherNetAnnouncementField::GAME_VERSION => $gameVersion,
            NetherNetAnnouncementField::PROTOCOL => $protocol,
            NetherNetAnnouncementField::PLAYER_COUNT => $playerCount,
            NetherNetAnnouncementField::MAX_PLAYER_COUNT => $maxPlayerCount,
            NetherNetAnnouncementField::GAME_TYPE => $gameType,
        ];
        try {
            foreach ($this->listeners as $listener) {
                $listener->announce($this->announcement);
            }
        } catch (TransportException | ValueError $exception) {
            $this->logger->warning("Cannot change what players see of the server: " . $exception->getMessage());
        }
    }

    private function blockAddress(string $address, ?int $seconds): void
    {
        $ipAddress = SocketAddress::normalizeIpAddress($address);
        $this->blocklist->block($ipAddress, $seconds);
        foreach ($this->sessions as $session) {
            if ($session->ipAddress === $ipAddress) {
                $session->close();
            }
        }
    }

    /**
     * @param array<string, int|float|bool|string> $fields
     */
    private function log(string $level, string $category, string $message, array $fields): void
    {
        $details = $fields === [] ? "" : " " . json_encode($fields, JSON_INVALID_UTF8_SUBSTITUTE);
        $this->logger->log($level, "[$category] $message$details");
    }
}
