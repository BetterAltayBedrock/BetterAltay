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

namespace BetterAltay\Thread\Task;

use PHPUnit\Framework\TestCase;
use Threaded;

class TaskCopyTest extends TestCase{

	private const LOCAL_PROPERTIES = ["local" => true];

	public function testOnlyChangesComeBack() : void{
		$lent = new class extends Threaded{
			public string $input = "in";
			public ?string $output = null;
			public string $local = "main";
			private int $secret = 1;

			public function work() : void{
				$this->output = $this->input . $this->secret++;
				$this->local = "worker";
				$this["added"] = 1;
				unset($this["removed"]);
			}

			public function getSecret() : int{
				return $this->secret;
			}
		};
		$lent["removed"] = 1;

		$copy = TaskCopy::receive(TaskCopy::lend($lent, self::LOCAL_PROPERTIES));
		self::assertNotSame($lent, $copy->object);
		$copy->object->work();
		//what the main thread changed meanwhile, and the worker did not, stays
		$lent->input = "changed";
		TaskCopy::bring($lent, $copy->readChanges(self::LOCAL_PROPERTIES));

		self::assertSame("changed", $lent->input);
		self::assertSame("in1", $lent->output);
		self::assertSame("main", $lent->local);
		self::assertSame(2, $lent->getSecret());
		self::assertSame(1, $lent["added"]);
		self::assertFalse(isset($lent["removed"]));
	}

	public function testSharedObjectsAreNotCopied() : void{
		$shared = new Threaded();
		$shared->shareThreadedState();
		self::assertSame($shared, TaskCopy::receive(TaskCopy::lend($shared, []))->object);
	}
}
