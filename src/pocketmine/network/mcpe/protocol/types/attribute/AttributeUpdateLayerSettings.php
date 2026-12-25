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

namespace pocketmine\network\mcpe\protocol\types\attribute;

use pocketmine\network\mcpe\NetworkBinaryStream;

/**
 * @see ClientboundAttributeLayerSyncPacket
 */
final class AttributeUpdateLayerSettings extends AttributeLayerSyncPayload{
	public const ID = AttributeLayerSyncType::UPDATE_LAYER_SETTINGS;

	public function __construct(
		private string $name,
		private int $dimension,
		private AttributeLayerSettings $settings,
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getName() : string{ return $this->name; }

	public function getDimension() : int{ return $this->dimension; }

	public function getSettings() : AttributeLayerSettings{ return $this->settings; }

	public static function read(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$dimension = $in->getVarInt();
		$settings = AttributeLayerSettings::read($in);

		return new self(
			$name,
			$dimension,
			$settings
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putVarInt($this->dimension);
		$this->settings->write($out);
	}
}
