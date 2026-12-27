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

use BetterAltay\Thread\ClassLoading\ObjectPropertyAccess;
use BetterAltay\Thread\Shared\SharedState;
use BetterAltay\Thread\Shared\SharedValueCodec;

/**
 * An object that several threads can use at once, with the API that the pthreads extension gave it.
 *
 * It is an ordinary object until another thread gets it: when it is started, sent, or stored in one that is shared.
 * From then on its properties and elements live in a SharedState, and every thread has a handle of its own.
 *
 * Several accesses in a row are faster, and see no change of another thread in between, inside synchronized().
 *
 * Each access to a shared object costs more the more it holds, because the lock moves its whole content. Do not let long
 * queues grow in one, and use synchronized() to put in or take out many elements.
 */
class Threaded implements ArrayAccess, Countable, IteratorAggregate{

	private ?SharedState $threadedState = null;
	/** @var array<int|string, mixed> Elements while the object is not shared. */
	private array $threadedElements = [];
	/** @var array<string, mixed> Properties without a declaration while the object is not shared. */
	private array $threadedProperties = [];

	/** @internal Whether another thread may be using the object. */
	final public function isThreadedStateShared() : bool{
		return $this->threadedState !== null;
	}

	/**
	 * @internal Returns what an object that is not shared holds, for a thread that gets a copy of it.
	 *
	 * @return array{array<string, mixed>, array<int|string, mixed>} properties and elements
	 */
	final public function readThreadedContent() : array{
		return [ObjectPropertyAccess::values($this) + $this->threadedProperties, $this->threadedElements];
	}

	/** @internal Makes the object usable by other threads. */
	final public function shareThreadedState() : SharedState{
		if($this->threadedState === null){
			$state = SharedState::createLocked();
			$properties = ObjectPropertyAccess::detach($this) + $this->threadedProperties;
			$elements = $this->threadedElements;
			$this->threadedProperties = $this->threadedElements = [];

			//attached first, because the values may lead back to this object
			$this->attachThreadedState($state);
			foreach($properties as $name => $value){
				$state->properties[$name] = SharedValueCodec::encodeProperty($value);
			}
			foreach($elements as $key => $value){
				$state->setElement($key, SharedValueCodec::encode($value));
			}
			$state->unlock();
		}

		return $this->threadedState;
	}

	/** @internal Makes a new object a handle of a shared one. */
	final public function attachThreadedState(SharedState $state) : void{
		ObjectPropertyAccess::detach($this);
		$this->threadedState = $state;
		$state->setHandle($this);
	}

	public function __get(string $name) : mixed{
		if($this->threadedState === null){
			if(array_key_exists($name, $this->threadedProperties)){
				return $this->threadedProperties[$name];
			}
		}else{
			$this->threadedState->lock();
			$exists = array_key_exists($name, $this->threadedState->properties);
			$value = $this->threadedState->properties[$name] ?? null;
			$this->threadedState->unlock();
			if($exists){
				return SharedValueCodec::decode($value);
			}
		}
		trigger_error("Undefined property: " . static::class . "::\$$name", E_USER_WARNING);

		return null;
	}

	public function __set(string $name, mixed $value) : void{
		if($this->threadedState === null){
			$this->threadedProperties[$name] = $value;
			return;
		}

		$encoded = SharedValueCodec::encodeProperty($value);
		$this->threadedState->lock();
		$this->threadedState->properties[$name] = $encoded;
		$this->threadedState->unlock();
	}

	public function __isset(string $name) : bool{
		if($this->threadedState === null){
			return isset($this->threadedProperties[$name]);
		}

		$this->threadedState->lock();
		$isset = isset($this->threadedState->properties[$name]);
		$this->threadedState->unlock();

		return $isset;
	}

	public function __unset(string $name) : void{
		if($this->threadedState === null){
			unset($this->threadedProperties[$name]);
			return;
		}

		$this->threadedState->lock();
		unset($this->threadedState->properties[$name]);
		$this->threadedState->unlock();
	}

	public function offsetExists(mixed $offset) : bool{
		return $this->offsetGet($offset) !== null;
	}

	public function offsetGet(mixed $offset) : mixed{
		if($this->threadedState === null){
			return $this->threadedElements[$offset] ?? null;
		}

		$this->threadedState->lock();
		$encoded = $this->threadedState->elements[$offset] ?? null;
		$this->threadedState->unlock();

		return SharedValueCodec::decode($encoded);
	}

	public function offsetSet(mixed $offset, mixed $value) : void{
		if($this->threadedState !== null){
			$encoded = SharedValueCodec::encode($value);
			$this->threadedState->lock();
			$this->threadedState->setElement($offset, $encoded);
			$this->threadedState->unlock();
		}elseif($offset === null){
			$this->threadedElements[] = $value;
		}else{
			$this->threadedElements[$offset] = $value;
		}
	}

	public function offsetUnset(mixed $offset) : void{
		if($this->threadedState === null){
			unset($this->threadedElements[$offset]);
			return;
		}

		$this->threadedState->lock();
		unset($this->threadedState->elements[$offset]);
		$this->threadedState->unlock();
	}

	public function count() : int{
		if($this->threadedState === null){
			return count($this->threadedElements);
		}

		$this->threadedState->lock();
		$count = count($this->threadedState->elements);
		$this->threadedState->unlock();

		return $count;
	}

	/** Goes through the elements there were when the loop started. */
	public function getIterator() : Iterator{
		if($this->threadedState === null){
			return new ArrayIterator($this->threadedElements);
		}

		$this->threadedState->lock();
		$elements = $this->threadedState->elements;
		$this->threadedState->unlock();

		return new ArrayIterator(SharedValueCodec::decodeElements($elements));
	}

	/**
	 * Takes the first element out; null when there is none.
	 *
	 * @return mixed
	 */
	public function shift(){
		if($this->threadedState !== null){
			return SharedValueCodec::decode($this->threadedState->takeElement(true));
		}

		$key = array_key_first($this->threadedElements);
		if($key === null){
			return null;
		}
		$element = $this->threadedElements[$key];
		unset($this->threadedElements[$key]);

		return $element;
	}

	/**
	 * Takes the last element out; null when there is none.
	 *
	 * @return mixed
	 */
	public function pop(){
		return $this->threadedState === null ?
			array_pop($this->threadedElements) :
			SharedValueCodec::decode($this->threadedState->takeElement(false));
	}

	/**
	 * Takes the first elements out.
	 *
	 * @param int  $size
	 * @param bool $preserve Whether to keep their keys
	 *
	 * @return mixed[]
	 */
	public function chunk($size, $preserve = false){
		return $this->synchronized(function() use ($size, $preserve) : array{
			$chunk = [];
			foreach($this->getIterator() as $key => $element){
				if($size-- <= 0){
					break;
				}
				$this->offsetUnset($key);
				if($preserve){
					$chunk[$key] = $element;
				}else{
					$chunk[] = $element;
				}
			}
			return $chunk;
		});
	}

	/**
	 * Adds elements.
	 *
	 * @param iterable<int|string, mixed> $from
	 * @param bool                        $overwrite Whether they replace those with the same key
	 *
	 * @return bool
	 */
	public function merge($from, $overwrite = true){
		$this->synchronized(function() use ($from, $overwrite) : void{
			foreach($from as $key => $element){
				if($overwrite || !$this->offsetExists($key)){
					$this->offsetSet($key, $element);
				}
			}
		});

		return true;
	}

	/**
	 * Runs a function while no other thread can use this object.
	 *
	 * @param mixed ...$args
	 *
	 * @return mixed
	 */
	public function synchronized(Closure $function, ...$args){
		//kept, because the function may be what shares the object
		$state = $this->threadedState;
		$state?->lock();
		try{
			return $function(...$args);
		}finally{
			$state?->unlock();
		}
	}

	/**
	 * Waits until another thread calls notify(). Others can use the object meanwhile, also inside synchronized().
	 *
	 * @param int $timeout Longest wait in microseconds; 0 waits for as long as it takes.
	 *
	 * @return bool
	 */
	public function wait(int $timeout = 0){
		return $this->shareThreadedState()->wait($timeout);
	}

	/**
	 * Wakes every thread that waits on this object.
	 *
	 * @return bool
	 */
	public function notify(){
		$this->threadedState?->notify();

		return true;
	}

	/**
	 * Wakes one of the threads that wait on this object.
	 *
	 * @return bool
	 */
	public function notifyOne(){
		$this->threadedState?->notify(1);

		return true;
	}

	/**
	 * @return bool
	 */
	public function isRunning(){
		return false;
	}

	/**
	 * @return bool
	 */
	public function isTerminated(){
		return false;
	}

	/**
	 * @return void
	 */
	public function run(){

	}
}
