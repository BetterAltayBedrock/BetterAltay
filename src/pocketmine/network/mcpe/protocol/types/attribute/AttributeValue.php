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
 * @see AttributeEnvironment
 */
abstract class AttributeValue{

	abstract public function getTypeId() : int;

	abstract public function write(NetworkBinaryStream $out) : void;

	public static function read(NetworkBinaryStream $in) : self{
		$type = $in->getUnsignedVarInt();
		return match($type){
			AttributeValueBool::ID => AttributeValueBool::read($in),
			AttributeValueFloat::ID => AttributeValueFloat::read($in),
			AttributeValueColor::ID => AttributeValueColor::read($in),
			AttributeValueString::ID => AttributeValueString::read($in),
			AttributeValueLighting::ID => AttributeValueLighting::read($in),
			AttributeValueAtmosphere::ID => AttributeValueAtmosphere::read($in),
			default => throw new PacketDecodeException("Unknown AttributeValue type $type"),
		};
	}
}
