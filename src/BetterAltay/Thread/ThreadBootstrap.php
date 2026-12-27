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

namespace BetterAltay\Thread;

use BetterAltay\Thread\Shared\SharedValueCodec;
use Closure;
use parallel\Future;
use parallel\Runtime;
use Thread;
use Throwable;

use function array_filter;
use function define;
use function defined;
use function get_defined_constants;
use function is_scalar;

use const PHP_EOL;
use const pocketmine\COMPOSER_AUTOLOADER_PATH;

/** Starts threads, and is the first code of BetterAltay that runs in one. */
final class ThreadBootstrap
{
    /** The category of get_defined_constants() with those that are not of PHP or an extension. */
    private const string SCRIPT_CONSTANTS = "user";

    /** The thread whose code runs here, or null in the main thread. */
    private static ?Thread $current = null;

    private function __construct() {}

    public static function getCurrentThread(): ?Thread
    {
        return self::$current;
    }

    public static function start(Runtime $runtime, Thread $thread): Future
    {
        $constants = array_filter(get_defined_constants(true)[self::SCRIPT_CONSTANTS] ?? [], is_scalar(...));

        // without a scope, because this class does not exist in the new thread until its autoloader does
        $entry = Closure::bind(static function (string $autoloader, array $constants, array $thread): void {
            foreach ($constants as $name => $value) {
                if (!defined($name)) {
                    define($name, $value);
                }
            }

            require_once $autoloader;
            ThreadBootstrap::run($thread);
        }, null, null);

        return $runtime->run($entry, [COMPOSER_AUTOLOADER_PATH, $constants, SharedValueCodec::encode($thread)]);
    }

    /**
     * @internal
     *
     * @param array<string, mixed> $encodedThread
     *
     * @throws Throwable when this thread cannot have the object that started it
     */
    public static function run(array $encodedThread): void
    {
        $thread = self::decodeThread($encodedThread);
        self::$current = $thread;
        $status = $thread->shareThreadedState()->status;
        $status->set(ThreadStatus::Running->value);
        try {
            $thread->runThread();
            $status->set(ThreadStatus::Finished->value);
        } catch (Throwable $exception) {
            $status->set(ThreadStatus::Crashed->value);
            self::reportUncaught($thread, $exception);
        }
    }

    /**
     * @param array<string, mixed> $encodedThread
     *
     * @throws Throwable what went wrong, after it was reported: nobody reads what a thread throws
     */
    private static function decodeThread(array $encodedThread): Thread
    {
        try {
            /** @var Thread $thread */
            $thread = SharedValueCodec::decode($encodedThread);
        } catch (Throwable $exception) {
            echo PHP_EOL . "Cannot start a thread: " . $exception . PHP_EOL;
            throw $exception;
        }

        return $thread;
    }

    /** @internal */
    public static function reportUncaught(Thread $thread, Throwable $exception): void
    {
        echo PHP_EOL . "Uncaught exception in the thread " . $thread::class . ": " . $exception . PHP_EOL;
    }
}
