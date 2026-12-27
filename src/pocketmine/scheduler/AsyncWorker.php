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

namespace pocketmine\scheduler;

use BadMethodCallException;
use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\Task\TaskCopy;
use BetterAltay\Thread\Task\TaskMessage;
use BetterAltay\Thread\Task\TaskMessageType;
use BetterAltay\Thread\Task\TaskStatus;
use parallel\Channel;
use pocketmine\utils\MainLogger;
use pocketmine\utils\Utils;
use pocketmine\Worker;
use ThreadedLogger;
use Throwable;
use function error_reporting;
use function gc_enable;
use function ini_set;
use function set_error_handler;

class AsyncWorker extends Worker{
	/** @var mixed[] */
	private static $store = [];
	/** @var Channel|null Where this thread sends what it has to say about its tasks */
	private static $messages = null;
	/** @var int The task this thread runs */
	private static $currentTaskId = -1;

	private const THREAD_NAME_PREFIX = "Asynchronous Worker #";

	//read-only properties are not shared but copied, which makes them much faster to read
	private readonly ThreadedLogger $logger;
	private readonly int $id;
	private readonly int $memoryLimit;
	/** Tasks that did not start, each as its ID and what TaskCopy::lend() returned; null ends the worker. */
	private readonly Channel $taskQueue;
	private readonly Channel $taskMessages;

	/**
	 * @param Channel $taskMessages Receives every TaskMessage of the worker
	 */
	public function __construct(ThreadedLogger $logger, int $id, int $memoryLimit, Channel $taskMessages){
		$this->logger = $logger;
		$this->id = $id;
		$this->memoryLimit = $memoryLimit;
		$this->taskQueue = new Channel(Channel::Infinite);
		$this->taskMessages = $taskMessages;
	}

	/**
	 * @internal Called by the pool.
	 */
	public function submitTask(int $taskId, AsyncTask $task) : void{
		$this->taskQueue->send([$taskId, TaskCopy::lend($task, AsyncTask::LOCAL_PROPERTIES)]);
	}

	/**
	 * @internal Called by the pool. Takes back a task that did not start.
	 *
	 * @return int|null its ID, or null when every task started
	 */
	public function takeWaitingTask() : ?int{
		return ChannelReader::poll($this->taskQueue)?->value[0];
	}

	/**
	 * @param \Threaded $task
	 *
	 * @return never
	 */
	public function stack($task){
		throw new BadMethodCallException("Tasks are given to an async worker with AsyncPool::submitTaskToWorker()");
	}

	/**
	 * @return bool
	 */
	public function shutdown(){
		$this->taskQueue->send(null);

		return parent::shutdown();
	}

	protected function runTasks() : void{
		self::$messages = $this->taskMessages;
		$queue = $this->taskQueue;
		while(($next = $queue->recv()) !== null){
			[self::$currentTaskId, $lent] = $next;
			self::$messages->send(TaskMessage::encode(TaskMessageType::Finished, self::$currentTaskId, $this->runTask($lent)));
			unset($next, $lent);
		}
	}

	/**
	 * @param mixed[] $lent
	 *
	 * @return mixed[]|null what the task changed on itself, or null when it cannot be told
	 */
	private function runTask(array $lent) : ?array{
		$task = null;
		try{
			$copy = TaskCopy::receive($lent);
			/** @var AsyncTask $task */
			$task = $copy->object;
			$task->worker = $this;
			$task->setStatus(TaskStatus::Running);
			$task->run();

			return $copy->readChanges(AsyncTask::LOCAL_PROPERTIES);
		}catch(Throwable $e){
			$this->handleException($e);

			return null;
		}finally{
			$task?->setStatus(TaskStatus::Finished);
		}
	}

	/**
	 * @internal Called by the task that runs.
	 */
	public function sendTaskProgress(string $progress) : void{
		self::$messages?->send(TaskMessage::encode(TaskMessageType::Progress, self::$currentTaskId, $progress));
	}

	/**
	 * @return void
	 */
	public function run(){
		error_reporting(-1);

		$this->registerClassLoader();

		//set this after the autoloader is registered
		set_error_handler([Utils::class, 'errorExceptionHandler']);

		if($this->logger instanceof MainLogger){
			$this->logger->registerStatic();
		}

		gc_enable();

		if($this->memoryLimit > 0){
			ini_set('memory_limit', $this->memoryLimit . 'M');
			$this->logger->debug("Set memory limit to " . $this->memoryLimit . " MB");
		}else{
			ini_set('memory_limit', '-1');
			$this->logger->debug("No memory limit set");
		}
	}

	public function getLogger() : ThreadedLogger{
		return $this->logger;
	}

	/**
	 * @return void
	 */
	public function handleException(Throwable $e){
		$this->logger->logException($e);
	}

	public function getThreadName() : string{
		return self::THREAD_NAME_PREFIX . $this->id;
	}

	public function getAsyncWorkerId() : int{
		return $this->id;
	}

	/**
	 * Saves mixed data into the worker's thread-local object store. This can be used to store objects which you
	 * want to use on this worker thread from multiple AsyncTasks.
	 *
	 * @param mixed $value
	 */
	public function saveToThreadStore(string $identifier, $value) : void{
		self::$store[$identifier] = $value;
	}

	/**
	 * Retrieves mixed data from the worker's thread-local object store.
	 *
	 * Note that the thread-local object store could be cleared and your data might not exist, so your code should
	 * account for the possibility that what you're trying to retrieve might not exist.
	 *
	 * Objects stored in this storage may ONLY be retrieved while the task is running.
	 *
	 * @return mixed
	 */
	public function getFromThreadStore(string $identifier){
		return self::$store[$identifier] ?? null;
	}

	/**
	 * Removes previously-stored mixed data from the worker's thread-local object store.
	 */
	public function removeFromThreadStore(string $identifier) : void{
		unset(self::$store[$identifier]);
	}
}
