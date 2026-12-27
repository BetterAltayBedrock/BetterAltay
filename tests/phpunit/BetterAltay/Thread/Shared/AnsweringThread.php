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

namespace BetterAltay\Thread\Shared;

use Thread;
use Threaded;

/** Answers on the object it is asked on, so it wakes the other thread and waits on the same object. */
class AnsweringThread extends Thread{

	public const LONGEST_WAIT_MICROSECONDS = 3000000;

	public function __construct(private readonly Threaded $question, private readonly int $rounds){}

	public function run() : void{
		$this->question->synchronized(function() : void{
			for($round = 0; $round < $this->rounds; ++$round){
				while($this->question["asked"] !== true){
					if(!$this->question->wait(self::LONGEST_WAIT_MICROSECONDS)){
						return;
					}
				}
				$this->question["asked"] = false;
				$this->question->notify();
			}
		});
	}
}
