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

use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\Signal\WakeUpReceiver;
use parallel\Channel;
use function hrtime;

/**
 * What the main thread sleeps on: a channel with the ID of every notifier that has news, and a socket that ends the
 * sleep. Only the thread that made it can sleep on it.
 */
class ThreadedSleeper{

	/** @var Channel */
	private $notifications;
	/** @var WakeUpReceiver */
	private $wakeUps;

	public function __construct(){
		$this->notifications = new Channel(Channel::Infinite);
		$this->wakeUps = new WakeUpReceiver();
	}

	/**
	 * @internal
	 * Where notifiers put their ID.
	 */
	public function getChannel() : Channel{
		return $this->notifications;
	}

	/**
	 * @internal
	 * What notifiers wake up after that.
	 */
	public function getWakeUpAddress() : string{
		return $this->wakeUps->getAddress();
	}

	/**
	 * Called from the main thread to wait for notifications, or until timeout.
	 *
	 * @param int $timeout in microseconds, defaults to 0 (no timeout, wait indefinitely)
	 *
	 * @return int|null ID of the notifier that ended the sleep, or null after the timeout
	 */
	public function sleep(int $timeout = 0) : ?int{
		$deadline = $timeout > 0 ? hrtime(true) + $timeout * 1000 : null;
		while(($id = $this->takeNotification()) === null){
			$left = $deadline === null ? null : (int) (($deadline - hrtime(true)) / 1000);
			if($left !== null && $left <= 0){
				return null;
			}
			$this->wakeUps->wait($left);
		}

		return $id;
	}

	/**
	 * @internal
	 * Returns the ID of the next notifier that has news, or null when none has.
	 */
	public function takeNotification() : ?int{
		return ChannelReader::poll($this->notifications)?->value;
	}
}
