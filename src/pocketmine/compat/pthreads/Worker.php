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

use BetterAltay\Thread\ThreadBootstrap;
use parallel\Sync;

/**
 * A thread that runs Threaded objects one after another, with the API that the pthreads extension gave it.
 *
 * run() prepares the thread, and each object that is given to stack() has its own run() called afterwards.
 */
class Worker extends Thread{

	private const ELEMENT_STACK = "workerStack";
	private const ELEMENT_SHUTDOWN = "workerShutdown";
	/** A task that has this method says with it whether it ended. */
	private const COLLECT_METHOD = "isGarbage";

	/** Tasks that did not start. Set by the first stack() or start(). */
	private ?Threaded $workerStack = null;
	private ?Sync $workerShutdown = null;
	/** @var Threaded[] What this thread stacked and collect() has not let go of. */
	private array $workerTasks = [];

	/**
	 * @return bool
	 */
	public function start(int $options = PTHREADS_INHERIT_ALL){
		$this->prepareWorker();

		return parent::start($options);
	}

	private function prepareWorker() : void{
		if($this->workerStack === null){
			$this->workerStack = new Threaded();
			$this->workerShutdown = new Sync(false);
			//as elements, because the private properties of this class are not shared
			$this[self::ELEMENT_STACK] = $this->workerStack;
			$this[self::ELEMENT_SHUTDOWN] = $this->workerShutdown;
		}
	}

	/** @internal */
	public function runThread() : void{
		parent::runThread();
		$this->runTasks();
	}

	/** Runs the tasks until the worker is shut down and none is left. */
	protected function runTasks() : void{
		/** @var Threaded $stack */
		$stack = $this[self::ELEMENT_STACK];
		/** @var Sync $shutdown */
		$shutdown = $this[self::ELEMENT_SHUTDOWN];
		while(true){
			$task = $stack->synchronized(static function() use ($stack, $shutdown) : ?Threaded{
				while($stack->count() === 0){
					if($shutdown->get()){
						return null;
					}
					$stack->wait();
				}
				return $stack->shift();
			});
			if($task === null){
				return;
			}
			try{
				$task->worker = $this;
				$task->run();
			}catch(Throwable $e){
				//the other tasks still get their turn
				ThreadBootstrap::reportUncaught($this, $e);
			}
		}
	}

	/**
	 * Adds a task.
	 *
	 * @param Threaded $task
	 *
	 * @return int How many tasks wait
	 */
	public function stack($task){
		$this->prepareWorker();
		$this->workerTasks[] = $task;
		$this->workerStack[] = $task;
		$this->workerStack->notify();

		return $this->workerStack->count();
	}

	/**
	 * Takes back the task that would run next.
	 *
	 * @return Threaded|null
	 */
	public function unstack(){
		return $this->workerStack?->shift();
	}

	/**
	 * @return int How many tasks wait
	 */
	public function getStacked(){
		return $this->workerStack?->count() ?? 0;
	}

	/**
	 * Lets go of the tasks that ended.
	 *
	 * @param callable|null $collector Told whether a task ended; its own isGarbage() by default.
	 *
	 * @return int How many tasks are left
	 */
	public function collect(?callable $collector = null){
		foreach($this->workerTasks as $key => $task){
			if($collector !== null ? $collector($task) : (method_exists($task, self::COLLECT_METHOD) && $task->isGarbage())){
				unset($this->workerTasks[$key]);
			}
		}

		return count($this->workerTasks);
	}

	/**
	 * Waits until the tasks are done and ends the thread.
	 *
	 * @return bool
	 */
	public function shutdown(){
		$this->prepareWorker();
		$this->workerShutdown->set(true);
		$this->workerStack->synchronized(function() : void{
			$this->workerStack->notify();
		});

		return $this->join();
	}

	/**
	 * @return bool
	 */
	public function isShutdown(){
		return $this->workerShutdown !== null && $this->workerShutdown->get();
	}
}
