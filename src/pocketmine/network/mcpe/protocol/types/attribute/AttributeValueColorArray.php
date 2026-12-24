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
use pocketmine\utils\Color;

/**
 * @see AttributeValueColor
 */
final class AttributeValueColorArray extends AttributeValueColorValue{
	public const ID = AttributeValueColorType::ARRAY;

	public function __construct(
		private Color $value
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getValue() : Color{ return $this->value; }

	public static function read(NetworkBinaryStream $in) : self{
		$r = $in->getLInt();
		$g = $in->getLInt();
		$b = $in->getLInt();
		$a = $in->getLInt();

		return new self(
			new Color($r, $g, $b, $a)
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putLInt($this->value->getR());
		$out->putLInt($this->value->getG());
		$out->putLInt($this->value->getB());
		$out->putLInt($this->value->getA());
	}
}
