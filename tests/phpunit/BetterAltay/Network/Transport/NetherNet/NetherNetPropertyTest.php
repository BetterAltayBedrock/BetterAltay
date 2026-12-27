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

namespace BetterAltay\Network\Transport\NetherNet;

use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetProperty;
use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetXboxAudience;
use PHPUnit\Framework\TestCase;
use function count;

class NetherNetPropertyTest extends TestCase{

	public function testDefaultsWithoutOldSettings() : void{
		$defaults = NetherNetProperty::getDefaults(static fn(string $path) => null);

		self::assertCount(count(NetherNetProperty::cases()), $defaults);
		self::assertTrue($defaults["nethernet-enabled"]);
		self::assertTrue($defaults["nethernet-lan"]);
		self::assertFalse($defaults["nethernet-xbox"]);
		self::assertNotNull(NetherNetXboxAudience::tryFrom((string) $defaults["nethernet-xbox-audience"]));
	}

	public function testOldSettingsAreKept() : void{
		$old = [
			"network.nethernet.lan-discovery" => false,
			"network.nethernet.session-port" => 19140,
			"network.nethernet.advertised-addresses" => ["203.0.113.7", "2001:db8::1"]
		];
		$defaults = NetherNetProperty::getDefaults(static fn(string $path) => $old[$path] ?? null);

		self::assertFalse($defaults["nethernet-lan"]);
		self::assertSame(19140, $defaults["nethernet-session-port"]);
		self::assertSame("203.0.113.7,2001:db8::1", $defaults["nethernet-advertised-addresses"]);
		self::assertSame(0, $defaults["nethernet-signaling-port"]);
	}
}
