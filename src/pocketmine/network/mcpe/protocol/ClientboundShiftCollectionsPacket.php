<?php

/*
 * This file is part of BedrockProtocol.
 * Copyright (C) 2014-2022 PocketMine Team <https://github.com/pmmp/BedrockProtocol>
 *
 * BedrockProtocol is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

#include <rules/DataPacket.h>

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\types\ShiftCollection;
use function count;

final class ClientboundShiftCollectionsPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENTBOUND_SHIFT_COLLECTIONS_PACKET;

	/** @var ShiftCollection[] */
	private array $collections;

	/**
	 * @generate-create-func
	 * @param ShiftCollection[] $collections
	 */
	public static function create(array $collections) : self{
		$result = new self;
		$result->collections = $collections;
		return $result;
	}

	/** @return ShiftCollection[] */
	public function getCollections() : array{ return $this->collections; }

	protected function decodePayload() : void{
		$this->collections = [];
		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
			$this->collections[] = ShiftCollection::read($this);
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->collections));
		foreach($this->collections as $collection){
			$collection->write($this);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientboundShiftCollections($this);
	}
}
