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
final class AttributeValueColor extends AttributeValue{
	public const ID = AttributeValueType::COLOR;

	public const OPERATION_OVERRIDE = "override";
	public const OPERATION_ALPHA_BLEND = "alpha_blend";
	public const OPERATION_ADD = "add";
	public const OPERATION_SUBTRACT = "subtract";
	public const OPERATION_MULTIPLY = "multiply";

	public function __construct(
		private AttributeValueColorValue $value,
		private string $operation
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getValue() : AttributeValueColorValue{ return $this->value; }

	public function getOperation() : string{ return $this->operation; }

	public static function read(NetworkBinaryStream $in) : self{
		$value = match($in->getUnsignedVarInt()){
			AttributeValueColorArray::ID => AttributeValueColorArray::read($in),
			AttributeValueColorString::ID => AttributeValueColorString::read($in),
			default => throw new PacketDecodeException("Unknown AttributeValueColor type"),
		};
		$operation = $in->getString();

		return new self(
			$value,
			$operation
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt($this->value->getTypeId());
		$this->value->write($out);
		$out->putString($this->operation);
	}
}
