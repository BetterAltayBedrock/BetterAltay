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

/** Run by ThreadBootstrapTest, because OPcache can only be turned off for a whole process. */

use BetterAltay\Thread\Shared\AnsweringThread;

//PHP numbers classes as it loads them. With these the numbers of both threads differ, as they do in a server.
class FirstExtraClass{}
class SecondExtraClass{}
class ThirdExtraClass{}
class FourthExtraClass{}

define('pocketmine\COMPOSER_AUTOLOADER_PATH', dirname(__DIR__, 4) . "/vendor/autoload.php");
require_once \pocketmine\COMPOSER_AUTOLOADER_PATH;
require_once __DIR__ . "/Shared/AnsweringThread.php";

$question = new Threaded();
$question["asked"] = true;
$thread = new AnsweringThread($question, 1);
$thread->start();
$thread->join();
echo $question["asked"] === false ? "the thread ran" : "the thread did not run";
