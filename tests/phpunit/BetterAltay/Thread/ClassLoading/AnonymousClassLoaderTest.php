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

namespace BetterAltay\Thread\ClassLoading;

use PHPUnit\Framework\TestCase;
use function dirname;
use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

class AnonymousClassLoaderTest extends TestCase{

	private string $path;

	protected function setUp() : void{
		$this->path = (string) tempnam(sys_get_temp_dir(), "class");
	}

	protected function tearDown() : void{
		unlink($this->path);
	}

	private function load(string $source, int $line) : object{
		file_put_contents($this->path, $source);
		$name = AnonymousClassLoader::load($this->path, $line);

		return new $name();
	}

	public function testNamespaceAndImportsAreKept() : void{
		$object = $this->load(<<<'PHP'
			<?php
			namespace Loader\Test;
			use ArrayObject as Base;
			use function strtoupper as upper;
			$make = fn(string $a) => new class($a) extends Base{
				public function read() : array{
					return [__NAMESPACE__, upper("x"), __DIR__];
				}
			};
			PHP, 5);
		self::assertInstanceOf(\ArrayObject::class, $object);
		self::assertSame(["Loader\\Test", "X", dirname($this->path)], $object->read());
	}

	public function testNamespaceWithBraces() : void{
		$object = $this->load(<<<'PHP'
			<?php
			namespace Loader\Other{
				use ArrayObject as Base;
				$object = new class extends Base{};
			}
			PHP, 4);
		self::assertInstanceOf(\ArrayObject::class, $object);
	}

	/** Brackets that end up alone in a part of a string are text, not code. */
	public function testBracketsInStringsAreText() : void{
		$object = $this->load(<<<'PHP'
			<?php
			$a = 1;
			$text = "$a}";
			use ArrayObject as Base;
			$object = new class("$a(") extends Base{
				public function read(int $a) : string{
					return "$a}" . "{$a}{";
				}
				public function last() : int{ return 7; }
			};
			PHP, 5);
		self::assertInstanceOf(\ArrayObject::class, $object);
		self::assertSame("1}1{", $object->read(1));
		self::assertSame(7, $object->last());
	}

	public function testLineWithoutClass() : void{
		$this->expectException(ClassLoadingException::class);
		$this->load("<?php\n\$object = new class{};\n", 1);
	}
}
