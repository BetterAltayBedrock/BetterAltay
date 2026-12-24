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
use UnexpectedValueException as PacketDecodeException;

/**
 * Spec name: Color255RGB (array form)
 * @see AttributeValueLighting
 * @see AttributeValueAtmosphere
 */
final class AttributeValueColorRGBArray extends AttributeValueColorValue{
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

		return new self(
			new Color($r, $g, $b)
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putLInt($this->value->getR());
		$out->putLInt($this->value->getG());
		$out->putLInt($this->value->getB());
	}

	public static function readRGB(NetworkBinaryStream $in) : AttributeValueColorValue{
		return match($in->getUnsignedVarInt()){
			self::ID => self::read($in),
			AttributeValueColorString::ID => AttributeValueColorString::read($in),
			default => throw new PacketDecodeException("Unknown Color255RGB type"),
		};
	}

	public static function writeRGB(NetworkBinaryStream $out, AttributeValueColorValue $value) : void{
		$out->putUnsignedVarInt($value->getTypeId());
		$value->write($out);
	}
}
