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

namespace pocketmine\network\mcpe\protocol\types;

use pocketmine\network\mcpe\NetworkBinaryStream;
use pocketmine\network\mcpe\protocol\types\attribute\AttributeEnvironmentNoiseTransitionSettings;

/**
 * @see AttributeEnvironmentNoiseTransitionSettings
 */
final class NoiseAlignment{

	public function __construct(
		private NoiseAlignmentType $type,
		private int $value
	){}

	public function getType() : NoiseAlignmentType{ return $this->type; }

	public function getValue() : int{ return $this->value; }

	public static function read(NetworkBinaryStream $in) : self{
		$type = NoiseAlignmentType::fromPacket($in->getByte());
		$value = $in->getUnsignedVarInt();

		return new self(
			$type,
			$value
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putByte($this->type->value);
		$out->putUnsignedVarInt($this->value);
	}
}
