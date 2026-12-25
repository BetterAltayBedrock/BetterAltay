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
use pocketmine\network\mcpe\protocol\types\attribute\AttributeLayerSyncPayload;
use pocketmine\network\mcpe\protocol\types\attribute\AttributesRemoveEnvironment;
use pocketmine\network\mcpe\protocol\types\attribute\AttributesUpdateEnvironment;
use pocketmine\network\mcpe\protocol\types\attribute\AttributeUpdateLayers;
use pocketmine\network\mcpe\protocol\types\attribute\AttributeUpdateLayerSettings;
use UnexpectedValueException as PacketDecodeException;

final class ClientboundAttributeLayerSyncPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENTBOUND_ATTRIBUTE_LAYER_SYNC_PACKET;

	private AttributeLayerSyncPayload $payload;

	/**
	 * @generate-create-func
	 */
	public static function create(AttributeLayerSyncPayload $payload) : self{
		$result = new self;
		$result->payload = $payload;
		return $result;
	}

	public function getPayload() : AttributeLayerSyncPayload{ return $this->payload; }

	protected function decodePayload() : void{
		$this->payload = match($this->getUnsignedVarInt()){
			AttributeUpdateLayers::ID => AttributeUpdateLayers::read($this),
			AttributeUpdateLayerSettings::ID => AttributeUpdateLayerSettings::read($this),
			AttributesUpdateEnvironment::ID => AttributesUpdateEnvironment::read($this),
			AttributesRemoveEnvironment::ID => AttributesRemoveEnvironment::read($this),
			default => throw new PacketDecodeException("Unknown ClientboundAttributeLayerSync type"),
		};
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt($this->payload->getTypeId());
		$this->payload->write($this);
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientboundAttributeLayerSync($this);
	}
}
