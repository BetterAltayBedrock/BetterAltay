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

namespace pocketmine\network\rcon;

use BetterAltay\Network\IpAddressBlocklist;
use BetterAltay\Thread\Signal\WakeUpReceiver;
use parallel\Channel;
use parallel\Sync;
use pocketmine\snooze\SleeperNotifier;
use pocketmine\utils\Binary;
use RuntimeException;
use SensitiveParameter;
use Socket;
use ThreadedLogger;
use Throwable;
use function array_key_first;
use function count;
use function hash_equals;
use function ltrim;
use function microtime;
use function socket_accept;
use function socket_bind;
use function socket_close;
use function socket_create;
use function socket_getpeername;
use function socket_getsockname;
use function socket_import_stream;
use function socket_last_error;
use function socket_listen;
use function socket_read;
use function socket_select;
use function socket_set_block;
use function socket_set_nonblock;
use function socket_set_option;
use function socket_shutdown;
use function socket_strerror;
use function socket_write;
use function str_replace;
use function strlen;
use function substr;
use function trim;
use const AF_INET;
use const SOCKET_ECONNRESET;
use const SOCK_STREAM;
use const SOL_SOCKET;
use const SOL_TCP;
use const SO_KEEPALIVE;
use const SO_LINGER;
use const SO_REUSEADDR;

/** Talks to the RCON clients, on the thread of its own that RCONInstance is. */
final class RCONThreadLoop{

	private const LISTEN_BACKLOG = 5;
	private const SELECT_TIMEOUT_SECONDS = 5;
	private const LOGIN_TIMEOUT_SECONDS = 5;
	private const CLOSE_WITH_LINGER = ["l_onoff" => 1, "l_linger" => 1];

	/** After this many wrong passwords in a row an address is refused for a while. */
	private const MAX_FAILED_LOGINS = 5;
	private const FAILED_LOGIN_BLOCK_SECONDS = 30;
	/** How many addresses are remembered for that. */
	private const MAX_FAILED_LOGIN_ADDRESSES = 1000;

	/** Keys of the sockets that are not of clients, which have a number. */
	private const SOCKET_LISTEN = "listen";
	private const SOCKET_WAKE_UP = "wakeUp";

	/** Request ID, type and the two null bytes at the end. */
	private const MIN_PACKET_SIZE = 10;
	private const MAX_PACKET_SIZE = 65535;

	private const PACKET_LOGIN = 3;
	private const PACKET_LOGIN_RESPONSE = 2;
	private const PACKET_COMMAND = 2;
	private const PACKET_COMMAND_RESPONSE = 0;
	/** The request ID in the answer to a wrong password. */
	private const REQUEST_ID_REFUSED = -1;

	/** @var array<int, RCONClient> */
	private array $clients = [];
	private int $nextClientId = 0;
	/** @var array<string, int> IP address => wrong passwords in a row */
	private array $failedLogins = [];
	private readonly IpAddressBlocklist $blocklist;

	/**
	 * @param Channel $startResult See RCONInstance::waitUntilListening()
	 * @param Channel $commands    Commands for the main thread
	 * @param Channel $responses   An answer for each command
	 * @param Sync    $isStopping  Whether to end, once the thread was woken
	 */
	public function __construct(
		private readonly string $interface,
		private readonly int $port,
		#[SensitiveParameter] private readonly string $password,
		private readonly int $maxClients,
		private readonly ThreadedLogger $logger,
		private readonly SleeperNotifier $notifier,
		private readonly Channel $startResult,
		private readonly Channel $commands,
		private readonly Channel $responses,
		private readonly Sync $isStopping
	){
		$this->blocklist = new IpAddressBlocklist();
	}

	public function run() : void{
		try{
			$listenSocket = $this->listen();
			$wakeUps = new WakeUpReceiver();
			$wakeUpSocket = socket_import_stream($wakeUps->getSocket());
			if($wakeUpSocket === false){
				throw new RuntimeException("Cannot wait on the socket that wakes the thread");
			}
			socket_getsockname($listenSocket, $address, $port);
		}catch(Throwable $e){
			$this->startResult->send([false, $e->getMessage(), ""]);
			return;
		}
		$this->startResult->send([true, "$address:$port", $wakeUps->getAddress()]);

		while($this->isStopping->get() !== true){
			$readable = [self::SOCKET_LISTEN => $listenSocket, self::SOCKET_WAKE_UP => $wakeUpSocket];
			foreach($this->clients as $id => $client){
				$readable[$id] = $client->socket;
			}
			$writable = $failed = null;

			if(socket_select($readable, $writable, $failed, self::SELECT_TIMEOUT_SECONDS) > 0){
				foreach($readable as $id => $socket){
					if($id === self::SOCKET_LISTEN){
						$this->acceptClient($listenSocket);
					}elseif($id === self::SOCKET_WAKE_UP){
						$wakeUps->drain();
					}elseif(!$this->handlePacket($this->clients[$id])){
						$this->disconnectClient($id);
					}
				}
			}

			$now = microtime(true);
			foreach($this->clients as $id => $client){
				if(!$client->isAuthenticated && $client->loginDeadline < $now){
					$this->disconnectClient($id);
				}
			}
			$this->blocklist->removeExpired();
		}

		foreach($this->clients as $id => $client){
			$this->disconnectClient($id);
		}
		socket_close($listenSocket);
	}

	private function acceptClient(Socket $listenSocket) : void{
		$socket = socket_accept($listenSocket);
		if($socket === false){
			return;
		}
		if(!@socket_getpeername($socket, $address, $port) || count($this->clients) >= $this->maxClients || $this->blocklist->isBlocked($address)){
			@socket_close($socket);
			return;
		}

		socket_set_nonblock($socket);
		socket_set_option($socket, SOL_SOCKET, SO_KEEPALIVE, 1);
		$this->clients[$this->nextClientId++] = new RCONClient($socket, $address, $port, microtime(true) + self::LOGIN_TIMEOUT_SECONDS);
	}

	/** Returns whether the client may stay. */
	private function handlePacket(RCONClient $client) : bool{
		if(!$this->readPacket($client, $requestID, $packetType, $payload)){
			return false;
		}

		return match($packetType){
			self::PACKET_LOGIN => !$client->isAuthenticated && $this->logIn($client, $requestID, $payload),
			self::PACKET_COMMAND => $client->isAuthenticated && $this->runCommand($client, $requestID, $payload),
			default => true
		};
	}

	private function logIn(RCONClient $client, int $requestID, string $password) : bool{
		if(!hash_equals($this->password, $password)){
			$this->writePacket($client, self::REQUEST_ID_REFUSED, self::PACKET_LOGIN_RESPONSE, "");
			$this->countFailedLogin($client->address);

			return false;
		}

		$this->logger->info("Successful Rcon connection from: /$client->address:$client->port");
		$this->writePacket($client, $requestID, self::PACKET_LOGIN_RESPONSE, "");
		$client->isAuthenticated = true;
		unset($this->failedLogins[$client->address]);

		return true;
	}

	/** Makes trying many passwords take too long to be of use. */
	private function countFailedLogin(string $address) : void{
		$this->failedLogins[$address] = ($this->failedLogins[$address] ?? 0) + 1;
		if($this->failedLogins[$address] >= self::MAX_FAILED_LOGINS){
			unset($this->failedLogins[$address]);
			$this->blocklist->block($address, self::FAILED_LOGIN_BLOCK_SECONDS);
			$this->logger->warning("Too many wrong RCON passwords from $address, refusing it for " . self::FAILED_LOGIN_BLOCK_SECONDS . " seconds");
		}elseif(count($this->failedLogins) > self::MAX_FAILED_LOGIN_ADDRESSES){
			unset($this->failedLogins[array_key_first($this->failedLogins)]);
		}
	}

	private function runCommand(RCONClient $client, int $requestID, string $command) : bool{
		if($command !== ""){
			$this->commands->send(ltrim($command));
			$this->notifier->wakeupSleeper();
			$response = trim($this->responses->recv());
			$this->writePacket($client, $requestID, self::PACKET_COMMAND_RESPONSE, str_replace("\n", "\r\n", $response));
		}

		return true;
	}

	private function disconnectClient(int $id) : void{
		$client = $this->clients[$id];
		unset($this->clients[$id]);
		@socket_set_option($client->socket, SOL_SOCKET, SO_LINGER, self::CLOSE_WITH_LINGER);
		@socket_shutdown($client->socket, 2);
		@socket_set_block($client->socket);
		@socket_read($client->socket, 1);
		@socket_close($client->socket);

		$message = "Disconnected client: /$client->address:$client->port";
		if($client->isAuthenticated){
			$this->logger->info($message);
		}else{
			//anybody can cause these
			$this->logger->debug($message);
		}
	}

	/** The socket is opened in the thread, because sockets cannot go from one to another. */
	private function listen() : Socket{
		$socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
		if($socket === false){
			throw new RuntimeException("Failed to create socket:" . trim(socket_strerror(socket_last_error())));
		}
		if(!socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1)){
			throw new RuntimeException("Unable to set option on socket: " . trim(socket_strerror(socket_last_error())));
		}
		if(!@socket_bind($socket, $this->interface, $this->port) or !@socket_listen($socket, self::LISTEN_BACKLOG)){
			throw new RuntimeException(trim(socket_strerror(socket_last_error($socket))));
		}
		socket_set_block($socket);

		return $socket;
	}

	/**
	 * @return int|false
	 */
	private function writePacket(RCONClient $client, int $requestID, int $packetType, string $payload){
		$pk = Binary::writeLInt($requestID)
			. Binary::writeLInt($packetType)
			. $payload
			. "\x00\x00"; //Terminate payload and packet
		return @socket_write($client->socket, Binary::writeLInt(strlen($pk)) . $pk);
	}

	/**
	 * @param int    $requestID reference parameter
	 * @param int    $packetType reference parameter
	 * @param string $payload reference parameter
	 *
	 * @return bool
	 */
	private function readPacket(RCONClient $client, ?int &$requestID, ?int &$packetType, ?string &$payload){
		$d = @socket_read($client->socket, 4);

		if($d === false){
			$err = socket_last_error($client->socket);
			if($err !== SOCKET_ECONNRESET){
				$this->logger->debug("Connection error with $client->address $client->port: " . trim(socket_strerror($err)));
			}
			return false;
		}
		if(strlen($d) !== 4){
			if($d !== ""){ //empty data is returned on disconnection
				$this->logger->debug("Truncated packet from $client->address $client->port (want 4 bytes, have " . strlen($d) . "), disconnecting");
			}
			return false;
		}
		$size = Binary::readLInt($d);
		if($size < self::MIN_PACKET_SIZE or $size > self::MAX_PACKET_SIZE){
			$this->logger->debug("Packet with wrong length header $size from $client->address $client->port, disconnecting");
			return false;
		}
		$buf = @socket_read($client->socket, $size);
		if($buf === false){
			$err = socket_last_error($client->socket);
			if($err !== SOCKET_ECONNRESET){
				$this->logger->debug("Connection error with $client->address $client->port: " . trim(socket_strerror($err)));
			}
			return false;
		}
		if(strlen($buf) !== $size){
			$this->logger->debug("Truncated packet from $client->address $client->port (want $size bytes, have " . strlen($buf) . "), disconnecting");
			return false;
		}
		$requestID = Binary::readLInt(substr($buf, 0, 4));
		$packetType = Binary::readLInt(substr($buf, 4, 4));
		$payload = substr($buf, 8, -2); //Strip two null bytes
		return true;
	}
}
