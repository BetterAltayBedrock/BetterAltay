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

namespace BetterAltay\Network\Transport\NetherNet\Identity;

use BetterAltay\Network\Transport\NetherNet\NetherNetException;
use PHPUnit\Framework\TestCase;
use function bin2hex;
use function file_put_contents;
use function is_file;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

/**
 * @requires extension nethernet
 */
class NetherNetIdentityFileTest extends TestCase{

	private string $directory;
	private NetherNetIdentityFile $file;

	protected function setUp() : void{
		$this->directory = sys_get_temp_dir() . "/identity-" . bin2hex(random_bytes(8)) . "/";
		mkdir($this->directory);
		$this->file = new NetherNetIdentityFile($this->directory);
	}

	protected function tearDown() : void{
		if(is_file($this->file->getPath())){
			unlink($this->file->getPath());
		}
		rmdir($this->directory);
	}

	public function testKeyIsKept() : void{
		$key = $this->file->loadOrCreate();
		self::assertTrue($this->file->isSaved());
		self::assertSame($key, (new NetherNetIdentityFile($this->directory))->loadOrCreate());
	}

	public function testDamagedFile() : void{
		file_put_contents($this->file->getPath(), "damaged");
		$this->expectException(NetherNetException::class);
		$this->file->loadOrCreate();
	}
}
