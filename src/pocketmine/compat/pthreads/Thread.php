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
use BetterAltay\Thread\ThreadStatus;
use parallel\Future;
use parallel\Runtime;

/**
 * A thread, with the API that the pthreads extension gave it. run() is what it does.
 *
 * Every thread starts with the Composer autoloader and the constants of the server. Static properties are not shared.
 */
class Thread extends Threaded{

	private ?Runtime $threadRuntime = null;
	private ?Future $threadFuture = null;
	private bool $threadJoined = false;

	/**
	 * @param int $options Ignored
	 *
	 * @return bool
	 * @throws RuntimeException if it was started before
	 */
	public function start(int $options = PTHREADS_INHERIT_ALL){
		if($this->isStarted()){
			throw new RuntimeException("The thread " . static::class . " was already started");
		}

		$this->shareThreadedState()->status->set(ThreadStatus::Running->value);
		$this->threadRuntime = new Runtime();
		$this->threadFuture = ThreadBootstrap::start($this->threadRuntime, $this);

		return true;
	}

	/** @internal Called in the new thread. */
	public function runThread() : void{
		$this->run();
	}

	/**
	 * Waits until the thread ends. Only the thread that started it can do this.
	 *
	 * @return bool
	 */
	public function join(){
		if($this->threadFuture === null || $this->threadJoined){
			return false;
		}

		$this->threadJoined = true;
		$this->threadRuntime->close();
		$this->threadRuntime = null;

		return true;
	}

	/**
	 * @return bool
	 */
	public function isStarted(){
		return $this->readThreadStatus() !== ThreadStatus::Created;
	}

	/**
	 * @return bool
	 */
	public function isJoined(){
		return $this->threadJoined;
	}

	/**
	 * @return bool
	 */
	public function isRunning(){
		return $this->readThreadStatus() === ThreadStatus::Running;
	}

	/**
	 * Whether an uncaught exception or a fatal error ended the thread.
	 *
	 * @return bool
	 */
	public function isTerminated(){
		return $this->readThreadStatus() === ThreadStatus::Crashed;
	}

	private function readThreadStatus() : ThreadStatus{
		$status = $this->shareThreadedState()->status;
		$value = ThreadStatus::from($status->get());
		if($value === ThreadStatus::Running && $this->threadFuture !== null && $this->threadFuture->done()){
			//read again: it may have finished after the first read
			$value = ThreadStatus::from($status->get());
			if($value === ThreadStatus::Running){
				//a fatal error leaves no time to say so
				$value = ThreadStatus::Crashed;
				$status->set($value->value);
			}
		}

		return $value;
	}

	/**
	 * @return int
	 */
	public function getThreadId(){
		return (int) hexdec(substr($this->shareThreadedState()->id, 0, 8));
	}

	/**
	 * @return Thread|null null in the main thread
	 */
	public static function getCurrentThread(){
		return ThreadBootstrap::getCurrentThread();
	}

	/**
	 * @return int 0 in the main thread
	 */
	public static function getCurrentThreadId(){
		return ThreadBootstrap::getCurrentThread()?->getThreadId() ?? 0;
	}
}
