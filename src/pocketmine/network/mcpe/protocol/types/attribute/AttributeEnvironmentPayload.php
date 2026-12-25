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
abstract class AttributeEnvironmentPayload{

	abstract public function getTypeId() : int;

	abstract public function write(NetworkBinaryStream $out) : void;

	public static function read(NetworkBinaryStream $in) : self{
		return match($in->getUnsignedVarInt()){
			AttributeEnvironmentConstant::ID => AttributeEnvironmentConstant::read($in),
			AttributeEnvironmentTransition::ID => AttributeEnvironmentTransition::read($in),
			AttributeEnvironmentNoiseTransition::ID => AttributeEnvironmentNoiseTransition::read($in),
			default => throw new PacketDecodeException("Unknown AttributeEnvironmentPayload type"),
		};
	}
}
