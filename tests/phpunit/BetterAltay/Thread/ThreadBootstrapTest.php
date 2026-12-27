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

namespace BetterAltay\Thread;

use BetterAltay\Thread\ClassLoading\ClassLoadingException;
use BetterAltay\Thread\Shared\SharedValueCodec;
use PHPUnit\Framework\TestCase;
use Threaded;
use function fclose;
use function proc_close;
use function proc_open;
use function stream_get_contents;
use const PHP_BINARY;

class ThreadBootstrapTest extends TestCase{

	/**
	 * @return string[][]
	 */
	public static function opcacheProvider() : array{
		return [["1"], ["0"]];
	}

	/**
	 * @dataProvider opcacheProvider
	 */
	public function testThreadRuns(string $isOpcacheEnabled) : void{
		$command = [PHP_BINARY, "-d", "opcache.enable_cli=" . $isOpcacheEnabled, __DIR__ . "/start-thread.php"];
		$process = proc_open($command, [1 => ["pipe", "w"]], $pipes);
		self::assertIsResource($process);
		$output = stream_get_contents($pipes[1]);
		fclose($pipes[1]);

		self::assertSame(0, proc_close($process));
		self::assertSame("the thread ran", $output);
	}

	public function testThreadThatCannotStartSaysWhy() : void{
		$encoded = SharedValueCodec::encode(new Threaded());
		$encoded["data"][0] = ["MissingThread", null, 0];

		$this->expectOutputRegex("/Cannot start a thread: .*MissingThread/");
		$this->expectException(ClassLoadingException::class);
		ThreadBootstrap::run($encoded);
	}
}
