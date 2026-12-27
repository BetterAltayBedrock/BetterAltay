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

use BetterAltay\Network\Transport\NetherNet\Link\NetherNetLink;
use BetterAltay\Network\Transport\NetherNet\NetherNetConfiguration;
use Override;
use parallel\Channel;
use parallel\Sync;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\Thread;
use pocketmine\utils\MainLogger;
use pocketmine\utils\Utils;
use ThreadedLogger;
use Throwable;

use function error_reporting;
use function gc_enable;
use function set_error_handler;

/** The thread of a NetherNet server. NetherNetThreadLoop is what it does. */
final class NetherNetThread extends Thread
{
    private const string THREAD_NAME = "NetherNet";

    private NetherNetConfiguration $configuration;
    private SleeperNotifier $notifier;
    private ThreadedLogger $logger;
    /** @var iterable<int, Channel|Sync> An array, which is a SharedArray in the thread */
    private iterable $exportedLink;

    public function __construct(NetherNetConfiguration $configuration, NetherNetLink $link, SleeperNotifier $notifier,
        ThreadedLogger $logger)
    {
        $this->configuration = $configuration;
        $this->exportedLink = $link->export();
        $this->notifier = $notifier;
        $this->logger = $logger;
    }

    /**
     * @throws Throwable what ended the thread, after it was logged
     */
    #[Override]
    public function run(): void
    {
        error_reporting(-1);
        $this->registerClassLoader();
        set_error_handler([Utils::class, 'errorExceptionHandler']);
        /** @noinspection PhpConditionAlreadyCheckedInspection Any ThreadedLogger may come, not only the main one */
        if ($this->logger instanceof MainLogger) {
            $this->logger->registerStatic();
        }

        gc_enable();

        try {
            $threadLoop = new NetherNetThreadLoop($this->configuration, NetherNetLink::fromExport($this->exportedLink),
                $this->notifier, $this->logger);
            $threadLoop->run();
        } catch (Throwable $exception) {
            $this->logger->logException($exception);
            throw $exception;
        }
    }

    #[Override]
    public function getThreadName(): string
    {
        return self::THREAD_NAME;
    }
}
