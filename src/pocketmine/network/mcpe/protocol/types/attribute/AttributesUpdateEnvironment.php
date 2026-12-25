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
use pocketmine\network\mcpe\protocol\ListSizeLimits;
use UnexpectedValueException as PacketDecodeException;
use function count;

/**
 * @see ClientboundAttributeLayerSyncPacket
 */
final class AttributesUpdateEnvironment extends AttributeLayerSyncPayload{
	public const ID = AttributeLayerSyncType::UPDATE_ENVIRONMENT;

	/**
	 * @param AttributeEnvironment[] $attributes
	 * @phpstan-param list<AttributeEnvironment> $attributes
	 */
	public function __construct(
		private string $name,
		private int $dimension,
		private array $attributes,
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getName() : string{ return $this->name; }

	public function getDimension() : int{ return $this->dimension; }

	/**
	 * @return AttributeEnvironment[]
	 * @phpstan-return list<AttributeEnvironment>
	 */
	public function getAttributes() : array{ return $this->attributes; }

	public static function read(NetworkBinaryStream $in) : self{
		$name = $in->getString();
		$dimension = $in->getVarInt();

		$attributes = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			if($i >= ListSizeLimits::ATTRIBUTE_UPDATE_ENVIRONMENT_ATTRIBUTES){
				throw new PacketDecodeException("Too many environment attributes");
			}
			$attributes[] = AttributeEnvironment::read($in);
		}

		return new self(
			$name,
			$dimension,
			$attributes,
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putString($this->name);
		$out->putVarInt($this->dimension);

		$out->putUnsignedVarInt(count($this->attributes));
		foreach($this->attributes as $attribute){
			$attribute->write($out);
		}
	}
}
