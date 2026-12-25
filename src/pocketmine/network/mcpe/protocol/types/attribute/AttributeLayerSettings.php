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
use UnexpectedValueException as PacketDecodeException;

/**
 * @see AttributeLayer&AttributeUpdateLayerSettings
 */
final class AttributeLayerSettings{

	public function __construct(
		private int $priority,
		private AttributeLayerSettingsWeight $weight,
		private bool $enabled,
		private bool $transitionsPaused,
	){}

	public function getPriority() : int{ return $this->priority; }

	public function getWeight() : AttributeLayerSettingsWeight{ return $this->weight; }

	public function isEnabled() : bool{ return $this->enabled; }

	public function isTransitionsPaused() : bool{ return $this->transitionsPaused; }

	public static function read(NetworkBinaryStream $in) : self{
		$priority = $in->getLInt();
		$weight = match($in->getUnsignedVarInt()){
			AttributeLayerSettingsWeightFloat::ID => AttributeLayerSettingsWeightFloat::read($in),
			AttributeLayerSettingsWeightString::ID => AttributeLayerSettingsWeightString::read($in),
			default => throw new PacketDecodeException("Unknown AttributeLayerSettingsWeight type"),
		};
		$enabled = $in->getBool();
		$transitionsPaused = $in->getBool();

		return new self(
			$priority,
			$weight,
			$enabled,
			$transitionsPaused,
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putLInt($this->priority);
		$out->putUnsignedVarInt($this->weight->getTypeId());
		$this->weight->write($out);
		$out->putBool($this->enabled);
		$out->putBool($this->transitionsPaused);
	}
}
