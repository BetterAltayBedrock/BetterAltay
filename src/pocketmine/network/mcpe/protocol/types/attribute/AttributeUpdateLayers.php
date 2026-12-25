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
final class AttributeUpdateLayers extends AttributeLayerSyncPayload{
	public const ID = AttributeLayerSyncType::UPDATE_LAYERS;

	/**
	 * @param AttributeLayer[] $layers
	 * @phpstan-param list<AttributeLayer> $layers
	 */
	public function __construct(
		private array $layers,
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	/**
	 * @return AttributeLayer[]
	 * @phpstan-return list<AttributeLayer>
	 */
	public function getLayers() : array{ return $this->layers; }

	public static function read(NetworkBinaryStream $in) : self{
		$layers = [];
		for($i = 0, $count = $in->getUnsignedVarInt(); $i < $count; ++$i){
			if($i >= ListSizeLimits::ATTRIBUTE_UPDATE_LAYERS){
				throw new PacketDecodeException("Too many attribute layers");
			}
			$layers[] = AttributeLayer::read($in);
		}

		return new self(
			$layers,
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putUnsignedVarInt(count($this->layers));
		foreach($this->layers as $layer){
			$layer->write($out);
		}
	}
}
