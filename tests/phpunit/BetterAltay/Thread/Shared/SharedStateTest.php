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

use PHPUnit\Framework\TestCase;
use Threaded;
use function define;
use function defined;
use function dirname;

require_once __DIR__ . "/AnsweringThread.php";

class SharedStateTest extends TestCase{

	private const ROUNDS = 50;
	private const SHORT_WAIT_MICROSECONDS = 1000;

	public static function setUpBeforeClass() : void{
		if(!defined('pocketmine\COMPOSER_AUTOLOADER_PATH')){
			define('pocketmine\COMPOSER_AUTOLOADER_PATH', dirname(__DIR__, 5) . "/vendor/autoload.php");
		}
	}

	public function testThreadDoesNotTakeTheWakeUpItSent() : void{
		$question = new Threaded();
		$question["asked"] = false;
		$thread = new AnsweringThread($question, self::ROUNDS);
		$thread->start();

		$answers = $question->synchronized(function() use ($question) : int{
			for($round = 0; $round < self::ROUNDS; ++$round){
				$question["asked"] = true;
				$question->notify();
				while($question["asked"] !== false){
					if(!$question->wait(AnsweringThread::LONGEST_WAIT_MICROSECONDS)){
						return $round;
					}
				}
			}
			return self::ROUNDS;
		});
		$thread->join();

		self::assertSame(self::ROUNDS, $answers);
	}

	public function testWaitThatRanOutLeavesNothingBehind() : void{
		$object = new Threaded();
		self::assertFalse($object->wait(self::SHORT_WAIT_MICROSECONDS));
		//nobody waits any more, so this must not end the next wait
		$object->notify();
		self::assertFalse($object->wait(self::SHORT_WAIT_MICROSECONDS));
	}
}
