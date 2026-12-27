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

namespace pocketmine\network\mcpe;

use BetterAltay\Nethernet\CloseReason;
use BetterAltay\Network\Transport\NetherNet\Identity\NetherNetIdentityFile;
use BetterAltay\Network\Transport\NetherNet\NetherNetAnnouncement;
use BetterAltay\Network\Transport\NetherNet\NetherNetConfiguration;
use BetterAltay\Network\Transport\NetherNet\NetherNetEventListener;
use BetterAltay\Network\Transport\NetherNet\NetherNetServer;
use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetProperty;
use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetXboxAudience;
use BetterAltay\Network\Transport\NetherNet\Settings\NetherNetXboxConfiguration;
use BetterAltay\Network\SocketAddress;
use InvalidArgumentException;
use pocketmine\event\player\PlayerCreationEvent;
use pocketmine\network\AdvancedSourceInterface;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\Network;
use pocketmine\network\NetworkInterfaceStartException;
use pocketmine\Player;
use pocketmine\Server;
use pocketmine\snooze\SleeperNotifier;
use Throwable;
use function array_column;
use function array_slice;
use function base64_encode;
use function count;
use function explode;
use function get_class;
use function implode;
use function max;
use function spl_object_id;
use function substr;
use function trim;

/**
 * Bridges the server's network layer to the NetherNet (WebRTC DataChannel) transport that the game connects with.
 *
 * The MCPE layer framing is the same as on the RakLib path, except that NetherNet messages carry the batch payload
 * without the leading 0xFE game-packet ID, so it is added back before handing packets to BatchPacket.
 */
class NetherNetInterface implements AdvancedSourceInterface, NetherNetEventListener{

	private const MCPE_RAKNET_PACKET_ID = "\xfe";

	public const EXTENSION_NAME = "nethernet";

	/** Keeps the account that publishes the server on Xbox Live signed in */
	private const XBOX_TOKEN_FILE_NAME = "nethernet-xbox.token";

	private const MAX_ADVERTISED_ADDRESSES = 4;

	/** The game only announces survival, creative and adventure. */
	private const MAX_ANNOUNCED_GAMEMODE = Player::ADVENTURE;

	/** Seconds an address is refused after one of its packets caused an error. */
	private const ERROR_BLOCK_SECONDS = 5;

	/** How much of a packet that caused an error goes to the log. */
	private const MAX_LOGGED_BYTES = 4096;

	/** @var Server */
	private $server;
	/** @var Network|null */
	private $network = null;

	/** @var NetherNetServer|null Until the start there is none */
	private $transport = null;
	/** @var SleeperNotifier */
	private $sleeper;

	/** @var Player[] sessionId => player */
	private $players = [];
	/** @var int[] session id by player object id */
	private $identifiers = [];
	/** @var int[] */
	private $identifiersACK = [];

	public function __construct(Server $server){
		$this->server = $server;
		$this->sleeper = new SleeperNotifier();
	}

	private function readConfiguration() : NetherNetConfiguration{
		$ip = $this->server->getIp();
		//players who join by address enter this port
		$signalingPort = $this->server->getConfigInt(NetherNetProperty::SignalingPort->value);
		$sessionPort = $this->server->getConfigInt(NetherNetProperty::SessionPort->value);
		if($sessionPort <= 0 && !(bool) $this->server->getProperty(RakLibInterface::PROPERTY_ENABLED, false)){
			$sessionPort = $this->server->getPort();
		}

		return new NetherNetConfiguration(
			signalingAddress: (string) new SocketAddress($ip, $signalingPort > 0 ? $signalingPort : $this->server->getPort()),
			sessionAddress: (string) new SocketAddress($ip, max(0, $sessionPort)),
			identityKey: $this->loadOrCreateIdentity(),
			isLanDiscoveryEnabled: $this->server->getConfigBool(NetherNetProperty::Lan->value),
			networkId: $this->server->getConfigString(NetherNetProperty::NetworkId->value),
			advertisedAddresses: $this->readAdvertisedAddresses(),
			joinRatePerAddress: $this->server->getConfigInt(NetherNetProperty::JoinRatePerAddress->value),
			joinRateTotal: $this->server->getConfigInt(NetherNetProperty::JoinRateTotal->value),
			isDebugEnabled: \pocketmine\DEBUG > 1,
			xbox: $this->server->getConfigBool(NetherNetProperty::Xbox->value) ? $this->readXboxConfiguration() : null
		);
	}

	private function readXboxConfiguration() : NetherNetXboxConfiguration{
		$name = $this->server->getConfigString(NetherNetProperty::XboxAudience->value);
		$audience = NetherNetXboxAudience::tryFrom($name);
		if($audience === null){
			throw new InvalidArgumentException(NetherNetProperty::XboxAudience->value . " in server.properties cannot be \"$name\". Use one of: " . implode(", ", array_column(NetherNetXboxAudience::cases(), "value")));
		}

		return new NetherNetXboxConfiguration($audience, $this->server->getIp(), $this->server->getDataPath() . self::XBOX_TOKEN_FILE_NAME);
	}

	/**
	 * @return string[]
	 * @phpstan-return list<string>
	 */
	private function readAdvertisedAddresses() : array{
		$addresses = [];
		foreach(explode(NetherNetProperty::LIST_SEPARATOR, $this->server->getConfigString(NetherNetProperty::AdvertisedAddresses->value)) as $address){
			$address = trim($address);
			if($address !== ""){
				$addresses[] = $address;
			}
		}
		if(count($addresses) > self::MAX_ADVERTISED_ADDRESSES){
			$this->server->getLogger()->warning("Only the first " . self::MAX_ADVERTISED_ADDRESSES . " addresses of " . NetherNetProperty::AdvertisedAddresses->value . " are used");
		}

		return array_slice($addresses, 0, self::MAX_ADVERTISED_ADDRESSES);
	}

	/**
	 * Loads the persistent identity of the server, or generates a new one. A stable identity lets clients cache the
	 * server's public key between sessions.
	 */
	private function loadOrCreateIdentity() : string{
		$file = new NetherNetIdentityFile($this->server->getDataPath());
		$key = $file->loadOrCreate();
		if(!$file->isSaved()){
			$this->server->getLogger()->warning("Could not save the NetherNet identity to " . $file->getPath() . "; it will change on every restart");
		}

		return $key;
	}

	public function start(){
		if($this->server->getProperty(NetherNetProperty::OLD_SECTION) !== null){
			$this->server->getLogger()->notice("The section " . NetherNetProperty::OLD_SECTION . " of pocketmine.yml is no longer used and can be deleted: its settings are now in server.properties");
		}
		$this->server->getTickSleeper()->addNotifier($this->sleeper, function() : void{
			$this->process();
		});
		try{
			$this->transport = new NetherNetServer($this->readConfiguration(), $this, $this->sleeper, $this->server->getLogger());
			$this->transport->start();
		}catch(Throwable $e){
			$this->server->getTickSleeper()->removeNotifier($this->sleeper);
			throw new NetworkInterfaceStartException("The NetherNet transport cannot start: " . $e->getMessage(), 0, $e);
		}
	}

	public function setNetwork(Network $network){
		$this->network = $network;
	}

	/**
	 * NetherNet sessions are already encrypted and authenticated by the transport: WebRTC runs over DTLS, and the
	 * server's fingerprint is signed with the identity of the server, which the client verifies.
	 * Clients on this transport do not answer the Minecraft-layer handshake, so asking for it would stall the login.
	 */
	public function isTransportEncrypted() : bool{
		return true;
	}

	public function process() : void{
		$this->transport?->processEvents();
	}

	public function close(Player $player, string $reason = "unknown reason"){
		if(isset($this->identifiers[$h = spl_object_id($player)])){
			$sessionId = $this->identifiers[$h];
			unset($this->players[$sessionId], $this->identifiersACK[$sessionId], $this->identifiers[$h]);
			$this->transport?->closeSession($sessionId);
		}
	}

	/**
	 * Lets the disconnects already queued for clients flush out before it tears the transport down.
	 */
	public function shutdown(){
		$this->server->getTickSleeper()->removeNotifier($this->sleeper);
		$this->transport?->stop();
	}

	public function emergencyShutdown(){
		$this->shutdown();
	}

	public function blockAddress(string $address, int $timeout = 300){
		$this->transport?->blockAddress($address, $timeout < 0 ? null : $timeout);
	}

	public function unblockAddress(string $address){
		$this->transport?->unblockAddress($address);
	}

	public function sendRawPacket(string $address, int $port, string $payload){
		//NetherNet has no connectionless datagrams; query responses cannot be sent over it
	}

	public function setName(string $name){
		$info = $this->server->getQueryInformation();
		$gamemode = $this->server->getGamemode();
		$this->transport?->announce(new NetherNetAnnouncement(
			serverName: $info->getServerName(),
			worldName: $info->getWorld(),
			gameVersion: ProtocolInfo::MINECRAFT_VERSION_NETWORK,
			protocol: ProtocolInfo::CURRENT_PROTOCOL,
			playerCount: $info->getPlayerCount(),
			maxPlayerCount: $info->getMaxPlayerCount(),
			gameType: $gamemode <= self::MAX_ANNOUNCED_GAMEMODE ? $gamemode : Player::SURVIVAL
		));
	}

	/**
	 * @return int|null
	 */
	public function putPacket(Player $player, DataPacket $packet, bool $needACK = false, bool $immediate = true){
		if(isset($this->identifiers[$h = spl_object_id($player)])){
			$sessionId = $this->identifiers[$h];
			if(!$packet->isEncoded){
				$packet->encode();
			}

			if($packet instanceof BatchPacket){
				$cipher = $player->getCipher();
				//NetherNet messages carry the batch payload without the 0xFE game-packet ID
				$buffer = substr($packet->buffer, 1);
				$buffer = $cipher !== null ? $cipher->encrypt($buffer) : $buffer;

				$receiptId = $needACK ? $this->identifiersACK[$sessionId]++ : null;
				$this->transport?->sendMessage($sessionId, $buffer);
				if(!$player->isFirstBatchConfigSequenceCompleted()){
					$player->setFirstBatchConfigSequenceCompleted(true);
				}
				return $receiptId;
			}else{
				$this->server->batchPackets([$player], [$packet], true, $immediate, $player->isFirstBatchConfigSequenceCompleted());
				return null;
			}
		}

		return null;
	}

	public function onSessionOpen(int $sessionId, string $address, int $port, ?string $publicKey) : void{
		$ev = new PlayerCreationEvent($this, Player::class, Player::class, $address, $port);
		$ev->call();
		$class = $ev->getPlayerClass();

		/**
		 * @var Player $player
		 * @see Player::__construct()
		 */
		$player = new $class($this, $ev->getAddress(), $ev->getPort());

		/*
		 * The transport checked that this key signed the DTLS fingerprint of the connection, so it identifies the
		 * connection. The login is checked against it, which is what makes skipping the Minecraft-layer handshake safe.
		 */
		$player->setTransportIdentityKey(new NetherNetIdentityKey($publicKey));

		$this->players[$sessionId] = $player;
		$this->identifiersACK[$sessionId] = 0;
		$this->identifiers[spl_object_id($player)] = $sessionId;
		$this->server->addPlayer($player);
	}

	public function onSessionClose(int $sessionId, CloseReason $reason) : void{
		if(isset($this->players[$sessionId])){
			$player = $this->players[$sessionId];
			unset($this->players[$sessionId], $this->identifiersACK[$sessionId], $this->identifiers[spl_object_id($player)]);
			$player->close($player->getLeaveMessage(), self::describeCloseReason($reason));
		}
	}

	private static function describeCloseReason(CloseReason $reason) : string{
		return match($reason){
			CloseReason::Local => "server disconnect",
			CloseReason::Remote => "client disconnect",
			CloseReason::TimedOut => "timeout",
			CloseReason::Unreachable, CloseReason::HandshakeFailed, CloseReason::SignalingFailed => "connection failed",
			CloseReason::IdentityRejected => "identity rejected",
			CloseReason::ProtocolViolation => "bad data received",
			CloseReason::Overloaded => "too much data queued",
			CloseReason::RuntimeShutdown => "server shutdown"
		};
	}

	public function onMessageReceive(int $sessionId, string $message) : void{
		if(isset($this->players[$sessionId])){
			//get this now for blocking in case the player was closed before the exception was raised
			$player = $this->players[$sessionId];

			try{
				if($message !== ""){
					$cipher = $player->getCipher();
					$buffer = $cipher !== null ? $cipher->decrypt($message) : $message;

					$pk = new BatchPacket(self::MCPE_RAKNET_PACKET_ID . $buffer);
					$player->handleDataPacket($pk);
				}
			}catch(Throwable $e){
				$logger = $this->server->getLogger();
				$logger->debug("Packet " . (isset($pk) ? get_class($pk) : "unknown") . ": " . base64_encode(substr($message, 0, self::MAX_LOGGED_BYTES)));
				if($player->loggedIn){
					$logger->logException($e);
				}else{
					//anybody can cause these, so they do not get to fill the log
					$logger->debug("Bad packet from " . $player->getAddress() . " before the login: " . $e->getMessage());
				}

				//nothing can be sent to who did not log in yet
				if((bool) $this->server->internalErrorKick === false && $player->loggedIn){
					$player->sendMessage("Internal server error");
				}else{
					$address = $player->getAddress();
					$player->close($player->getLeaveMessage(), "Internal server error");
					$this->transport?->blockAddress($address, self::ERROR_BLOCK_SECONDS);
				}
			}
		}
	}

	public function onTrafficMeasure(int $bytesSent, int $bytesReceived) : void{
		$this->network?->addStatistics($bytesSent, $bytesReceived);
	}

	public function onPingMeasure(int $sessionId, int $pingMilliseconds) : void{
		if(isset($this->players[$sessionId])){
			$this->players[$sessionId]->updatePing($pingMilliseconds);
		}
	}
}
