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

use pocketmine\network\TransportIdentityException;
use pocketmine\network\TransportIdentityKey;
use function hash;
use function hash_equals;

/**
 * The identity a client proved over NetherNet. The transport checked that this key signed the DTLS fingerprint of the
 * connection, so the key identifies the connection rather than the login packet, and the login
 * chain has to name the same key.
 *
 * The key is null when the session carries no identity, which the transport only allows when it accepts anonymous
 * peers.
 */
final class NetherNetIdentityKey implements TransportIdentityKey{

	/**
	 * @param string|null $publicKey DER-encoded
	 */
	public function __construct(
		private readonly ?string $publicKey
	){}

	public function getKey() : ?string{
		return $this->publicKey === null ? null : hash("sha256", $this->publicKey, binary: true);
	}

	public function verify(string $clientPublicKey) : void{
		if($this->publicKey === null){
			throw new TransportIdentityException("Missing NetherNet identity for this connection");
		}
		if(!hash_equals($this->publicKey, $clientPublicKey)){
			throw new TransportIdentityException("Login public key does not match the NetherNet identity of this connection");
		}
	}
}
