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

namespace pocketmine\network\rcon;

use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\Signal\WakeUpSender;
use parallel\Channel;
use parallel\Sync;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\Thread;
use RuntimeException;
use SensitiveParameter;
use ThreadedLogger;

class RCONInstance extends Thread{

	private const THREAD_NAME = "RCON";

	//read-only properties are not shared but copied, which makes them much faster to read
	private readonly string $interface;
	private readonly int $port;
	private readonly string $password;
	private readonly int $maxClients;
	private readonly ThreadedLogger $logger;
	private readonly SleeperNotifier $notifier;
	/** What the start led to, as whether it worked, the address or the error, and the address to wake the thread at. */
	private readonly Channel $startResult;
	private readonly Channel $commands;
	private readonly Channel $responses;
	private readonly Sync $isStopping;
	private string $wakeUpAddress = "";

	public function __construct(string $interface, int $port, #[SensitiveParameter] string $password, int $maxClients, ThreadedLogger $logger, SleeperNotifier $notifier){
		$this->interface = $interface;
		$this->port = $port;
		$this->password = $password;
		$this->maxClients = $maxClients;
		$this->logger = $logger;
		$this->notifier = $notifier;
		$this->startResult = new Channel(1);
		$this->commands = new Channel(Channel::Infinite);
		$this->responses = new Channel(Channel::Infinite);
		$this->isStopping = new Sync(false);

		$this->start();
	}

	/**
	 * Called from the main thread after the start.
	 *
	 * @return string the address and port
	 * @throws RuntimeException if it cannot listen
	 */
	public function waitUntilListening() : string{
		$result = ChannelReader::pollWhile($this->startResult, $this->isRunning(...));
		if($result === null){
			throw new RuntimeException("The RCON thread crashed while it started");
		}
		[$isListening, $detail, $this->wakeUpAddress] = $result->value;
		if(!$isListening){
			throw new RuntimeException($detail);
		}

		return $detail;
	}

	/**
	 * Called from the main thread. Every command that is taken needs an answer.
	 */
	public function takeCommand() : ?string{
		return ChannelReader::poll($this->commands)?->value;
	}

	public function answerCommand(string $response) : void{
		$this->responses->send($response);
	}

	/**
	 * @return void
	 */
	public function close(){
		$this->isStopping->set(true);
		//it may be waiting for the answer to a command
		$this->answerCommand("");
		WakeUpSender::to($this->wakeUpAddress)->wake();
	}

	/**
	 * @return void
	 */
	public function run(){
		$this->registerClassLoader();

		(new RCONThreadLoop(
			$this->interface, $this->port, $this->password, $this->maxClients, $this->logger, $this->notifier,
			$this->startResult, $this->commands, $this->responses, $this->isStopping
		))->run();
	}

	public function getThreadName() : string{
		return self::THREAD_NAME;
	}
}
