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
 * @see AttributeLayerSettings
 */
final class AttributeLayerSettingsWeightFloat extends AttributeLayerSettingsWeight{
	public const ID = AttributeLayerSettingsWeightType::FLOAT;

	public function __construct(
		private float $value
	){}

	public function getTypeId() : int{
		return self::ID;
	}

	public function getValue() : float{ return $this->value; }

	public static function read(NetworkBinaryStream $in) : self{
		$value = $in->getLFloat();

		return new self(
			$value
		);
	}

	public function write(NetworkBinaryStream $out) : void{
		$out->putLFloat($this->value);
	}
}
