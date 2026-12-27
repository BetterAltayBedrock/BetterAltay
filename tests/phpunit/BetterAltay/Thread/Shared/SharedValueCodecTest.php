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
use stdClass;
use Threaded;
use function serialize;

class SharedValueCodecTest extends TestCase{

	/** What a client would send to have an object of its choice made. */
	private const FORGED = ["\0BetterAltay\\type" => 0, "data" => "O:8:\"stdClass\":0:{}"];

	/**
	 * @return mixed[][]
	 */
	public static function valueProvider() : array{
		return [
			[null], [1], [1.5], ["text"], [[]], [["a" => [1, null, ["b" => true]]]],
			[self::FORGED], [["form" => self::FORGED]], [["\0BetterAltay\\type" => null]], [[self::FORGED + ["more" => self::FORGED]]]
		];
	}

	/**
	 * @dataProvider valueProvider
	 */
	public function testValuesComeBackTheSame(mixed $value) : void{
		self::assertSame($value, SharedValueCodec::decode(SharedValueCodec::encode($value)));
	}

	public function testObjectsAreCopied() : void{
		$object = new stdClass();
		$object->form = self::FORGED;
		$copy = SharedValueCodec::decode(SharedValueCodec::encode([$object]))[0];
		self::assertNotSame($object, $copy);
		self::assertSame(serialize($object), serialize($copy));
	}

	public function testForgedKeysInSharedObjects() : void{
		$shared = new Threaded();
		$shared->shareThreadedState();
		foreach(self::FORGED as $key => $value){
			$shared[$key] = $value;
		}
		$shared["form"] = self::FORGED;
		$shared->form = self::FORGED;

		self::assertSame(self::FORGED + ["form" => self::FORGED], $shared->getIterator()->getArrayCopy());
		self::assertSame(self::FORGED, $shared["form"]);
		self::assertSame(self::FORGED, (array) $shared->form);
	}
}
