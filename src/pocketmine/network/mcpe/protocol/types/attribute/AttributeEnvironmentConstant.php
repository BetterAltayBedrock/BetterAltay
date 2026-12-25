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
 * @see AttributeEnvironment
 */
final class AttributeEnvironmentConstant extends AttributeEnvironmentPayload{
	public const ID = AttributeEnvironmentPayloadType::CONSTANT;

	public function __construct(
		private AttributeValue $attribute
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getAttribute() : AttributeValue{ return $this->attribute; }

	public static function read(NetworkBinaryStream $in) : self{
		$attribute = AttributeValue::read($in);

		return new self($attribute);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt($this->attribute->getTypeId());
		$this->attribute->write($out);
	}
}
