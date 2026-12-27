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

use BetterAltay\Thread\Signal\WakeUpSender;
use parallel\Channel;
use parallel\Sync;

/**
 * Wakes the main thread from another one, and tells it which notifier did so.
 */
class SleeperNotifier extends \Threaded{

	/** @var Channel|null */
	private $channel = null;
	/** @var string */
	private $wakeUpAddress = "";
	/** @var int */
	private $sleeperId = -1;
	/** @var Sync Whether the main thread was told and has not looked yet */
	private $notification;

	public function __construct(){
		$this->notification = new Sync(false);
	}

	final public function attachSleeper(ThreadedSleeper $sleeper, int $id) : void{
		$this->sleeperId = $id;
		$this->channel = $sleeper->getChannel();
		$this->wakeUpAddress = $sleeper->getWakeUpAddress();
	}

	final public function getSleeperId() : int{
		return $this->sleeperId;
	}

	/**
	 * Call this method from other threads to wake up the main server thread. Calls before the main thread reacts to
	 * the first one add nothing.
	 */
	final public function wakeupSleeper() : void{
		$notification = $this->notification;
		$isNew = false;
		$notification(static function() use ($notification, &$isNew) : void{
			$isNew = !$notification->get();
			$notification->set(true);
		});
		$channel = $isNew ? $this->channel : null;
		if($channel !== null){
			$channel->send($this->sleeperId);
			WakeUpSender::to($this->wakeUpAddress)->wake();
		}
	}

	final public function hasNotification() : bool{
		return $this->notification->get();
	}

	final public function clearNotification() : void{
		$this->notification->set(false);
	}
}
