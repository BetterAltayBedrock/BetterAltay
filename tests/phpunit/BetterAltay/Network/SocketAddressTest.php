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

namespace BetterAltay\Network;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SocketAddressTest extends TestCase{

	/**
	 * @return string[][]|int[][]
	 */
	public static function addressProvider() : array{
		return [
			["203.0.113.7:19132", "203.0.113.7", 19132, "203.0.113.7:19132"],
			["[2001:db8::1]:19132", "2001:db8::1", 19132, "[2001:db8::1]:19132"],
			["[2001:0DB8:0:0::1]:1", "2001:db8::1", 1, "[2001:db8::1]:1"],
			["[::ffff:203.0.113.7]:19132", "203.0.113.7", 19132, "203.0.113.7:19132"]
		];
	}

	/**
	 * @dataProvider addressProvider
	 */
	public function testParse(string $text, string $ipAddress, int $port, string $normalized) : void{
		$address = SocketAddress::parse($text);
		self::assertSame($ipAddress, $address->ipAddress);
		self::assertSame($port, $address->port);
		self::assertSame($normalized, (string) $address);
	}

	public function testParseWithoutPort() : void{
		$this->expectException(InvalidArgumentException::class);
		SocketAddress::parse("");
	}
}
