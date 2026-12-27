<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author https://github.com/BetterAltayBedrock by JoseLuisHD
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\snooze;

use function microtime;

/**
 * Lets the main thread sleep until other threads notify it, and calls the callbacks of the notifiers that did.
 */
class SleeperHandler{

	/** @var ThreadedSleeper */
	private $threadedSleeper;

	/** @var NotifierEntry[] */
	private $notifiers = [];

	/** @var int */
	private $nextSleeperId = 0;

	public function __construct(){
		$this->threadedSleeper = new ThreadedSleeper();
	}

	public function getThreadedSleeper() : ThreadedSleeper{
		return $this->threadedSleeper;
	}

	/**
	 * @param callable        $handler Called when the notifier wakes the server up, of the signature `function() : void`
	 * @phpstan-param callable() : void $handler
	 */
	public function addNotifier(SleeperNotifier $notifier, callable $handler) : void{
		$id = $this->nextSleeperId++;
		$this->notifiers[$id] = new NotifierEntry($notifier, $handler);
		$notifier->attachSleeper($this->threadedSleeper, $id);
	}

	/**
	 * Removes a notifier from the sleeper. Note that this does not prevent the notifier waking the sleeper up - it just
	 * stops the notifier getting actions processed from the main thread.
	 */
	public function removeNotifier(SleeperNotifier $notifier) : void{
		unset($this->notifiers[$notifier->getSleeperId()]);
	}

	/**
	 * Sleeps until the given timestamp. Sleep may be interrupted by notifications, which will be processed before going
	 * back to sleep.
	 */
	public function sleepUntil(float $unixTime) : void{
		$this->processNotifications();
		while(($sleepTime = (int) (($unixTime - microtime(true)) * 1000000)) > 0){
			$this->processNotification($this->threadedSleeper->sleep($sleepTime));
		}
	}

	/**
	 * Blocks until notifications are received, then processes notifications. Will not sleep if notifications are
	 * already waiting.
	 */
	public function sleepUntilNotification() : void{
		$this->processNotification($this->threadedSleeper->sleep());
		$this->processNotifications();
	}

	/**
	 * Processes any notifications from notifiers and calls handlers for received notifications.
	 */
	public function processNotifications() : void{
		while(($id = $this->threadedSleeper->takeNotification()) !== null){
			$this->processNotification($id);
		}
	}

	private function processNotification(?int $id) : void{
		if($id !== null && isset($this->notifiers[$id])){
			$entry = $this->notifiers[$id];
			//first, so that what arrives while the callback runs is not missed
			$entry->getNotifier()->clearNotification();
			$entry->getCallback()();
		}
	}
}
