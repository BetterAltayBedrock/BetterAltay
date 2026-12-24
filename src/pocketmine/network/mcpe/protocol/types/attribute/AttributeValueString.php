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

final class AttributeValueString extends AttributeValue{
	public const ID = AttributeValueType::STRING;

	public const OPERATION_OVERRIDE = "override";

	public function __construct(
		private string $value,
		private string $operation
	){}

	public function getValue() : string{ return $this->value; }

	public function getOperation() : string{ return $this->operation; }

	public function getTypeId() : int{
		return self::ID;
	}

	public static function read(NetworkBinaryStream $in) : self{
		$value = $in->getString();
		$operation = $in->getString();

		return new self(
			$value,
			$operation
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->value);
		$out->putString($this->operation);
	}
}
