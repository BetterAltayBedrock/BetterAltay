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

use BetterAltay\Thread\Signal\ChannelReader;
use BetterAltay\Thread\Task\TaskCopy;
use BetterAltay\Thread\Task\TaskMessage;
use BetterAltay\Thread\Task\TaskMessageType;
use BetterAltay\Thread\Task\TaskStatus;
use ClassLoader;
use Closure;
use InvalidArgumentException;
use parallel\Channel;
use pocketmine\Server;
use pocketmine\utils\Utils;
use ReflectionClass;
use Threaded;
use ThreadedLogger;
use function array_keys;
use function assert;
use function count;
use function spl_object_id;
use function time;
use const PHP_INT_MAX;

/**
 * Manages general-purpose worker threads used for processing asynchronous tasks, and the tasks submitted to those
 * workers.
 */
class AsyncPool{
	/** How long removeTasks() waits for news of the tasks that run before it cancels again. */
	private const REMOVE_WAIT_MICROSECONDS = 25000;

	/** A worker without tasks for this long is stopped. */
	private const WORKER_IDLE_SECONDS = 300;

	/** @var Server */
	private $server;

	/** @var ClassLoader */
	private $classLoader;
	/** @var ThreadedLogger */
	private $logger;
	/** @var int */
	protected $size;
	/** @var int */
	private $workerMemoryLimit;

	/**
	 * @var AsyncTask[]
	 * @phpstan-var array<int, AsyncTask>
	 */
	private $tasks = [];
	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private $taskWorkers = [];
	/** @var int */
	private $nextTaskId = 1;

	/**
	 * @var AsyncWorker[]
	 * @phpstan-var array<int, AsyncWorker>
	 */
	private $workers = [];
	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private $workerUsage = [];
	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private $workerLastUsed = [];

	/**
	 * @var Closure[]
	 * @phpstan-var (\Closure(int $workerId) : void)[]
	 */
	private $workerStartHooks = [];

	/** @var Channel What the workers say about their tasks */
	private $messages;
	/**
	 * @var TaskMessage[] Messages that were taken out of the channel and not dealt with
	 * @phpstan-var array<int, TaskMessage>
	 */
	private $receivedMessages = [];
	/** @var int The key of the first of them */
	private $nextMessage = 0;

	public function __construct(Server $server, int $size, int $workerMemoryLimit, ClassLoader $classLoader, ThreadedLogger $logger){
		$this->server = $server;
		$this->size = $size;
		$this->workerMemoryLimit = $workerMemoryLimit;
		$this->classLoader = $classLoader;
		$this->logger = $logger;
		$this->messages = new Channel(Channel::Infinite);
	}

	/**
	 * Returns the maximum size of the pool. Note that there may be less active workers than this number.
	 */
	public function getSize() : int{
		return $this->size;
	}

	/**
	 * Increases the maximum size of the pool to the specified amount. This does not immediately start new workers.
	 */
	public function increaseSize(int $newSize) : void{
		if($newSize > $this->size){
			$this->size = $newSize;
		}
	}

	/**
	 * Registers a Closure callback to be fired whenever a new worker is started by the pool.
	 * The signature should be `function(int $worker) : void`
	 *
	 * This function will call the hook for every already-running worker.
	 *
	 * @phpstan-param Closure(int $workerId) : void $hook
	 */
	public function addWorkerStartHook(Closure $hook) : void{
		Utils::validateCallableSignature(function(int $worker) : void{ }, $hook);
		$this->workerStartHooks[spl_object_id($hook)] = $hook;
		foreach($this->workers as $i => $worker){
			$hook($i);
		}
	}

	/**
	 * Removes a previously-registered callback listening for workers being started.
	 *
	 * @phpstan-param Closure(int $workerId) : void $hook
	 */
	public function removeWorkerStartHook(Closure $hook) : void{
		unset($this->workerStartHooks[spl_object_id($hook)]);
	}

	/**
	 * Returns an array of IDs of currently running workers.
	 *
	 * @return int[]
	 */
	public function getRunningWorkers() : array{
		return array_keys($this->workers);
	}

	/**
	 * Fetches the worker with the specified ID, starting it if it does not exist, and firing any registered worker
	 * start hooks.
	 */
	private function getWorker(int $worker) : AsyncWorker{
		if(!isset($this->workers[$worker])){
			$this->workerUsage[$worker] = 0;
			$this->workers[$worker] = new AsyncWorker($this->logger, $worker, $this->workerMemoryLimit, $this->messages);
			$this->workers[$worker]->setClassLoader($this->classLoader);
			$this->workers[$worker]->start();

			foreach($this->workerStartHooks as $hook){
				$hook($worker);
			}
		}

		return $this->workers[$worker];
	}

	/**
	 * Submits an AsyncTask to an arbitrary worker.
	 */
	public function submitTaskToWorker(AsyncTask $task, int $worker) : void{
		if($worker < 0 or $worker >= $this->size){
			throw new InvalidArgumentException("Invalid worker $worker");
		}
		if($task->getTaskId() !== null){
			throw new InvalidArgumentException("Cannot submit the same AsyncTask instance more than once");
		}

		$task->progressUpdates = new Threaded;
		$taskId = $this->nextTaskId++;
		$task->setTaskId($taskId);

		$this->giveTaskToWorker($taskId, $task, $worker);
		$this->workerLastUsed[$worker] = time();
	}

	private function giveTaskToWorker(int $taskId, AsyncTask $task, int $worker) : void{
		$asyncWorker = $this->getWorker($worker);
		$task->worker = $asyncWorker;
		$task->setStatus(TaskStatus::Waiting);
		$asyncWorker->submitTask($taskId, $task);

		$this->tasks[$taskId] = $task;
		$this->taskWorkers[$taskId] = $worker;
		$this->workerUsage[$worker]++;
	}

	/**
	 * Selects a worker ID to run a task.
	 *
	 * - if an idle worker is found, it will be selected
	 * - else, if the worker pool is not full, a new worker will be selected
	 * - else, the worker with the smallest backlog is chosen.
	 */
	public function selectWorker() : int{
		$worker = null;
		$minUsage = PHP_INT_MAX;
		foreach($this->workerUsage as $i => $usage){
			if($usage < $minUsage){
				$worker = $i;
				$minUsage = $usage;
				if($usage === 0){
					break;
				}
			}
		}
		if($worker === null or ($minUsage > 0 and count($this->workers) < $this->size)){
			//select a worker to start on the fly
			for($i = 0; $i < $this->size; ++$i){
				if(!isset($this->workers[$i])){
					$worker = $i;
					break;
				}
			}
		}

		assert($worker !== null);
		return $worker;
	}

	/**
	 * Submits an AsyncTask to the worker with the least load. If all workers are busy and the pool is not full, a new
	 * worker may be started.
	 */
	public function submitTask(AsyncTask $task) : int{
		if($task->getTaskId() !== null){
			throw new InvalidArgumentException("Cannot submit the same AsyncTask instance more than once");
		}

		$worker = $this->selectWorker();
		$this->submitTaskToWorker($task, $worker);
		return $worker;
	}

	/**
	 * Removes a task that ended or will not run from the pool.
	 */
	private function removeTask(int $taskId) : void{
		$this->tasks[$taskId]->removeDanglingStoredObjects();
		$this->workerUsage[$this->taskWorkers[$taskId]]--;
		unset($this->tasks[$taskId], $this->taskWorkers[$taskId]);
	}

	/**
	 * Removes all tasks from the pool, cancelling where possible. This will block until all tasks have been
	 * successfully deleted.
	 */
	public function removeTasks() : void{
		foreach($this->workers as $worker){
			while(($taskId = $worker->takeWaitingTask()) !== null){
				//cancelRun() is not strictly necessary here, but it might be used to inform plugins of the task state
				//(i.e. it never executed).
				$this->tasks[$taskId]->cancelRun();
				$this->removeTask($taskId);
			}
		}

		while(true){
			//tasks that ended before they could be cancelled do not get their onCompletion() called either
			foreach($this->tasks as $task){
				$task->cancelRun();
			}
			$this->collectTasks();
			if(count($this->tasks) === 0){
				break;
			}

			$event = ChannelReader::pollFor($this->messages, self::REMOVE_WAIT_MICROSECONDS);
			if($event !== null){
				$this->receivedMessages[] = TaskMessage::decode($event->value);
			}
		}
	}

	/**
	 * Tells the tasks that ended or published progress, and replaces workers that crashed.
	 */
	public function collectTasks() : void{
		//looked at first, because what a worker said before it crashed is still in the channel
		$crashedWorkers = [];
		foreach($this->workers as $i => $worker){
			if(!$worker->isRunning()){
				$crashedWorkers[] = $i;
			}
		}

		//those of tasks that are submitted from here on wait for the next time
		while(($event = ChannelReader::poll($this->messages)) !== null){
			$this->receivedMessages[] = TaskMessage::decode($event->value);
		}
		while(isset($this->receivedMessages[$this->nextMessage])){
			$message = $this->receivedMessages[$this->nextMessage];
			unset($this->receivedMessages[$this->nextMessage++]);
			$this->processMessage($message);
		}

		foreach($crashedWorkers as $i){
			$this->replaceCrashedWorker($i);
		}
	}

	private function processMessage(TaskMessage $message) : void{
		$task = $this->tasks[$message->taskId] ?? null;
		if($task === null){
			return;
		}

		if($message->type === TaskMessageType::Progress){
			$task->progressUpdates[] = $message->content;
			$task->checkProgressUpdates($this->server);
			return;
		}

		try{
			if($message->content !== null){
				TaskCopy::bring($task, $message->content);
			}
			if($message->content === null || $task->isCrashed()){
				$this->reportCrash($task);
			}elseif(!$task->hasCancelledRun()){
				$task->onCompletion($this->server);
			}
		}finally{
			$this->removeTask($message->taskId);
		}
	}

	private function reportCrash(AsyncTask $task) : void{
		$this->logger->critical("Could not execute asynchronous task " . (new ReflectionClass($task))->getShortName() . ": Task crashed");
	}

	/**
	 * Something that PHP cannot recover from, such as a lack of memory, ended the thread. The task that did it is lost,
	 * and those that waited go to a new worker.
	 */
	private function replaceCrashedWorker(int $worker) : void{
		if(!isset($this->workers[$worker])){
			return;
		}

		$crashedWorker = $this->workers[$worker];
		$waiting = [];
		while(($taskId = $crashedWorker->takeWaitingTask()) !== null){
			$waiting[$taskId] = $this->tasks[$taskId];
		}

		$this->logger->critical("Asynchronous worker #$worker crashed");
		$hasRunTasks = false;
		foreach(array_keys($this->taskWorkers, $worker, true) as $taskId){
			if(!isset($waiting[$taskId])){
				$hasRunTasks = true;
				$this->reportCrash($this->tasks[$taskId]);
				$this->removeTask($taskId);
			}
		}

		$crashedWorker->quit();
		unset($this->workers[$worker]);

		foreach($waiting as $taskId => $task){
			//a worker that crashes before its first task would do so again
			if(!$hasRunTasks || $task->hasCancelledRun()){
				if(!$task->hasCancelledRun()){
					$this->reportCrash($task);
				}
				$this->removeTask($taskId);
				unset($waiting[$taskId]);
			}
		}
		foreach($waiting as $taskId => $task){
			$this->giveTaskToWorker($taskId, $task, $worker);
		}
		if(!isset($this->workers[$worker])){
			unset($this->workerUsage[$worker], $this->workerLastUsed[$worker]);
		}
	}

	/**
	 * Returns an array of worker ID => task queue size
	 *
	 * @return int[]
	 * @phpstan-return array<int, int>
	 */
	public function getTaskQueueSizes() : array{
		return $this->workerUsage;
	}

	public function shutdownUnusedWorkers() : int{
		$ret = 0;
		$time = time();
		foreach($this->workerUsage as $i => $usage){
			if($usage === 0 and (!isset($this->workerLastUsed[$i]) or $this->workerLastUsed[$i] + self::WORKER_IDLE_SECONDS < $time)){
				$this->workers[$i]->quit();
				unset($this->workers[$i], $this->workerUsage[$i], $this->workerLastUsed[$i]);
				$ret++;
			}
		}

		return $ret;
	}

	/**
	 * Cancels all pending tasks and shuts down all the workers in the pool.
	 */
	public function shutdown() : void{
		$this->collectTasks();
		$this->removeTasks();
		foreach($this->workers as $worker){
			$worker->quit();
		}
		$this->workers = [];
		$this->workerUsage = [];
		$this->workerLastUsed = [];
	}
}
