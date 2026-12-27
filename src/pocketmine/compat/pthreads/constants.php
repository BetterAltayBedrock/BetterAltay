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

/*
 * What a thread takes over from the one that starts it was a choice with pthreads. Now every thread has its own
 * autoloader and the constants of the server, so these only keep old calls of start() working.
 */
foreach([
	"PTHREADS_INHERIT_NONE" => 0,
	"PTHREADS_INHERIT_INI" => 0x1,
	"PTHREADS_INHERIT_CONSTANTS" => 0x10,
	"PTHREADS_INHERIT_FUNCTIONS" => 0x100,
	"PTHREADS_INHERIT_CLASSES" => 0x1000,
	"PTHREADS_INHERIT_INCLUDES" => 0x10000,
	"PTHREADS_INHERIT_COMMENTS" => 0x100000,
	"PTHREADS_INHERIT_ALL" => 0x111111,
	"PTHREADS_ALLOW_HEADERS" => 0x10000000
] as $name => $value){
	if(!defined($name)){
		define($name, $value);
	}
}
