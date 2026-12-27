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

use PHPUnit\Framework\TestCase;

class IpAddressBlocklistTest extends TestCase{

	public function testBlockForever() : void{
		$blocklist = new IpAddressBlocklist();
		$blocklist->block("203.0.113.7", null);
		$blocklist->removeExpired();
		self::assertTrue($blocklist->isBlocked("203.0.113.7"));
		self::assertTrue($blocklist->isBlocked("::ffff:203.0.113.7"), "The same address written as IPv6 is blocked too");
		self::assertFalse($blocklist->isBlocked("203.0.113.8"));

		$blocklist->unblock("203.0.113.7");
		self::assertFalse($blocklist->isBlocked("203.0.113.7"));
	}

	public function testBlockExpires() : void{
		$blocklist = new IpAddressBlocklist();
		$blocklist->block("203.0.113.7", 60);
		self::assertTrue($blocklist->isBlocked("203.0.113.7"));
		$blocklist->block("203.0.113.7", 0);
		self::assertFalse($blocklist->isBlocked("203.0.113.7"));
	}
}
