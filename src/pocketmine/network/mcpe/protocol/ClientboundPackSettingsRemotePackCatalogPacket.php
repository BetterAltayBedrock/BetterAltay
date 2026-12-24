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
use pocketmine\network\mcpe\protocol\types\resourcepacks\RemotePackSettingsPack;
use function count;

/**
 * Sent to players with permission to use pack settings: the packs that have settings, their setting definitions and
 * current values.
 */
final class ClientboundPackSettingsRemotePackCatalogPacket extends DataPacket{
	public const NETWORK_ID = ProtocolInfo::CLIENTBOUND_PACK_SETTINGS_REMOTE_PACK_CATALOG_PACKET;

	/** @var RemotePackSettingsPack[] */
	private array $packs;

	/**
	 * @generate-create-func
	 * @param RemotePackSettingsPack[] $packs
	 */
	public static function create(array $packs) : self{
		$result = new self;
		$result->packs = $packs;
		return $result;
	}

	/** @return RemotePackSettingsPack[] */
	public function getPacks() : array{ return $this->packs; }

	protected function decodePayload() : void{
		$this->packs = [];
		for($i = 0, $count = $this->getUnsignedVarInt(); $i < $count; ++$i){
			$this->packs[] = RemotePackSettingsPack::read($this);
		}
	}

	protected function encodePayload() : void{
		$this->putUnsignedVarInt(count($this->packs));
		foreach($this->packs as $pack){
			$pack->write($this);
		}
	}

	public function handle(NetworkSession $session) : bool{
		return $session->handleClientboundPackSettingsRemotePackCatalog($this);
	}
}
