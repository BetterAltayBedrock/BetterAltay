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
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

declare(strict_types=1);

/**
 * Implementation of the Source RCON Protocol to allow remote console commands
 * Source: https://developer.valvesoftware.com/wiki/Source_RCON_Protocol
 */

namespace pocketmine\network\rcon;

use InvalidArgumentException;
use pocketmine\command\RemoteConsoleCommandSender;
use pocketmine\event\server\RemoteServerCommandEvent;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\utils\TextFormat;
use function max;

class RCON{
	/** @var Server */
	private $server;

	/** @var RCONInstance */
	private $instance;

	/** @var SleeperNotifier */
	private $notifier;

	public function __construct(Server $server, string $password, int $port = 19132, string $interface = "0.0.0.0", int $maxClients = 50){
		$this->server = $server;
		$this->server->getLogger()->info("Starting remote control listener");
		if($password === ""){
			throw new InvalidArgumentException("Empty password");
		}

		$this->notifier = new SleeperNotifier();
		$this->server->getTickSleeper()->addNotifier($this->notifier, function() : void{
			$this->check();
		});
		$this->instance = new RCONInstance($interface, $port, $password, max(1, $maxClients), $this->server->getLogger(), $this->notifier);
		try{
			$address = $this->instance->waitUntilListening();
		}catch(\RuntimeException $e){
			$this->server->getTickSleeper()->removeNotifier($this->notifier);
			$this->instance->quit();
			throw $e;
		}

		$this->server->getLogger()->info("RCON running on $address");
	}

	/**
	 * @return void
	 */
	public function stop(){
		$this->server->getTickSleeper()->removeNotifier($this->notifier);
		$this->instance->close();
		$this->instance->quit();
	}

	/**
	 * @return void
	 */
	public function check(){
		while(($command = $this->instance->takeCommand()) !== null){
			$response = new RemoteConsoleCommandSender();
			try{
				$ev = new RemoteServerCommandEvent($response, $command);
				$ev->call();

				if(!$ev->isCancelled()){
					$this->server->dispatchCommand($ev->getSender(), $ev->getCommand());
				}
			}finally{
				$this->instance->answerCommand(TextFormat::clean($response->getMessage()));
			}
		}
	}
}
